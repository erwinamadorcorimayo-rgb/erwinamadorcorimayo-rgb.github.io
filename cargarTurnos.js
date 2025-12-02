// Función para cargar turnos disponibles
function cargarTurnos(idServicio, fecha) {
    const turnosGrid = document.getElementById('turnosGrid');
    turnosGrid.innerHTML = '<p>Cargando turnos disponibles...</p>';
    
    fetch('obtener_turnos.php?id_servicio=' + idServicio + '&fecha=' + fecha)
        .then(response => {
            if (!response.ok) {
                throw new Error('Error en la respuesta del servidor');
            }
            return response.json();
        })
        .then(data => {
            console.log('Respuesta del servidor:', data); // Para depuración
            
            if (data.success && data.turnos && data.turnos.length > 0) {
                turnosGrid.innerHTML = '';
                data.turnos.forEach(turno => {
                    const turnoElement = document.createElement('div');
                    turnoElement.className = 'turno-option';
                    turnoElement.setAttribute('data-id', turno.id_turno);
                    
                    // Si hay cupos disponibles, mostrar como seleccionable
                    if (turno.cupos_disponibles > 0) {
                        turnoElement.innerHTML = `
                            <div class="time">${turno.hora_inicio} - ${turno.hora_fin}</div>
                            <div class="day">${turno.dia_semana}</div>
                            <div class="slots">${turno.cupos_disponibles} cupos disponibles</div>
                        `;
                        turnoElement.addEventListener('click', function() {
                            // Quitar selección de otros turnos
                            document.querySelectorAll('.turno-option').forEach(opt => {
                                opt.classList.remove('selected');
                            });
                            
                            // Seleccionar este turno
                            this.classList.add('selected');
                            
                            // Establecer el valor del campo oculto
                            const inputHidden = document.createElement('input');
                            inputHidden.type = 'hidden';
                            inputHidden.name = 'id_turno';
                            inputHidden.value = this.getAttribute('data-id');
                            
                            // Agregar al formulario si no existe
                            if (!document.querySelector('input[name="id_turno"]')) {
                                document.getElementById('reservaForm').appendChild(inputHidden);
                            } else {
                                document.querySelector('input[name="id_turno"]').value = this.getAttribute('data-id');
                            }
                            
                            // Validar formulario
                            validateForm();
                        });
                    } else {
                        // Si no hay cupos, mostrar como no disponible
                        turnoElement.classList.add('disabled');
                        turnoElement.innerHTML = `
                            <div class="time">${turno.hora_inicio} - ${turno.hora_fin}</div>
                            <div class="day">${turno.dia_semana}</div>
                            <div class="slots">No disponible</div>
                        `;
                    }
                    turnosGrid.appendChild(turnoElement);
                });
            } else {
                turnosGrid.innerHTML = '<p>No hay turnos programados para este día.</p>';
                if (data.message) {
                    console.error('Mensaje del servidor:', data.message);
                }
            }
        })
        .catch(error => {
            console.error('Error al cargar turnos:', error);
            turnosGrid.innerHTML = '<p>Error al cargar turnos. Intente nuevamente.</p>';
        });
}// JavaScript Document