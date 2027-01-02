<?php
if (!isset($conn)) {
    http_response_code(404);
    exit;
}

function kpiDate($value, DateTimeZone $zone): ?DateTimeImmutable
{
    if (!is_string($value)) {
        return null;
    }
    $date = DateTimeImmutable::createFromFormat('!Y-m-d', $value, $zone);
    return $date && $date->format('Y-m-d') === $value ? $date : null;
}

function historicalKpis(mysqli $conn, array $params): array
{
    $zone = new DateTimeZone('America/Bogota');
    $from = kpiDate($params['desde'] ?? null, $zone);
    $to = kpiDate($params['hasta'] ?? null, $zone);
    $campaign = $params['entidad'] ?? 'todas';
    $filters = [
        'todas' => '1 = 1',
        'arl' => 'ce.id_campaign IN (6, 7)',
        'comfenalco' => 'ce.id_campaign NOT IN (6, 7, 8)',
        'emcali' => 'ce.id_campaign = 8',
    ];

    if (!$from || !$to || $to < $from || $to > new DateTimeImmutable('today', $zone)
        || $from->diff($to)->days > 365 || !is_string($campaign) || !isset($filters[$campaign])) {
        throw new InvalidArgumentException('Selecciona un período válido de hasta 366 días y una entidad.');
    }

    $sql = "SELECT ce.id, ce.datetime_entry_queue, ce.callerid, ce.duration, ce.duration_wait,
                   ce.status, ce.datetime_init, ce.id_agent,
                   (SELECT TRIM(f.value)
                    FROM form_data_recolected_entry f FORCE INDEX (id_call_entry)
                    WHERE f.id_call_entry = ce.id AND f.id_form_field = 1
                      AND TRIM(COALESCE(f.value, '')) <> ''
                    ORDER BY f.id DESC LIMIT 1) AS motivo
            FROM call_entry ce
            WHERE ce.datetime_entry_queue >= ? AND ce.datetime_entry_queue < ?
              AND {$filters[$campaign]}
            ORDER BY ce.datetime_entry_queue, ce.id";
    $query = $conn->prepare($sql);
    $start = $from->format('Y-m-d H:i:s');
    $until = $to->modify('+1 day')->format('Y-m-d H:i:s');
    $lookback = $from->modify('-7 days')->format('Y-m-d H:i:s');
    $query->bind_param('ss', $lookback, $until);
    $query->execute();
    $query->bind_result($id, $entry, $caller, $duration, $wait, $status, $answeredAt, $agent, $reason);

    $total = $managed = $repeated = $repeatEligible = 0;
    $longestWait = null;
    $durationTotal = $durationCount = $waitTotal = $waitCount = 0;
    $hours = array_fill(0, 24, 0);
    $lastContact = [];

    while ($query->fetch()) {
        $inRange = $entry >= $start;
        if ($inRange) {
            $total++;
            $hours[(int) substr($entry, 11, 2)]++;
        }

        $answered = $agent !== null && $answeredAt !== null && $status !== 'abandonada';
        if (!$answered) {
            continue;
        }

        if ($inRange) {
            $managed++;
            if ($wait !== null && $wait >= 0) {
                $waitTotal += $wait;
                $waitCount++;
                $longestWait = max($longestWait ?? 0, $wait);
            }
            if ($status === 'terminada' && $duration !== null) {
                $durationTotal += $duration;
                $durationCount++;
            }
        }

        $number = preg_replace('/\D/', '', (string) $caller);
        if (strlen($number) < 7 || $reason === null) {
            continue;
        }
        $key = $number . '|' . $reason;
        $timestamp = (new DateTimeImmutable($entry, $zone))->getTimestamp();
        if ($inRange) {
            $repeatEligible++;
            if (isset($lastContact[$key]) && $timestamp - $lastContact[$key] <= 7 * 86400) {
                $repeated++;
            }
        }
        $lastContact[$key] = $timestamp;
    }
    $query->close();

    return [
        'entrantes' => $total,
        'gestionadas' => $managed,
        'horas' => $hours,
        'esperaMaxima' => $longestWait,
        'duracionMedia' => $durationCount > 0 ? $durationTotal / $durationCount : null,
        'duracionMuestra' => $durationCount,
        'asa' => $waitCount > 0 ? $waitTotal / $waitCount : null,
        'asaMuestra' => $waitCount,
        'repetidas' => $repeated,
        'repetidasElegibles' => $repeatEligible,
    ];
}

