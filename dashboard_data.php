<?php
$servername = "192.168.1.150";
$username = "Aficenter";
$password = "aficenter2341";
$dbname = "call_center";

const OBJETIVO = 90;      // % de llamadas atendidas que se busca en el día
const ALERTA_ESPERA = 5;  // a partir de aquí la tarjeta En espera se pone en rojo

function mmss($seg) {
    $seg = (int)$seg;
    return sprintf('%02d:%02d', intdiv($seg, 60), $seg % 60);
}

$vistaIndicadores = ($_GET["vista"] ?? "") === "indicadores";

try {
    $conn = new mysqli($servername, $username, $password, $dbname);
    if ($conn->connect_error) {
        throw new Exception("DB Connection Error: " . $conn->connect_error);
    }
    $conn->set_charset("utf8");

    if ($vistaIndicadores) {
        header('Content-Type: application/json; charset=utf-8');
        header('Cache-Control: no-store');
        require __DIR__ . '/kpi-data.php';
        echo json_encode(historicalKpis($conn, $_GET), JSON_THROW_ON_ERROR);
        $conn->close();
        return;
    }

    $uno = fn($sql) => ($r = $conn->query($sql)) ? $r->fetch_assoc() : [];

    // En curso
    $en_curso = (int)($uno("SELECT COUNT(*) AS t FROM current_call_entry WHERE datetime_init >= CURDATE()")['t'] ?? 0);

    // En espera, por entidad, y cuánto lleva la más antigua
    $w = $uno("SELECT
            SUM(CASE WHEN ce.id_campaign IN (6,7) THEN 1 ELSE 0 END) AS arl,
            SUM(CASE WHEN ce.id_campaign NOT IN (6,7,8) THEN 1 ELSE 0 END) AS comfenalco,
            SUM(CASE WHEN ce.id_campaign = 8 THEN 1 ELSE 0 END) AS emcali,
            COUNT(*) AS total,
            COALESCE(MAX(TIMESTAMPDIFF(SECOND, ce.datetime_entry_queue, NOW())), 0) AS max_seg
        FROM call_entry ce
        INNER JOIN campaign_entry ca ON ce.id_campaign = ca.id
        WHERE ce.status = 'en-cola' AND ce.datetime_entry_queue >= CURDATE()");
    $espera = (int)($w['total'] ?? 0);
    $arl = (int)($w['arl'] ?? 0);
    $comfenalco = (int)($w['comfenalco'] ?? 0);
    $emcali = (int)($w['emcali'] ?? 0);
    $max_seg = (int)($w['max_seg'] ?? 0);

    // Totales del día
    $abandonadas = (int)($uno("SELECT COUNT(*) AS t FROM call_entry WHERE status = 'abandonada' AND datetime_entry_queue >= CURDATE()")['t'] ?? 0);
    $exitosas = (int)($uno("SELECT COUNT(*) AS t FROM call_entry WHERE status = 'terminada' AND datetime_init >= CURDATE()")['t'] ?? 0);
    $entrantes = (int)($uno("SELECT COUNT(*) AS t FROM call_entry WHERE datetime_entry_queue >= CURDATE()")['t'] ?? 0);

    // Agentes: sesión abierta hoy en la consola de Issabel, y cuántos de ellos en pausa
    $ag = $uno("SELECT
            (SELECT COUNT(DISTINCT id_agent) FROM audit
              WHERE id_break IS NULL AND datetime_end IS NULL AND datetime_init >= CURDATE()) AS conectados,
            (SELECT COUNT(DISTINCT id_agent) FROM audit
              WHERE id_break IS NOT NULL AND datetime_end IS NULL AND datetime_init >= CURDATE()) AS en_pausa");
    $conectados = (int)($ag['conectados'] ?? 0);
    $en_pausa = (int)($ag['en_pausa'] ?? 0);
    $disponibles = max(0, $conectados - $en_pausa - $en_curso);
    $ocupacion = $conectados ? min(100, round($en_curso * 100 / $conectados)) : 0;
    $total_ag = max(1, $en_curso + $disponibles + $en_pausa);

    // Semáforo de la espera
    if ($espera > ALERTA_ESPERA)  { $sem = 'error';   $sem_txt = 'Crítico'; }
    elseif ($espera >= 3)         { $sem = 'warning'; $sem_txt = 'Atención'; }
    else                          { $sem = 'success'; $sem_txt = 'Normal'; }
    $sem_pct = min(100, round($espera * 100 / (ALERTA_ESPERA + 1)));

    // Objetivo: atendidas sobre las ya finalizadas (las que siguen en cola o en curso no cuentan aún)
    $finalizadas = $exitosas + $abandonadas;
    $nivel = $finalizadas ? round($exitosas * 100 / $finalizadas, 1) : 100;
    $obj = OBJETIVO / 100;
    if ($nivel >= OBJETIVO) {
        $tono_obj = 'success';
        // round(…, 6) evita que 0.9 * 280 = 252.0000000003 sume o reste uno de más
        $margen = (int)floor(round($exitosas / $obj - $finalizadas, 6));   // abandonos que aguanta sin bajar del objetivo
        $obj_txt = "Cumpliendo · margen de <strong>$margen</strong> abandono" . ($margen === 1 ? '' : 's');
    } else {
        $tono_obj = $nivel >= OBJETIVO - 10 ? 'warning' : 'error';
        $faltan = (int)ceil(round(($obj * $finalizadas - $exitosas) / (1 - $obj), 6)); // exitosas seguidas para llegar
        $obj_txt = "Faltan <strong>$faltan</strong> exitosas seguidas para llegar";
    }
    $dif = round($nivel - OBJETIVO, 1);

    // Medidor de media luna: arco de 0 a 100 (pathLength) y marca del objetivo
    $ang = M_PI * (1 - $obj);
    $mx1 = round(60 + 41 * cos($ang), 1); $my1 = round(60 - 41 * sin($ang), 1);
    $mx2 = round(60 + 59 * cos($ang), 1); $my2 = round(60 - 59 * sin($ang), 1);

    $pct_arl = $espera ? round($arl * 100 / $espera) : 0;
    $pct_comf = $espera ? round($comfenalco * 100 / $espera) : 0;
    $pct_emcali = $espera ? 100 - $pct_arl - $pct_comf : 0;
    $pct_abandono = $entrantes ? round($abandonadas * 100 / $entrantes, 1) : 0;
    ?>
    <div class="kpi-layout">
        <div class="kpi-grid">

            <!-- En espera: semáforo -->
            <div class="kpi-card <?= $espera > ALERTA_ESPERA ? 'kpi-alerta' : '' ?>">
                <div class="kpi-head">
                    <span class="kpi-label">En espera</span>
                    <span class="kpi-pill pill-<?= $sem ?>"><?= $sem_txt ?></span>
                </div>
                <span class="kpi-valor"><?= $espera ?></span>
                <div class="kpi-meter"><span class="tono-<?= $sem ?>" style="width:<?= $sem_pct ?>%"></span></div>
                <div class="kpi-foot">
                    <i class="fas fa-clock"></i> Más antigua:
                    <strong class="<?= $max_seg >= 300 ? 'txt-error' : '' ?>"><?= mmss($max_seg) ?></strong>
                </div>
            </div>

            <!-- Por entidad -->
            <div class="kpi-card <?= $arl > 2 ? 'kpi-alerta alerta-arl' : '' ?>" data-alerta-arl="<?= $arl ?>">
                <div class="kpi-head">
                    <span class="kpi-label">Espera por entidad</span>
                    <span class="kpi-icon tono-brand"><i class="fas fa-layer-group"></i></span>
                </div>
                <div class="kpi-split">
                    <div><span class="kpi-mini-label"><i class="punto tono-error"></i>ARL</span><span class="kpi-valor-md"><?= $arl ?></span></div>
                    <div><span class="kpi-mini-label"><i class="punto tono-brand"></i>Comfenalco</span><span class="kpi-valor-md"><?= $comfenalco ?></span></div>
                    <div><span class="kpi-mini-label"><i class="punto tono-info"></i>Emcali</span><span class="kpi-valor-md"><?= $emcali ?></span></div>
                </div>
                <div class="kpi-meter">
                    <span class="tono-error" style="width:<?= $pct_arl ?>%"></span>
                    <span class="tono-brand" style="width:<?= $pct_comf ?>%"></span>
                    <span class="tono-info" style="width:<?= $pct_emcali ?>%"></span>
                </div>
            </div>

            <!-- En curso: ocupación del equipo -->
            <div class="kpi-card">
                <div class="kpi-head">
                    <span class="kpi-label">En curso</span>
                    <span class="kpi-pill pill-info"><?= $ocupacion ?>% ocup.</span>
                </div>
                <span class="kpi-valor"><?= $en_curso ?></span>
                <div class="kpi-meter">
                    <span class="tono-info" style="width:<?= round($en_curso * 100 / $total_ag) ?>%"></span>
                    <span class="tono-success" style="width:<?= round($disponibles * 100 / $total_ag) ?>%"></span>
                    <span class="tono-warning" style="width:<?= round($en_pausa * 100 / $total_ag) ?>%"></span>
                </div>
                <div class="kpi-foot kpi-leyenda">
                    <span><i class="punto tono-success"></i><?= $disponibles ?> libres</span>
                    <span><i class="punto tono-warning"></i><?= $en_pausa ?> pausa</span>
                </div>
            </div>

            <!-- Abandonadas -->
            <div class="kpi-card">
                <div class="kpi-head">
                    <span class="kpi-label">Abandonadas</span>
                    <span class="kpi-icon tono-error"><i class="fas fa-phone-slash"></i></span>
                </div>
                <span class="kpi-valor"><?= $abandonadas ?></span>
                <div class="kpi-foot">
                    <span class="kpi-pill <?= $pct_abandono >= 10 ? 'pill-error' : 'pill-success' ?>"><?= $pct_abandono ?>%</span>
                    de las entrantes
                </div>
            </div>
        </div>

        <!-- Objetivo del día -->
        <div class="kpi-card kpi-objetivo">
            <div class="kpi-head">
                <span class="kpi-label">Objetivo de atención</span>
                <span class="kpi-pill pill-brand">Meta +<?= OBJETIVO ?>%</span>
            </div>
            <svg class="kpi-gauge" viewBox="0 0 120 70">
                <path d="M10,60 A50,50 0 0 1 110,60" class="gauge-fondo" pathLength="100"/>
                <path d="M10,60 A50,50 0 0 1 110,60" class="gauge-valor tono-<?= $tono_obj ?>" pathLength="100"
                      stroke-dasharray="<?= min(100, $nivel) ?> 100"/>
                <line x1="<?= $mx1 ?>" y1="<?= $my1 ?>" x2="<?= $mx2 ?>" y2="<?= $my2 ?>" class="gauge-meta"/>
                <text x="60" y="54" text-anchor="middle" class="gauge-num"><?= $nivel ?>%</text>
                <text x="60" y="67" text-anchor="middle" class="gauge-sub">atendidas hoy</text>
            </svg>
            <div class="kpi-obj-estado txt-<?= $tono_obj ?>">
                <i class="fas fa-<?= $dif >= 0 ? 'arrow-up' : 'arrow-down' ?>"></i>
                <?= $dif >= 0 ? '+' : '' ?><?= $dif ?> pts vs meta
            </div>
            <p class="kpi-obj-txt"><?= $obj_txt ?></p>
            <div class="kpi-obj-filas">
                <div><span><i class="punto tono-success"></i>Exitosas</span><strong><?= $exitosas ?></strong></div>
                <div><span><i class="punto tono-error"></i>Abandonadas</span><strong><?= $abandonadas ?></strong></div>
                <div><span><i class="punto tono-brand"></i>Entrantes hoy</span><strong><?= $entrantes ?></strong></div>
            </div>
        </div>
    </div>
    <?php
    $conn->close();
} catch (Throwable $e) {
    if ($vistaIndicadores) {
        header('Content-Type: application/json; charset=utf-8');
        header('Cache-Control: no-store');
        $invalid = $e instanceof InvalidArgumentException;
        http_response_code($invalid ? 400 : 500);
        if (!$invalid) {
            error_log($e->getMessage());
        }
        echo json_encode(['error' => $invalid ? $e->getMessage() : 'No fue posible consultar los indicadores.']);
        return;
    }
    echo "<div class='no-results'>Error loading dashboard data.</div>";
}
?>
