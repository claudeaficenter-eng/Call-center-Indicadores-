<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard Call Center</title>
     <style>
        /* Fuentes personalizadas de Google Fonts */
        @import url('https://fonts.googleapis.com/css2?family=Poppins:wght@400;600&display=swap');
        
        body {
            font-family: 'Poppins', sans-serif;
            color: #fff;
            margin: 0;
            padding: 0;
            position: relative;
            background-color: #2c2f36; /* Fondo oscuro */
        }
        
        /* Fondo con imagen y opacidad */
        body::before {
            content: "";
            position: absolute;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background-image: url('image/Afi.png'); /* Ruta de la imagen ajustada */
            background-size: cover;
            background-position: center;
            opacity: 0.1; /* Ajusta la opacidad según lo desees */
            z-index: -1; /* Coloca la imagen detrás del contenido */
        }

        h2 {
            text-align: center;
            color: #007bff;
            font-size: 2rem;
            margin-top: 20px;
            margin-bottom: 10px; /* Mejor espaciado */
            font-weight: 600;
        }

        /* Dashboard */
        .dashboard-container {
            display: flex;
            justify-content: space-between;
            flex-wrap: nowrap; /* Aseguramos que quede en una sola línea */
            align-items: center;
            padding: 10px;
            width: 90%;
            margin: 20px auto;
            background-color: #2c2f36;
            border-radius: 10px;
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.1); /* Sombra suave */
        }

        .dashboard-box {
            flex: 1 1 calc(18% - 10px); /* Tamaño más pequeño y flexible */
            text-align: center;
            background-color: #3a3f47; /* Color ligeramente más claro */
            padding: 10px;
            margin: 5px;
            border-radius: 10px;
            color: #fff;
            transition: transform 0.3s, box-shadow 0.3s; /* Transición suave */
            box-shadow: 0 2px 8px rgba(0, 0, 0, 0.1); /* Sombra para cada box */
        }

        .dashboard-box:hover {
            transform: translateY(-5px); /* Efecto hover ligero */
            box-shadow: 0 4px 16px rgba(0, 0, 0, 0.2); /* Sombra más fuerte */
        }

        .dashboard-box h3 {
            margin: 0;
            font-size: 1rem; /* Tamaño de fuente más pequeño */
            font-weight: 500;
            margin-bottom: 8px;
        }

        .dashboard-box p {
            margin: 5px 0 8px 0;
            font-size: 55px; /* Tamaño de fuente más pequeño */
            font-weight: 600;
        }

        .dashboard-box span {
            display: block;
            font-size: 0.8rem;
            color: #aaa;
        }

        /* Tablas */
        table {
            width: 90%;
            margin: 30px auto;
            border-collapse: collapse;
            background-color: #3a3f47; /* Mismo color que los cuadros del dashboard */
            color: #fff;
            border-radius: 8px;
            box-shadow: 0 5px 15px rgba(0, 0, 0, 0.1);
            overflow: hidden;
            text-align: left;
        }

        th, td {
            padding: 15px;
            border-bottom: 1px solid #444; /* Borde más oscuro */
        }

        th {
            background-color: #007bff; /* Azul más limpio */
            color: white;
            font-weight: 600;
        }

        td {
            font-weight: 400;
        }

        tr:nth-child(even) {
            background-color: #2c2f36; /* Alternar filas */
        }

        tr:hover {
            background-color: #1f2229; /* Efecto hover */
            cursor: pointer;
        }

        .no-results {
            text-align: center;
            font-size: 1.2rem;
            margin-top: 20px;
            color: #dc3545;
        }

        footer {
            text-align: center;
            padding: 20px;
            background-color: #3a3f47; /* Igual que el dashboard */
            color: white;
            font-size: 0.9rem;
            margin-top: 20px;
        }

        /* Estilos responsivos */
        @media (max-width: 768px) {
            .dashboard-container {
                flex-direction: column; /* Cambia a columnas en pantallas pequeñas */
            }

            .dashboard-box {
                flex: 1;
                margin-bottom: 15px;
            }

            table {
                width: 100%;
            }

            th, td {
                padding: 10px;
            }

            h2 {
                font-size: 1.5rem;
            }
        }
    </style>
    <!-- <script>
        document.addEventListener("contextmenu", function(event) {
            event.preventDefault();
            alert("Clic derecho deshabilitado en esta página.");
        });
    </script> -->
</head>
<body>

<h2>Dashboard Call Center</h2>

<?php
$servername = "192.168.0.15";
$username = "Aficenter";
$password = "aficenter2341";
$dbname = "call_center";

// Inicializamos las variables con 0 por defecto
$total_llamadas_exitosas = 0;
$total_abandonadas = 0;
$total_motivos_no_marcados = 0;
$total_en_espera = 0;
$total_en_curso = 0;

try {
    // Aumentar el tiempo de espera
    ini_set('mysqli.connect_timeout', 500);
    ini_set('default_socket_timeout', 500);

    // Crear la conexión
    $conn = new mysqli($servername, $username, $password, $dbname);

    // Verificar la conexión
    if ($conn->connect_error) {
        throw new Exception("Error al conectar con la base de datos: " . $conn->connect_error);
    }

    // Primera consulta: Llamadas por agente
    $sql_agentes = "SELECT
                        COUNT(CASE WHEN A.STATUS = 'terminada' THEN 1 END) AS LLAMADAS_EXITOSAS,
                        COUNT((SELECT VALUE FROM form_data_recolected_entry ML WHERE A.ID = ML.ID_CALL_ENTRY AND ML.ID_FORM_FIELD = 1)) AS TOTAL_MOTIVOS_LLAMADA,
                        COUNT(CASE WHEN (SELECT VALUE FROM form_data_recolected_entry ML WHERE A.ID = ML.ID_CALL_ENTRY AND ML.ID_FORM_FIELD = 1) IS NULL OR 
                                    (SELECT VALUE FROM form_data_recolected_entry ML WHERE A.ID = ML.ID_CALL_ENTRY AND ML.ID_FORM_FIELD = 1) = '' THEN 1 END) AS MOTIVOS_NO_MARCADOS
                    FROM 
                        call_entry A
                    WHERE 
                        A.DATETIME_INIT BETWEEN CONCAT(CURDATE(), ' 00:00:00') AND CONCAT(CURDATE(), ' 23:59:59')
                        AND A.STATUS <> 'activa'";

    $result_agentes = $conn->query($sql_agentes);

    if ($result_agentes->num_rows > 0) {
        while ($row = $result_agentes->fetch_assoc()) {
            $total_llamadas_exitosas = $row['LLAMADAS_EXITOSAS'];
            $total_motivos_no_marcados = $row['MOTIVOS_NO_MARCADOS'];
        }
    }

    // Segunda consulta: Resumen de llamadas por Cola
    $sql_cola = "SELECT 
                    COUNT(CASE WHEN a.status = 'en-cola' THEN 1 END) AS 'En_Espera',
                    COUNT(CASE WHEN a.status = 'activa' THEN 1 END) AS 'En_Curso',
                    COUNT(CASE WHEN a.status = 'abandonada' THEN 1 END) AS 'Abandonadas'
                FROM
                    call_entry a
                WHERE 
                    a.datetime_entry_queue BETWEEN CONCAT(CURDATE(), ' 00:00:00') AND CONCAT(CURDATE(), ' 23:59:59')";

    $result_cola = $conn->query($sql_cola);

    if ($result_cola->num_rows > 0) {
        while ($row = $result_cola->fetch_assoc()) {
            $total_en_espera = $row['En_Espera'];
            $total_en_curso = $row['En_Curso'];
            $total_abandonadas = $row['Abandonadas'];
        }
    }

    // Cerrar la conexión
    $conn->close();
} catch (Exception $e) {
    echo "<div class='no-results'>Ha ocurrido un problema al conectarse a la base de datos. Por favor, intente nuevamente más tarde.</div>";
    error_log($e->getMessage()); // Guarda más detalles del error en el log de errores de PHP
}
?>

<!-- Nueva Sección de Dashboard -->
<div class="dashboard-container">
    <div class="dashboard-box">
        <h3>Llamadas Exitosas</h3>
        <p><?php echo $total_llamadas_exitosas; ?></p>
        <span></span>
    </div>
    <div class="dashboard-box">
        <h3>Motivos No Marcados</h3>
        <p><?php echo $total_motivos_no_marcados; ?></p>
        <span></span>
    </div>
    <div class="dashboard-box">
        <h3>En Espera</h3>
        <p><?php echo $total_en_espera; ?></p>
        <span></span>
    </div>
    <div class="dashboard-box">
        <h3>En Curso</h3>
        <p><?php echo $total_en_curso; ?></p>
        <span></span>
    </div>
    <div class="dashboard-box">
        <h3>Abandonadas</h3>
        <p><?php echo $total_abandonadas; ?></p>
        <span></span>
    </div>
</div>
<!-- Fin de la Sección de Dashboard -->

<h2></h2>

<?php
// Código original que quieres insertar aquí, debajo del dashboard.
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

    // Primera consulta: Llamadas por agente
    $sql_agentes = "SELECT
                        B.number AS N_AGENTE,
                        B.NAME AS AGENTE,
                        COUNT(CASE WHEN A.STATUS = 'terminada' THEN 1 END) AS LLAMADAS_EXITOSAS,
                        COUNT((SELECT VALUE FROM form_data_recolected_entry ML WHERE A.ID = ML.ID_CALL_ENTRY AND ML.ID_FORM_FIELD = 1)) AS TOTAL_MOTIVOS_LLAMADA,
                        COUNT(CASE WHEN (SELECT VALUE FROM form_data_recolected_entry ML WHERE A.ID = ML.ID_CALL_ENTRY AND ML.ID_FORM_FIELD = 1) IS NULL OR 
                                    (SELECT VALUE FROM form_data_recolected_entry ML WHERE A.ID = ML.ID_CALL_ENTRY AND ML.ID_FORM_FIELD = 1) = '' THEN 1 END) AS MOTIVOS_NO_MARCADOS
                    FROM 
                        call_entry A
                    INNER JOIN 
                        agent B ON A.ID_AGENT = B.ID
                    WHERE 
                        A.DATETIME_INIT BETWEEN CONCAT(CURDATE(), ' 00:00:00') AND CONCAT(CURDATE(), ' 23:59:59')
                        AND A.STATUS <> 'activa'
                    GROUP BY 
                        B.number, B.NAME
                    ORDER BY 
                        LLAMADAS_EXITOSAS DESC";

    $result_agentes = $conn->query($sql_agentes);

    if ($result_agentes->num_rows > 0) {
        echo "<h2>Llamadas por Agente</h2>";
        echo "<table>
                <tr>
                    <th>Ext</th>
                    <th>Agente</th>
                    <th>Exitosas</th>
                    <th>Motivos Llamada</th>
                    <th>No Marcados</th>
                </tr>";

        while ($row = $result_agentes->fetch_assoc()) {
            echo "<tr>
                    <td>" . $row['N_AGENTE'] . "</td>
                    <td>" . $row['AGENTE'] . "</td>
                    <td>" . $row['LLAMADAS_EXITOSAS'] . "</td>
                    <td>" . $row['TOTAL_MOTIVOS_LLAMADA'] . "</td>
                    <td>" . $row['MOTIVOS_NO_MARCADOS'] . "</td>
                </tr>";
        }

        echo "</table>";
    } else {
        echo "<div class='no-results'>No se encontraron resultados de agentes para el día de hoy.</div>";
    }

    // Segunda consulta: Resumen de llamadas por Cola
    $sql_cola = "SELECT 
                    CASE 
                        WHEN c.name = 'BD_EXAMENES' THEN 'Examenes - 2022'
                        WHEN c.name = 'BD_CONSULTA_TERAPIAS' THEN 'Terapias - 2030'
                        WHEN c.name = 'BD_CITAS_MEDICAS' THEN 'Citas Medicas - 2020'
                        WHEN c.name = 'BD_ARL' THEN 'Arl - 2023'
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
                    a.datetime_entry_queue BETWEEN CONCAT(CURDATE(), ' 00:00:00') AND CONCAT(CURDATE(), ' 23:59:59')
                GROUP BY 
                    Cola
                ORDER BY 
                    Cola";

    $result_cola = $conn->query($sql_cola);

    if ($result_cola->num_rows > 0) {
        echo "<h2>Resumen de Llamadas</h2>";
        echo "<table>
                <tr>
                    <th>Cola</th>
                    <th>Espera</th>
                    <th>Terminadas</th>
                    <th>Abandonadas</th>
                    <th>En Curso</th>
                    <th>Total</th>
                </tr>";

        while ($row = $result_cola->fetch_assoc()) {
            echo "<tr>
                    <td>" . $row['Cola'] . "</td>
                    <td>" . $row['Espera'] . "</td>
                    <td>" . $row['Terminadas'] . "</td>
                    <td>" . $row['Abandonadas'] . "</td>
                    <td>" . $row['En Curso'] . "</td>
                    <td>" . $row['Total'] . "</td>";
        }

        echo "</table>";
    } else {
        echo "<div class='no-results'>No se encontraron resultados de colas para el día de hoy.</div>";
    }

    // Tercera consulta: Llamadas en curso
    $sql_llamadas_curso = "SELECT 
                                CASE 
                                    WHEN c.name = 'BD_EXAMENES' THEN 'Examenes'
                                    WHEN c.name = 'BD_CONSULTA_TERAPIAS' THEN 'Terapias'
                                    WHEN c.name = 'BD_CITAS_MEDICAS' THEN 'Citas Medicas'
                                    WHEN c.name = 'BD_ARL' THEN 'Arl'
                                END AS Cola,  
                                b.name AS Agente,
                                COUNT(CASE WHEN a.status = 'activa' THEN 1 END) AS 'En Curso',
                                TIME(a.datetime_init) AS Hora_Inicio,
                                SEC_TO_TIME(TIMESTAMPDIFF(SECOND, a.datetime_init, NOW())) AS Tiempo
                            FROM
                                call_entry a
                            INNER JOIN 
                                agent b ON b.id = a.id_agent
                            INNER JOIN 
                                campaign_entry c ON c.id = a.id_campaign
                            WHERE 
                                a.datetime_entry_queue BETWEEN CONCAT(CURDATE(), ' 00:00:00') AND CONCAT(CURDATE(), ' 23:59:59')
                                AND a.status LIKE '%activa%'
                            GROUP BY 
                                Cola, Agente, Hora_Inicio
                            ORDER BY 
                                Agente";

    $result_llamadas_curso = $conn->query($sql_llamadas_curso);

    if ($result_llamadas_curso->num_rows > 0) {
        echo "<h2>Llamadas en Curso</h2>";
        echo "<table>
                <tr>
                    <th>Cola</th>
                    <th>Agente</th>
                    <th>En Curso</th>
                    <th>Hora Inicio</th>
                    <th>Tiempo Transcurrido</th>
                </tr>";

        while ($row = $result_llamadas_curso->fetch_assoc()) {
            echo "<tr>
                    <td>" . $row['Cola'] . "</td>
                    <td>" . $row['Agente'] . "</td>
                    <td>" . $row['En Curso'] . "</td>
                    <td>" . $row['Hora_Inicio'] . "</td>
                    <td>" . $row['Tiempo'] . "</td>";
        }

        echo "</table>";
    } else {
        echo "<div class='no-results'>No se encontraron llamadas en curso para el día de hoy.</div>";
    }

    // Cerrar la conexión
    $conn->close();
} catch (Exception $e) {
    echo "<div class='no-results'>Ha ocurrido un problema al conectarse a la base de datos. Por favor, intente nuevamente más tarde.</div>";
    error_log($e->getMessage());
}
?>

<footer>
    © 2024 Centro Medico Aficenter - Todos los derechos reservados.
</footer>

</body>
</html>
