<?php
// Configuración del piloto de notificaciones de login.
// Solo lectura sobre la BD de Issabel: aquí no se escribe nada.

date_default_timezone_set('America/Bogota');

$DB = [
    'host' => '192.168.1.150',
    'user' => 'Aficenter',
    'pass' => 'aficenter2341',
    'name' => 'call_center',
];

// Niveles de carga de la cola (llamadas en espera o minutos que lleva la más antigua).
$NIVELES = [
    1 => ['espera' => 3, 'minutos' => 3],
    2 => ['espera' => 6, 'minutos' => 8],
];

// Agentes del piloto, por número de agente de Issabel.
//   nivel: desde qué nivel de carga se le avisa.
//   tolerancia_pausa: minutos en pausa antes de avisarle (0 = avisar de una).
//   pc: nombre del equipo (hostname). Pendiente.
$AGENTES = [
    '1136' => ['nombre' => 'Kelly',  'rol' => 'fija',     'nivel' => 1, 'tolerancia_pausa' => 10, 'pc' => 'DESKTOP-NPANO38'],
    '1109' => ['nombre' => 'Luna',   'rol' => 'fija',     'nivel' => 1, 'tolerancia_pausa' => 10, 'pc' => ''],
    '1112' => ['nombre' => 'Karen',  'rol' => 'parcial',  'nivel' => 2, 'tolerancia_pausa' => 5,  'pc' => 'DESKTOP-LEF610L'],
    '1139' => ['nombre' => 'Luis',   'rol' => 'comodin',  'nivel' => 1, 'tolerancia_pausa' => 0,  'pc' => ''],
];

// Adónde lleva la notificación al hacer clic.
$URL_CONSOLA = 'https://192.168.1.150';
