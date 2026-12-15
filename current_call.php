<?php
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
        if ($result_agentes->num_rows > 0) {

            echo "<table class='table-call_agent'><thead>
                        <tr>
                            <th>Ext</th>
                            <th>Agente</th>
                            <th>Exitosas</th>
                            <th>No Marcó Motivo</th>
                            <th>Estado</th>
                        </tr></thead><tbody>";

            while ($row = $result_agentes->fetch_assoc()) {
                // Obtener el estado actual
                $estado_actual = $row['ESTADO'];

                // Procesar el estado según su prefijo
                if (strpos($estado_actual, 'ACTIVO') === 0) {
                    // Extraer el tiempo sin el prefijo "ACTIVO"
                    $tiempo_str = trim(str_replace("ACTIVO", "", $estado_actual));
                    
                    // Convertir el tiempo (formato HH:MM:SS) a segundos
                    list($horas, $minutos, $segundos) = explode(":", $tiempo_str);
                    $total_segundos = ($horas * 3600) + ($minutos * 60) + $segundos;
                    
                    // Definir el ícono base para el estado activo
                    $icono = $tiempo_str . ' <i class="fas fa-phone" style="color: #00b300;"></i>';
                    
                    // Si el tiempo supera 5 minutos (300 segundos), se resalta y se muestra la alerta
                    if ($total_segundos > 300) {
                        $icono = '<span class="alertaSound" style="background-color: rgb(236, 22, 14); border: 2px solid #8B4513; padding: 2px; color: rgb(212, 212, 212);">'
                               . $tiempo_str 
                               . ' <i class="fas fa-phone" style="color: #00b300;"></i> '
                               . '<span style="color: #000000; font-weight:bold;">¡Alerta: Más de 5 min!</span>'
                               . '</span>';
                    }
                } else if (strpos($estado_actual, '     ') === 0) {
                    // Estado de deslogueado (5 espacios al inicio)
                    $tiempo = trim($estado_actual);
                    $icono = $tiempo . ' <i class="fas fa-user-slash" style="color: red;"></i>';
                } else if (strpos($estado_actual, '   ') === 0) {
                    // Estado en espera (3 espacios al inicio)
                    $tiempo = trim($estado_actual);
                    $icono = $tiempo . ' <i class="fas fa-user" style="color: aqua;"></i>';
                } else if (strpos($estado_actual, '       ') === 0) {
                    // Estado en espera (7 espacios al inicio)
                    $tiempo = trim($estado_actual);
                    $icono = $tiempo . ' <i class="fas fa-user" style="color: orange;"></i>';
                } else {
                    // Otros estados (por ejemplo, break u otro)
                    $tiempo = trim($estado_actual);
                    $icono = $tiempo . ' <i class="fa-solid fa-business-time" style="color: DarkOrange;"></i>';
                }

                echo "<tr>
                            <td>" . $row['EXT'] . "</td>
                            <td>" . $row['AGENTE'] . "</td>
                            <td>" . $row['EXITOSAS'] . "</td>
                            <td>" . $row['NO_MARCO_MOTIVO'] . "</td>
                            <td>" . $icono . "</td>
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
