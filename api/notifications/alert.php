<?php
// Dice si a un agente hay que avisarle que se loguee / salga de pausa.
// Uso: alerta.php?pc=NOMBRE-PC   o   alerta.php?agente=1139   o   alerta.php (todos, para revisar)
header('Content-Type: application/json; charset=utf-8');
require_once __DIR__ . '/../../src/Config/database.php';
require __DIR__ . '/../../src/Modules/Notifications/config.php';
require_once __DIR__ . '/../../src/Modules/Notifications/avisos_db.php';

// Registro del PC para la lista "Equipos" del administrador (también los que no están en $AGENTES).
// Va aparte: si SQLite falla, el aviso sigue funcionando.
if (is_string($_GET['pc'] ?? null)) {
    try {
        registrarEquipo(avisosDb($AVISOS_DB), $_GET['pc'], is_string($_GET['usuario'] ?? null) ? $_GET['usuario'] : null, $_SERVER['REMOTE_ADDR'] ?? '');
    } catch (Throwable $e) {
        error_log('alert.php equipos: ' . $e->getMessage());
    }
}

try {
    mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
    $db = db();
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

    // Hora pico cerca (lunes a viernes): ventana desde $AVISO_PICO_ANTES min antes hasta $AVISO_PICO_DURA min.
    // ?simular_hora=HH:MM finge la hora actual, solo para pruebas del piloto.
    $ahora = isset($_GET['simular_hora']) ? (strtotime(date('Y-m-d ') . $_GET['simular_hora']) ?: time()) : time();
    $pico = null;
    if (date('N', $ahora) <= 5) {
        foreach ($HORAS_PICO as $h) {
            $falta = strtotime(date('Y-m-d ', $ahora) . $h) - $ahora;   // segundos hasta la hora pico (negativo = ya empezó)
            if ($falta <= 60 * $AVISO_PICO_ANTES && $falta > -60 * ($AVISO_PICO_DURA - $AVISO_PICO_ANTES)) {
                $pico = ['hora' => $h, 'falta_min' => (int)ceil($falta / 60)];
                break;
            }
        }
    }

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
        $notificar = ($nivel > 0 || $pico) && $estado === 'deslogueado';

        $titulo = $mensaje = $detalle = $tipo = null;
        if ($notificar && $nivel > 0) {   // la cola llena manda sobre la hora pico
            $tipo = 'cola';
            $titulo = "🚨 $espera llamadas en espera";
            $mensaje = "{$cfg['nombre']}, logueate en Issabel 📞";
            $detalle = $maxMin < 1 ? 'Acaban de entrar' : "La más antigua lleva $maxMin min esperando";
        } elseif ($notificar) {
            $tipo = 'pico';
            $hora12 = date('g:i a', strtotime($pico['hora']));
            $titulo = "⏰ Hora pico a las $hora12";
            $mensaje = "{$cfg['nombre']}, se acerca la hora pico: logueate en Issabel 📞";
            $detalle = $pico['falta_min'] > 0 ? "Empieza en {$pico['falta_min']} min" : "Empezó a las $hora12";
        }

        $salida[] = [
            'agente' => $r['number'],
            'nombre' => $cfg['nombre'],
            'estado' => $estado,
            'pausa' => $r['pausa'],
            'pausa_min' => $r['pausa_min'] === null ? null : (int)$r['pausa_min'],
            'notificar' => $notificar,
            'tipo' => $tipo,   // cola | pico: el PC elige color e ícono
            'titulo' => $titulo,
            'mensaje' => $mensaje,
            'detalle' => $detalle,
        ];
    }

    // Un módulo (PC) ya está atendido si cualquiera de sus agentes está logueado: no se le avisa.
    if (isset($_GET['pc']) && array_filter($salida, fn($a) => $a['estado'] !== 'deslogueado')) {
        foreach ($salida as &$a) { $a['notificar'] = false; $a['tipo'] = $a['titulo'] = $a['mensaje'] = $a['detalle'] = null; }
        unset($a);
    }

    // Avisos manuales del administrador para los agentes de este PC (puede haber varios en un PC
    // compartido) o para todos, posteriores a ?ultimo=ID. Solo si se pidió un PC o un agente concreto.
    // Va aparte: si SQLite falla, el aviso de login sigue funcionando.
    $avisos = [];
    if (isset($_GET['pc']) || isset($_GET['agente'])) {
        try {
            $marcas = implode(',', array_fill(0, count($pedidos), '?'));
            $q = avisosDb($AVISOS_DB)->prepare("SELECT id, agente, mensaje, creado_en, tipo FROM avisos
                WHERE id > ? AND creado_en >= ? AND (agente IS NULL OR agente IN ($marcas)) ORDER BY id");
            $q->execute([(int)($_GET['ultimo'] ?? 0), date('Y-m-d H:i:s', time() - 60 * $AVISOS_VIGENCIA_MIN), ...array_map('strval', $pedidos)]);
            foreach ($q as $a) {
                $avisos[] = [
                    'id' => (int)$a['id'],
                    'tipo' => $a['tipo'],   // color elegido en el panel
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
