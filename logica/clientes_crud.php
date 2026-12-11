<?php

require_once __DIR__ . '/../config/conexion.php';

function registrarCliente(PDO $pdo, array $datos): array
{
    $cedula   = trim($datos['cedula'] ?? '');
    $nombres  = trim($datos['nombres'] ?? '');
    $telefono = trim($datos['telefono'] ?? '');
    $correo   = trim($datos['correo'] ?? '');

    if ($cedula === '' || $nombres === '' || $telefono === '' || $correo === '') {
        return [
            'ok' => false,
            'mensaje' => 'Todos los campos del cliente son obligatorios.'
        ];
    }

    if (!preg_match('/^\d{10}$/', $cedula)) {
        return [
            'ok' => false,
            'mensaje' => 'La cédula debe tener exactamente 10 dígitos numéricos.'
        ];
    }

    if (!preg_match('/^\d{10}$/', $telefono)) {
        return [
            'ok' => false,
            'mensaje' => 'El teléfono debe tener exactamente 10 dígitos numéricos.'
        ];
    }

    // Límites alineados con el tamaño de columna en la base de datos
    if (mb_strlen($nombres) > 120) {
        return [
            'ok' => false,
            'mensaje' => 'El nombre no puede superar los 120 caracteres.'
        ];
    }

    if (mb_strlen($correo) > 120) {
        return [
            'ok' => false,
            'mensaje' => 'El correo no puede superar los 120 caracteres.'
        ];
    }

    if (!filter_var($correo, FILTER_VALIDATE_EMAIL)) {
        return [
            'ok' => false,
            'mensaje' => 'El formato del correo electrónico no es válido.'
        ];
    }

    try {
        $sqlExiste = 'SELECT id_cliente FROM Clientes WHERE cedula = :cedula LIMIT 1';
        $stmtExiste = $pdo->prepare($sqlExiste);
        $stmtExiste->execute([':cedula' => $cedula]);

        if ($stmtExiste->fetch()) {
            return [
                'ok' => false,
                'mensaje' => 'Ya existe un cliente registrado con esa cédula.'
            ];
        }

        $sqlInsert = 'INSERT INTO Clientes (cedula, nombres, telefono, correo)
                        VALUES (:cedula, :nombres, :telefono, :correo)';
        $stmtInsert = $pdo->prepare($sqlInsert);
        $stmtInsert->execute([
            ':cedula'   => $cedula,
            ':nombres'  => $nombres,
            ':telefono' => $telefono,
            ':correo'   => $correo,
        ]);

        return [
            'ok' => true,
            'mensaje' => 'Cliente registrado correctamente.'
        ];
    } catch (PDOException $e) {
        // Por si dos envíos chocan al mismo tiempo en la restricción UNIQUE
        if ($e->getCode() === '23000') {
            return [
                'ok' => false,
                'mensaje' => 'Ya existe un cliente registrado con esa cédula.'
            ];
        }

        registrarError('Registrar cliente', $e);
        return [
            'ok' => false,
            'mensaje' => 'No se pudo guardar el cliente. Inténtalo de nuevo.'
        ];
    }
}

function listarClientes(PDO $pdo, string $busqueda = ''): array
{
    $filtro = trim($busqueda);

    if ($filtro !== '') {
        // Nombres distintos en los placeholders porque EMULATE_PREPARES está desactivado
        $sql = 'SELECT id_cliente, cedula, nombres, telefono, correo, fecha_registro
                FROM Clientes
                WHERE cedula LIKE :busqueda_cedula OR nombres LIKE :busqueda_nombres
                ORDER BY id_cliente DESC';
        $stmt = $pdo->prepare($sql);
        $like = '%' . $filtro . '%';
        $stmt->execute([
            ':busqueda_cedula'  => $like,
            ':busqueda_nombres' => $like,
        ]);
        return $stmt->fetchAll();
    }

    $sql = 'SELECT id_cliente, cedula, nombres, telefono, correo, fecha_registro
            FROM Clientes
            ORDER BY id_cliente DESC';
    $stmt = $pdo->query($sql);
    return $stmt->fetchAll();
}

function listarClientesBasico(PDO $pdo): array
{
    $sql = 'SELECT id_cliente, cedula, nombres
            FROM Clientes
            ORDER BY nombres ASC';
    return $pdo->query($sql)->fetchAll();
}