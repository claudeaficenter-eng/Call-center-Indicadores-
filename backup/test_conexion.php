<?php
// Datos de conexión utilizando el DSN configurado
$dsn = 'odbc:DSN=ADFIBD';  // Cambia 'ADFIBD' por el nombre de tu DSN
$user = 'AFIHCS';          // Usuario de la base de datos
$password = '790002';  // La contraseña correcta

try {
    // Crear una nueva conexión PDO utilizando ODBC
    $pdo = new PDO($dsn, $user, $password);
    
    // Configurar el modo de error de PDO para que lance excepciones
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

    // Definir la consulta SQL
    $sql = "SELECT DISTINCT 
                I.HISIDSESION AS NRO_SESION,
                A.CITID AS NRO_CITA,
                J.ATEID AS NRO_ADMISION,
                B.DESCRIPCION AS JORNADA,
                C.TERNOMBRECOMPLETO AS ESPECIALISTA,
                CAST(A.CITFECHA AS DATE) AS FECHA_CITA,
                A.CITHORA AS HORA,
                CAST(A.CITFECHACREA AS DATE) AS FECHA_CREA,
                D.LOGINUSU AS USU_CREA,
                E.TERNITCC AS DOCUMENTO,
                E.TERNOMBRECOMPLETO AS PACIENTE,
                CAST(EE.PACFECHANAC AS DATE) AS FECHA_NACIMIENTO,
                DATEDIFF(YEAR, EE.PACFECHANAC, CURRENT_DATE) AS EDAD,
                EE.PACSEXO AS GENERO,
                F.TERNOMBRECOMERCIAL AS ENTIDAD,
                A.CITOBSERVAQX AS OBSERVACIONES,
                I.HISNROSESIONES AS CANT_CITAS,
                CASE
                    WHEN (A.CITESTADO = '0') THEN 'ASIGNADA'
                    WHEN (A.CITESTADO = '1') THEN 'CANCELADA'
                    WHEN (A.CITESTADO = '2') THEN 'ATENDIDA'
                    WHEN (A.CITESTADO = '3') THEN 'INCUMPLIDA'
                    WHEN (A.CITESTADO = '4') THEN 'REPROGRAMADA'
                    WHEN (A.CITESTADO = '5') THEN 'QUEJA'
                END AS ESTADO,
                K.LOGINUSU AS USU_ADMISION,
                CAST(J.ATEFECHAATENCION AS DATE) AS FECHA_ADMISION,
                E.TERTEL1,
                E.TERTEL2,
                E.TERFAX,
                E.TERMOVIL,
                E.TEREMAIL,
                A.CITNOORDEN AS NRO_AUTORIZACION,
                CODCUPS AS COD_CUPS,
                CODNOMBRE AS NOMBRE_CUPS,
                CONDESCRIPCION AS CONVENI
            FROM CIT_CITA A
            INNER JOIN CIT_JORNADAS_MA B ON B.ID = A.CITJORNADA
            INNER JOIN GE_TERCEROS C ON C.TERID = A.CITESPECIALISTA
            INNER JOIN GCI_USUARIOS D ON D.IDUSUARIO = A.CITUSUARIO
            INNER JOIN GE_TERCEROS E ON E.TERID = A.CITPACIENTE
            INNER JOIN HISPACIENTES EE ON EE.PACID = E.TERID
            INNER JOIN GE_TERCEROS F ON F.TERID = A.CITENTIDAD
            INNER JOIN HISSESIONESCITAS G ON G.HISCITID = A.CITID
            INNER JOIN HISSESIONES I ON I.HISIDSESION = G.HISIDSESION
            INNER JOIN GE_CONVENIOS ON CONID = CITCONVENIO
            INNER JOIN GE_CODIGOS ON CODID = CITCUPSQX
            LEFT JOIN HISATENCIONESFIRMAS H ON H.HISIDSESION = G.HISIDSESION AND H.HISIDCITA = G.HISCITID
            LEFT JOIN HISATENCIONES J ON J.ATEID = H.ATEID
            LEFT JOIN GCI_USUARIOS K ON K.IDUSUARIO = J.ATESUARIOCREA
            WHERE A.CITFECHA BETWEEN '2024-09-23 00:00' AND '2024-09-23 23:59'
            AND A.CITESTADO = '2'
            ORDER BY A.CITFECHA, A.CITHORA ASC";

    // Ejecutar la consulta
    $stmt = $pdo->query($sql);

    // Mostrar los resultados
    echo "<table border='1'>";
    echo "<tr><th>NRO_SESION</th><th>NRO_CITA</th><th>NRO_ADMISION</th><th>JORNADA</th><th>ESPECIALISTA</th><th>FECHA_CITA</th><th>HORA</th><th>FECHA_CREA</th><th>USU_CREA</th><th>PACIENTE</th><th>ENTIDAD</th><th>EDAD</th><th>ESTADO</th></tr>";

    while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
        echo "<tr>";
        echo "<td>" . $row['NRO_SESION'] . "</td>";
        echo "<td>" . $row['NRO_CITA'] . "</td>";
        echo "<td>" . $row['NRO_ADMISION'] . "</td>";
        echo "<td>" . $row['JORNADA'] . "</td>";
        echo "<td>" . $row['ESPECIALISTA'] . "</td>";
        echo "<td>" . $row['FECHA_CITA'] . "</td>";
        echo "<td>" . $row['HORA'] . "</td>";
        echo "<td>" . $row['FECHA_CREA'] . "</td>";
        echo "<td>" . $row['USU_CREA'] . "</td>";
        echo "<td>" . $row['PACIENTE'] . "</td>";
        echo "<td>" . $row['ENTIDAD'] . "</td>";
        echo "<td>" . $row['EDAD'] . "</td>";
        echo "<td>" . $row['ESTADO'] . "</td>";
        echo "</tr>";
    }
    echo "</table>";

} catch (PDOException $e) {
    // Mostrar el error si la conexión falla
    echo "Error en la conexión: " . $e->getMessage();
}
?>
