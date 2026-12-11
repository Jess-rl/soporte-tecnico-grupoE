// ============================================================================
// Archivo: assets/js/validaciones.js
// Propósito: Validar formularios en el navegador antes de enviarlos (RNF-02),
//            alineando las reglas de formato, longitud y cierre con el servidor.
// ============================================================================

document.addEventListener('DOMContentLoaded', () => {
    validarFormularioCliente();
    validarFormularioEquipo();
    validarFormularioTicket();
    validarFormularioEstado();
    restaurarBotonesAlVolver();
});

// Devuelve el valor de un campo sin espacios en los extremos
function valorDe(idCampo) {
    const campo = document.getElementById(idCampo);
    return campo ? campo.value.trim() : '';
}

// Cancela el envío, enfoca el campo indicado si existe y muestra el aviso
function detenerEnvio(event, mensaje, idCampoEnfocar = '') {
    event.preventDefault();
    if (idCampoEnfocar) {
        const campo = document.getElementById(idCampoEnfocar);
        if (campo && typeof campo.focus === 'function') {
            campo.focus();
        }
    }
    alert(mensaje);
}

// Bloquea el botón submit del formulario una vez validado para evitar doble envío
function bloquearEnvio(form) {
    const boton = form.querySelector('button[type="submit"], button:not([type])');
    if (boton) {
        boton.disabled = true;
    }
}

// Restaura botones si el usuario navega hacia atrás desde el historial del navegador
function restaurarBotonesAlVolver() {
    window.addEventListener('pageshow', () => {
        document.querySelectorAll('form button[disabled]').forEach((boton) => {
            boton.disabled = false;
        });
    });
}

// ---------------------------------------------------------------------------
// Formulario de clientes
// ---------------------------------------------------------------------------
function validarFormularioCliente() {
    const formCliente = document.getElementById('form-cliente');
    if (!formCliente) {
        return;
    }

    // Restringe cédula y teléfono a máximo 10 dígitos numéricos en tiempo real
    ['cedula', 'telefono'].forEach((idCampo) => {
        const input = document.getElementById(idCampo);
        if (input) {
            input.addEventListener('input', () => {
                input.value = input.value.replace(/\D/g, '').slice(0, 10);
            });
        }
    });

    formCliente.addEventListener('submit', (event) => {
        const cedula = valorDe('cedula');
        const nombres = valorDe('nombres');
        const telefono = valorDe('telefono');
        const correo = valorDe('correo');

        if (!cedula || !nombres || !telefono || !correo) {
            detenerEnvio(event, 'Por favor, completa todos los campos obligatorios del cliente.', 'cedula');
            return;
        }

        const patronDiezDigitos = /^\d{10}$/;
        if (!patronDiezDigitos.test(cedula)) {
            detenerEnvio(event, 'La cédula debe tener exactamente 10 dígitos numéricos.', 'cedula');
            return;
        }

        if (!patronDiezDigitos.test(telefono)) {
            detenerEnvio(event, 'El teléfono debe tener exactamente 10 dígitos numéricos.', 'telefono');
            return;
        }

        if (nombres.length > 120) {
            detenerEnvio(event, 'El nombre no puede superar los 120 caracteres.', 'nombres');
            return;
        }

        if (correo.length > 120) {
            detenerEnvio(event, 'El correo no puede superar los 120 caracteres.', 'correo');
            return;
        }

        const patronCorreo = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
        if (!patronCorreo.test(correo)) {
            detenerEnvio(event, 'Ingresa un correo electrónico válido.', 'correo');
            return;
        }

        bloquearEnvio(formCliente);
    });
}

// ---------------------------------------------------------------------------
// Formulario de equipos
// ---------------------------------------------------------------------------
function validarFormularioEquipo() {
    const formEquipo = document.getElementById('form-equipo');
    if (!formEquipo) {
        return;
    }

    formEquipo.addEventListener('submit', (event) => {
        const idCliente = valorDe('id_cliente');
        const tipoEquipo = valorDe('tipo_equipo');
        const marca = valorDe('marca');
        const modelo = valorDe('modelo');
        const numeroSerie = valorDe('numero_serie');
        const observaciones = valorDe('observaciones');

        if (!idCliente) {
            detenerEnvio(event, 'Selecciona el cliente dueño del equipo.', 'id_cliente');
            return;
        }

        if (!tipoEquipo || !marca || !modelo || !numeroSerie) {
            detenerEnvio(event, 'Tipo, marca, modelo y número de serie son obligatorios.', 'tipo_equipo');
            return;
        }

        if (tipoEquipo.length > 60 || marca.length > 60 || modelo.length > 80 || numeroSerie.length > 100) {
            detenerEnvio(event, 'Uno de los campos del equipo supera la longitud permitida.', 'tipo_equipo');
            return;
        }

        if (observaciones.length > 500) {
            detenerEnvio(event, 'Las observaciones no pueden superar los 500 caracteres.', 'observaciones');
            return;
        }

        bloquearEnvio(formEquipo);
    });
}

// ---------------------------------------------------------------------------
// Formulario de apertura de tickets
// ---------------------------------------------------------------------------
function validarFormularioTicket() {
    const formTicket = document.getElementById('form-ticket');
    if (!formTicket) {
        return;
    }

    formTicket.addEventListener('submit', (event) => {
        const idEquipo = valorDe('id_equipo');
        const descripcion = valorDe('descripcion_falla');

        if (!idEquipo) {
            detenerEnvio(event, 'Selecciona el equipo que ingresa a soporte.', 'id_equipo');
            return;
        }

        if (descripcion.length < 10) {
            detenerEnvio(event, 'Describe la falla con al menos 10 caracteres.', 'descripcion_falla');
            return;
        }

        if (descripcion.length > 1000) {
            detenerEnvio(event, 'La descripción de la falla no puede superar los 1000 caracteres.', 'descripcion_falla');
            return;
        }

        bloquearEnvio(formTicket);
    });
}

// ---------------------------------------------------------------------------
// Formulario de cambio de estado del ticket
// ---------------------------------------------------------------------------
function validarFormularioEstado() {
    const formEstado = document.getElementById('form-estado');
    if (!formEstado) {
        return;
    }

    formEstado.addEventListener('submit', (event) => {
        const nuevoEstado = valorDe('nuevo_estado');
        const detalle = valorDe('detalle_diagnostico');
        const trabajo = valorDe('trabajo_realizado');

        if (!detalle) {
            detenerEnvio(event, 'Escribe el detalle del diagnóstico o avance.', 'detalle_diagnostico');
            return;
        }

        if (detalle.length > 1000) {
            detenerEnvio(event, 'El detalle del diagnóstico no puede superar los 1000 caracteres.', 'detalle_diagnostico');
            return;
        }

        if (trabajo.length > 1000) {
            detenerEnvio(event, 'El trabajo realizado no puede superar los 1000 caracteres.', 'trabajo_realizado');
            return;
        }

        if (nuevoEstado === 'Entregado' && !trabajo) {
            detenerEnvio(event, 'Indica el trabajo realizado antes de marcar el ticket como "Entregado".', 'trabajo_realizado');
            return;
        }

        if (nuevoEstado === 'Entregado'
            && !confirm('Al marcarlo como "Entregado" el ticket se cerrará y no podrá modificarse. ¿Continuar?')) {
            event.preventDefault();
            return;
        }

        bloquearEnvio(formEstado);
    });
}