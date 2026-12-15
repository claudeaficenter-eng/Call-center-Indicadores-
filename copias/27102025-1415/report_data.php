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

    // Nueva consulta para agentes
    $sql_agentes = "SELECT
        c.number AS EXT,
        c.NAME AS AGENTE,
        (
            SELECT
                COUNT(*)
            FROM
                call_entry e
            WHERE
                e.id_agent = c.id
                AND e.STATUS = 'terminada'
                AND e.DATETIME_INIT BETWEEN  CONCAT(CURDATE(), ' 00:00:00') AND CONCAT(CURDATE(), ' 23:59:59')
        ) AS EXITOSAS,
        (
            SELECT
                COUNT(*)
            FROM
                call_entry A
            LEFT JOIN form_data_recolected_entry ML ON
                A.ID = ML.ID_CALL_ENTRY
                AND ML.ID_FORM_FIELD = 1
            WHERE
                A.ID_AGENT = c.id
                AND A.DATETIME_INIT BETWEEN  CONCAT(CURDATE(), ' 00:00:00') AND CONCAT(CURDATE(), ' 23:59:59')
                AND A.STATUS <> 'activa'
                AND (ML.VALUE IS NULL OR ML.VALUE = '')
        ) AS NO_MARCO_MOTIVO,
        COALESCE(
            CASE 
                WHEN EXISTS (
                    SELECT 1 
                    FROM current_call_entry 
                    WHERE ID_AGENT = c.ID AND DATETIME_INIT BETWEEN  CONCAT(CURDATE(), ' 00:00:00') AND CONCAT(CURDATE(), ' 23:59:59')
                ) THEN '1' -- llamada activa
                WHEN EXISTS (
                    SELECT 1 
                    FROM audit a2
                    WHERE a2.ID_AGENT = a.ID_AGENT
                    AND a2.DATETIME_INIT BETWEEN  CONCAT(CURDATE(), ' 00:00:00') AND CONCAT(CURDATE(), ' 23:59:59')
                    AND a2.DATETIME_END IS NOT NULL
                    AND a2.DATETIME_INIT = (
                        SELECT MAX(DATETIME_INIT)
                        FROM audit
                        WHERE ID_AGENT = a.ID_AGENT
                        AND id_break IS NULL
                    )
                ) THEN CONCAT('       ', SEC_TO_TIME(TIMESTAMPDIFF(SECOND, (
                    SELECT MAX(a3.DATETIME_END)
                    FROM audit a3
                    WHERE a3.ID_AGENT = c.ID
                    AND a3.DATETIME_END IS NOT NULL
                ), NOW()))) -- tiempo desde que se deslogueo-------------------------------------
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
                        WHERE ID_AGENT = c.ID
                        AND DATETIME_END IS NULL
                        AND id_break IS NOT NULL
                    )
                    AND a3.DATETIME_END IS NULL
                    LIMIT 1
                )
            END,
            CONCAT('   ', SEC_TO_TIME(TIMESTAMPDIFF(SECOND, (
                SELECT MAX(d.datetime_end)
                FROM call_entry d
                WHERE d.id_agent = c.ID
                AND d.status = 'terminada'
                AND d.datetime_end BETWEEN  CONCAT(CURDATE(), ' 00:00:00') AND CONCAT(CURDATE(), ' 23:59:59')
            ), NOW()))) -- tiempo en espera desde la última llamada terminada
        ,CONCAT('      ', SEC_TO_TIME(TIMESTAMPDIFF(SECOND, a.DATETIME_INIT, NOW()))) ) AS ESTADO
    FROM
        audit a
    LEFT JOIN current_call_entry b ON
        a.id_agent = b.id_agent
    LEFT JOIN agent c ON
        a.id_agent = c.id
    LEFT JOIN break d ON
        a.id_break = d.id
    WHERE
        a.DATETIME_INIT BETWEEN  CONCAT(CURDATE(), ' 00:00:00') AND CONCAT(CURDATE(), ' 23:59:59')
        AND a.DATETIME_INIT = (
            SELECT
                MAX(a2.DATETIME_INIT)
            FROM
                audit a2
            WHERE
                a2.id_agent = a.id_agent
                AND a2.DATETIME_INIT BETWEEN  CONCAT(CURDATE(), ' 00:00:00') AND CONCAT(CURDATE(), ' 23:59:59')
        )
    GROUP BY
        c.number,
        c.NAME,
        a.ID_BREAK,
        d.name,
        a.DATETIME_INIT,
        a.DATETIME_END
    ORDER BY
        EXT DESC;";

    $result_agentes = $conn->query($sql_agentes);

    // Segunda consulta: Resumen de llamadas por Cola
    $sql_cola = "SELECT 
                    CASE 
                        WHEN c.name = 'BD_EXAMENES' THEN 'Examenes'
                        WHEN c.name = 'BD_CONSULTA_TERAPIAS' THEN 'Terapias'
                        WHEN c.name = 'BD_CITAS_MEDICAS' THEN 'Citas Medicas'
                        WHEN c.name = 'BD_ARL' THEN 'Arl'
                        WHEN c.name = 'BD_ARL2' THEN 'Arl Bolivar'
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



    <div class="table-container_2 right">
        <?php
        // Mostrar resultados de la segunda consulta: Resumen de Llamadas por Cola
        if ($result_cola->num_rows > 0) {
            echo "<h2>Resumen de Llamadas</h2>";
            echo "<table class='call_resumen'>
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

        th,
        td {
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

    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css" />

    <!-- JavaScript para actualizar datos automáticamente -->
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script>
        function fetchCalls() {
            $.ajax({
                url: 'get_calls.php', // Asegúrate que este archivo devuelve los datos correctos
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
                        $('#callsTable tbody').html(tableContent); // Asegúrate de tener una tabla con id="callsTable"
                    } else {
                        console.error(data.error);
                    }
                },
                error: function(err) {
                    console.error("Error fetching data: ", err);
                }
            });
        }

        // Llama a la función cada 1 segundo (1000 ms) para actualizar en tiempo real
        setInterval(fetchCalls, 1000);
    </script>

<?php
} catch (Exception $e) {
    echo "<div class='no-results'>Ha ocurrido un problema al conectarse a la base de datos. Por favor, intente nuevamente más tarde.</div>";
    error_log($e->getMessage());
}
?>