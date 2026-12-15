<?php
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

    // Tercera consulta: Llamadas en curso
    $sql_llamadas_curso = "SELECT 
                                CASE 
                                    WHEN c.name = 'BD_EXAMENES' THEN 'Examenes'
                                    WHEN c.name = 'BD_CONSULTA_TERAPIAS' THEN 'Terapias'
                                    WHEN c.name = 'BD_CITAS_MEDICAS' THEN 'Citas Medicas'
                                    WHEN c.name = 'BD_ARL' THEN 'Arl'
                                    WHEN c.name = 'BD_ARL2' THEN 'Arl Bolivar'
                                END AS Cola,  
                                b.name AS Agente,
                                COUNT(CASE WHEN a.status = 'activa' THEN 1 END) AS 'En Curso',
                                TIME(a.datetime_init) AS Hora_Inicio,
                                SEC_TO_TIME(TIMESTAMPDIFF(SECOND, a.datetime_init, NOW())) AS Tiempo,
                                a.callerid as NroEntrante
                            FROM
                                call_entry a
                            INNER JOIN 
                                agent b ON b.id = a.id_agent
                            INNER JOIN 
                                campaign_entry c ON c.id = a.id_campaign
                            WHERE 
                                a.datetime_entry_queue BETWEEN CONCAT(CURDATE(), ' 00:00:00') AND CONCAT(CURDATE(), ' 23:59:59')
                                AND a.status = 'activa'
                            GROUP BY 
                                Cola, Agente, Hora_Inicio
                            ORDER BY 
                                Agente";

    $result_llamadas_curso = $conn->query($sql_llamadas_curso);

    $calls = [];
    if ($result_llamadas_curso->num_rows > 0) {
        while ($row = $result_llamadas_curso->fetch_assoc()) {
            $calls[] = $row;
        }
    }

    // Devolver los resultados como JSON
    header('Content-Type: application/json');
    echo json_encode($calls);

    // Cerrar la conexión
    $conn->close();
} catch (Exception $e) {
    // Manejo de errores
    header('Content-Type: application/json');
    echo json_encode(['error' => $e->getMessage()]);
}
?>
