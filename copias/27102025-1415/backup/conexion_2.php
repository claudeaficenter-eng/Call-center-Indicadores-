<?php
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

// Usar el DSN que apunta a gds32.dll
$dsn = 'FRONTAL';  // Asegúrate de que este DSN esté correctamente configurado en ODBC
$user = 'AFIHCS';  
$password = '790002';  

$conn = odbc_connect($dsn, $user, $password);

if (!$conn) {
    die("Error en la conexión: " . odbc_errormsg());
} else {
    echo "Conexión exitosa!";
}

// Cerrar la conexión
odbc_close($conn);
?>
