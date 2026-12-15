<?php
$indicadores = [
    'gestionadas' => ['Llamadas gestionadas', 'Contestadas por agente. El IVR requiere su propio conteo.'],
    'cpc' => ['Costo por llamada', 'Costo del período dividido entre las llamadas gestionadas.'],
    'pico' => ['Tráfico en hora pico', 'Hora del día con mayor volumen de entradas a cola.'],
    'esperaMaxima' => ['Mayor tiempo de espera', 'Espera máxima en cola entre las llamadas contestadas.'],
    'duracionMedia' => ['Duración media de las llamadas', 'Duración registrada de las llamadas terminadas.'],
    'repetidas' => ['Llamadas repetidas', 'Mismo número y motivo en los 7 días anteriores.'],
    'utilizacion' => ['Utilización de agentes', 'Horas de gestión divididas entre las horas de trabajo.'],
    'adherencia' => ['Cumplimiento del horario', 'Estimación con tiempo de procesamiento y disponibilidad sobre horas pagadas.'],
    'asa' => ['Velocidad media de respuesta', 'Espera media en cola de las llamadas contestadas.'],
    'aht' => ['Tiempo promedio de manejo', 'Conversación, retención y trabajo posterior por llamada.'],
];
$entradas = [
    'ivr' => ['Llamadas resueltas por IVR', '1'],
    'costo' => ['Costo total de gestión (COP)', '0.01'],
    'trabajadas' => ['Horas de trabajo del equipo', '0.01'],
    'pagadas' => ['Horas pagadas del equipo', '0.01'],
    'disponibles' => ['Minutos disponibles', '0.01'],
    'conversacion' => ['Minutos de conversación', '0.01'],
    'retencion' => ['Minutos de retención tras contestar', '0.01'],
    'posterior' => ['Minutos de trabajo posterior', '0.01'],
    'manejadas' => ['Llamadas incluidas en esos tiempos', '1'],
];
?>
<main class="analytics">
    <header class="analytics-header">
        <div>
            <h2>Indicadores del call center</h2>
            <p>Consulta resultados por período y entidad.</p>
        </div>
        <form id="kpi-filter" class="kpi-filter">
            <label>Desde <input type="date" name="desde" required></label>
            <label>Hasta <input type="date" name="hasta" required></label>
            <label>Entidad
                <select name="entidad">
                    <option value="todas">Todas</option>
                    <option value="arl">ARL</option>
                    <option value="comfenalco">Comfenalco</option>
                    <option value="emcali">Emcali</option>
                </select>
            </label>
            <button class="primary-button" type="submit">Consultar</button>
        </form>
    </header>
    <p id="kpi-status" class="analytics-status" role="status"></p>
    <section class="analytics-grid" aria-label="Resultados">
        <?php foreach ($indicadores as $key => [$title, $note]): ?>
            <article class="kpi-card analytics-card">
                <h3><?= $title ?></h3>
                <strong id="metric-<?= $key ?>">—</strong>
                <p id="note-<?= $key ?>"><?= $note ?></p>
            </article>
        <?php endforeach; ?>
    </section>
    <section class="kpi-card analytics-traffic">
        <h3>Tráfico por hora de entrada</h3>
        <p>Volumen acumulado en el período · hora de Colombia</p>
        <div class="traffic-scroll"><div id="kpi-hours" class="traffic-grid"></div></div>
    </section>
    <details class="kpi-card analytics-inputs">
        <summary>Datos complementarios del período</summary>
        <p>Ingresa totales para la entidad y las fechas consultadas. Los valores se usan en esta consulta.</p>
        <form id="kpi-inputs">
            <?php foreach ($entradas as $key => [$label, $step]): ?>
                <label><?= $label ?> <input type="number" name="<?= $key ?>" min="0" step="<?= $step ?>" placeholder="Sin dato"></label>
            <?php endforeach; ?>
        </form>
    </details>
</main>

