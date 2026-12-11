// ============================================================================
// Archivo: assets/js/validaciones.js
// Propósito: Validar los formularios en el navegador antes de enviarlos (RNF-02)
// Parte 2: formulario de clientes
// Parte 3: se separó cada formulario en su propia función y se agregaron
//          las validaciones de equipos, tickets y cambio de estado
// ============================================================================

// Esperamos a que cargue el HTML y activamos solo las validaciones del formulario que exista en la página
document.addEventListener('DOMContentLoaded', () => {
    validarFormularioCliente();
    validarFormularioEquipo();
    validarFormularioTicket();
    validarFormularioEstado();
});

// Devuelve el valor de un campo sin espacios al inicio ni al final
function valorDe(idCampo) {
    const campo = document.getElementById(idCampo);
    return campo ? campo.value.trim() : '';
}

// Cancela el envío del formulario y muestra el mensaje al usuario
function detenerEnvio(event, mensaje) {
    event.preventDefault();
    alert(mensaje);
}

// ---------------------------------------------------------------------------
// Formulario de clientes (Parte 2)
// ---------------------------------------------------------------------------
function validarFormularioCliente() {
    const formCliente = document.getElementById('form-cliente');

    // Si esta página no tiene el formulario de clientes, salimos sin hacer nada
    if (!formCliente) {
        return;
    }

    // Solo permitimos números y máximo 10 dígitos en cédula y teléfono mientras se escribe
    ['cedula', 'telefono'].forEach((idCampo) => {
        const input = document.getElementById(idCampo);
        if (input) {
            input.addEventListener('input', () => {
                input.value = input.value.replace(/\D/g, '').slice(0, 10);
            });
        }
    });

    // Validamos los campos antes de enviar el formulario al servidor
    formCliente.addEventListener('submit', (event) => {
        const cedula = valorDe('cedula');
        const nombres = valorDe('nombres');
        const telefono = valorDe('telefono');
        const correo = valorDe('correo');

        // Evitamos el envío si falta algún dato obligatorio
        if (!cedula || !nombres || !telefono || !correo) {
            detenerEnvio(event, 'Por favor, completa todos los campos obligatorios del cliente.');
            return;
        }

        // Verificamos que cédula y teléfono tengan exactamente 10 dígitos
        const patronDiezDigitos = /^\d{10}$/;
        if (!patronDiezDigitos.test(cedula)) {
            detenerEnvio(event, 'La cédula debe tener exactamente 10 dígitos numéricos.');
            return;
        }

        if (!patronDiezDigitos.test(telefono)) {
            detenerEnvio(event, 'El teléfono debe tener exactamente 10 dígitos numéricos.');
            return;
        }

        // Comprobamos que el correo tenga formato básico usuario@dominio.ext
        const patronCorreo = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
        if (!patronCorreo.test(correo)) {
            detenerEnvio(event, 'Ingresa un correo electrónico válido.');
        }
    });
}

// ---------------------------------------------------------------------------
// Formulario de equipos (Parte 3)
// ---------------------------------------------------------------------------
function validarFormularioEquipo() {
    const formEquipo = document.getElementById('form-equipo');

    if (!formEquipo) {
        return;
    }

    formEquipo.addEventListener('submit', (event) => {
        // El equipo debe tener un dueño seleccionado
        if (!valorDe('id_cliente')) {
            detenerEnvio(event, 'Selecciona el cliente dueño del equipo.');
            return;
        }

        // Revisamos que los datos principales del equipo estén completos
        if (!valorDe('tipo_equipo') || !valorDe('marca') || !valorDe('modelo') || !valorDe('numero_serie')) {
            detenerEnvio(event, 'Tipo, marca, modelo y número de serie son obligatorios.');
        }
    });
}

// ---------------------------------------------------------------------------
// Formulario de apertura de tickets (Parte 3)
// ---------------------------------------------------------------------------
function validarFormularioTicket() {
    const formTicket = document.getElementById('form-ticket');

    if (!formTicket) {
        return;
    }

    formTicket.addEventListener('submit', (event) => {
        if (!valorDe('id_equipo')) {
            detenerEnvio(event, 'Selecciona el equipo que ingresa a soporte.');
            return;
        }

        // Pedimos una descripción mínima de 10 caracteres (igual que en el servidor)
        if (valorDe('descripcion_falla').length < 10) {
            detenerEnvio(event, 'Describe la falla con al menos 10 caracteres.');
        }
    });
}

// ---------------------------------------------------------------------------
// Formulario de cambio de estado del ticket (Parte 3)
// ---------------------------------------------------------------------------
function validarFormularioEstado() {
    const formEstado = document.getElementById('form-estado');

    if (!formEstado) {
        return;
    }

    formEstado.addEventListener('submit', (event) => {
        if (!valorDe('detalle_diagnostico')) {
            detenerEnvio(event, 'Escribe el detalle del diagnóstico o avance.');
            return;
        }

        // Si se marca como entregado, pedimos confirmación porque el ticket se cierra
        if (valorDe('nuevo_estado') === 'Entregado'
            && !confirm('Al marcarlo como "Entregado" el ticket se cerrará y no podrá modificarse. ¿Continuar?')) {
            event.preventDefault();
        }
    });
}
