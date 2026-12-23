const filter = document.getElementById('kpi-filter');
const inputs = document.getElementById('kpi-inputs');
const status = document.getElementById('kpi-status');
const hourChart = document.getElementById('kpi-hours');
const count = new Intl.NumberFormat('es-CO');
const currency = new Intl.NumberFormat('es-CO', { style: 'currency', currency: 'COP' });
const dateFormat = new Intl.DateTimeFormat('sv-SE', { timeZone: 'America/Bogota' });
const notes = Object.fromEntries(
    Array.from(document.querySelectorAll('[id^="note-"]'), node => [node.id.slice(5), node.textContent])
);

let currentData = null;
let request = null;

function time(value) {
    if (value === null) return '—';
    const seconds = Math.round(value);
    const parts = [Math.floor(seconds / 3600), Math.floor(seconds / 60) % 60, seconds % 60];
    return parts.map(part => String(part).padStart(2, '0')).join(':');
}

function metric(key, value, note = notes[key]) {
    document.getElementById('metric-' + key).textContent = value;
    document.getElementById('note-' + key).textContent = note;
}

function input(key) {
    const field = inputs.elements.namedItem(key);
    return field.value !== '' && field.validity.valid && Number.isFinite(field.valueAsNumber)
        ? field.valueAsNumber
        : null;
}

function percentage(numerator, denominator) {
    return denominator > 0 ? count.format(Math.round(1000 * numerator / denominator) / 10) + ' %' : '—';
}

function updateEstimates() {
    if (!currentData) return;

    const ivr = input('ivr');
    const managed = currentData.gestionadas + (ivr ?? 0);
    metric('gestionadas', count.format(managed),
        count.format(currentData.gestionadas) + ' por agente · IVR: ' + (ivr === null ? 'sin dato' : count.format(ivr)));

    const cost = input('costo');
    metric('cpc', cost !== null && managed > 0 ? currency.format(cost / managed) : '—',
        ivr === null ? 'Costo de las llamadas gestionadas por agente ÷ llamadas por agente.' : 'Costo de gestión ÷ llamadas por agente y por IVR.');

    const calls = input('manejadas');
    const talk = input('conversacion');
    const hold = input('retencion');
    const after = input('posterior');
    const handle = [talk, hold, after].every(value => value !== null) ? talk + hold + after : null;
    metric('aht', handle !== null && calls > 0 ? time(60 * handle / calls) : '—');

    const work = input('trabajadas');
    metric('utilizacion', handle !== null && work > 0 ? percentage(handle, work * 60) : '—');

    const available = input('disponibles');
    const paid = input('pagadas');
    const adherence = handle !== null && available !== null && paid > 0
        ? percentage(handle + available, paid * 60)
        : '—';
    metric('adherencia', adherence);
}

function render(data) {
    const peak = Math.max(...data.horas);
    const peakHours = data.horas.flatMap((total, index) => total === peak ? [index] : []);
    const hourLabel = hour => String(hour).padStart(2, '0') + ':00';
    metric('pico', peak > 0 ? hourLabel(peakHours[0]) : '—',
        peak > 0
            ? count.format(peak) + ' entrantes' + (peakHours.length > 1 ? ' · ' + peakHours.length + ' franjas empatadas' : '')
            : notes.pico);
    metric('esperaMaxima', time(data.esperaMaxima));
    metric('duracionMedia', time(data.duracionMedia), count.format(data.duracionMuestra) + ' llamadas con duración registrada.');
    metric('asa', time(data.asa), count.format(data.asaMuestra) + ' llamadas contestadas con espera registrada.');
    metric('repetidas', percentage(data.repetidas, data.entrantes),
        count.format(data.repetidas) + ' de ' + count.format(data.entrantes) + ' entrantes · ' + count.format(data.repetidasElegibles) + ' identificables.');

    hourChart.replaceChildren(...data.horas.map((total, index) => {
        const item = document.createElement('div');
        item.className = 'traffic-hour';
        const value = document.createElement('span');
        value.textContent = count.format(total);
        const bar = document.createElement('div');
        bar.className = 'traffic-bar' + (peak > 0 && total === peak ? ' traffic-peak' : '');
        bar.style.setProperty('--bar', (peak > 0 ? 100 * total / peak : 0) + '%');
        const label = document.createElement('span');
        label.textContent = hourLabel(index);
        item.append(value, bar, label);
        return item;
    }));
    updateEstimates();
}

async function load(event) {
    event?.preventDefault();
    request?.abort();
    request = new AbortController();
    const controller = request;
    const params = new URLSearchParams(new FormData(filter));
    params.set('vista', 'indicadores');
    currentData = null;
    inputs.reset();
    Object.keys(notes).forEach(key => metric(key, '—'));
    hourChart.replaceChildren();
    status.textContent = 'Consultando llamadas…';
    try {
        const response = await fetch('api/kpi/dashboard.php?' + params, {
            signal: controller.signal,
            cache: 'no-store'
        });
        const data = await response.json();
        if (!response.ok) throw new Error(data.error || 'La consulta no está disponible.');
        if (request !== controller) return;
        currentData = data;
        render(data);
        status.textContent = count.format(data.entrantes) + ' llamadas entrantes en el período';
    } catch (error) {
        if (error.name !== 'AbortError' && request === controller) {
            status.textContent = error instanceof SyntaxError ? 'La consulta no está disponible.' : error.message;
        }
    }
}

filter.elements.desde.value = filter.elements.hasta.value = dateFormat.format(new Date());
filter.elements.desde.max = filter.elements.hasta.max = filter.elements.hasta.value;
filter.addEventListener('submit', load);
inputs.addEventListener('submit', event => event.preventDefault());
inputs.addEventListener('input', updateEstimates);
load();

