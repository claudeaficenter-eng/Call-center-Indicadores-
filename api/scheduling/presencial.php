<?php
// Resumen de atención presencial para el tablero: pacientes sin atender por piso y
// qué gestores del call center están atendiendo en este momento. Lee la vista pública de turnos de GCI.
header('Content-Type: application/json; charset=utf-8');
require_once __DIR__ . '/../../src/Config/database.php';   // zona horaria
require __DIR__ . '/../../src/Modules/Scheduling/config.php';

$hoy = date('Y-m-d');
$url = $TURNOS_URL . '?' . http_build_query(['mode' => 'json', 'desde' => $hoy, 'hasta' => $hoy, 'skip_primera' => 1])
     . '&estados%5B%5D=no%20atendido&estados%5B%5D=en%20atencion';
$json = @file_get_contents($url, false, stream_context_create(['http' => ['timeout' => 5]]));
$filas = $json === false ? null : json_decode($json, true);
if (!is_array($filas) || isset($filas['error'])) {
    http_response_code(502);
    echo json_encode(['error' => 'No se pudo leer la atención presencial']);
    error_log('presencial.php: ' . ($json === false ? 'sin respuesta de ' . $TURNOS_URL : substr($json, 0, 200)));
    exit;
}

$pisos = [];
foreach (['Primer Piso', 'Segundo Piso', 'Tercer Piso'] as $p) $pisos[$p] = ['piso' => $p, 'pendientes' => 0, 'max_min' => 0];
$gestores = [];
foreach ($filas as $f) {
    $u = strtoupper((string)($f['piso'] ?? ''));
    $piso = str_contains($u, 'PRIMER') ? 'Primer Piso' : (str_contains($u, 'SEGUNDO') ? 'Segundo Piso' : (str_contains($u, 'TERCER') ? 'Tercer Piso' : 'Sin piso'));
    if (($f['estado'] ?? '') === 'no atendido') {
        $pisos[$piso] ??= ['piso' => $piso, 'pendientes' => 0, 'max_min' => 0];
        $pisos[$piso]['pendientes']++;
        $min = intdiv(max(0, time() - (strtotime((string)$f['fecha_registro']) ?: time())), 60);
        $pisos[$piso]['max_min'] = max($pisos[$piso]['max_min'], $min);
    } elseif (isset($GESTORES_GCI[strtolower((string)($f['admisiona'] ?? ''))])) {
        $gestores[] = ['nombre' => $GESTORES_GCI[strtolower($f['admisiona'])], 'piso' => $piso];
    }
}
foreach ($pisos as &$p) $p['apoyo'] = $p['pendientes'] >= $PRESENCIAL_APOYO_PENDIENTES || ($p['pendientes'] && $p['max_min'] >= $PRESENCIAL_APOYO_MIN);
unset($p);
if (empty($pisos['Sin piso']['pendientes'])) unset($pisos['Sin piso']);

echo json_encode([
    'pisos' => array_values($pisos),
    'total' => array_sum(array_column($pisos, 'pendientes')),
    'gestores' => $gestores,
    'pagina' => $TURNOS_PAGINA,
], JSON_UNESCAPED_UNICODE);
