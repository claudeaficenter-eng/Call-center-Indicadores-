<?php
// Prueba de sonido para el TV: ¿el navegador puede reproducir la alarma sola o necesita un toque?
// Cada resultado queda en notificaciones/datos/prueba_sonido.log (carpeta bloqueada desde el navegador).
date_default_timezone_set('America/Bogota');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $linea = sprintf("%s  %s  %s  %s\n",
        date('Y-m-d H:i:s'),
        $_SERVER['REMOTE_ADDR'] ?? '?',
        substr(preg_replace('/[\r\n]+/', ' ', (string)($_POST['resultado'] ?? '')), 0, 300),
        substr(preg_replace('/[\r\n]+/', ' ', $_SERVER['HTTP_USER_AGENT'] ?? ''), 0, 300));
    @file_put_contents(__DIR__ . '/notificaciones/datos/prueba_sonido.log', $linea, FILE_APPEND | LOCK_EX);
    http_response_code(204);
    exit;
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Prueba de sonido | Call Center Aficenter</title>
<style>
    body { margin: 0; min-height: 100vh; display: grid; place-items: center; background: #101828; color: #f2f4f7;
           font-family: 'Segoe UI', sans-serif; }
    main { width: min(720px, 92vw); text-align: center; }
    h1 { font-size: 34px; margin: 0 0 8px; }
    p { color: #98a2b3; font-size: 18px; }
    button { margin: 24px 0; padding: 22px 48px; font-size: 26px; font-weight: 700; color: #fff; background: #465fff;
             border: 0; border-radius: 999px; cursor: pointer; }
    .paso { text-align: left; background: #1a2231; border: 1px solid #2a3546; border-radius: 14px; padding: 16px 20px;
            margin: 12px 0; font-size: 19px; }
    .ok { color: #6ce9a6; } .mal { color: #fda29b; } .info { color: #fec84b; }
</style>
</head>
<body>
<main>
    <h1>Prueba de sonido del TV</h1>
    <p>Sube el volumen del TV. Si no se escucha nada, pulsa el botón.</p>
    <div class="paso" id="auto">1. Sonido automático (sin tocar): probando…</div>
    <button id="probar" type="button">🔊 Probar sonido</button>
    <div class="paso" id="toque">2. Sonido al pulsar el botón: pendiente</div>
    <p id="nav"></p>
</main>
<audio id="alarma" preload="auto">
    <source src="sounds/llamado.mp3" type="audio/mpeg">
    <source src="sounds/llamado.wav" type="audio/wav">
</audio>
<script>
    const audio = document.getElementById('alarma');
    document.getElementById('nav').textContent = 'Navegador: ' + navigator.userAgent;

    function registrar(texto) {
        const datos = new URLSearchParams({ resultado: texto });
        fetch('prueba_sonido.php', { method: 'POST', body: datos }).catch(function () {});
    }

    function reproducir(id, etiqueta) {
        const caja = document.getElementById(id);
        audio.currentTime = 0;
        audio.play().then(function () {
            caja.innerHTML = etiqueta + ' <b class="ok">el navegador SÍ lo reprodujo.</b> ¿Se escuchó? Si no, revisa volumen, silencio y salida de audio del TV.';
            registrar(etiqueta + ' OK');
        }).catch(function (e) {
            const bloqueado = e && e.name === 'NotAllowedError';
            caja.innerHTML = etiqueta + (bloqueado
                ? ' <b class="info">el navegador lo bloqueó: necesita que alguien toque la pantalla.</b>'
                : ' <b class="mal">falló: ' + (e && (e.name + ' ' + e.message)) + '</b>');
            registrar(etiqueta + ' ERROR ' + (e && e.name));
        });
    }

    window.addEventListener('load', function () { reproducir('auto', '1. Sonido automático (sin tocar):'); });
    document.getElementById('probar').addEventListener('click', function () { reproducir('toque', '2. Sonido al pulsar el botón:'); });
</script>
</body>
</html>
