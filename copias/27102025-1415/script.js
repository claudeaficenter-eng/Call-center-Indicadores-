document.addEventListener('DOMContentLoaded', function() {
    function fetchData() {
        // Realizar una solicitud AJAX para obtener datos del dashboard
        fetch('dashboard_data.php')
            .then(response => response.text())
            .then(data => {
                document.getElementById('dashboard-container').innerHTML = data;
            })
            .catch(error => console.error('Error al cargar el dashboard:', error));

        // Realizar una solicitud AJAX para obtener datos del informe
        fetch('report_data.php')
            .then(response => response.text())
            .then(data => {
                document.getElementById('report-container').innerHTML = data;
            })
            .catch(error => console.error('Error al cargar el informe:', error));

            fetch('current_call.php')
            .then(response => response.text())
            .then(data => {
                document.getElementById('current_call').innerHTML = data;
            })
            .catch(error => console.error('Error al cargar el informe:', error));    
    }

    // Llamar a la función fetchData cada 10 segundos
    setInterval(fetchData, 1000);

    // Llamar inmediatamente al cargar la página
    fetchData();
});


function actualizarReloj() {
    const ahora = new Date();
    let horas = ahora.getHours();
    const minutos = String(ahora.getMinutes()).padStart(2, '0');
    const segundos = String(ahora.getSeconds()).padStart(2, '0');
    
    // Determina si es AM o PM
    const periodo = horas >= 12 ? 'PM' : 'AM';
    
    // Convierte la hora al formato de 12 horas
    horas = horas % 12 || 12;  // Convierte 0 (medianoche) en 12

    // Actualiza el contenido del div con la hora actual en formato AM/PM
    document.getElementById("reloj").textContent = `${horas}:${minutos} ${periodo}`;
}

// Actualizar el reloj cada segundo
setInterval(actualizarReloj, 1000);

