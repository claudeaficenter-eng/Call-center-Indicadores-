<?php $vistaIndicadores = ($_GET["vista"] ?? "") === "indicadores"; ?>
<!DOCTYPE html>
<html lang="es">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= $vistaIndicadores ? "Indicadores" : "En vivo" ?> | Call Center Aficenter</title>
    <link rel="stylesheet" href="assets/css/styles.css?v=<?= filemtime(__DIR__ . "/assets/css/styles.css") ?>">
    <link rel="stylesheet" href="assets/css/tailadmin-dashboard.css?v=<?= filemtime(__DIR__ . "/assets/css/tailadmin-dashboard.css") ?>">
    <!-- Enlace al archivo CSS externo -->
    <?php if (!$vistaIndicadores): ?><script src="https://code.jquery.com/jquery-3.6.0.min.js"></script><?php endif; ?>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;600&family=Outfit:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel='icon' type='image/x-icon' href='assets/img/Afi.ico'>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <style>
        /* Para que la transición de opacidad funcione en todo el documento */
        body {
            transition: opacity 1s ease;
        }
    </style>
    <?php if (!$vistaIndicadores): ?>
    <script>
        $(document).ready(function () {
            let arlAlertActive = false;
            let audioUnlocked = false;
            let pollingStarted = false;
            let isArlAlertPlaying = false;
            let startupSoundPlaying = false;
            let pendingArlAlert = false;
            let startupSoundPlayed = false;
            let isAudioInitInProgress = false;
            let autoAudioRetryCount = 0;
            const maxAutoAudioRetries = 12;
            const ARL_ALERT_START_THRESHOLD = 2;
            const ARL_ALERT_STOP_THRESHOLD = 2;
            let resumeAudioRetryTimer = null;
            let pageWasBackgrounded = false;
            let startupOverlayDismissed = false;
            let overlayInteractionHandled = false;

            function buildAlertPlayer() {
                const arlAlertPlayer = document.getElementById('arlAlertSound');

                if (!arlAlertPlayer) {
                    return null;
                }

                if (arlAlertPlayer.dataset.bound === '1') {
                    return arlAlertPlayer;
                }

                arlAlertPlayer.addEventListener('ended', function () {
                    isArlAlertPlaying = false;

                    if (pendingArlAlert || arlAlertActive) {
                        pendingArlAlert = false;
                        playArlAlert();
                    }
                });

                arlAlertPlayer.addEventListener('error', function () {
                    isArlAlertPlaying = false;
                    console.log("No se pudo reproducir la alerta de ARL.");
                });

                arlAlertPlayer.dataset.bound = '1';
                return arlAlertPlayer;
            }

            function updateStartupOverlay(needsInteraction) {
                const overlay = document.getElementById('startupOverlay');
                if (!overlay) {
                    return;
                }

                if (startupOverlayDismissed) {
                    overlay.style.display = 'none';
                    return;
                }

                overlay.style.display = needsInteraction ? 'flex' : 'none';
            }

            function isManagedAudioPlaying() {
                return startupSoundPlaying || isArlAlertPlaying;
            }

            function resetAudioElements() {
                const startupAudio = document.getElementById('startupSound');
                const alertAudio = document.getElementById('arlAlertSound');

                [startupAudio, alertAudio].forEach(function (audio) {
                    if (!audio) {
                        return;
                    }

                    try {
                        audio.pause();
                    } catch (error) {
                        console.log("No se pudo pausar el audio al rearmarlo:", error);
                    }

                    audio.currentTime = 0;
                    audio.load();
                });

                isArlAlertPlaying = false;
                startupSoundPlaying = false;
            }

            function markAudioAsLocked() {
                audioUnlocked = false;
                isAudioInitInProgress = false;
                resetAudioElements();
            }

            function resumeAudioAfterWake() {
                if (!pageWasBackgrounded) {
                    return;
                }

                if (isManagedAudioPlaying()) {
                    if (resumeAudioRetryTimer) {
                        clearTimeout(resumeAudioRetryTimer);
                    }

                    resumeAudioRetryTimer = setTimeout(function () {
                        resumeAudioAfterWake();
                    }, 1000);
                    return;
                }

                pageWasBackgrounded = false;
                markAudioAsLocked();

                if (resumeAudioRetryTimer) {
                    clearTimeout(resumeAudioRetryTimer);
                }

                resumeAudioRetryTimer = setTimeout(function () {
                    initAudio(false).then(function () {
                        if (audioUnlocked && (arlAlertActive || pendingArlAlert)) {
                            pendingArlAlert = false;
                            playArlAlert();
                        }
                    });
                }, 300);
            }

            async function unlockAudio(allowPartialUnlock) {
                const startupAudio = document.getElementById('startupSound');
                const alertAudio = buildAlertPlayer();

                if (audioUnlocked || isAudioInitInProgress || !startupAudio || !alertAudio) {
                    return audioUnlocked;
                }

                isAudioInitInProgress = true;

                try {
                    startupAudio.muted = true;
                    await startupAudio.play();
                    startupAudio.pause();
                    startupAudio.currentTime = 0;
                    startupAudio.muted = false;
                } catch (error) {
                    startupAudio.muted = false;
                    console.log("No se pudo desbloquear audio de inicio:", error);
                    isAudioInitInProgress = false;
                    updateStartupOverlay(true);
                    return false;
                }

                try {
                    alertAudio.muted = true;
                    await alertAudio.play();
                    alertAudio.pause();
                    alertAudio.currentTime = 0;
                    alertAudio.muted = false;
                } catch (error) {
                    alertAudio.muted = false;
                    console.log("No se pudo precargar el audio de alerta:", error);

                    if (!allowPartialUnlock) {
                        isAudioInitInProgress = false;
                        updateStartupOverlay(true);
                        return false;
                    }
                }

                audioUnlocked = true;
                isAudioInitInProgress = false;
                startupOverlayDismissed = true;
                updateStartupOverlay(false);
                return true;
            }

            function playStartupSound() {
                const startupAudio = document.getElementById('startupSound');

                if (!audioUnlocked || !startupAudio || startupSoundPlayed) {
                    return;
                }

                startupSoundPlaying = true;
                startupSoundPlayed = true;
                startupAudio.currentTime = 0;
                startupAudio.play().catch(function (error) {
                    startupSoundPlaying = false;
                    startupSoundPlayed = false;
                    console.log("Error al reproducir el sonido de inicio:", error);
                });
            }

            function playArlAlert() {
                if (!audioUnlocked) {
                    console.log("Audio aun no desbloqueado");
                    return;
                }

                const alertAudio = buildAlertPlayer();

                if (!alertAudio) {
                    return;
                }

                if (startupSoundPlaying) {
                    pendingArlAlert = true;
                    return;
                }

                if (isArlAlertPlaying) {
                    pendingArlAlert = true;
                    return;
                }

                isArlAlertPlaying = true;
                pendingArlAlert = false;
                alertAudio.currentTime = 0;
                alertAudio.play()
                    .then(function () {
                        console.log("Alarma sonando");
                    })
                    .catch(function (error) {
                        isArlAlertPlaying = false;
                        pendingArlAlert = arlAlertActive;
                        markAudioAsLocked();
                        console.log("Error al reproducir la alerta de ARL:", error);
                        updateStartupOverlay(true);
                    });
            }

            function requestFullScreen() {
                const el = document.documentElement;

                if (el.requestFullscreen) {
                    el.requestFullscreen().catch(function (error) {
                        console.log("No se pudo activar pantalla completa:", error);
                    });
                    return;
                }

                if (el.webkitRequestFullscreen) {
                    el.webkitRequestFullscreen();
                    return;
                }

                if (el.msRequestFullscreen) {
                    el.msRequestFullscreen();
                }
            }

            function checkArlAlert() {
                const arlBox = document.querySelector('[data-alerta-arl]');
                const totalBox = document.querySelector('[data-alerta-total]');

                if (!arlBox && !totalBox) {
                    return;
                }

                // Suena con más de 2 llamadas de ARL en espera o con el total en espera desde ALARMA_ESPERA (dashboard_data.php).
                const arlCount = arlBox ? (parseInt(arlBox.getAttribute('data-alerta-arl'), 10) || 0) : 0;
                const totalCount = totalBox ? (parseInt(totalBox.getAttribute('data-alerta-total'), 10) || 0) : 0;
                let totalDesde = totalBox ? (parseInt(totalBox.getAttribute('data-alarma-desde'), 10) || 7) : 7;
                // Para probar la alarma sin esperar la cola: index.php?prueba_alarma=1 (suena desde 1 llamada en espera).
                const pruebaAlarma = parseInt(new URLSearchParams(location.search).get('prueba_alarma'), 10);
                if (pruebaAlarma > 0) { totalDesde = pruebaAlarma; }
                const shouldStartAlert = arlCount > ARL_ALERT_START_THRESHOLD || totalCount >= totalDesde;
                const shouldStopAlert = arlCount <= ARL_ALERT_STOP_THRESHOLD && totalCount < totalDesde;

                if (shouldStartAlert) {
                    // Cada segundo: si debe sonar y no está sonando (p. ej. se habilitó el sonido después
                    // de que la cola llegó al límite, o el TV despertó), se arranca otra vez.
                    arlAlertActive = true;
                    if (audioUnlocked && !isArlAlertPlaying && !startupSoundPlaying) {
                        playArlAlert();
                    }
                    return;
                }

                if (shouldStopAlert) {
                    arlAlertActive = false;
                    pendingArlAlert = false;
                }
            }

            // Actualizar llamadas en curso
            function updateCalls() {
                $.ajax({
                    url: 'api/calls/list.php',
                    method: 'GET',
                    dataType: 'json',
                    cache: false,
                    success: function (data) {

                        if (data.error) {
                            console.error("Error from get_calls.php: ", data.error);
                            return;
                        }

                        let callsTable = $('#callsTable tbody');
                        callsTable.empty();

                        if (data.length > 0) {

                            data.forEach(function (call) {

                                let numeroMostrar = call.NroEntrante;

                                // Si la llamada es de EMCALI
                                if (call.Cola === "Emcali") {
                                    numeroMostrar = `<span class="badge-emcali">EMCALI</span> ${call.NroEntrante}`;
                                }

                                callsTable.append(`
                                <tr>
                                    <td>${call.Cola}</td>
                                    <td><span class="agente"><img class="avatar" src="${call.Avatar}" alt=""><span>${call.Agente}</span></span></td>
                                    <td>${call.Tiempo}</td>
                                    <td>${numeroMostrar}</td>
                                </tr>
                            `);

                            });

                        } else {

                            callsTable.append(`
                        <tr>
                            <td colspan="4">No hay llamadas en curso.</td>
                        </tr>
                    `);

                        }

                    },
                    error: function (xhr, status, error) {
                        console.error("Error en la petición AJAX para get_calls.php: ", status, error);
                    }
                });
            }


            // Actualizar llamadas en espera
            function updateWaitCalls() {
                $.ajax({
                    url: 'api/calls/waiting.php',
                    method: 'GET',
                    dataType: 'json',
                    cache: false,
                    success: function (data) {

                        let waitCallsTable = $('#waitCallsTable tbody');
                        waitCallsTable.empty();

                        if (data.length > 0) {

                            data.forEach(function (call) {

                                let estiloFila = "";

                                // Si la llamada pertenece a EMCALI
                                if (call.COLA === "Emcali") {
                                    estiloFila = 'class="queue-emcali"';
                                }

                                waitCallsTable.append(`
                                    <tr ${estiloFila}>
                                    <td>${call.ITEM}</td>
                                    <td>${call.ESTADO}</td>
                                    <td>${call.COLA}</td>
                                    <td>${call.NUMERO_TELEFONO}</td>
                                    <td>${call.TIEMPO_ESPERA}</td>
                                </tr>
                            `);

                            });

                        } else {

                            waitCallsTable.append(`
                        <tr>
                            <td colspan="5">No hay llamadas en espera.</td>
                        </tr>
                    `);

                        }

                    },
                    error: function (xhr, status, error) {
                        console.error("Error en la petición AJAX para wait_calls.php: ", status, error);
                    }
                });
            }


            // Actualizar dashboard
            function updateDashboard() {
                $.ajax({
                    url: 'api/kpi/dashboard.php',
                    method: 'GET',
                    cache: false,
                    success: function (data) {
                        $('#dashboard-container').html(data);
                        checkArlAlert();
                    },
                    error: function (xhr, status, error) {
                        console.error("Error al cargar el dashboard: ", status, error);
                    }
                });
            }


            // Actualizar reportes
            function updateReportes() {
                $.ajax({
                    url: 'api/kpi/report.php',
                    method: 'GET',
                    cache: false,
                    success: function (data) {
                        $('#report-container').html(data);
                    },
                    error: function (xhr, status, error) {
                        console.error("Error al cargar los reportes: ", status, error);
                    }
                });
            }


            // Intervalos de actualización
            function startPolling() {
                if (pollingStarted) {
                    return;
                }

                updateCalls();
                updateWaitCalls();
                updateDashboard();
                pollingStarted = true;

                setInterval(updateCalls, 1000);
                setInterval(updateWaitCalls, 1000);
                setInterval(updateDashboard, 1000);
            }

            async function initAudio(forceStartupSound, allowPartialUnlock) {
                if (audioUnlocked) {
                    if (forceStartupSound) {
                        playStartupSound();
                    }
                    return;
                }

                requestFullScreen();
                const unlocked = await unlockAudio(allowPartialUnlock);

                if (unlocked && forceStartupSound) {
                    playStartupSound();
                }
            }

            function scheduleAutoAudioRetry() {
                if (audioUnlocked || autoAudioRetryCount >= maxAutoAudioRetries) {
                    return;
                }

                autoAudioRetryCount += 1;
                setTimeout(function () {
                    if (!audioUnlocked) {
                        initAudio(false);
                        if (!audioUnlocked) {
                            scheduleAutoAudioRetry();
                        }
                    }
                }, 2500);
            }

            startPolling();
            initAudio(true).then(function () {
                if (!audioUnlocked) {
                    updateStartupOverlay(true);
                    scheduleAutoAudioRetry();
                }
            });

            const overlay = document.getElementById('startupOverlay');
            if (overlay) {
                const handleOverlayInteraction = function () {
                    if (overlayInteractionHandled) {
                        return;
                    }

                    overlayInteractionHandled = true;
                    startupOverlayDismissed = true;
                    updateStartupOverlay(false);
                    initAudio(true, true);
                };

                overlay.addEventListener('pointerdown', handleOverlayInteraction);
                overlay.addEventListener('click', handleOverlayInteraction);
            }

            $(document).on('pointerdown click keydown', function () {
                if (!audioUnlocked) {
                    startupOverlayDismissed = true;
                    updateStartupOverlay(false);
                    initAudio(false, true);
                }
            });

            $(window).on('focus', function () {
                resumeAudioAfterWake();
            });

            $(window).on('blur', function () {
                pageWasBackgrounded = true;
            });

            document.addEventListener('visibilitychange', function () {
                if (document.hidden) {
                    pageWasBackgrounded = true;
                    return;
                }

                resumeAudioAfterWake();
            });

            window.addEventListener('pageshow', function () {
                resumeAudioAfterWake();
            });

            window.addEventListener('pagehide', function () {
                pageWasBackgrounded = true;
            });

            const startupAudio = document.getElementById('startupSound');
            if (startupAudio) {
                startupAudio.addEventListener('ended', function () {
                    startupSoundPlaying = false;
                    pageWasBackgrounded = false;
                    if (pendingArlAlert) {
                        pendingArlAlert = false;
                        playArlAlert();
                    }
                });
                startupAudio.addEventListener('error', function () {
                    startupSoundPlaying = false;
                    pageWasBackgrounded = false;
                });
                startupAudio.addEventListener('pause', function () {
                    if (startupAudio.currentTime === 0 || startupAudio.ended) {
                        startupSoundPlaying = false;
                        if (!isArlAlertPlaying) {
                            pageWasBackgrounded = false;
                        }
                    }
                });
            }

            const arlAlertSound = document.getElementById('arlAlertSound');
            if (arlAlertSound) {
                arlAlertSound.addEventListener('error', function () {
                    markAudioAsLocked();
                });
            }

        });
    </script>
    <?php endif; ?>
</head>

<body class="<?= $vistaIndicadores ? 'vista-indicadores' : 'vista-vivo' ?>">
    <header class="app-nav">
        <div class="app-brand">
            <img src="assets/img/Icono_callcenter.png" alt="">
            <span>Call Center Aficenter</span>
        </div>
        <nav class="app-links" aria-label="Vista del call center">
            <a href="index.php" <?= !$vistaIndicadores ? 'aria-current="page"' : '' ?>>En vivo</a>
            <a href="index.php?vista=indicadores" <?= $vistaIndicadores ? 'aria-current="page"' : '' ?>>Indicadores</a>
            <a href="admin.php"><i class="fas fa-user-shield" aria-hidden="true"></i> Administrador</a>
        </nav>
        <div class="app-tools">
            <?php if (!$vistaIndicadores): ?><time class="app-clock" id="reloj"></time><?php endif; ?>
            <a href="http://192.168.1.141/detalle_callcenter/index.html" target="_blank" rel="noopener">Detalle <i class="fas fa-arrow-up-right-from-square" aria-hidden="true"></i></a>
            <a href="http://192.168.1.19/ag/public/dashboard_citas_hoy.php" target="_blank" rel="noopener"><i class="fas fa-calendar-alt" aria-hidden="true"></i> Agenda</a>
        </div>
    </header>
    <?php if ($vistaIndicadores): ?>
    <?php require __DIR__ . "/kpi-panel.php"; ?>
    <script type="module" src="assets/js/kpi.js?v=<?= filemtime(__DIR__ . "/assets/js/kpi.js") ?>"></script>
    <?php else: ?>
    <div id="startupOverlay" class="startup-overlay" style="display:none;">
        <div class="startup-overlay-content">
            <h2>Control de Llamadas Aficenter</h2>
            <p>Toca la pantalla para activar el sonido de la alerta (ARL o 7 llamadas en espera) en este TV.</p>
        </div>
    </div>
    <audio id="startupSound" src="assets/sounds/llamado.mp3" preload="auto" playsinline></audio>
    <audio id="arlAlertSound" preload="auto" playsinline>
        <source src="assets/sounds/llamado.mp3" type="audio/mpeg">
        <source src="assets/sounds/llamado.wav" type="audio/wav">
    </audio>
    <main class="operation">
        <div id="dashboard-container" class="dashboard-container"></div>
        <article class="operation-table presencial" aria-labelledby="heading-presencial">
                <h3 id="heading-presencial">Atención presencial <span class="presencial-total" id="presencialTotal"></span>
                    <a href="http://192.168.1.58/gci/admisiones/visualizar_turnos_public.php" target="_blank" rel="noopener" aria-label="Abrir turnos de admisiones"><i class="fas fa-arrow-up-right-from-square" aria-hidden="true"></i></a></h3>
                <div class="presencial-pisos" id="presencialPisos"></div>
                <p class="presencial-gestores" id="presencialGestores"></p>
            </article>
        <section class="operation-tables" aria-label="Llamadas en tiempo real">
          <div class="tabla-col">
            <article class="operation-table">
                <h3 id="heading-current">Llamadas en curso</h3>
                <div class="table-scroll" tabindex="0" aria-labelledby="heading-current">
                    <table id="callsTable">
                        <thead><tr><th>Cola</th><th>Agente</th><th>Tiempo</th><th>Nro. entrante</th></tr></thead>
                        <tbody></tbody>
                    </table>
                </div>
            </article>
            <article class="operation-table">
                <h3 id="heading-waiting">Llamadas en espera</h3>
                <div class="table-scroll" tabindex="0" aria-labelledby="heading-waiting">
                    <table id="waitCallsTable">
                        <thead><tr><th>Ítem</th><th>Estado</th><th>Cola</th><th>Nro. entrante</th><th>Tiempo de espera</th></tr></thead>
                        <tbody></tbody>
                    </table>
                </div>
            </article>
          </div>
          <div class="tabla-col">
            <article class="operation-table">
                <h3 id="heading-agents">Llamadas por agente</h3>
                <div class="table-scroll" id="current_call" tabindex="0" aria-labelledby="heading-agents"></div>
            </article>
          </div>
        </section>
    </main>

    <script src="assets/js/script.js?v=<?= filemtime(__DIR__ . "/assets/js/script.js") ?>"></script>
    <script>
        // Atención presencial (turnos de admisiones en GCI): pendientes por piso y gestores apoyando.
        function updatePresencial() {
            fetch('api/scheduling/presencial.php', { cache: 'no-store' }).then(r => r.json()).then(d => {
                const pisos = document.getElementById('presencialPisos'), gest = document.getElementById('presencialGestores');
                if (d.error) { pisos.innerHTML = ''; gest.textContent = 'Sin conexión con los turnos de admisiones'; return; }
                const esc = s => String(s).replace(/[&<>"]/g, c => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;' }[c]));
                document.getElementById('presencialTotal').textContent = d.total ? `${d.total} sin atender` : 'al día';
                pisos.innerHTML = d.pisos.map(p => `
                    <div class="piso ${p.apoyo ? 'estado-largo' : p.pendientes ? 'estado-pausa' : 'estado-llamada'}">
                        <span class="piso-nombre">${esc(p.piso)}</span>
                        <b>${p.pendientes}</b>
                        <span class="piso-det">${p.apoyo ? '<i class="fas fa-triangle-exclamation" aria-hidden="true"></i> Necesita apoyo' : p.pendientes ? `Más antiguo: ${p.max_min} min` : 'Sin pendientes'}</span>
                    </div>`).join('');
                gest.innerHTML = d.gestores.length
                    ? '<i class="fas fa-user-check" aria-hidden="true"></i> Apoyando: ' + d.gestores.map(g => `<b>${esc(g.nombre)}</b> (${esc(g.piso)})`).join(', ')
                    : '';   // sin gestores apoyando no se muestra nada (más alto para los pisos)
            }).catch(() => { document.getElementById('presencialGestores').textContent = 'Sin conexión con los turnos de admisiones'; });
        }
        updatePresencial();
        setInterval(updatePresencial, 30000);
    </script>
    <?php endif; ?>
</body>

</html>
