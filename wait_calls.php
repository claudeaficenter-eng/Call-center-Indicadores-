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
    $conn->set_charset("utf8");

    // Consulta para llamadas en espera
    $sql_llamadas_espera = "SELECT 
                                @rownum := @rownum + 1 AS ITEM,
                                'En Espera' AS ESTADO,
                                CASE 
                                    WHEN b.id = 3 THEN 'Citas Medicas'
                                    WHEN b.id = 4 THEN 'Examenes'
                                    WHEN b.id = 5 THEN 'Terapias'
                                    WHEN b.id = 6 THEN 'Arl'
                                    WHEN b.id = 7 THEN 'Arl Bolivar'
                                    WHEN b.id = 8 THEN 'Emcali'
                                END AS COLA,
                                a.callerid AS NUMERO_TELEFONO,
                                SEC_TO_TIME(TIMESTAMPDIFF(SECOND, a.datetime_entry_queue, NOW())) AS TIEMPO_ESPERA
                            FROM
                                call_entry a
                            INNER JOIN 
                                campaign_entry b ON a.id_campaign = b.id,
                                (SELECT @rownum := 0) r
                            WHERE 
                                a.datetime_entry_queue BETWEEN CONCAT(CURDATE(), ' 00:00:00') AND CONCAT(CURDATE(), ' 23:59:59')
                                AND a.status = 'en-cola'
                            ORDER BY 
                                a.datetime_entry_queue";
                                
    $result_llamadas_espera = $conn->query($sql_llamadas_espera);

    $calls = [];
    if ($result_llamadas_espera->num_rows > 0) {
        while ($row = $result_llamadas_espera->fetch_assoc()) {
            $calls[] = $row;
        }
    }

    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($calls);
	
	

    // Cerrar la conexión
    $conn->close();
} catch (Exception $e) {
    // Manejo de errores
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode(['error' => $e->getMessage()]);
}
?>
