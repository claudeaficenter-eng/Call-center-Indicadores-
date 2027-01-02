<?php
// Única conexión a la base call_center de Issabel (solo lectura: aquí nunca se escribe).
// Los datos de acceso están en .env, en la raíz del proyecto, fuera de Git.

date_default_timezone_set('America/Bogota');

function env(string $clave): string
{
    static $vars = null;
    $vars ??= parse_ini_file(dirname(__DIR__, 2) . '/.env', false, INI_SCANNER_RAW) ?: [];
    return $vars[$clave] ?? '';
}

function db(): mysqli
{
    return new mysqli(env('DB_HOST'), env('DB_USER'), env('DB_PASS'), env('DB_NAME'));
}
