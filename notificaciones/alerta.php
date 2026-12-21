<?php
// Dice si a un agente hay que avisarle que se loguee / salga de pausa.
// Uso: alerta.php?pc=NOMBRE-PC   o   alerta.php?agente=1139   o   alerta.php (todos, para revisar)
header('Content-Type: application/json; charset=utf-8');
require __DIR__ . '/config.php';

try {
    mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
    $db = new mysqli($DB['host'], $DB['user'], $DB['pass'], $DB['name']);
    $db->set_charset('utf8');

    // Carga de la cola ahora mismo.
    $cola = $db->query("SELECT COUNT(*) AS espera,
            COALESCE(MAX(TIMESTAMPDIFF(SECOND, datetime_entry_queue, NOW())), 0) AS max_seg
        FROM call_entry
        WHERE status = 'en-cola' AND datetime_entry_queue >= CURDATE()")->fetch_assoc();
    $espera = (int)$cola['espera'];
    $maxMin = intdiv((int)$cola['max_seg'], 60);
    if (isset($_GET['simular'])) $espera = (int)$_GET['simular']; // solo para pruebas del piloto

    // nivel 2 = cola en alerta (el PC lo muestra en rojo); 0 = normal.
    $nivel = $espera >= $ALERTA_ESPERA ? 2 : 0;

    // Qué agentes pedir.
    $pedidos = array_keys($AGENTES);
    if (isset($_GET['agente'])) {
        $pedidos = array_intersect($pedidos, [$_GET['agente']]);
    } elseif (isset($_GET['pc'])) {
        $pedidos = array_keys(array_filter($AGENTES, fn($a) => $a['pc'] !== '' && strcasecmp($a['pc'], $_GET['pc']) === 0));
    }
    if (!$pedidos) {
        echo json_encode(['error' => 'Agente o PC no configurado en el piloto']);
        exit;
    }

    // Estado de cada agente: sesión abierta hoy, pausa abierta, llamada en curso.
    $lista = implode(',', array_map(fn($n) => "'" . $db->real_escape_string($n) . "'", $pedidos));
    $res = $db->query("SELECT a.number,
            (SELECT MAX(s.datetime_init) FROM audit s
              WHERE s.id_agent = a.id AND s.id_break IS NULL AND s.datetime_end IS NULL
                AND s.datetime_init >= CURDATE()) AS sesion_desde,
            (SELECT b.name FROM audit p JOIN break b ON b.id = p.id_break
              WHERE p.id_agent = a.id AND p.datetime_end IS NULL AND p.datetime_init >= CURDATE()
              ORDER BY p.datetime_init DESC LIMIT 1) AS pausa,
            (SELECT TIMESTAMPDIFF(MINUTE, MAX(p.datetime_init), NOW()) FROM audit p
              WHERE p.id_agent = a.id AND p.id_break IS NOT NULL AND p.datetime_end IS NULL
                AND p.datetime_init >= CURDATE()) AS pausa_min,
            EXISTS (SELECT 1 FROM current_call_entry c WHERE c.id_agent = a.id) AS en_llamada
        FROM agent a WHERE a.number IN ($lista) AND a.estatus = 'A'");  // solo activos: Issabel guarda agentes dados de baja con el mismo número

    $salida = [];
    while ($r = $res->fetch_assoc()) {
        $cfg = $AGENTES[$r['number']];
        if (!$r['sesion_desde'])      $estado = 'deslogueado';
        elseif ($r['en_llamada'])     $estado = 'en llamada';
        elseif ($r['pausa'])          $estado = 'en pausa';
        else                          $estado = 'disponible';

        // Solo a los que no están logueados (los que están en pausa no reciben aviso automático).
        $notificar = $nivel > 0 && $estado === 'deslogueado';

        $titulo = $mensaje = $detalle = null;
        if ($notificar) {
            $titulo = "🚨 $espera llamadas en espera";
            $mensaje = "{$cfg['nombre']}, logueate en Issabel 📞";
            $detalle = $maxMin < 1 ? 'Acaban de entrar' : "La más antigua lleva $maxMin min esperando";
        }

        $salida[] = [
            'agente' => $r['number'],
            'nombre' => $cfg['nombre'],
            'estado' => $estado,
            'pausa' => $r['pausa'],
            'pausa_min' => $r['pausa_min'] === null ? null : (int)$r['pausa_min'],
            'notificar' => $notificar,
            'titulo' => $titulo,
            'mensaje' => $mensaje,
            'detalle' => $detalle,
        ];
    }

    // Avisos manuales del administrador para este agente (o para todos), posteriores a ?ultimo=ID.
    // Va aparte: si SQLite falla, el aviso de login sigue funcionando.
    $avisos = [];
    if (count($pedidos) === 1) {
        try {
            require_once __DIR__ . '/avisos_db.php';
            $q = avisosDb($AVISOS_DB)->prepare('SELECT id, agente, mensaje, creado_en FROM avisos
                WHERE id > ? AND creado_en >= ? AND (agente IS NULL OR agente = ?) ORDER BY id');
            $q->execute([(int)($_GET['ultimo'] ?? 0), date('Y-m-d H:i:s', time() - 60 * $AVISOS_VIGENCIA_MIN), reset($pedidos)]);
            foreach ($q as $a) {
                $avisos[] = [
                    'id' => (int)$a['id'],
                    'titulo' => '📢 Mensaje de coordinación',
                    'mensaje' => $a['mensaje'],
                    'detalle' => 'Enviado a las ' . substr($a['creado_en'], 11, 5) . ($a['agente'] === null ? ' · para todos' : ''),
                ];
            }
        } catch (Throwable $e) {
            error_log('alerta.php avisos: ' . $e->getMessage());
        }
    }

    echo json_encode([
        'hora' => date('H:i:s'),
        'cola' => ['espera' => $espera, 'max_min' => $maxMin, 'nivel' => $nivel],
        'url' => $URL_CONSOLA,
        'agentes' => $salida,
        'avisos' => $avisos,
    ], JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
} catch (Throwable $e) {
    http_response_code(500);
    echo json_encode(['error' => 'No se pudo consultar Issabel']);
    error_log('alerta.php: ' . $e->getMessage());
}
