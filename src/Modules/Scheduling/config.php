<?php
// Atención presencial (turnos de admisiones en GCI). Solo se LEE la vista pública de turnos.
$TURNOS_URL = 'http://192.168.1.58/gci/admisiones/turnos_public_ajax.php';
$TURNOS_PAGINA = 'http://192.168.1.58/gci/admisiones/visualizar_turnos_public.php';

// El tablero pone el total en rojo con MÁS de estos pacientes sin atender (sumando los 3 pisos).
$PRESENCIAL_ALERTA = 5;

// Usuarios de GCI (columna "Admisiona") de los gestores del call center => nombre en el tablero.
// Deducidos de los nombres de Issabel (apellido + inicial): CONFIRMAR y completar los que falten.
$GESTORES_GCI = [
    'rodriguezl' => 'Luis',
    'castrok'    => 'Kelly',
    'ruanok'     => 'Karen',
    'diazn'      => 'Nicole',
];
