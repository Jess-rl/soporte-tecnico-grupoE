<?php
// ============================================================================
// Archivo: vistas/equipos/registrar_equipos.php
// Propósito: Registrar equipos vinculados a clientes, filtrar el listado por
//            cliente y enlazar cada equipo hacia la apertura de tickets.
// ============================================================================

require_once __DIR__ . '/../../logica/equipos_crud.php';
require_once __DIR__ . '/../../logica/utilidades.php';

/** @var PDO|null $pdo */
if (!($pdo instanceof PDO)) {
    mostrarErrorAmigable('No hay conexión disponible con la base de datos.');
}

/** @var PDO $pdo */
$resultado       = null;
$idFiltroCliente = filter_var($_GET['id_cliente'] ?? 0, FILTER_VALIDATE_INT);
$idFiltroCliente = ($idFiltroCliente !== false && $idFiltroCliente > 0) ? $idFiltroCliente : 0;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $resultado = registrarEquipo($pdo, $_POST);
}

$clientes = listarClientesBasico($pdo);
$equipos  = listarEquipos($pdo, $idFiltroCliente);

// Conserva los valores ingresados solo cuando hubo error al guardar
$conservarDatos = ($_SERVER['REQUEST_METHOD'] === 'POST' && ($resultado === null || !$resultado['ok']));
$valCliente     = $conservarDatos
    ? (int) (filter_var($_POST['id_cliente'] ?? 0, FILTER_VALIDATE_INT) ?: 0)
    : $idFiltroCliente;
$valTipoEquipo  = $conservarDatos ? trim((string) ($_POST['tipo_equipo'] ?? '')) : '';
$valMarca       = $conservarDatos ? trim((string) ($_POST['marca'] ?? '')) : '';
$valModelo      = $conservarDatos ? trim((string) ($_POST['modelo'] ?? '')) : '';
$valSerie       = $conservarDatos ? trim((string) ($_POST['numero_serie'] ?? '')) : '';
$valObs         = $conservarDatos ? trim((string) ($_POST['observaciones'] ?? '')) : '';
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Registro de Equipos - Soporte Técnico</title>
    <link rel="stylesheet" href="../../assets/css/styles.css">
</head>
<body>
    <main class="contenedor">
        <?php require __DIR__ . '/../compartido/menu.php'; ?>

        <h1>Registro de Equipos</h1>

        <?php if ($resultado !== null): ?>
            <p class="alerta <?php echo $resultado['ok'] ? 'alerta-ok' : 'alerta-error'; ?>" role="alert">
                <?php echo e($resultado['mensaje']); ?>
            </p>
        <?php endif; ?>

        <!-- Formulario de registro de equipo asociado a un cliente -->
        <form id="form-equipo" method="POST" action="" novalidate>
            <div class="campo">
                <label for="id_cliente">Cliente</label>
                <select id="id_cliente" name="id_cliente" required>
                    <option value="">Selecciona un cliente</option>
                    <?php foreach ($clientes as $cliente): ?>
                        <?php $seleccionado = ((int) $cliente['id_cliente'] === $valCliente) ? 'selected' : ''; ?>
                        <option value="<?php echo (int) $cliente['id_cliente']; ?>" <?php echo $seleccionado; ?>>
                            <?php echo e($cliente['nombres'] . ' (' . $cliente['cedula'] . ')'); ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="campo">
                <label for="tipo_equipo">Tipo de Equipo</label>
                <input
                    type="text"
                    id="tipo_equipo"
                    name="tipo_equipo"
                    value="<?php echo e($valTipoEquipo); ?>"
                    required
                    maxlength="60"
                    placeholder="Ej. Laptop, Impresora, PC de escritorio"
                >
            </div>

            <div class="campo">
                <label for="marca">Marca</label>
                <input
                    type="text"
                    id="marca"
                    name="marca"
                    value="<?php echo e($valMarca); ?>"
                    required
                    maxlength="60"
                >
            </div>

            <div class="campo">
                <label for="modelo">Modelo</label>
                <input
                    type="text"
                    id="modelo"
                    name="modelo"
                    value="<?php echo e($valModelo); ?>"
                    required
                    maxlength="80"
                >
            </div>

            <div class="campo">
                <label for="numero_serie">Número de Serie</label>
                <input
                    type="text"
                    id="numero_serie"
                    name="numero_serie"
                    value="<?php echo e($valSerie); ?>"
                    required
                    maxlength="100"
                >
            </div>

            <div class="campo">
                <label for="observaciones">Observaciones Iniciales</label>
                <textarea
                    id="observaciones"
                    name="observaciones"
                    rows="3"
                    maxlength="500"
                    placeholder="Estado físico, cargador, golpes o detalles visibles"
                ><?php echo e($valObs); ?></textarea>
            </div>

            <button type="submit">Registrar Equipo</button>
        </form>

        <hr>

        <h2>Equipos Registrados</h2>

        <!-- Filtro de equipos por cliente -->
        <form method="GET" action="">
            <label for="filtro_cliente">Filtrar por cliente:</label>
            <select id="filtro_cliente" name="id_cliente">
                <option value="0">Todos los clientes</option>
                <?php foreach ($clientes as $cliente): ?>
                    <?php $selFiltro = ((int) $cliente['id_cliente'] === $idFiltroCliente) ? 'selected' : ''; ?>
                    <option value="<?php echo (int) $cliente['id_cliente']; ?>" <?php echo $selFiltro; ?>>
                        <?php echo e($cliente['nombres'] . ' (' . $cliente['cedula'] . ')'); ?>
                    </option>
                <?php endforeach; ?>
            </select>
            <button type="submit">Filtrar</button>
        </form>

        <!-- Listado de equipos y acceso para abrir ticket -->
        <div class="tabla-responsive">
            <table>
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Cliente</th>
                        <th>Cédula</th>
                        <th>Equipo</th>
                        <th>Marca / Modelo</th>
                        <th>N.° Serie</th>
                        <th>Observaciones</th>
                        <th>Ticket</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($equipos)): ?>
                        <tr>
                            <td colspan="8">No hay equipos registrados con este filtro.</td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($equipos as $equipo): ?>
                            <tr>
                                <td><?php echo (int) $equipo['id_equipo']; ?></td>
                                <td><?php echo e($equipo['nombres']); ?></td>
                                <td><?php echo e($equipo['cedula']); ?></td>
                                <td><?php echo e($equipo['tipo_equipo']); ?></td>
                                <td><?php echo e($equipo['marca'] . ' ' . $equipo['modelo']); ?></td>
                                <td><?php echo e($equipo['numero_serie']); ?></td>
                                <td><?php echo e($equipo['observaciones'] ?? 'Sin observaciones'); ?></td>
                                <td>
                                    <a href="../tickets/registrar_tickets.php?id_equipo=<?php echo (int) $equipo['id_equipo']; ?>">
                                        Abrir ticket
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