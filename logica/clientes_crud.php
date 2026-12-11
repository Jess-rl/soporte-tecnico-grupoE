<?php
// ============================================================================
// Archivo: logica/clientes_crud.php
// Propósito: Gestionar el registro y consulta de clientes con validación de
//            datos, prevención de duplicados y manejo seguro ante fallos.
// ============================================================================

require_once __DIR__ . '/../config/conexion.php';

/**
 * Calcula la longitud de texto de forma segura (con soporte multibyte si está disponible).
 */
function longitudTextoCliente(string $valor): int
{
    return function_exists('mb_strlen') ? mb_strlen($valor, 'UTF-8') : strlen($valor);
}

/**
 * Normaliza a minúsculas de forma segura.
 */
function minusculasCliente(string $valor): string
{
    return function_exists('mb_strtolower') ? mb_strtolower($valor, 'UTF-8') : strtolower($valor);
}

/**
 * Escapa comodines LIKE (% y _) para búsquedas literales seguras.
 */
function escaparLikeCliente(string $texto): string
{
    return str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $texto);
}

/**
 * Registra un nuevo cliente tras validar formato, longitud y unicidad de cédula.
 */
function registrarCliente(PDO $pdo, array $datos): array
{
    $cedula   = trim((string)($datos['cedula'] ?? ''));
    $nombres  = trim((string)($datos['nombres'] ?? ''));
    $telefono = trim((string)($datos['telefono'] ?? ''));
    $correo   = minusculasCliente(trim((string)($datos['correo'] ?? '')));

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
    if (longitudTextoCliente($nombres) > 120) {
        return [
            'ok' => false,
            'mensaje' => 'El nombre no puede superar los 120 caracteres.'
        ];
    }

    if (longitudTextoCliente($correo) > 120) {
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
        // Cubre condiciones de carrera en la restricción UNIQUE de cédula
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

/**
 * Lista clientes completos, opcionalmente filtrados por cédula o nombres.
 */
function listarClientes(PDO $pdo, string $busqueda = ''): array
{
    $filtro = trim($busqueda);

    try {
        if ($filtro !== '') {
            // Placeholders distintos requeridos cuando ATTR_EMULATE_PREPARES es false
            $sql = 'SELECT id_cliente, cedula, nombres, telefono, correo, fecha_registro
                    FROM Clientes
                    WHERE cedula LIKE :busqueda_cedula OR nombres LIKE :busqueda_nombres
                    ORDER BY id_cliente DESC';
            $stmt = $pdo->prepare($sql);
            $like = '%' . escaparLikeCliente($filtro) . '%';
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
    } catch (PDOException $e) {
        registrarError('Listar clientes', $e);
        return [];
    }
}

/**
 * Devuelve un listado resumido de clientes para selectores o formularios.
 */
function listarClientesBasico(PDO $pdo): array
{
    try {
        $sql = 'SELECT id_cliente, cedula, nombres
                FROM Clientes
                ORDER BY nombres ASC';
        return $pdo->query($sql)->fetchAll();
    } catch (PDOException $e) {
        registrarError('Listar clientes básico', $e);
        return [];
    }
}