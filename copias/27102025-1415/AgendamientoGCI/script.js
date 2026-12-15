
    function cargarDatos() {
        let totalCitas = 0;

        // Agendadores
        fetch('agendadores.php')
            .then(response => response.json())
            .then(data => {
                const tbody = document.querySelector('#tabla_gestor tbody');
                tbody.innerHTML = ''; // limpiar sin parpadeo de tabla completa

                data.forEach(row => {
                    const tr = document.createElement('tr');
                    tr.innerHTML = `<td>${row.AGENDADOR}</td><td>${row.TOTAL_CITAS}</td>`;
                    tbody.appendChild(tr);
                    totalCitas += parseInt(row.TOTAL_CITAS);
                });

                document.getElementById('total_agendado').textContent = totalCitas;
            });

        // Entidades
        fetch('entidades.php')
            .then(response => response.json())
            .then(data => {
                const tbody = document.querySelector('#tabla_entidad tbody');
                tbody.innerHTML = ''; // limpiar sin parpadeo

                data.forEach(row => {
                    const tr = document.createElement('tr');
                    tr.innerHTML = `<td>${row.ENTIDAD}</td><td>${row.TOTAL_CITAS}</td>`;
                    tbody.appendChild(tr);
                });
            });
    }

    // Cargar una vez al iniciar
    cargarDatos();

    // Actualizar cada segundo
    setInterval(cargarDatos, 60000);

