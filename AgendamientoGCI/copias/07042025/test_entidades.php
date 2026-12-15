<?php
header('Content-Type: application/json; charset=utf-8');
include 'conection.php';

try {
    $fechaHoy = date('Y-m-d');

    $query = "
        SELECT 
            ENTIDAD,
            COUNT(*) AS TOTAL_CITAS
        FROM (
            SELECT DISTINCT
                F.TERNOMBRECOMERCIAL AS ENTIDAD,
                E.TERNITCC,
                D.LOGINUSU,
                CAST(A.CITFECHACREA AS DATE) AS FECHA_CREA,
                B.DESCRIPCION,
                G.TERNOMBRE1
            FROM 
                CIT_CITA A
            INNER JOIN CIT_JORNADAS_MA B ON B.ID = A.CITJORNADA
            INNER JOIN GE_TERCEROS C ON C.TERID = A.CITESPECIALISTA
            INNER JOIN GCI_USUARIOS D ON D.IDUSUARIO = A.CITUSUARIO
            INNER JOIN GE_TERCEROS G ON G.TERID = D.IDUSUARIO
            INNER JOIN GE_TERCEROS E ON E.TERID = A.CITPACIENTE
            INNER JOIN GE_TERCEROS F ON F.TERID = A.CITENTIDAD
            WHERE CAST(A.CITFECHACREA AS DATE) = CAST('NOW' AS DATE)
              AND A.CITESTADO NOT IN ('1')
        ) SUBQUERY
        GROUP BY ENTIDAD
        ORDER BY TOTAL_CITAS DESC
    ";

    $stmt = $conn->prepare($query);
    $stmt->execute();

    $datos = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // Convertir todos los datos a UTF-8
    $datos_utf8 = array_map(function ($row) {
        return array_map(function ($item) {
            return is_string($item) ? utf8_encode($item) : $item;
        }, $row);
    }, $datos);

    echo json_encode([
        "fecha_filtro" => $fechaHoy,
        "total_entidades" => count($datos_utf8),
        "datos" => $datos_utf8
    ], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);

} catch (PDOException $e) {
    echo json_encode(["error" => $e->getMessage()]);
}
