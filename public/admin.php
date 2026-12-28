<?php
// Panel de administrador: enviar avisos manuales a los PC de los gestores del piloto.
// Los avisos se guardan en SQLite (storage/avisos.sqlite); los recoge aviso_agente.ps1.
// Sin login por decisión del piloto: cualquiera en la red que abra esta página puede enviar avisos.
require __DIR__ . '/../src/Modules/Notifications/config.php';
require __DIR__ . '/../src/Modules/Notifications/avisos_db.php';
require_once __DIR__ . '/../src/Config/database.php';
require_once __DIR__ . '/../src/Modules/Calls/avatares.php';
require_once __DIR__ . '/../src/Modules/Kpi/alarma_prueba.php';

const MAX_MENSAJE = 250;
// Colores de tarjeta que se pueden elegir (los mismos de los avisos automáticos).
const COLORES = ['manual' => 'Verde · informativo', 'pico' => 'Azul · recordatorio', 'cola' => 'Rosado · urgente'];
$e = fn($s) => htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8');
$error = null;

try {
    $db = avisosDb($AVISOS_DB);

    // Botón "Probar alarma del TV": prende o apaga la alarma de prueba (la lee el tablero cada segundo).
    if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['alarma'])) {
        alarmaPruebaCambiar($_POST['alarma'] === 'prender');
        header('Location: admin.php');
        exit;
    }

    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $para = (string)($_POST['agente'] ?? '');
        $mensaje = trim((string)($_POST['mensaje'] ?? ''));
        $tipo = (string)($_POST['tipo'] ?? 'manual');
        if ($para !== 'todos' && !isset($AGENTES[$para])) {
            $error = 'Elige a quién enviar el aviso.';
        } elseif (!isset(COLORES[$tipo])) {
            $error = 'Elige el color de la tarjeta.';
        } elseif ($mensaje === '' || mb_strlen($mensaje) > MAX_MENSAJE) {
            $error = 'Escribe un mensaje de 1 a ' . MAX_MENSAJE . ' caracteres.';
        } else {
            $db->prepare('INSERT INTO avisos (agente, mensaje, creado_en, tipo) VALUES (?, ?, ?, ?)')
               ->execute([$para === 'todos' ? null : $para, $mensaje, date('Y-m-d H:i:s'), $tipo]);
            header('Location: admin.php?enviado=' . urlencode($para));   // evita reenvío al recargar
            exit;
        }
    }

    $recientes = $db->query('SELECT agente, mensaje, creado_en, tipo FROM avisos ORDER BY id DESC LIMIT 20')->fetchAll(PDO::FETCH_ASSOC);
} catch (Throwable $ex) {
    error_log('admin.php: ' . $ex->getMessage());
    $error = 'No se pudo abrir la base de avisos. Revisa que PHP tenga activo pdo_sqlite y que la carpeta storage permita escribir.';
    $recientes = [];
}

// Nombre completo de cada extensión, desde Issabel (solo lectura). Si Issabel no responde, se usa el de config.php.
$nombresIssabel = [];
try {
    $issabel = db();
    $issabel->set_charset('utf8');
    $lista = implode(',', array_map(fn($n) => "'" . $issabel->real_escape_string((string)$n) . "'", array_keys($AGENTES)));
    foreach ($issabel->query("SELECT number, name FROM agent WHERE estatus = 'A' AND number IN ($lista)") as $r) {
        $nombresIssabel[$r['number']] = mb_convert_case(preg_replace('/\s+/', ' ', trim((string)$r['name'])), MB_CASE_TITLE, 'UTF-8');   // igual que en el tablero
    }
} catch (Throwable $ex) {
    error_log('admin.php nombres Issabel: ' . $ex->getMessage());
}
$nombre = fn($num) => $num === null ? 'Todos' : ($nombresIssabel[$num] ?? $AGENTES[$num]['nombre'] ?? $num);
// Foto + nombre + "Módulo · extensión" de un gestor.
$persona = fn($num) => '<span class="admin-gestor"><img class="avatar" src="' . $e(avatar_url((string)$num)) . '" alt="">'
    . '<span><b>' . $e($nombre((string)$num)) . '</b><small>'
    . $e(str_starts_with($AGENTES[$num]['nombre'] ?? '', 'Módulo') ? $AGENTES[$num]['nombre'] . ' · ' . $num : 'Ext. ' . $num) . '</small></span></span>';
$enviado = $_GET['enviado'] ?? null;

// Equipos: cada PC con el programa de avisos llama al servidor cada ~10 s; aquí se ve su último contacto.
// También salen los PC asignados en config.php que nunca se han conectado.
const EN_LINEA_SEG = 30;
function equiposHtml(?PDO $db, array $AGENTES, callable $e, callable $persona): string
{
    $gestor = [];   // nombre de PC en minúsculas => extensiones asignadas (un PC puede ser compartido)
    foreach ($AGENTES as $num => $a) {
        if ($a['pc'] !== '') $gestor[strtolower($a['pc'])][] = $num;
    }
    $filas = $db ? $db->query('SELECT pc, ip, usuario, visto_en FROM equipos ORDER BY visto_en DESC')->fetchAll(PDO::FETCH_ASSOC) : [];
    $vistos = array_map(fn($f) => strtolower($f['pc']), $filas);
    foreach ($AGENTES as $a) {
        if ($a['pc'] !== '' && !in_array(strtolower($a['pc']), $vistos, true)) {
            $filas[] = ['pc' => $a['pc'], 'ip' => null, 'usuario' => null, 'visto_en' => null];
        }
    }

    $enLinea = 0;
    $html = '';
    foreach ($filas as $f) {
        $seg = $f['visto_en'] ? time() - strtotime($f['visto_en']) : null;
        if ($seg !== null && $seg <= EN_LINEA_SEG) {
            $enLinea++;
            [$clase, $icono, $estado] = ['estado-llamada', 'fa-circle-check', 'En línea'];
        } elseif ($seg !== null) {
            [$clase, $icono, $estado] = ['estado-pausa', 'fa-plug', 'Sin señal'];
        } else {
            [$clase, $icono, $estado] = ['estado-desconectado', 'fa-circle-question', 'Nunca conectado'];
        }
        $cuando = match (true) {
            $seg === null => '—',
            $seg < 60 => "hace $seg s",
            $seg < 3600 => 'hace ' . intdiv($seg, 60) . ' min',
            substr($f['visto_en'], 0, 10) === date('Y-m-d') => 'hoy ' . substr($f['visto_en'], 11, 5),
            default => substr($f['visto_en'], 0, 16),
        };
        $quien = $gestor[strtolower($f['pc'])] ?? null;
        $html .= '<tr' . ($seg === null || $seg > EN_LINEA_SEG ? ' class="fila-desconectado"' : '') . '>'
            . "<td><span class='estado $clase'><i class='fas $icono'></i><b>$estado</b></span></td>"
            . '<td><b>' . $e($f['pc']) . '</b></td>'
            . '<td>' . ($quien ? implode('', array_map($persona, $quien)) : '<span class="admin-sin">Sin asignar</span>') . '</td>'
            . '<td>' . $e($f['usuario'] ?? '—') . '</td>'
            . '<td>' . $e($f['ip'] ?? '—') . '</td>'
            . '<td>' . $e($cuando) . '</td></tr>';
    }
    if ($html === '') {
        $html = '<tr><td colspan="6">Ningún PC se ha conectado todavía.</td></tr>';
    }
    return '<h3>Equipos <span class="admin-cuenta">' . $enLinea . ' en línea de ' . count($filas) . '</span></h3>'
        . '<div class="table-scroll"><table><thead><tr><th>Estado</th><th>PC</th><th>Gestor</th><th>Usuario de Windows</th><th>IP</th><th>Último contacto</th></tr></thead>'
        . '<tbody>' . $html . '</tbody></table></div>';
}

// La página pide solo esta parte cada 10 s para refrescar la lista sin recargar el formulario.
if (isset($_GET['equipos'])) {
    echo equiposHtml($db ?? null, $AGENTES, $e, $persona);
    exit;
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Administrador | Call Center Aficenter</title>
    <link rel="stylesheet" href="assets/css/styles.css?v=<?= filemtime(__DIR__ . "/assets/css/styles.css") ?>">
    <link rel="stylesheet" href="assets/css/tailadmin-dashboard.css?v=<?= filemtime(__DIR__ . "/assets/css/tailadmin-dashboard.css") ?>">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;600&family=Outfit:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="icon" type="image/x-icon" href="assets/img/Afi.ico">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
</head>
<body>
    <header class="app-nav">
        <div class="app-brand">
            <img src="assets/img/Icono_callcenter.png" alt="">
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
            <?php $alarmaOn = alarmaPruebaActiva(); ?>
            <form method="post" class="admin-alarma">
                <button type="submit" name="alarma" value="<?= $alarmaOn ? 'apagar' : 'prender' ?>"
                        class="primary-button<?= $alarmaOn ? ' admin-alarma-on' : '' ?>" aria-pressed="<?= $alarmaOn ? 'true' : 'false' ?>">
                    <i class="fas <?= $alarmaOn ? 'fa-volume-xmark' : 'fa-volume-high' ?>" aria-hidden="true"></i>
                    <?= $alarmaOn ? 'Detener alarma del TV' : 'Probar alarma del TV' ?>
                </button>
                <small><?= $alarmaOn ? 'Sonando en el TV · se apaga sola a los 5 min' : 'Suena en el TV del tablero en 1–2 segundos' ?></small>
            </form>
        </header>

        <?php if ($error): ?>
            <p class="admin-msg admin-error" role="alert"><i class="fas fa-circle-exclamation"></i> <?= $e($error) ?></p>
        <?php elseif ($enviado !== null): ?>
            <p class="admin-msg admin-ok" role="status"><i class="fas fa-circle-check"></i> Aviso enviado a <?= $e($enviado === 'todos' ? 'todos' : $nombre($enviado)) ?>.</p>
        <?php endif; ?>

        <div class="admin-grid">
            <form method="post" class="kpi-card admin-form">
                <fieldset class="admin-destinos">
                    <legend>Para</legend>
                    <?php $elegido = $_POST['agente'] ?? 'todos'; ?>
                    <label class="admin-destino">
                        <input type="radio" name="agente" value="todos" <?= $elegido === 'todos' ? 'checked' : '' ?> required>
                        <span class="admin-gestor"><span class="avatar admin-todos"><i class="fas fa-users" aria-hidden="true"></i></span><span><b>Todos</b><small>los gestores</small></span></span>
                    </label>
                    <?php foreach ($AGENTES as $num => $a): ?>
                        <label class="admin-destino<?= $a['pc'] === '' ? ' admin-sin-pc' : '' ?>" title="<?= $a['pc'] === '' ? 'Sin PC configurado' : $e($a['pc']) ?>">
                            <input type="radio" name="agente" value="<?= $e($num) ?>" <?= $elegido === (string)$num ? 'checked' : '' ?>>
                            <?= $persona($num) ?>
                        </label>
                    <?php endforeach; ?>
                </fieldset>
                <label>Mensaje
                    <textarea name="mensaje" rows="4" maxlength="<?= MAX_MENSAJE ?>" required
                              placeholder="Ej.: Hay muchas llamadas en cola, por favor conéctate"><?= $e($error ? ($_POST['mensaje'] ?? '') : '') ?></textarea>
                </label>
                <fieldset class="admin-colores">
                    <legend>Color de la tarjeta</legend>
                    <?php $color = $_POST['tipo'] ?? 'manual'; ?>
                    <?php foreach (COLORES as $valor => $texto): ?>
                        <label class="admin-color admin-color-<?= $valor ?>">
                            <input type="radio" name="tipo" value="<?= $valor ?>" <?= $color === $valor ? 'checked' : '' ?>>
                            <span class="admin-color-punto" aria-hidden="true"></span> <?= $e($texto) ?>
                        </label>
                    <?php endforeach; ?>
                </fieldset>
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
                                <?= $r['agente'] === null ? '<span class="admin-gestor"><span class="avatar admin-todos"><i class="fas fa-users" aria-hidden="true"></i></span><span><b>Todos</b></span></span>' : $persona($r['agente']) ?>
                                <span class="admin-texto"><span class="admin-color-punto admin-color-<?= $e($r['tipo']) ?>" title="<?= $e(COLORES[$r['tipo']] ?? '') ?>"></span> <?= $e($r['mensaje']) ?></span>
                                <time><?= $e(substr($r['creado_en'], 0, 10) === date('Y-m-d') ? substr($r['creado_en'], 11, 5) : substr($r['creado_en'], 0, 16)) ?></time>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                <?php endif; ?>
            </section>
        </div>

        <section class="kpi-card operation-table admin-equipos" id="equipos" aria-live="polite">
            <?= equiposHtml($db ?? null, $AGENTES, $e, $persona) ?>
        </section>
    </main>

    <script>
        // Mensajes rápidos: rellenan el campo de texto.
        document.querySelectorAll('.admin-chip').forEach(b => b.addEventListener('click', () => {
            const campo = document.querySelector('textarea[name="mensaje"]');
            campo.value = b.dataset.texto;
            campo.focus();
        }));

        // Lista de equipos: se refresca sola cada 10 s.
        setInterval(() => fetch('admin.php?equipos=1', { cache: 'no-store' })
            .then(r => r.ok ? r.text() : Promise.reject())
            .then(html => { document.getElementById('equipos').innerHTML = html; })
            .catch(() => {}), 10000);
    </script>
</body>
</html>
