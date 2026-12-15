<?php
header('Content-Type: application/json; charset=utf-8');
include 'conection.php'; // Usa la conexión con PDO

$query = "
  SELECT 
    AGENDADOR,
    COUNT(*) AS TOTAL_CITAS
  FROM (
    SELECT DISTINCT
      upper(G.TERNOMBRE1) AS AGENDADOR,    
      E.TERNITCC,
      D.LOGINUSU,
      CAST(A.CITFECHACREA AS DATE) AS FECHA_CREA,
      B.DESCRIPCION
    FROM 
      CIT_CITA A
    INNER JOIN CIT_JORNADAS_MA B ON B.ID = A.CITJORNADA
    INNER JOIN GE_TERCEROS C ON C.TERID = A.CITESPECIALISTA
    INNER JOIN GCI_USUARIOS D ON D.IDUSUARIO = A.CITUSUARIO
    INNER JOIN GE_TERCEROS G ON G.TERID = D.IDUSUARIO
    INNER JOIN GE_TERCEROS E ON E.TERID = A.CITPACIENTE
    INNER JOIN GE_TERCEROS F ON F.TERID = A.CITENTIDAD
    WHERE 
      CAST(A.CITFECHACREA AS DATE) = CAST('NOW' AS DATE)
      AND A.CITESTADO NOT IN ('1')
  ) SUBQUERY
  GROUP BY AGENDADOR
  ORDER BY TOTAL_CITAS DESC
";


try {
    $stmt = $conn->prepare($query);
    $stmt->execute();
    $data = $stmt->fetchAll(PDO::FETCH_ASSOC);

    header('Content-Type: application/json');
    echo json_encode($data);

} catch (PDOException $e) {
    echo json_encode(["error" => $e->getMessage()]);
}
