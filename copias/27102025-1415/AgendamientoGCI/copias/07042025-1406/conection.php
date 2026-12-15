<?php
// Credenciales para la conexión con la base de datos Firebird
$dsn = 'firebird:dbname=192.168.1.10:gci;charset=UTF8';
$username = 'AFIHCS';
$password = '790002';

try {
    $conn = new PDO($dsn, $username, $password);
    $conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch (PDOException $e) {
    die("Error al conectar a la base de datos: " . $e->getMessage());
}
?>
