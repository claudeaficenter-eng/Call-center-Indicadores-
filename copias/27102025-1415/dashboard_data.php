<?php
$servername = "192.168.1.150";
$username = "Aficenter";
$password = "aficenter2341";
$dbname = "call_center";

// Inicializar variables
$total_llamadas_exitosas = 0;
$total_abandonadas = 0;
$total_motivos_no_marcados = 0;
$total_en_espera = 0;
$total_en_curso = 0;

try {
    // Conectar a la base de datos
    $conn = new mysqli($servername, $username, $password, $dbname);
    if ($conn->connect_error) {
        throw new Exception("Error al conectar con la base de datos: " . $conn->connect_error);
    }

    // Consulta para obtener los datos de los agentes 
    $sql_agentes = "
        SELECT
            COUNT(CASE WHEN A.STATUS = 'terminada' THEN 1 END) AS LLAMADAS_EXITOSAS,
            COUNT(ML.VALUE) AS TOTAL_MOTIVOS_LLAMADA,
            COUNT(CASE WHEN ML.VALUE IS NULL OR ML.VALUE = '' THEN 1 END) AS MOTIVOS_NO_MARCADOS
        FROM 
            call_entry A
        LEFT JOIN 
            form_data_recolected_entry ML ON A.ID = ML.ID_CALL_ENTRY AND ML.ID_FORM_FIELD = 1
        WHERE 
            A.DATETIME_INIT BETWEEN CONCAT(CURDATE(), ' 00:00:00') AND CONCAT(CURDATE(), ' 23:59:59')
            AND A.STATUS <> 'activa'
    ";

    // Ejecutar la consulta de agentes
    $result_agentes = $conn->query($sql_agentes);
    if ($result_agentes && $result_agentes->num_rows > 0) {
        $row = $result_agentes->fetch_assoc();
        $total_llamadas_exitosas = $row['LLAMADAS_EXITOSAS'];
        $total_motivos_no_marcados = $row['MOTIVOS_NO_MARCADOS'];
    }

    // Consulta para obtener los datos de la cola
    $sql_cola = "
        SELECT 
            COUNT(CASE WHEN a.status = 'en-cola' THEN 1 END) AS 'En_Espera',
            COUNT(CASE WHEN a.status = 'activa' THEN 1 END) AS 'En_Curso',
            COUNT(CASE WHEN a.status = 'abandonada' THEN 1 END) AS 'Abandonadas'
        FROM
            call_entry a
        WHERE 
            a.datetime_entry_queue BETWEEN CONCAT(CURDATE(), ' 00:00:00') AND CONCAT(CURDATE(), ' 23:59:59')
    ";

    // Ejecutar la consulta de la cola
    $result_cola = $conn->query($sql_cola);
    if ($result_cola && $result_cola->num_rows > 0) {
        $row = $result_cola->fetch_assoc();
        $total_en_espera = $row['En_Espera'];
        $total_en_curso = $row['En_Curso'];
        $total_abandonadas = $row['Abandonadas'];
    }

    // Generar el HTML con los resultados
    $html_output = "
        <div class='dashboard-box-container'>
            <div class='dashboard-box " . ($total_en_espera >= 5 ? "alerta" : "") . "'>
                <h3>En Espera</h3>
                <p>{$total_en_espera}</p>
                <span></span>
            </div>
            <div class='advertencia'></div>
        </div>
        <div class='dashboard-box'>
            <h3>En Curso</h3>
            <p>{$total_en_curso}</p>
            <span></span>
        </div>
        <div class='dashboard-box'>
            <h3>Exitosas</h3>
            <p>{$total_llamadas_exitosas}</p>
            <span></span>
        </div>
        <div class='dashboard-box'>
            <h3>Abandonadas</h3>
            <p>{$total_abandonadas}</p>
            <span></span>
        </div>
    ";

    echo $html_output;

    // Cerrar la conexión
    $conn->close();
} catch (Exception $e) {
    echo "<div class='no-results'>Ha ocurrido un problema al conectarse a la base de datos. Por favor, intente nuevamente más tarde.</div>";
}
?>
