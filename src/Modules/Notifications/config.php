<?php
// Configuración del piloto de notificaciones de login.
// La conexión a Issabel está en src/Config/database.php (datos en .env).

date_default_timezone_set('America/Bogota');

// Aviso automático: cuando hay estas llamadas en espera (o más), se avisa a los gestores
// de la lista que NO están logueados en Issabel. Se repite cada 2 minutos mientras siga igual.
$ALERTA_ESPERA = 7;

// Horas pico (lunes a viernes): desde $AVISO_PICO_ANTES minutos antes de cada una, y durante
// $AVISO_PICO_DURA minutos, se avisa a los gestores NO logueados (cada 2 min, hasta que se logueen).
// Sacadas de Issabel (promedio de 4 semanas por media hora, dic-2026): bloque alto de 8:00 a 11:30,
// repunte a las 10:30 mar-mié y subida después del almuerzo a las 15:00.
$HORAS_PICO = ['08:00', '10:30', '15:00'];
$AVISO_PICO_ANTES = 2;
$AVISO_PICO_DURA = 10;

// Módulos (puestos) que reciben el aviso, por número de agente de Issabel (los de la tabla "Llamadas por agente").
//   pc: nombre del equipo, el que muestra el comando `hostname` en ese PC. Vacío = todavía sin PC asignado.
$AGENTES = [
    '1106' => ['nombre' => 'Viviana', 'pc' => 'ASUS'],             // PRUEBA: su PC real es DESKTOP-K4557JG
    '1107' => ['nombre' => 'Dayana',  'pc' => ''],
    '1109' => ['nombre' => 'Módulo 3', 'pc' => 'modulo4'],          // Luna
    '1112' => ['nombre' => 'Módulo 2', 'pc' => 'DESKTOP-LEF610L'],
    '1127' => ['nombre' => 'Yorleny',  'pc' => ''],
    '1136' => ['nombre' => 'Módulo 4', 'pc' => 'DESKTOP-NPANO38'],
    '1138' => ['nombre' => 'Módulo 1', 'pc' => 'DESKTOP-0FKK9C8'],  // PC compartido con 1139
    '1139' => ['nombre' => 'Módulo 1', 'pc' => 'DESKTOP-0FKK9C8'],
];

// Avisos manuales del administrador: se guardan en SQLite (la BD de Issabel no se toca).
$AVISOS_DB = dirname(__DIR__, 3) . '/storage/avisos.sqlite';
$AVISOS_VIGENCIA_MIN = 10;   // un PC que se prende tarde solo recibe los avisos de los últimos N minutos

// Adónde lleva la notificación al hacer clic.
$URL_CONSOLA = 'https://192.168.1.150';
