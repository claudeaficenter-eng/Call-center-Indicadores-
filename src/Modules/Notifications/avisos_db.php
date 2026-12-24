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
    // Color de la tarjeta elegido en el panel (manual = verde, pico = azul, cola = rosado). Bases viejas: se agrega.
    if (!in_array('tipo', array_column($db->query('PRAGMA table_info(avisos)')->fetchAll(PDO::FETCH_ASSOC), 'name'), true)) {
        $db->exec("ALTER TABLE avisos ADD COLUMN tipo TEXT NOT NULL DEFAULT 'manual'");
    }
    // Último contacto de cada PC con el programa de avisos (se actualiza cada ~10 s).
    $db->exec('CREATE TABLE IF NOT EXISTS equipos (
        pc       TEXT PRIMARY KEY COLLATE NOCASE,
        ip       TEXT NOT NULL,
        usuario  TEXT NULL,
        visto_en TEXT NOT NULL
    )');
    return $db;
}

// Anota que un PC se conectó. Nombre y usuario vienen del PC: se limpian y recortan.
function registrarEquipo(PDO $db, string $pc, ?string $usuario, string $ip): void
{
    $limpio = fn($s) => substr(preg_replace('/[^\w.\- ]/u', '', (string)$s), 0, 64);
    $pc = $limpio($pc);
    if ($pc === '') return;
    $usuario = $usuario === null ? null : ($limpio($usuario) ?: null);
    $db->prepare('INSERT INTO equipos (pc, ip, usuario, visto_en) VALUES (?, ?, ?, ?)
        ON CONFLICT(pc) DO UPDATE SET ip = excluded.ip, usuario = COALESCE(excluded.usuario, usuario), visto_en = excluded.visto_en')
       ->execute([$pc, $ip, $usuario, date('Y-m-d H:i:s')]);
}
