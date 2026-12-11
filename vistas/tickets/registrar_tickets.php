<?php
// ============================================================================
// Archivo: vistas/tickets/registrar_tickets.php
// Propósito: Abrir tickets de soporte para equipos registrados, filtrar por
//            estado y acceder al seguimiento detallado de cada ticket.
// ============================================================================

require_once __DIR__ . '/../../logica/tickets_crud.php';
require_once __DIR__ . '/../../logica/utilidades.php';

/** @var PDO|null $pdo */
if (!($pdo instanceof PDO)) {
    mostrarErrorAmigable('No hay conexión disponible con la base de datos.');
}

/** @var PDO $pdo */
$resultado               = null;
$idEquipoPreseleccionado = filter_var($_GET['id_equipo'] ?? 0, FILTER_VALIDATE_INT);
$idEquipoPreseleccionado = ($idEquipoPreseleccionado !== false && $idEquipoPreseleccionado > 0)
    ? $idEquipoPreseleccionado
    : 0;
$estadoFiltro            = trim((string) ($_GET['estado'] ?? ''));

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $resultado = crearTicket($pdo, $_POST);
}

$equipos = listarEquipos($pdo);
$tickets = listarTickets($pdo, $estadoFiltro);

// Conserva los valores ingresados solo cuando hubo error al abrir el ticket
$conservarDatos = ($_SERVER['REQUEST_METHOD'] === 'POST' && ($resultado === null || !$resultado['ok']));
$valIdEquipo    = $conservarDatos
    ? (int) (filter_var($_POST['id_equipo'] ?? 0, FILTER_VALIDATE_INT) ?: 0)
    : $idEquipoPreseleccionado;
$valDescripcion = $conservarDatos ? trim((string) ($_POST['descripcion_falla'] ?? '')) : '';
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Registro y Listado de Tickets - Soporte Técnico</title>
    <link rel="stylesheet" href="../../assets/css/styles.css">
</head>
<body>
    <main class="contenedor">
        <?php require __DIR__ . '/../compartido/menu.php'; ?>

        <h1>Tickets de Soporte Técnico</h1>

        <?php if ($resultado !== null): ?>
            <p class="alerta <?php echo $resultado['ok'] ? 'alerta-ok' : 'alerta-error'; ?>" role="alert">
                <?php echo e($resultado['mensaje']); ?>
            </p>
        <?php endif; ?>

        <!-- Formulario para abrir un ticket sobre un equipo registrado -->
        <form id="form-ticket" method="POST" action="" novalidate>
            <div class="campo">
                <label for="id_equipo">Equipo</label>
                <select id="id_equipo" name="id_equipo" required>
                    <option value="">Selecciona un equipo</option>
                    <?php foreach ($equipos as $equipo): ?>
                        <?php $selEquipo = ((int) $equipo['id_equipo'] === $valIdEquipo) ? 'selected' : ''; ?>
                        <option value="<?php echo (int) $equipo['id_equipo']; ?>" <?php echo $selEquipo; ?>>
                            <?php echo e('#' . $equipo['id_equipo'] . ' - ' . $equipo['tipo_equipo'] . ' ' . $equipo['marca'] . ' ' . $equipo['modelo'] . ' (' . $equipo['nombres'] . ')'); ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="campo">
                <label for="descripcion_falla">Descripción de la Falla Reportada</label>
                <textarea
                    id="descripcion_falla"
                    name="descripcion_falla"
                    rows="4"
                    required
                    minlength="10"
                    maxlength="1000"
                    placeholder="Describe qué problema presenta el equipo al ingresar"
                ><?php echo e($valDescripcion); ?></textarea>
            </div>

            <button type="submit">Abrir Ticket</button>
        </form>

        <hr>

        <h2>Tickets Registrados</h2>

        <!-- Filtro por estado actual del ticket -->
        <form method="GET" action="">
            <label for="estado">Filtrar por estado:</label>
            <select id="estado" name="estado">
                <option value="">Todos</option>
                <?php foreach (ESTADOS_TICKET as $estadoOpcion): ?>
                    <?php $selEstado = ($estadoFiltro === $estadoOpcion) ? 'selected' : ''; ?>
                    <option value="<?php echo e($estadoOpcion); ?>" <?php echo $selEstado; ?>>
                        <?php echo e($estadoOpcion); ?>
                    </option>
                <?php endforeach; ?>
            </select>
            <button type="submit">Filtrar</button>
        </form>

        <!-- Listado general de tickets y acceso a su seguimiento -->
        <div class="tabla-responsive">
            <table>
                <thead>
                    <tr>
                        <th>Ticket</th>
                        <th>Cliente</th>
                        <th>Equipo</th>
                        <th>Falla Reportada</th>
                        <th>Estado</th>
                        <th>Fecha Ingreso</th>
                        <th>Fecha Cierre</th>
                        <th>Seguimiento</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($tickets)): ?>
                        <tr>
                            <td colspan="8">No hay tickets para mostrar con este filtro.</td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($tickets as $ticket): ?>
                            <tr>
                                <td>#<?php echo (int) $ticket['id_ticket']; ?></td>
                                <td><?php echo e($ticket['nombres']); ?></td>
                                <td><?php echo e($ticket['tipo_equipo'] . ' - ' . $ticket['marca'] . ' ' . $ticket['modelo']); ?></td>
                                <td><?php echo e($ticket['descripcion_falla']); ?></td>
                                <td>
                                    <span class="estado <?php echo e(claseEstado($ticket['estado_actual'])); ?>">
                                        <?php echo e($ticket['estado_actual']); ?>
                                    </span>
                                </td>
                                <td><?php echo e($ticket['fecha_ingreso']); ?></td>
                                <td><?php echo e($ticket['fecha_cierre'] ?? 'Pendiente'); ?></td>
                                <td>
                                    <a href="seguimiento_ticket.php?id=<?php echo (int) $ticket['id_ticket']; ?>">
                                        Gestionar
                                    </a>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </main>

    <script src="../../assets/js/validaciones.js"></script>
</body>
</html>