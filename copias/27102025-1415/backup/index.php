<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title></title>
    <link rel="icon" type="image/x-icon" href="Afi.ico">
    <style>
        h1 {
            text-align: center;
            color: #004aad;
        }
    </style>
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script> <!-- jQuery para simplificar AJAX -->
    <script>
        // Función para cargar la tabla desde consulta.php
        function cargarDatos() {
            $.ajax({
                url: "Exitosas.php", // Archivo que contiene la consulta
                success: function(data) {
                    // Actualizar el contenido del div con la tabla
                    $('#tablaDatos').html(data);
                }
            });
        }

        // Cargar la tabla cuando la página esté lista
        $(document).ready(function() {
            cargarDatos(); // Cargar al inicio

            // Actualizar cada 30 segundos
            setInterval(cargarDatos, 3); // 10,000 milisegundos = 1 segundos
        });
    </script>
</head>
<body>

    <h1></h1>
    <div id="tablaDatos">Cargando datos...</div> <!-- Aquí se cargará la tabla -->

</body>
</html>
