<?php

require_once __DIR__ . '/../../logica/clientes_crud.php';
require_once __DIR__ . '/../../logica/utilidades.php';

$resultado = null;
$busqueda = trim($_GET['buscar'] ?? '');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $resultado = registrarCliente($pdo, $_POST);
}

$clientes = listarClientes($pdo, $busqueda);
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
            <p class="alerta <?php echo $resultado['ok'] ? 'alerta-ok' : 'alerta-error'; ?>">
                <?php echo e($resultado['mensaje']); ?>
            </p>
        <?php endif; ?>

        <form id="form-cliente" method="POST" action="" novalidate>
            <div class="campo">
                <label for="cedula">Cédula / Identificación</label>
                <input type="text" id="cedula" name="cedula" required maxlength="10" pattern="\d{10}" inputmode="numeric">
            </div>

            <div class="campo">
                <label for="nombres">Nombres y Apellidos</label>
                <input type="text" id="nombres" name="nombres" required maxlength="120">
            </div>

            <div class="campo">
                <label for="telefono">Teléfono</label>
                <input type="text" id="telefono" name="telefono" required maxlength="10" pattern="\d{10}" inputmode="numeric">
            </div>

            <div class="campo">
                <label for="correo">Correo Electrónico</label>
                <input type="email" id="correo" name="correo" required maxlength="120">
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
                        <td colspan="7">No hay clientes registrados todavía.</td>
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
                            <td><a href="../equipos/registrar_equipos.php?id_cliente=<?php echo (int) $cliente['id_cliente']; ?>">Ver equipos</a></td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </main>

    <script src="../../assets/js/validaciones.js"></script>
</body>
</html>