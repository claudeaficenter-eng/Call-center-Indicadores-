<?php 
// Configuración de la base de datos
$servername = "192.168.0.15";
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

    // Primera consulta: Llamadas por agente y si es igual a 1 - colocar Ícono de teléfono en verde
    $sql_agentes = "SELECT 
        A.NUMBER,
        A.NAME,
        COUNT(CASE WHEN B.STATUS = 'terminada' THEN 1 END) AS LLAMADAS_EXITOSAS,
        COUNT((SELECT VALUE FROM form_data_recolected_entry ML WHERE B.ID = ML.ID_CALL_ENTRY AND ML.ID_FORM_FIELD = 1)) AS TOTAL_MOTIVOS_LLAMADA,
        COUNT(CASE WHEN (SELECT VALUE FROM form_data_recolected_entry ML WHERE B.ID = ML.ID_CALL_ENTRY AND ML.ID_FORM_FIELD = 1) IS NULL OR 
            (SELECT VALUE FROM form_data_recolected_entry ML WHERE B.ID = ML.ID_CALL_ENTRY AND ML.ID_FORM_FIELD = 1) = '' THEN 1 END) AS MOTIVOS_NO_MARCADOS,
        COALESCE(
            CASE 
                WHEN EXISTS (
                    SELECT 1 
                    FROM current_call_entry 
                    WHERE ID_AGENT = A.ID AND DATETIME_INIT BETWEEN  CONCAT(CURDATE(), ' 00:00:00') AND CONCAT(CURDATE(), ' 23:59:59')
                ) THEN '1'  
                WHEN EXISTS (
                    SELECT 1 
                    FROM audit A2
                    INNER JOIN agent B2 ON A2.ID_AGENT = B2.ID
                    WHERE A2.DATETIME_INIT BETWEEN  CONCAT(CURDATE(), ' 00:00:00') AND CONCAT(CURDATE(), ' 23:59:59')
                    AND A2.DATETIME_END IS NOT NULL
                    AND A2.DATETIME_INIT = (
                        SELECT MAX(DATETIME_INIT)
                        FROM audit
                        WHERE ID_AGENT = A.ID
                        AND id_break IS NULL
                    )
                ) THEN 'OUT' -- colocar icono de deslogueado
                ELSE (
                    SELECT 
                        CASE 
                            WHEN A3.id_break = '1' THEN 'HOL' -- icono de Break
                            WHEN A3.id_break = '2' THEN 'BAÑ' -- icono de Break
                            WHEN A3.id_break = '3' THEN 'CAL' -- icono de Break
                            WHEN A3.id_break = '4' THEN 'BDM' -- icono de Break
                            WHEN A3.id_break = '5' THEN 'PIS2' -- icono de Break
                            WHEN A3.id_break = '6' THEN 'PIS3' -- icono de Break
                            WHEN A3.id_break = '7' THEN 'ADM' -- icono de Break
                            WHEN A3.id_break = '8' THEN 'POS' -- icono de Break
                            WHEN A3.id_break = '9' THEN 'AXA' -- icono de Break
                            WHEN A3.id_break = '10' THEN 'DRY' -- icono de Break
                            WHEN A3.id_break = '11' THEN 'DOL' -- icono de Break
                            WHEN A3.id_break = '12' THEN 'BOL' -- icono de Break
                            WHEN A3.id_break = '13' THEN 'COL' -- icono de Break
                            WHEN A3.id_break = '14' THEN 'FAC' -- icono de Break
                            WHEN A3.id_break = '15' THEN 'COD' -- icono de Break
                            WHEN A3.id_break = '16' THEN 'ADO' -- icono de Break
                            WHEN A3.id_break = '17' THEN 'INA' -- icono de Break
                            WHEN A3.id_break = '18' THEN 'PQR' -- icono de Break
                            WHEN A3.id_break = '19' THEN 'NEU' -- icono de Break
                            WHEN A3.id_break = '20' THEN 'ALM' -- icono de Break
                            WHEN A3.id_break = '21' THEN 'INA' -- icono de Break
                            WHEN A3.id_break = '22' THEN 'PAC' -- icono de Break
                            WHEN A3.id_break = '23' THEN 'HCL' -- icono de Break
                            WHEN A3.id_break = '24' THEN 'COP' -- icono de Break
                            WHEN A3.id_break = '25' THEN 'RAD' -- icono de Break
                            WHEN A3.id_break = '26' THEN 'EQU' -- icono de Break
                            WHEN A3.id_break = '27' THEN 'PRO' -- icono de Break
                            WHEN A3.id_break = '28' THEN 'RVE' -- icono de Break
                            ELSE 'LOGUEO' 
                        END
                    FROM audit A3
                    WHERE A3.ID_AGENT = A.ID
                    AND A3.DATETIME_INIT = (
                        SELECT MAX(DATETIME_INIT)
                        FROM audit
                        WHERE ID_AGENT = A.ID
                        AND DATETIME_END IS NULL
                        AND id_break IS NOT NULL
                    )
                    AND A3.DATETIME_END IS NULL
                    AND A3.ID_BREAK IS NOT NULL
                    LIMIT 1
                )
            END,
            '2'  -- colocar icono de llamada en espera
        ) AS ESTADO
    FROM 
        agent A
    INNER JOIN call_entry B ON A.ID = B.ID_AGENT
    WHERE 
        A.number IN('1126','1139','1136','1135','1132','1127','1124','1107','1104','1102')
        AND B.DATETIME_INIT BETWEEN  CONCAT(CURDATE(), ' 00:00:00') AND CONCAT(CURDATE(), ' 23:59:59')
        AND A.ESTATUS = 'A'
        AND B.STATUS <> 'activa'
    GROUP BY 
        A.number, A.NAME
    ORDER BY
        LLAMADAS_EXITOSAS DESC;";

    $result_agentes = $conn->query($sql_agentes);

    // Segunda consulta: Resumen de llamadas por Cola
    $sql_cola = "SELECT 
                    CASE 
                        WHEN c.name = 'BD_EXAMENES' THEN 'Examenes'
                        WHEN c.name = 'BD_CONSULTA_TERAPIAS' THEN 'Terapias'
                        WHEN c.name = 'BD_CITAS_MEDICAS' THEN 'Citas Medicas'
                        WHEN c.name = 'BD_ARL' THEN 'Arl'
                        ELSE 'Otra Cola'
                    END AS Cola,
                    COUNT(CASE WHEN a.status = 'en-cola' THEN 1 END) AS 'Espera',
                    COUNT(CASE WHEN a.status = 'terminada' THEN 1 END) AS 'Terminadas',
                    COUNT(CASE WHEN a.status = 'abandonada' THEN 1 END) AS 'Abandonadas',
                    COUNT(CASE WHEN a.status = 'activa' THEN 1 END) AS 'En Curso',
                    COUNT(a.id) AS 'Total'
                FROM
                    call_entry a
                LEFT JOIN 
                    agent b ON b.id = a.id_agent
                LEFT JOIN 
                    campaign_entry c ON c.id = a.id_campaign
                WHERE 
                    a.datetime_entry_queue BETWEEN  CONCAT(CURDATE(), ' 00:00:00') AND CONCAT(CURDATE(), ' 23:59:59')
                GROUP BY 
                    Cola
                ORDER BY 
                    Cola";
    $result_cola = $conn->query($sql_cola);
?>
    <!-- HTML para mostrar resultados -->
    <div class="container">
        <div class="table-container left">
            <?php
            // Mostrar resultados de la primera consulta: Llamadas por Agente
            if ($result_agentes->num_rows > 0) {
                echo "<h2>Llamadas por Agente</h2>";
                echo "<table>
                        <tr>
                            <th>Ext</th>
                            <th>Agente</th>
                            <th>Exitosas</th>
                            <th>Motivos</th>
                            <th>No Marcados</th>
                            <th>Estado</th>
                        </tr>";

                while ($row = $result_agentes->fetch_assoc()) {
                    // Variable para el icono
                    $estado_actual = $row['ESTADO'];

                    // Aquí definimos los iconos según el estado
                    if ($estado_actual == '1') {
                        $icono = '<i class="fas fa-phone" style="color: #00b300;"></i>'; // Ícono de teléfono en verde
                    } else if ($estado_actual == 'OUT') {
                        $icono = '<i class="fas fa-user-slash" style="color: red;"></i>'; // Ícono de deslogueado
                    } else if ($estado_actual == '2') {
                        $icono = '<i class="fas fa-user" style="color: orange;"></i>'; // Ícono de espera
                    } else {
                        $icono = $estado_actual . ' <i class="fas fa-charging-station" style="color: orange;"></i>'; // Ícono de break u otro estado
                    }

                    echo "<tr>
                            <td>" . $row['NUMBER'] . "</td>
                            <td>" . $row['NAME'] . "</td>
                            <td>" . $row['LLAMADAS_EXITOSAS'] . "</td>
                            <td>" . $row['TOTAL_MOTIVOS_LLAMADA'] . "</td>
                            <td>" . $row['MOTIVOS_NO_MARCADOS'] . "</td>
                            <td>" . $icono . "</td>
                        </tr>";
                }

                echo "</table>";
            } else {
                echo "<div class='no-results'>No se encontraron resultados de agentes para el día de hoy.</div>";
            }
            ?>
        </div>

        <div class="table-container right">
            <?php
            // Mostrar resultados de la segunda consulta: Resumen de Llamadas por Cola
            if ($result_cola->num_rows > 0) {
                echo "<h2>Resumen de Llamadas</h2>";
                echo "<table>
                        <tr>
                            <th>Cola</th>
                            <th>Espera</th>
                            <th>En Curso</th>
                            <th>Terminadas</th>
                            <th>Abandonadas</th>
                            <th>Total</th>
                        </tr>";

                while ($row = $result_cola->fetch_assoc()) {
                    echo "<tr>
                            <td>" . $row['Cola'] . "</td>
                            <td>" . $row['Espera'] . "</td>
                            <td>" . $row['En Curso'] . "</td>
                            <td>" . $row['Terminadas'] . "</td>
                            <td>" . $row['Abandonadas'] . "</td>
                            <td>" . $row['Total'] . "</td>
                        </tr>";
                }

                echo "</table>";
            } else {
                echo "<div class='no-results'>No se encontraron resultados de colas para el día de hoy.</div>";
            }
            ?>
        </div>
    </div>

    <!-- CSS para el diseño -->
    <style>
        .container {
            display: flex;
            justify-content: space-between;
        }

        .table-container {
            width: 48%;
        }

        table {
            width: 100%;
            border-collapse: collapse;
        }

        th, td {
            padding: 8px;
            text-align: left;
            border-bottom: 1px solid #ddd;
        }

        th {
            background-color: #333;
            color: white;
        }

        .no-results {
            color: red;
            font-weight: bold;
        }
    </style>

    <!-- Incluye FontAwesome para los iconos -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.15.3/css/all.min.css">

    <!-- JavaScript para actualizar datos automáticamente -->
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script>
    function fetchCalls() {
        $.ajax({
            url: 'get_calls.php',
            type: 'GET',
            success: function(data) {
                if (!data.error) {
                    let tableContent = '';
                    data.forEach(call => {
                        tableContent += `<tr>
                            <td>${call.Cola}</td>
                            <td>${call.Agente}</td>
                            <td>${call.Hora_Inicio}</td>
                            <td>${call.Tiempo}</td>
                            <td>${call.NroEntrante}</td>
                        </tr>`;
                    });
                    $('#callsTable tbody').html(tableContent);
                } else {
                    console.error(data.error);
                }
            },
            error: function(err) {
                console.error("Error fetching data: ", err);
            }
        });
    }

    // Llama a la función cada 5 segundos (5000 ms)
    setInterval(fetchCalls, 1);
    </script>
<?php
} catch (Exception $e) {
    echo "<div class='no-results'>Ha ocurrido un problema al conectarse a la base de datos. Por favor, intente nuevamente más tarde.</div>";
    error_log($e->getMessage());
}
?>

