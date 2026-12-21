<?php
// Conexión a la base SQLite de avisos manuales. Crea el archivo y la tabla la primera vez.
// agente NULL = aviso para todos los gestores del piloto.

function avisosDb(string $ruta): PDO
{
    if (!is_dir(dirname($ruta))) {
        mkdir(dirname($ruta), 0775, true);
    }
    $db = new PDO('sqlite:' . $ruta, null, null, [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
    $db->exec('PRAGMA busy_timeout = 3000');
    $db->exec('CREATE TABLE IF NOT EXISTS avisos (
        id        INTEGER PRIMARY KEY AUTOINCREMENT,
        agente    TEXT NULL,
        mensaje   TEXT NOT NULL,
        creado_en TEXT NOT NULL
    )');
    return $db;
}
