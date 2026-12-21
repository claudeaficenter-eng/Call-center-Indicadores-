<?php
// Resumen de llamadas por cola, como gráfico de barras apiladas (mismo estilo que "Llamadas por hora"):
// terminadas abajo, en curso / espera en medio, abandonadas arriba; el número es el total del día.
// Se carga dentro de dashboard_data.php: todo va en una función para no pisar sus variables.
(function () {
$servername = "192.168.1.150";
$username = "Aficenter";
$password = "aficenter2341";
$dbname = "call_center";

try {
    $conn = new mysqli($servername, $username, $password, $dbname);
    if ($conn->connect_error) {
        throw new Exception("Error al conectar con la base de datos: " . $conn->connect_error);
    }
    $conn->set_charset("utf8");

    $sql_cola = "SELECT
                    CASE
                        WHEN c.name = 'BD_EXAMENES' THEN 'Exámenes'
                        WHEN c.name = 'BD_CONSULTA_TERAPIAS' THEN 'Terapias'
                        WHEN c.name = 'BD_CITAS_MEDICAS' THEN 'Citas médicas'
                        WHEN c.name = 'BD_ARL' THEN 'ARL'
                        WHEN c.name = 'BD_ARL2' THEN 'ARL Bolívar'
                        WHEN c.name = 'BD_CISEMCALI' THEN 'Emcali'
                        ELSE 'Otra cola'
                    END AS Cola,
                    COUNT(CASE WHEN a.status = 'en-cola' THEN 1 END) AS Espera,
                    COUNT(CASE WHEN a.status = 'terminada' THEN 1 END) AS Terminadas,
                    COUNT(CASE WHEN a.status = 'abandonada' THEN 1 END) AS Abandonadas,
                    COUNT(CASE WHEN a.status = 'activa' THEN 1 END) AS EnCurso,
                    COUNT(a.id) AS Total
                FROM call_entry a
                LEFT JOIN campaign_entry c ON c.id = a.id_campaign
                WHERE a.datetime_entry_queue >= CURDATE()
                GROUP BY Cola
                ORDER BY Total DESC";
    $colas = $conn->query($sql_cola)->fetch_all(MYSQLI_ASSOC);
    $conn->close();

    if (!$colas) {
        echo "<div class='no-results'>Todavía no hay llamadas hoy.</div>";
        return;
    }
    $max = max(array_column($colas, 'Total')) ?: 1;
    $h = fn($v) => htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8');
    ?>
    <div class="resumen">
        <div class="kpi-leyenda horas-leyenda resumen-leyenda">
            <span><i class="punto tono-success"></i>Terminadas</span>
            <span><i class="punto tono-info"></i>En curso / espera</span>
            <span><i class="punto tono-error"></i>Abandonadas</span>
        </div>
        <div class="horas-graf resumen-graf">
            <?php foreach ($colas as $c):
                $vivas = (int)$c['EnCurso'] + (int)$c['Espera']; ?>
                <div class="hora" title="<?= $h("{$c['Cola']}: {$c['Terminadas']} terminadas, {$c['EnCurso']} en curso, {$c['Espera']} en espera, {$c['Abandonadas']} abandonadas") ?>">
                    <div class="hora-area">
                        <span class="hora-barra" style="height:<?= round($c['Total'] * 100 / $max) ?>%">
                            <b><?= (int)$c['Total'] ?></b>
                            <i class="tono-success" style="flex-grow:<?= (int)$c['Terminadas'] ?>"></i>
                            <i class="tono-info" style="flex-grow:<?= $vivas ?>"></i>
                            <i class="tono-error" style="flex-grow:<?= (int)$c['Abandonadas'] ?>"></i>
                        </span>
                    </div>
                    <span class="hora-h"><?= $h($c['Cola']) ?></span>
                    <span class="resumen-extra">
                        <?php if ($c['Espera'] > 0): ?><span class="tono-txt-info"><?= (int)$c['Espera'] ?> esp.</span><?php endif; ?>
                        <?php if ($c['Abandonadas'] > 0): ?><span class="tono-txt-error"><?= (int)$c['Abandonadas'] ?> aband.</span><?php endif; ?>
                    </span>
                </div>
            <?php endforeach; ?>
        </div>
    </div>
    <?php
} catch (Throwable $e) {
    echo "<div class='no-results'>Ha ocurrido un problema al conectarse a la base de datos. Por favor, intente nuevamente más tarde.</div>";
    error_log($e->getMessage());
}
})();
