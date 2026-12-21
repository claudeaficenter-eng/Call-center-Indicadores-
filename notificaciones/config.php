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

// Aviso automático: cuando hay estas llamadas en espera (o más), se avisa a los gestores
// de la lista que NO están logueados en Issabel. Se repite cada 2 minutos mientras siga igual.
$ALERTA_ESPERA = 7;

// Gestores que reciben el aviso, por número de agente de Issabel (los de la tabla "Llamadas por agente").
//   pc: nombre del equipo, el que muestra el comando `hostname` en ese PC. Vacío = todavía sin PC asignado.
$AGENTES = [
    '1106' => ['nombre' => 'Viviana', 'pc' => 'ASUS'],             // PRUEBA: su PC real es DESKTOP-K4557JG
    '1107' => ['nombre' => 'Dayana',  'pc' => ''],
    '1109' => ['nombre' => 'Luna',    'pc' => 'modulo4'],          // "LINA" en la lista de PCs: confirmar que es Luna
    '1112' => ['nombre' => 'Karen',   'pc' => 'DESKTOP-LEF610L'],
    '1127' => ['nombre' => 'Yorleny', 'pc' => ''],
    '1136' => ['nombre' => 'Kelly',   'pc' => 'DESKTOP-NPANO38'],
    '1138' => ['nombre' => 'Jessica', 'pc' => ''],
    '1139' => ['nombre' => 'Luis',    'pc' => 'DESKTOP-OFKK9C8'],
];

// Avisos manuales del administrador: se guardan en SQLite (la BD de Issabel no se toca).
$AVISOS_DB = __DIR__ . '/datos/avisos.sqlite';
$AVISOS_VIGENCIA_MIN = 10;   // un PC que se prende tarde solo recibe los avisos de los últimos N minutos

// Adónde lleva la notificación al hacer clic.
$URL_CONSOLA = 'https://192.168.1.150';
