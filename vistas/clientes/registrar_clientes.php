<?php
// ============================================================================
// Archivo: vistas/clientes/registrar_clientes.php (o vista equivalente)
// Propósito: Mostrar el formulario de registro de clientes, procesar altas
//            y listar/buscar clientes registrados de forma segura.
// ============================================================================

require_once __DIR__ . '/../../logica/clientes_crud.php';
require_once __DIR__ . '/../../logica/utilidades.php';

/** @var PDO|null $pdo */
if (!($pdo instanceof PDO)) {
    mostrarErrorAmigable('No hay conexión disponible con la base de datos.');
}

/** @var PDO $pdo */
$resultado = null;
$busqueda  = trim((string) ($_GET['buscar'] ?? ''));

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $resultado = registrarCliente($pdo, $_POST);
}

$clientes = listarClientes($pdo, $busqueda);

// Conserva los valores ingresados solo cuando hubo error al guardar
$conservarDatos = ($_SERVER['REQUEST_METHOD'] === 'POST' && ($resultado === null || !$resultado['ok']));
$valCedula      = $conservarDatos ? trim((string) ($_POST['cedula'] ?? '')) : '';
$valNombres     = $conservarDatos ? trim((string) ($_POST['nombres'] ?? '')) : '';
$valTelefono    = $conservarDatos ? trim((string) ($_POST['telefono'] ?? '')) : '';
$valCorreo      = $conservarDatos ? trim((string) ($_POST['correo'] ?? '')) : '';
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Registro de Clientes - Soporte Técnico</title>
    <link rel="stylesheet" href="../../assets/css/styles.css">
</head>
<body>
    <main class="contenedor">
        <?php require __DIR__ . '/../compartido/menu.php'; ?>

        <h1>Registro de Clientes</h1>

        <?php if ($resultado !== null): ?>
            <p class="alerta <?php echo $resultado['ok'] ? 'alerta-ok' : 'alerta-error'; ?>" role="alert">
                <?php echo e($resultado['mensaje']); ?>
            </p>
        <?php endif; ?>

        <form id="form-cliente" method="POST" action="" novalidate>
            <div class="campo">
                <label for="cedula">Cédula / Identificación</label>
                <input
                    type="text"
                    id="cedula"
                    name="cedula"
                    value="<?php echo e($valCedula); ?>"
                    required
                    maxlength="10"
                    pattern="\d{10}"
                    inputmode="numeric"
                >
            </div>

            <div class="campo">
                <label for="nombres">Nombres y Apellidos</label>
                <input
                    type="text"
                    id="nombres"
                    name="nombres"
                    value="<?php echo e($valNombres); ?>"
                    required
                    maxlength="120"
                >
            </div>

            <div class="campo">
                <label for="telefono">Teléfono</label>
                <input
                    type="text"
                    id="telefono"
                    name="telefono"
                    value="<?php echo e($valTelefono); ?>"
                    required
                    maxlength="10"
                    pattern="\d{10}"
                    inputmode="numeric"
                >
            </div>

            <div class="campo">
                <label for="correo">Correo Electrónico</label>
                <input
                    type="email"
                    id="correo"
                    name="correo"
                    value="<?php echo e($valCorreo); ?>"
                    required
                    maxlength="120"
                >
            </div>

            <button type="submit">Guardar Cliente</button>
        </form>

        <hr>

        <h2>Clientes Registrados</h2>

        <form method="GET" action="">
            <label for="buscar">Buscar cliente:</label>
            <input type="text" id="buscar" name="buscar" value="<?php echo e($busqueda); ?>">
            <button type="submit">Buscar</button>
        </form>

        <div class="tabla-responsive">
            <table>
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Cédula</th>
                        <th>Nombres</th>
                        <th>Teléfono</th>
                        <th>Correo</th>
                        <th>Fecha de Registro</th>
                        <th>Equipos</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($clientes)): ?>
                        <tr>
                            <td colspan="7">
                                <?php echo $busqueda !== ''
                                    ? 'No se encontraron clientes con ese criterio de búsqueda.'
                                    : 'No hay clientes registrados todavía.'; ?>
                            </td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($clientes as $cliente): ?>
                            <tr>
                                <td><?php echo (int) $cliente['id_cliente']; ?></td>
                                <td><?php echo e($cliente['cedula']); ?></td>
                                <td><?php echo e($cliente['nombres']); ?></td>
                                <td><?php echo e($cliente['telefono']); ?></td>
                                <td><?php echo e($cliente['correo']); ?></td>
                                <td><?php echo e($cliente['fecha_registro']); ?></td>
                                <td>
                                    <a href="../equipos/registrar_equipos.php?id_cliente=<?php echo (int) $cliente['id_cliente']; ?>">
                                        Ver equipos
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