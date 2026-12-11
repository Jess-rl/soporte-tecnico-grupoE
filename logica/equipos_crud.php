<?php
// ============================================================================
// Archivo: logica/equipos_crud.php
// Propósito: Gestionar el registro y consulta de equipos asociados a clientes,
//            validando integridad referencial, duplicados y errores SQL.
// ============================================================================

require_once __DIR__ . '/../config/conexion.php';
require_once __DIR__ . '/clientes_crud.php';

/**
 * Calcula la longitud de una cadena de forma segura.
 */
function longitudTextoEquipo(string $valor): int
{
    return function_exists('mb_strlen') ? mb_strlen($valor, 'UTF-8') : strlen($valor);
}

/**
 * Registra un nuevo equipo vinculándolo a un cliente existente.
 */
function registrarEquipo(PDO $pdo, array $datos): array
{
    $idCliente     = filter_var($datos['id_cliente'] ?? 0, FILTER_VALIDATE_INT);
    $idCliente     = ($idCliente !== false && $idCliente > 0) ? $idCliente : 0;
    $tipoEquipo    = trim((string)($datos['tipo_equipo'] ?? ''));
    $marca         = trim((string)($datos['marca'] ?? ''));
    $modelo        = trim((string)($datos['modelo'] ?? ''));
    $numeroSerie   = trim((string)($datos['numero_serie'] ?? ''));
    $observaciones = trim((string)($datos['observaciones'] ?? ''));

    if ($idCliente <= 0) {
        return ['ok' => false, 'mensaje' => 'Selecciona el cliente dueño del equipo.'];
    }

    if ($tipoEquipo === '' || $marca === '' || $modelo === '' || $numeroSerie === '') {
        return ['ok' => false, 'mensaje' => 'Tipo, marca, modelo y número de serie son obligatorios.'];
    }

    if (
        longitudTextoEquipo($tipoEquipo) > 60
        || longitudTextoEquipo($marca) > 60
        || longitudTextoEquipo($modelo) > 80
        || longitudTextoEquipo($numeroSerie) > 100
    ) {
        return ['ok' => false, 'mensaje' => 'Uno de los campos supera la longitud permitida.'];
    }

    // Limita observaciones aunque la columna en BD sea TEXT para mantener consistencia en UI/BD
    if (longitudTextoEquipo($observaciones) > 500) {
        return ['ok' => false, 'mensaje' => 'Las observaciones no pueden superar los 500 caracteres.'];
    }

    try {
        // Verifica que el cliente exista antes de insertar el equipo
        $stmtCliente = $pdo->prepare('SELECT id_cliente FROM Clientes WHERE id_cliente = :id LIMIT 1');
        $stmtCliente->execute([':id' => $idCliente]);

        if (!$stmtCliente->fetch()) {
            return ['ok' => false, 'mensaje' => 'El cliente seleccionado no existe.'];
        }

        // Evita duplicar el mismo número de serie dentro de la misma marca
        $stmtExiste = $pdo->prepare(
            'SELECT id_equipo FROM Equipos WHERE marca = :marca AND numero_serie = :serie LIMIT 1'
        );
        $stmtExiste->execute([':marca' => $marca, ':serie' => $numeroSerie]);

        if ($stmtExiste->fetch()) {
            return ['ok' => false, 'mensaje' => 'Ya existe un equipo de esa marca con ese número de serie.'];
        }

        $sqlInsert = 'INSERT INTO Equipos (id_cliente, tipo_equipo, marca, modelo, numero_serie, observaciones)
                        VALUES (:id_cliente, :tipo, :marca, :modelo, :serie, :observaciones)';
        $stmtInsert = $pdo->prepare($sqlInsert);
        $stmtInsert->execute([
            ':id_cliente'    => $idCliente,
            ':tipo'          => $tipoEquipo,
            ':marca'         => $marca,
            ':modelo'        => $modelo,
            ':serie'         => $numeroSerie,
            ':observaciones' => $observaciones !== '' ? $observaciones : null,
        ]);

        return ['ok' => true, 'mensaje' => 'Equipo registrado correctamente.'];
    } catch (PDOException $e) {
        if ($e->getCode() === '23000') {
            return ['ok' => false, 'mensaje' => 'No se pudo registrar el equipo por un dato duplicado o inválido.'];
        }

        registrarError('Registrar equipo', $e);
        return ['ok' => false, 'mensaje' => 'No se pudo guardar el equipo. Inténtalo de nuevo.'];
    }
}

/**
 * Lista los equipos registrados junto con los datos del cliente asociado.
 */
function listarEquipos(PDO $pdo, int $idCliente = 0): array
{
    $sql = 'SELECT e.id_equipo, e.tipo_equipo, e.marca, e.modelo, e.numero_serie, e.observaciones,
                    c.id_cliente, c.cedula, c.nombres
            FROM Equipos e
            INNER JOIN Clientes c ON c.id_cliente = e.id_cliente';

    try {
        if ($idCliente > 0) {
            $stmt = $pdo->prepare($sql . ' WHERE e.id_cliente = :id_cliente ORDER BY e.id_equipo DESC');
            $stmt->execute([':id_cliente' => $idCliente]);
            return $stmt->fetchAll();
        }

        return $pdo->query($sql . ' ORDER BY e.id_equipo DESC')->fetchAll();
    } catch (PDOException $e) {
        registrarError('Listar equipos', $e);
        return [];
    }
}