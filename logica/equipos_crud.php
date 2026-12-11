<?php

require_once __DIR__ . '/../config/conexion.php';
require_once __DIR__ . '/clientes_crud.php';

function registrarEquipo(PDO $pdo, array $datos): array
{
    $idCliente     = (int) ($datos['id_cliente'] ?? 0);
    $tipoEquipo    = trim($datos['tipo_equipo'] ?? '');
    $marca         = trim($datos['marca'] ?? '');
    $modelo        = trim($datos['modelo'] ?? '');
    $numeroSerie   = trim($datos['numero_serie'] ?? '');
    $observaciones = trim($datos['observaciones'] ?? '');

    if ($idCliente <= 0) {
        return ['ok' => false, 'mensaje' => 'Selecciona el cliente dueño del equipo.'];
    }

    if ($tipoEquipo === '' || $marca === '' || $modelo === '' || $numeroSerie === '') {
        return ['ok' => false, 'mensaje' => 'Tipo, marca, modelo y número de serie son obligatorios.'];
    }

    if (
        mb_strlen($tipoEquipo) > 60
        || mb_strlen($marca) > 60
        || mb_strlen($modelo) > 80
        || mb_strlen($numeroSerie) > 100
    ) {
        return ['ok' => false, 'mensaje' => 'Uno de los campos supera la longitud permitida.'];
    }

    // Evita textos excesivos en observaciones aunque el campo sea TEXT
    if (mb_strlen($observaciones) > 500) {
        return ['ok' => false, 'mensaje' => 'Las observaciones no pueden superar los 500 caracteres.'];
    }

    try {
        $stmtCliente = $pdo->prepare('SELECT id_cliente FROM Clientes WHERE id_cliente = :id LIMIT 1');
        $stmtCliente->execute([':id' => $idCliente]);

        if (!$stmtCliente->fetch()) {
            return ['ok' => false, 'mensaje' => 'El cliente seleccionado no existe.'];
        }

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

function listarEquipos(PDO $pdo, int $idCliente = 0): array
{
    $sql = 'SELECT e.id_equipo, e.tipo_equipo, e.marca, e.modelo, e.numero_serie, e.observaciones,
                    c.id_cliente, c.cedula, c.nombres
            FROM Equipos e
            INNER JOIN Clientes c ON c.id_cliente = e.id_cliente';

    if ($idCliente > 0) {
        $stmt = $pdo->prepare($sql . ' WHERE e.id_cliente = :id_cliente ORDER BY e.id_equipo DESC');
        $stmt->execute([':id_cliente' => $idCliente]);
        return $stmt->fetchAll();
    }

    return $pdo->query($sql . ' ORDER BY e.id_equipo DESC')->fetchAll();
}