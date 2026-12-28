<?php
// Alarma de prueba del TV: el panel de administrador la prende/apaga y el tablero la lee cada segundo.
// Es un archivo en storage/; se apaga sola a los ALARMA_PRUEBA_MAX segundos por si nadie la detiene.
const ALARMA_PRUEBA_ARCHIVO = __DIR__ . '/../../../storage/alarma_prueba';
const ALARMA_PRUEBA_MAX = 300;

function alarmaPruebaActiva(): bool
{
    clearstatcache(true, ALARMA_PRUEBA_ARCHIVO);
    return is_file(ALARMA_PRUEBA_ARCHIVO) && time() - filemtime(ALARMA_PRUEBA_ARCHIVO) < ALARMA_PRUEBA_MAX;
}

function alarmaPruebaCambiar(bool $prender): void
{
    if ($prender) {
        file_put_contents(ALARMA_PRUEBA_ARCHIVO, date('Y-m-d H:i:s'));
    } elseif (is_file(ALARMA_PRUEBA_ARCHIVO)) {
        unlink(ALARMA_PRUEBA_ARCHIVO);
    }
}
