<?php

// Carga la lógica de tickets y utilidades compartidas
require_once __DIR__ . '/../../logica/tickets_crud.php';
require_once __DIR__ . '/../../logica/utilidades.php';

$idTicket = (int) ($_GET['id'] ?? 0);
$resultado = null;

// Guarda el nuevo estado o avance cuando se envía el formulario
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $idPost = (int) ($_POST['id_ticket'] ?? $idTicket);
    if ($idPost > 0) {
        $idTicket = $idPost;
    }
    $resultado = cambiarEstadoTicket($pdo, $_POST);
}

$ticket = $idTicket > 0 ? obtenerTicket($pdo, $idTicket) : null;
$historial = $ticket !== null ? listarHistorial($pdo, $idTicket) : [];
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Seguimiento de Ticket - Soporte Técnico</title>
    <link rel="stylesheet" href="../../assets/css/styles.css">
</head>
<body>
    <main class="contenedor">
        <?php require __DIR__ . '/../compartido/menu.php'; ?>

        <p><a href="registrar_tickets.php">Volver a tickets</a></p>

        <?php if ($ticket === null): ?>
            <h1>Ticket no encontrado</h1>
            <p class="alerta alerta-error">No existe un ticket con el identificador indicado.</p>
        <?php else: ?>
            <h1>Seguimiento del Ticket #<?php echo (int) $ticket['id_ticket']; ?></h1>

            <?php if ($resultado !== null): ?>
                <p class="alerta <?php echo $resultado['ok'] ? 'alerta-ok' : 'alerta-error'; ?>">
                    <?php echo e($resultado['mensaje']); ?>
                </p>
            <?php endif; ?>

            <!-- Datos generales del ticket, el cliente y el equipo -->
            <section class="ficha-ticket">
                <p><strong>Estado actual:</strong>
                    <span class="badge <?php echo e(claseEstado($ticket['estado_actual'])); ?>">
                        <?php echo e($ticket['estado_actual']); ?>
                    </span>
                </p>
                <p><strong>Cliente:</strong> <?php echo e($ticket['nombres'] . ' (' . $ticket['cedula'] . ')'); ?></p>
                <p><strong>Contacto:</strong> <?php echo e($ticket['telefono'] . ' / ' . $ticket['correo']); ?></p>
                <p><strong>Equipo:</strong> <?php echo e($ticket['tipo_equipo'] . ' - ' . $ticket['marca'] . ' ' . $ticket['modelo'] . ' | Serie: ' . $ticket['numero_serie']); ?></p>
                <p><strong>Falla reportada:</strong> <?php echo e($ticket['descripcion_falla']); ?></p>
                <p><strong>Fecha de ingreso:</strong> <?php echo e($ticket['fecha_ingreso']); ?></p>
                <p><strong>Fecha de cierre:</strong> <?php echo e($ticket['fecha_cierre'] ?? 'Pendiente'); ?></p>
            </section>

            <hr>

            <!-- Actualización de estado y registro de diagnóstico o trabajo realizado -->
            <h2>Actualizar Estado o Registrar Avance</h2>

            <?php if ($ticket['estado_actual'] === ESTADO_CIERRE): ?>
                <p class="alerta alerta-ok">Este ticket ya fue entregado y está cerrado; no admite más cambios.</p>
            <?php else: ?>
                <form id="form-seguimiento" method="POST" action="" novalidate>
                    <input type="hidden" name="id_ticket" value="<?php echo (int) $ticket['id_ticket']; ?>">

                    <div class="campo">
                        <label for="nuevo_estado">Estado del Ticket</label>
                        <select id="nuevo_estado" name="nuevo_estado" required>
                            <?php foreach (ESTADOS_TICKET as $estadoOpcion): ?>
                                <?php $sel = ($ticket['estado_actual'] === $estadoOpcion) ? 'selected' : ''; ?>
                                <option value="<?php echo e($estadoOpcion); ?>" <?php echo $sel; ?>>
                                    <?php echo e($estadoOpcion); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="campo">
                        <label for="detalle_diagnostico">Detalle del Diagnóstico o Avance</label>
                        <textarea id="detalle_diagnostico" name="detalle_diagnostico" rows="3" required maxlength="1000"></textarea>
                    </div>

                    <div class="campo">
                        <label for="trabajo_realizado">Trabajo Realizado (opcional)</label>
                        <textarea id="trabajo_realizado" name="trabajo_realizado" rows="3" maxlength="1000"></textarea>
                    </div>

                    <button type="submit">Guardar Actualización</button>
                </form>
            <?php endif; ?>

            <hr>

            <!-- Historial cronológico de diagnósticos y cambios de estado -->
            <h2>Historial de Diagnósticos y Estados</h2>

            <table>
                <thead>
                    <tr>
                        <th>Fecha</th>
                        <th>Estado</th>
                        <th>Diagnóstico / Avance</th>
                        <th>Trabajo Realizado</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($historial)): ?>
                        <tr>
                            <td colspan="4">Sin registros en el historial todavía.</td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($historial as $item): ?>
                            <tr>
                                <td><?php echo e($item['fecha_actualizacion']); ?></td>
                                <td>
                                    <span class="badge <?php echo e(claseEstado($item['estado_registrado'])); ?>">
                                        <?php echo e($item['estado_registrado']); ?>
                                    </span>
                                </td>
                                <td><?php echo e($item['detalle_diagnostico']); ?></td>
                                <td><?php echo e($item['trabajo_realizado'] ?? '—'); ?></td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        <?php endif; ?>
    </main>

    <script src="../../assets/js/validaciones.js"></script>
</body>
</html>