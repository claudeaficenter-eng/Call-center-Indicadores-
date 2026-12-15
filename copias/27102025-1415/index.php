<!DOCTYPE html>
<html lang="es">
    <head>
        <meta charset="UTF-8">
        <meta name="viewport" content="width=device-width, initial-scale=1.0">
        <title>Call Center</title>
        <link rel="stylesheet" href="styles.css">
        <!-- Enlace al archivo CSS externo -->
        <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
        <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;600&display=swap" rel="stylesheet">
        <link rel='icon' type='image/x-icon' href='Afi.ico'>
        <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
        <style>
            /* Para que la transición de opacidad funcione en todo el documento */
            body {
                transition: opacity 1s ease;
            }
        </style>
        <script>
            // Función para actualizar las llamadas en curso
            function updateCalls() {
                $.ajax({
                    url: 'get_calls.php',
                    method: 'GET',
                    dataType: 'json',
                    success: function(data) {
                        let callsTable = $('#callsTable tbody');
                        callsTable.empty(); // Limpiar la tabla

                        if (data.length > 0) {
                            data.forEach(function(call) {
                                callsTable.append(`
                                    <tr>
                                        <td>${call.Cola}</td>
                                        <td>${call.Agente}</td>
                                        <td>${call.Hora_Inicio}</td>
                                        <td>${call.Tiempo}</td>
                                        <td>${call.NroEntrante}</td>
                                    </tr>
                                `);
                            });
                        } else {
                            callsTable.append(`
                                <tr>
                                    <td colspan="5">No hay llamadas en curso.</td>
                                </tr>
                            `);
                        }
                    },
                    error: function(xhr, status, error) {
                        console.error("Error en la petición AJAX: ", status, error);
                    }
                });
            }

            // Función para actualizar las llamadas en espera
            function updateWaitCalls() {
                $.ajax({
                    url: 'wait_calls.php',
                    method: 'GET',
                    dataType: 'json',
                    success: function(data) {
                        let waitCallsTable = $('#waitCallsTable tbody');
                        waitCallsTable.empty(); // Limpiar la tabla

                        if (data.length > 0) {
                            data.forEach(function(call) {
                                waitCallsTable.append(`
                                    <tr>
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
                    error: function(xhr, status, error) {
                        console.error("Error en la petición AJAX: ", status, error);
                    }
                });
            }

            // Función para actualizar el dashboard
            function updateDashboard() {
                $.ajax({
                    url: 'get_dashboard.php', // Supongamos que tienes un archivo que maneja el dashboard
                    method: 'GET',
                    success: function(data) {
                        $('#dashboard-container').html(data); // Reemplaza el contenido del dashboard
                    },
                    error: function(xhr, status, error) {
                        console.error("Error al cargar el dashboard: ", status, error);
                    }
                });
            }

            // Función para actualizar los reportes
            function updateReportes() {
                $.ajax({
                    url: 'get_reportes.php', // Supongamos que tienes un archivo para los reportes
                    method: 'GET',
                    success: function(data) {
                        $('#report-container').html(data); // Reemplaza el contenido de reportes
                    },
                    error: function(xhr, status, error) {
                        console.error("Error al cargar los reportes: ", status, error);
                    }
                });
            }

            // Llama a las funciones cada 1 segundo
            setInterval(updateCalls, 1000);
            setInterval(updateWaitCalls, 1000);
            setInterval(updateDashboard, 1000);
            setInterval(updateReportes, 1000);
        </script>
    </head>
    <body>
        <div class="reloj" id="reloj">00:00:00</div>
        <div class="title">
            <div class="logo_title">
                <img class="img_logo" src="image/Icono_callcenter.png" alt="">
            </div>
            <div class="texto">
                <h1>Control de llamadas Aficenter</h1>
                <p class="slogan">Atencion Profesional Siempre a tu Alcance</p>
            </div>
            <a href="http://192.168.1.19/ag/public/dashboard_citas_hoy.php" class="icon-button">
                <i class="fas fa-calendar-alt"></i>
            </a>
        </div>
        
        <!-- no quitar Sección de Dashboard -->
        <div id="dashboard-container" class="dashboard-container">
            <!-- Aquí se insertarán los datos del dashboard mediante AJAX -->
        </div>

        <!-- no quitar Sección de Informe de llamadas -->
        <div class="current_prueba">
            <div class="current_call">
                <h2 class="title_current">En Curso</h2>
                <table id="callsTable">
                    <thead>
                        <tr>
                            <th>Cola</th>
                            <th>Agente</th>
                            <th>Hora Inicio</th>
                            <th>Tiempo Transcurrido</th>
                            <th>Nro. Entrante</th>
                        </tr>
                    </thead>
                    <tbody>
                        <!-- Las filas se llenarán con AJAX -->
                    </tbody>
                </table>
            </div>
         
            <div class="container_1" id="report-container">
                <!-- Aquí se insertarán los informes mediante AJAX -->
            </div>
        </div>
        
        <!-- Nueva estructura: contenedor de dos columnas -->
        <div class="container_2">
            <div class="current_call" id="current_call">
            </div>
            <!-- Sección de llamadas en espera -->
            <div class="call_wait">
                <h2 class="title_current">En Espera</h2>
                <table id="waitCallsTable">
                    <thead>
                        <tr>
                            <th>Item</th>
                            <th>Estado</th>
                            <th>Cola</th>
                            <th>Nro. Entrante</th>
                            <th>Tiempo Espera</th>
                        </tr>
                    </thead>
                    <tbody>
                        <!-- Las filas se llenarán con AJAX -->
                    </tbody>
                </table>
            </div>
        </div>

        <script src="script.js"></script>
        <!-- Enlace al archivo JavaScript externo -->

        <!-- Redirección automática con efecto de desvanecimiento -->
        
    </body>
</html>
