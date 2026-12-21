<?php
// Panel de administrador: enviar avisos manuales a los PC de los gestores del piloto.
// Los avisos se guardan en SQLite (notificaciones/datos/avisos.sqlite); los recoge aviso_agente.ps1.
// Sin login por decisión del piloto: cualquiera en la red que abra esta página puede enviar avisos.
require __DIR__ . '/notificaciones/config.php';
require __DIR__ . '/notificaciones/avisos_db.php';

const MAX_MENSAJE = 250;
$e = fn($s) => htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8');
$error = null;

try {
    $db = avisosDb($AVISOS_DB);

    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $para = (string)($_POST['agente'] ?? '');
        $mensaje = trim((string)($_POST['mensaje'] ?? ''));
        if ($para !== 'todos' && !isset($AGENTES[$para])) {
            $error = 'Elige a quién enviar el aviso.';
        } elseif ($mensaje === '' || mb_strlen($mensaje) > MAX_MENSAJE) {
            $error = 'Escribe un mensaje de 1 a ' . MAX_MENSAJE . ' caracteres.';
        } else {
            $db->prepare('INSERT INTO avisos (agente, mensaje, creado_en) VALUES (?, ?, ?)')
               ->execute([$para === 'todos' ? null : $para, $mensaje, date('Y-m-d H:i:s')]);
            header('Location: admin.php?enviado=' . urlencode($para));   // evita reenvío al recargar
            exit;
        }
    }

    $recientes = $db->query('SELECT agente, mensaje, creado_en FROM avisos ORDER BY id DESC LIMIT 20')->fetchAll(PDO::FETCH_ASSOC);
} catch (Throwable $ex) {
    error_log('admin.php: ' . $ex->getMessage());
    $error = 'No se pudo abrir la base de avisos. Revisa que PHP tenga activo pdo_sqlite y que la carpeta notificaciones/datos permita escribir.';
    $recientes = [];
}

$nombre = fn($num) => $num === null ? 'Todos' : ($AGENTES[$num]['nombre'] ?? $num);
$enviado = $_GET['enviado'] ?? null;
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Administrador | Call Center Aficenter</title>
    <link rel="stylesheet" href="styles.css">
    <link rel="stylesheet" href="tailadmin-dashboard.css">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;600&family=Outfit:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="icon" type="image/x-icon" href="Afi.ico">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
</head>
<body>
    <header class="app-nav">
        <div class="app-brand">
            <img src="image/Icono_callcenter.png" alt="">
            <span>Call Center Aficenter</span>
        </div>
        <nav class="app-links" aria-label="Vista del call center">
            <a href="index.php">En vivo</a>
            <a href="index.php?vista=indicadores">Indicadores</a>
            <a href="admin.php" aria-current="page"><i class="fas fa-user-shield" aria-hidden="true"></i> Administrador</a>
        </nav>
    </header>

    <main class="analytics admin">
        <header class="analytics-header">
            <div>
                <h2>Avisos a los gestores</h2>
                <p>El mensaje le llega como notificación de Windows al PC del gestor en unos 10 segundos.</p>
            </div>
        </header>

        <?php if ($error): ?>
            <p class="admin-msg admin-error" role="alert"><i class="fas fa-circle-exclamation"></i> <?= $e($error) ?></p>
        <?php elseif ($enviado !== null): ?>
            <p class="admin-msg admin-ok" role="status"><i class="fas fa-circle-check"></i> Aviso enviado a <?= $e($enviado === 'todos' ? 'todos' : $nombre($enviado)) ?>.</p>
        <?php endif; ?>

        <div class="admin-grid">
            <form method="post" class="kpi-card admin-form">
                <label>Para
                    <select name="agente" required>
                        <option value="todos">Todos los gestores</option>
                        <?php foreach ($AGENTES as $num => $a): ?>
                            <option value="<?= $e($num) ?>" <?= ($_POST['agente'] ?? '') === (string)$num ? 'selected' : '' ?>>
                                <?= $e($a['nombre']) ?> · <?= $e($num) ?><?= $a['pc'] === '' ? ' (sin PC configurado)' : '' ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </label>
                <label>Mensaje
                    <textarea name="mensaje" rows="4" maxlength="<?= MAX_MENSAJE ?>" required
                              placeholder="Ej.: Hay muchas llamadas en cola, por favor conéctate"><?= $e($error ? ($_POST['mensaje'] ?? '') : '') ?></textarea>
                </label>
                <div class="admin-rapidos" aria-label="Mensajes rápidos">
                    <?php foreach (['Hay llamadas en cola, conéctate por favor 📞', 'Sal de la pausa y ponte disponible', 'Revisa tu correo, te envié información'] as $txt): ?>
                        <button type="button" class="admin-chip" data-texto="<?= $e($txt) ?>"><?= $e($txt) ?></button>
                    <?php endforeach; ?>
                </div>
                <button class="primary-button" type="submit"><i class="fas fa-paper-plane"></i> Enviar aviso</button>
            </form>

            <section class="kpi-card admin-historial">
                <h3>Últimos avisos enviados</h3>
                <?php if (!$recientes): ?>
                    <p>Todavía no se ha enviado ningún aviso.</p>
                <?php else: ?>
                    <ul>
                        <?php foreach ($recientes as $r): ?>
                            <li>
                                <span class="admin-para"><?= $e($nombre($r['agente'])) ?></span>
                                <span class="admin-texto"><?= $e($r['mensaje']) ?></span>
                                <time><?= $e(substr($r['creado_en'], 0, 10) === date('Y-m-d') ? substr($r['creado_en'], 11, 5) : substr($r['creado_en'], 0, 16)) ?></time>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                <?php endif; ?>
            </section>
        </div>
    </main>

    <script>
        // Mensajes rápidos: rellenan el campo de texto.
        document.querySelectorAll('.admin-chip').forEach(b => b.addEventListener('click', () => {
            const campo = document.querySelector('textarea[name="mensaje"]');
            campo.value = b.dataset.texto;
            campo.focus();
        }));
    </script>
</body>
</html>
