<?php
require_once __DIR__ . '/avatares.php';
header('Content-Type: application/json; charset=utf-8');

$servername = "192.168.1.150";
$username = "Aficenter";
$password = "aficenter2341";
$dbname = "call_center";

try {
    $conn = new mysqli($servername, $username, $password, $dbname);
    if ($conn->connect_error) {
        throw new Exception("DB Connection Error: " . $conn->connect_error);
    }
    $conn->set_charset("utf8");

    $sql_llamadas_curso = "SELECT 
        CASE 
            WHEN c.name = 'BD_EXAMENES' THEN 'Examenes'
            WHEN c.name = 'BD_CONSULTA_TERAPIAS' THEN 'Terapias'
            WHEN c.name = 'BD_CITAS_MEDICAS' THEN 'Citas Medicas'
            WHEN c.name = 'BD_ARL' THEN 'Arl'
            WHEN c.name = 'BD_ARL2' THEN 'Arl Bolivar'
            WHEN c.name = 'BD_CISEMCALI' THEN 'Emcali'
            ELSE c.name 
        END AS Cola,
        b.name AS Agente,
        b.number AS Ext,
        TIME(a.datetime_init) AS Hora_Inicio,
        SEC_TO_TIME(TIMESTAMPDIFF(SECOND, a.datetime_init, NOW())) AS Tiempo,
        a.callerid as NroEntrante
    FROM call_entry a
    INNER JOIN current_call_entry active ON a.uniqueid = active.uniqueid
    LEFT JOIN agent b ON b.id = a.id_agent
    LEFT JOIN campaign_entry c ON c.id = a.id_campaign
    WHERE a.datetime_init >= CURDATE()
    ORDER BY Agente";
    
    $result_llamadas_curso = $conn->query($sql_llamadas_curso);

    if (!$result_llamadas_curso) {
        echo json_encode(['error' => 'Query Failed: ' . $conn->error]);
        $conn->close();
        exit();
    }

    $calls = [];
    if ($result_llamadas_curso->num_rows > 0) {
        while ($row = $result_llamadas_curso->fetch_assoc()) {
            $row['Agente'] = mb_convert_case(preg_replace('/\s+/', ' ', trim((string)$row['Agente'])), MB_CASE_TITLE, 'UTF-8');
            $row['Avatar'] = avatar_url($row['Ext']);
            $calls[] = $row;
        }
    }

    echo json_encode($calls);

    $conn->close();
} catch (Exception $e) {
    echo json_encode(['error' => $e->getMessage()]);
}
?>