<?php
require_once __DIR__ . '/avatares.php';

// Configuración de la base de datos
$servername = "192.168.1.150";
$username = "Aficenter";
$password = "aficenter2341";
$dbname = "call_center";

try {
    // Crear la conexión
    $conn = new mysqli($servername, $username, $password, $dbname);

    // Verificar la conexión
    if ($conn->connect_error) {
        throw new Exception("Error al conectar con la base de datos: " . $conn->connect_error);
    }
    $conn->set_charset("utf8");

    // Consulta para agentes (incluye la parte de llamada activa con tiempo)
    $sql_agentes = "SELECT
        c.number AS EXT,
        c.NAME AS AGENTE,
        (
            SELECT COUNT(*)
            FROM call_entry e
            WHERE e.id_agent = c.id
              AND e.STATUS = 'terminada'
              AND e.DATETIME_INIT BETWEEN CONCAT(CURDATE(), ' 00:00:00') 
              AND CONCAT(CURDATE(), ' 23:59:59')
        ) AS EXITOSAS,
        (
            SELECT COUNT(*)
            FROM call_entry A
            LEFT JOIN form_data_recolected_entry ML 
              ON A.ID = ML.ID_CALL_ENTRY AND ML.ID_FORM_FIELD = 1
            WHERE A.ID_AGENT = c.id
              AND A.DATETIME_INIT BETWEEN CONCAT(CURDATE(), ' 00:00:00') 
              AND CONCAT(CURDATE(), ' 23:59:59')
              AND A.STATUS <> 'activa'
              AND (ML.VALUE IS NULL OR ML.VALUE = '')
        ) AS NO_MARCO_MOTIVO,
        COALESCE(
            CASE 
                WHEN EXISTS (
                    SELECT 1 
                    FROM current_call_entry 
                    WHERE ID_AGENT = c.ID 
                      AND DATETIME_INIT BETWEEN CONCAT(CURDATE(), ' 00:00:00') 
                      AND CONCAT(CURDATE(), ' 23:59:59')
                ) THEN CONCAT('ACTIVO ', SEC_TO_TIME(
                        TIMESTAMPDIFF(SECOND, (
                            SELECT MIN(DATETIME_INIT) 
                            FROM current_call_entry 
                            WHERE ID_AGENT = c.ID 
                              AND DATETIME_INIT BETWEEN CONCAT(CURDATE(), ' 00:00:00') 
                              AND CONCAT(CURDATE(), ' 23:59:59')
                        ), NOW())
                    ))
                WHEN EXISTS (
                    SELECT 1 
                    FROM audit a2
                    WHERE a2.ID_AGENT = a.ID_AGENT
                      AND a2.DATETIME_INIT BETWEEN CONCAT(CURDATE(), ' 00:00:00') 
                      AND CONCAT(CURDATE(), ' 23:59:59')
                      AND a2.DATETIME_END IS NOT NULL
                      AND a2.DATETIME_INIT = (
                          SELECT MAX(DATETIME_INIT)
                          FROM audit
                          WHERE ID_AGENT = a.ID_AGENT AND id_break IS NULL
                      )
                ) THEN CONCAT('       ', SEC_TO_TIME(
                        TIMESTAMPDIFF(SECOND, (
                            SELECT MAX(a3.DATETIME_END)
                            FROM audit a3
                            WHERE a3.ID_AGENT = c.ID AND a3.DATETIME_END IS NOT NULL
                        ), NOW())
                    ))
                ELSE (
                    SELECT 
                        CASE 
                            WHEN a3.id_break IS NOT NULL THEN
                                CONCAT(
                                    CASE 
                                        WHEN a3.id_break = '1' THEN 'HOL'
                                        WHEN a3.id_break = '2' THEN 'BAÑ'
                                        WHEN a3.id_break = '3' THEN 'CAL'
                                        WHEN a3.id_break = '4' THEN 'BDM'
                                        WHEN a3.id_break = '5' THEN 'PIS2'
                                        WHEN a3.id_break = '6' THEN 'PIS3'
                                        WHEN a3.id_break = '7' THEN 'ADM'
                                        WHEN a3.id_break = '8' THEN 'RHI'
                                        WHEN a3.id_break = '9' THEN 'AXA'
                                        WHEN a3.id_break = '10' THEN 'DRY'
                                        WHEN a3.id_break = '11' THEN 'DOL'
                                        WHEN a3.id_break = '12' THEN 'BOL'
                                        WHEN a3.id_break = '13' THEN 'COL'
                                        WHEN a3.id_break = '14' THEN 'FAC'
                                        WHEN a3.id_break = '15' THEN 'COD'
                                        WHEN a3.id_break = '16' THEN 'ADO'
                                        WHEN a3.id_break = '17' THEN 'INA'
                                        WHEN a3.id_break = '18' THEN 'PQR'
                                        WHEN a3.id_break = '19' THEN 'NEU'
                                        WHEN a3.id_break = '20' THEN 'ALM'
                                        WHEN a3.id_break = '21' THEN 'INA'
                                        WHEN a3.id_break = '22' THEN 'PAC'
                                        WHEN a3.id_break = '23' THEN 'HCL'
                                        WHEN a3.id_break = '24' THEN 'COP'
                                        WHEN a3.id_break = '25' THEN 'RAD' 
                                        WHEN a3.id_break = '26' THEN 'EQU'
                                        WHEN a3.id_break = '27' THEN 'PRO' 
                                        WHEN a3.id_break = '28' THEN 'RVE'
                                        ELSE 'LOGUEO'
                                    END, 
                                    ' ',
                                    SEC_TO_TIME(TIMESTAMPDIFF(SECOND, a3.DATETIME_INIT, NOW()))
                                )
                        END
                    FROM audit a3
                    WHERE a3.ID_AGENT = c.ID
                      AND a3.DATETIME_INIT = (
                          SELECT MAX(DATETIME_INIT)
                          FROM audit
                          WHERE ID_AGENT = c.ID AND DATETIME_END IS NULL AND id_break IS NOT NULL
                      )
                      AND a3.DATETIME_END IS NULL
                    LIMIT 1
                )
            END,
            CONCAT('   ', SEC_TO_TIME(
                TIMESTAMPDIFF(SECOND, (
                    SELECT MAX(d.datetime_end)
                    FROM call_entry d
                    WHERE d.id_agent = c.ID AND d.status = 'terminada'
                      AND d.datetime_end BETWEEN CONCAT(CURDATE(), ' 00:00:00') 
                      AND CONCAT(CURDATE(), ' 23:59:59')
                ), NOW())
            ))
        ,CONCAT('      ', SEC_TO_TIME(
                TIMESTAMPDIFF(SECOND, a.DATETIME_INIT, NOW())
            ))
        ) AS ESTADO
    FROM audit a
    LEFT JOIN current_call_entry b ON a.id_agent = b.id_agent
    LEFT JOIN agent c ON a.id_agent = c.id
    LEFT JOIN break d ON a.id_break = d.id
    WHERE a.DATETIME_INIT BETWEEN CONCAT(CURDATE(), ' 00:00:00') 
      AND CONCAT(CURDATE(), ' 23:59:59')
      AND a.DATETIME_INIT = (
          SELECT MAX(a2.DATETIME_INIT)
          FROM audit a2
          WHERE a2.id_agent = a.id_agent
            AND a2.DATETIME_INIT BETWEEN CONCAT(CURDATE(), ' 00:00:00') 
            AND CONCAT(CURDATE(), ' 23:59:59')
      )
    GROUP BY c.number, c.NAME, a.ID_BREAK, d.name, a.DATETIME_INIT, a.DATETIME_END
    ORDER BY EXT DESC;";

    $result_agentes = $conn->query($sql_agentes);

    // Consulta para Resumen de llamadas por Cola
    $sql_cola = "SELECT 
                    CASE 
                        WHEN c.name = 'BD_EXAMENES' THEN 'Examenes'
                        WHEN c.name = 'BD_CONSULTA_TERAPIAS' THEN 'Terapias'
                        WHEN c.name = 'BD_CITAS_MEDICAS' THEN 'Citas Medicas'
                        WHEN c.name = 'BD_ARL' THEN 'Arl'
                        WHEN c.name = 'BD_ARL2' THEN 'Arl Bolivar'
                        WHEN c.name = 'BD_CISEMCALI' THEN 'Emcali'
                        ELSE 'Otra Cola'
                    END AS Cola,
                    COUNT(CASE WHEN a.status = 'en-cola' THEN 1 END) AS 'Espera',
                    COUNT(CASE WHEN a.status = 'terminada' THEN 1 END) AS 'Terminadas',
                    COUNT(CASE WHEN a.status = 'abandonada' THEN 1 END) AS 'Abandonadas',
                    COUNT(CASE WHEN a.status = 'activa' THEN 1 END) AS 'En Curso',
                    COUNT(a.id) AS 'Total'
                FROM call_entry a
                LEFT JOIN agent b ON b.id = a.id_agent
                LEFT JOIN campaign_entry c ON c.id = a.id_campaign
                WHERE a.datetime_entry_queue BETWEEN CONCAT(CURDATE(), ' 00:00:00') 
                  AND CONCAT(CURDATE(), ' 23:59:59')
                GROUP BY Cola
                ORDER BY Cola";
    $result_cola = $conn->query($sql_cola);
    ?>
    <!-- HTML para mostrar resultados -->
    <div class="table-container_1 left">
        <?php
        // Mostrar resultados de la consulta: Llamadas por Agente
        // Estado de cada agente a partir del texto ESTADO de la consulta:
        //   'ACTIVO hh:mm:ss' en llamada | 7 espacios: desconectado (desde que salió)
        //   3 o 6 espacios: disponible (desde la última llamada o desde que entró) | 'COD hh:mm:ss': en pausa
        $PAUSAS = [
            'HOL' => 'Hold', 'BAÑ' => 'Baño', 'CAL' => 'Call', 'BDM' => 'Almuerzo', 'PIS2' => 'Piso 2',
            'PIS3' => 'Piso 3', 'ADM' => 'Admisión', 'RHI' => 'Positiva RHI', 'AXA' => 'AXA',
            'DRY' => 'Dra. Yamileth', 'DOL' => 'Dolor', 'BOL' => 'Bolívar', 'COL' => 'Colmena',
            'FAC' => 'Facturación', 'COD' => 'Códigos', 'ADO' => 'A. doble', 'INA' => 'Inasistencia',
            'PQR' => 'PQR', 'NEU' => 'Neuro', 'ALM' => 'Almuerzo', 'PAC' => 'Pausa activa',
            'HCL' => 'Historia clínica', 'COP' => 'Copago', 'RAD' => 'Radicación', 'EQU' => 'Equidad',
            'PRO' => 'Procedimiento', 'RVE' => 'Ruta de verificación', 'LOGUEO' => 'Logueo',
        ];
        $corto = fn($t) => preg_replace('/^00:/', '', trim($t));   // 00:02:36 -> 02:36

        $agentes = [];
        while ($row = $result_agentes->fetch_assoc()) {
            $e = (string)$row['ESTADO'];
            $esp = strspn($e, ' ');
            $largo = false;
            if (strpos($e, 'ACTIVO') === 0) {
                $tiempo = trim(substr($e, 6));
                [$h, $m, $sg] = array_map('intval', explode(':', $tiempo) + [0, 0, 0]);
                $largo = $h * 3600 + $m * 60 + $sg > 300;
                $tipo = 'llamada'; $etiqueta = $largo ? 'En llamada +5 min' : 'En llamada'; $ico = 'fa-phone';
            } elseif ($esp >= 7) {
                $tiempo = $e; $tipo = 'desconectado'; $etiqueta = 'Desconectado'; $ico = 'fa-user-slash';
            } elseif ($esp > 0) {
                $tiempo = $e; $tipo = 'disponible'; $etiqueta = 'Disponible'; $ico = 'fa-user-check';
            } else {
                [$cod, $tiempo] = array_pad(explode(' ', trim($e), 2), 2, '');
                $tipo = 'pausa'; $etiqueta = 'Pausa · ' . ($PAUSAS[$cod] ?? $cod); $ico = 'fa-mug-hot';
            }
            $nombre = mb_convert_case(preg_replace('/\s+/', ' ', trim((string)$row['AGENTE'])), MB_CASE_TITLE, 'UTF-8');
            $agentes[] = $row + compact('tipo', 'etiqueta', 'ico', 'largo', 'nombre') + ['tiempo' => $corto($tiempo)];
        }

        // Primero los logueados (en llamada, disponibles o en pausa); dentro de cada grupo, los de más llamadas.
        usort($agentes, fn($x, $y) =>
            [($x['tipo'] === 'desconectado'), -(int)$x['EXITOSAS'], $x['nombre']]
            <=> [($y['tipo'] === 'desconectado'), -(int)$y['EXITOSAS'], $y['nombre']]);

        if ($agentes) {
            echo "<table class='table-call_agent'><thead>
                        <tr>
                            <th>Ext</th>
                            <th>Agente</th>
                            <th>Exitosas</th>
                            <th>Sin motivo</th>
                            <th>Estado</th>
                        </tr></thead><tbody>";

            foreach ($agentes as $a) {
                $h = fn($v) => htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8');
                $sinMotivo = (int)$a['NO_MARCO_MOTIVO'];
                echo "<tr class='fila-{$a['tipo']}'>
                            <td>{$h($a['EXT'])}</td>
                            <td><span class='agente'>" . avatar_img($a['EXT']) . "<span>{$h($a['nombre'])}</span></span></td>
                            <td>{$h($a['EXITOSAS'])}</td>
                            <td" . ($sinMotivo > 0 ? " class='sin-motivo'" : '') . ">{$sinMotivo}</td>
                            <td><span class='estado estado-{$a['tipo']}" . ($a['largo'] ? ' estado-largo' : '') . "'>"
                              . "<i class='fas {$a['ico']}'></i><b>{$h($a['etiqueta'])}</b><span class='estado-t'>{$h($a['tiempo'])}</span></span></td>
                        </tr>";
            }
            echo "</tbody></table>";
        } else {
            echo "<div class='no-results'>No se encontraron resultados de agentes para el día de hoy.</div>";
        }
        ?>
    </div>

    <!-- Elemento de audio usando una URL pública -->
    <audio id="alertSound" src="https://www.soundjay.com/button/beep-07.mp3" preload="auto"></audio>

    <!-- Incluye FontAwesome para los íconos -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.15.3/css/all.min.css">
    
    <!-- Script para reproducir el sonido si existe alguna alerta -->
    <script>
    document.addEventListener("DOMContentLoaded", function() {
        // Si existe algún elemento con la clase alertaSound, reproducir el audio
        if (document.querySelector('.alertaSound')) {
            var audio = document.getElementById("alertSound");
            audio.play().catch(function(error) {
                console.log("Error al reproducir el sonido: ", error);
            });
        }
    });
    </script>
    
    <!-- JavaScript para actualizar datos automáticamente -->
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    
    <?php
} catch (Exception $e) {
    echo "<div class='no-results'>Ha ocurrido un problema al conectarse a la base de datos. Por favor, intente nuevamente más tarde.</div>";
    error_log($e->getMessage());
}
?>
