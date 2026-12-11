<?php
// ============================================================================
// Archivo: logica/tickets_crud.php
// Propósito: Gestionar la apertura, seguimiento, cambio de estado e historial
//            de tickets de soporte técnico mediante transacciones y validación.
// ============================================================================

require_once __DIR__ . '/../config/conexion.php';
require_once __DIR__ . '/equipos_crud.php';
require_once __DIR__ . '/utilidades.php';

/**
 * Calcula la longitud de texto de forma segura.
 */
function longitudTextoTicket(string $valor): int
{
    return function_exists('mb_strlen') ? mb_strlen($valor, 'UTF-8') : strlen($valor);
}

/**
 * Crea un ticket activo para un equipo y registra su primer evento en Diagnosticos.
 */
function crearTicket(PDO $pdo, array $datos): array
{
    $idEquipo         = filter_var($datos['id_equipo'] ?? 0, FILTER_VALIDATE_INT);
    $idEquipo         = ($idEquipo !== false && $idEquipo > 0) ? $idEquipo : 0;
    $descripcionFalla = trim((string)($datos['descripcion_falla'] ?? ''));

    if ($idEquipo <= 0) {
        return ['ok' => false, 'mensaje' => 'Selecciona el equipo que ingresa a soporte.'];
    }

    if (longitudTextoTicket($descripcionFalla) < 10) {
        return ['ok' => false, 'mensaje' => 'Describe la falla con al menos 10 caracteres.'];
    }

    if (longitudTextoTicket($descripcionFalla) > 1000) {
        return ['ok' => false, 'mensaje' => 'La descripción de la falla no puede superar los 1000 caracteres.'];
    }

    try {
        $stmtEquipo = $pdo->prepare('SELECT id_equipo FROM Equipos WHERE id_equipo = :id LIMIT 1');
        $stmtEquipo->execute([':id' => $idEquipo]);

        if (!$stmtEquipo->fetch()) {
            return ['ok' => false, 'mensaje' => 'El equipo seleccionado no existe.'];
        }

        // Restricción de negocio: solo puede existir un ticket no cerrado por equipo
        $stmtAbierto = $pdo->prepare(
            'SELECT id_ticket FROM Tickets WHERE id_equipo = :id AND estado_actual <> :cierre LIMIT 1'
        );
        $stmtAbierto->execute([':id' => $idEquipo, ':cierre' => ESTADO_CIERRE]);
        $ticketAbierto = $stmtAbierto->fetch();

        if ($ticketAbierto) {
            return [
                'ok' => false,
                'mensaje' => 'Este equipo ya tiene abierto el ticket #' . $ticketAbierto['id_ticket'] . '. Ciérralo antes de abrir otro.'
            ];
        }

        // Transacción para garantizar que el ticket y su historial inicial queden consistentes
        $pdo->beginTransaction();

        $stmtTicket = $pdo->prepare(
            'INSERT INTO Tickets (id_equipo, descripcion_falla, estado_actual)
            VALUES (:id_equipo, :descripcion, :estado)'
        );
        $stmtTicket->execute([
            ':id_equipo'   => $idEquipo,
            ':descripcion' => $descripcionFalla,
            ':estado'      => ESTADO_INICIAL,
        ]);

        $idTicket = (int) $pdo->lastInsertId();

        registrarHistorial(
            $pdo,
            $idTicket,
            'Ticket abierto. Equipo recibido en el área de soporte.',
            null,
            ESTADO_INICIAL
        );

        $pdo->commit();

        return [
            'ok' => true,
            'mensaje' => 'Ticket #' . $idTicket . ' abierto correctamente.',
            'id_ticket' => $idTicket
        ];
    } catch (PDOException $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }

        registrarError('Abrir ticket', $e);
        return ['ok' => false, 'mensaje' => 'No se pudo abrir el ticket. Inténtalo de nuevo.'];
    }
}

/**
 * Actualiza el estado de un ticket y guarda el diagnóstico/avance en Diagnosticos.
 */
function cambiarEstadoTicket(PDO $pdo, array $datos): array
{
    $idTicket           = filter_var($datos['id_ticket'] ?? 0, FILTER_VALIDATE_INT);
    $idTicket           = ($idTicket !== false && $idTicket > 0) ? $idTicket : 0;
    $nuevoEstado        = trim((string)($datos['nuevo_estado'] ?? ''));
    $detalleDiagnostico = trim((string)($datos['detalle_diagnostico'] ?? ''));
    $trabajoRealizado   = trim((string)($datos['trabajo_realizado'] ?? ''));

    if ($idTicket <= 0) {
        return ['ok' => false, 'mensaje' => 'Selecciona un ticket válido para actualizar.'];
    }

    if (!in_array($nuevoEstado, ESTADOS_TICKET, true)) {
        return ['ok' => false, 'mensaje' => 'El estado seleccionado no es válido.'];
    }

    if ($detalleDiagnostico === '') {
        return ['ok' => false, 'mensaje' => 'Escribe el detalle del diagnóstico o avance.'];
    }

    if ($nuevoEstado === ESTADO_CIERRE && $trabajoRealizado === '') {
        return ['ok' => false, 'mensaje' => 'Indica el trabajo realizado antes de cerrar el ticket.'];
    }

    if (longitudTextoTicket($detalleDiagnostico) > 1000) {
        return ['ok' => false, 'mensaje' => 'El detalle del diagnóstico no puede superar los 1000 caracteres.'];
    }

    if (longitudTextoTicket($trabajoRealizado) > 1000) {
        return ['ok' => false, 'mensaje' => 'El trabajo realizado no puede superar los 1000 caracteres.'];
    }

    try {
        $ticket = obtenerTicket($pdo, $idTicket);

        if ($ticket === null) {
            return ['ok' => false, 'mensaje' => 'El ticket indicado no existe.'];
        }

        if ($ticket['estado_actual'] === ESTADO_CIERRE) {
            return ['ok' => false, 'mensaje' => 'El ticket ya fue entregado y está cerrado.'];
        }

        $pdo->beginTransaction();

        $sqlUpdate = 'UPDATE Tickets
                    SET estado_actual = :estado,
                        fecha_cierre = ' . ($nuevoEstado === ESTADO_CIERRE ? 'NOW()' : 'NULL') . '
                    WHERE id_ticket = :id';
        $stmtUpdate = $pdo->prepare($sqlUpdate);
        $stmtUpdate->execute([':estado' => $nuevoEstado, ':id' => $idTicket]);

        registrarHistorial($pdo, $idTicket, $detalleDiagnostico, $trabajoRealizado, $nuevoEstado);

        $pdo->commit();

        $mensaje = $nuevoEstado === $ticket['estado_actual']
            ? 'Se registró el avance. El ticket sigue en "' . $nuevoEstado . '".'
            : 'Estado actualizado a "' . $nuevoEstado . '".';

        return ['ok' => true, 'mensaje' => $mensaje];
    } catch (PDOException $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }

        registrarError('Actualizar ticket', $e);
        return ['ok' => false, 'mensaje' => 'No se pudo actualizar el ticket. No se guardó ningún cambio.'];
    }
}

/**
 * Inserta un registro en el historial de diagnósticos de un ticket.
 */
function registrarHistorial(PDO $pdo, int $idTicket, string $detalle, ?string $trabajo, string $estado): void
{
    $stmt = $pdo->prepare(
        'INSERT INTO Diagnosticos (id_ticket, detalle_diagnostico, trabajo_realizado, estado_registrado)
        VALUES (:id_ticket, :detalle, :trabajo, :estado)'
    );
    $stmt->execute([
        ':id_ticket' => $idTicket,
        ':detalle'   => $detalle,
        ':trabajo'   => ($trabajo !== null && $trabajo !== '') ? $trabajo : null,
        ':estado'    => $estado,
    ]);
}

/**
 * Lista los tickets junto con los datos básicos del equipo y cliente, filtrando por estado si aplica.
 */
function listarTickets(PDO $pdo, string $estado = ''): array
{
    $sql = 'SELECT t.id_ticket, t.descripcion_falla, t.fecha_ingreso, t.estado_actual, t.fecha_cierre,
                    e.id_equipo, e.tipo_equipo, e.marca, e.modelo, e.numero_serie,
                    c.id_cliente, c.nombres, c.cedula
            FROM Tickets t
            INNER JOIN Equipos e  ON e.id_equipo = t.id_equipo
            INNER JOIN Clientes c ON c.id_cliente = e.id_cliente';

    try {
        if (in_array($estado, ESTADOS_TICKET, true)) {
            $stmt = $pdo->prepare($sql . ' WHERE t.estado_actual = :estado ORDER BY t.id_ticket DESC');
            $stmt->execute([':estado' => $estado]);
            return $stmt->fetchAll();
        }

        return $pdo->query($sql . ' ORDER BY t.id_ticket DESC')->fetchAll();
    } catch (PDOException $e) {
        registrarError('Listar tickets', $e);
        return [];
    }
}

/**
 * Obtiene el detalle completo de un ticket específico por ID.
 */
function obtenerTicket(PDO $pdo, int $idTicket): ?array
{
    if ($idTicket <= 0) {
        return null;
    }

    $sql = 'SELECT t.id_ticket, t.descripcion_falla, t.fecha_ingreso, t.estado_actual, t.fecha_cierre,
                    e.id_equipo, e.tipo_equipo, e.marca, e.modelo, e.numero_serie,
                    c.id_cliente, c.nombres, c.cedula, c.telefono, c.correo
            FROM Tickets t
            INNER JOIN Equipos e  ON e.id_equipo = t.id_equipo
            INNER JOIN Clientes c ON c.id_cliente = e.id_cliente
            WHERE t.id_ticket = :id
            LIMIT 1';

    try {
        $stmt = $pdo->prepare($sql);
        $stmt->execute([':id' => $idTicket]);
        $ticket = $stmt->fetch();

        return $ticket ?: null;
    } catch (PDOException $e) {
        registrarError('Obtener ticket', $e);
        return null;
    }
}

/**
 * Lista el historial cronológico de diagnósticos y cambios de estado de un ticket.
 */
function listarHistorial(PDO $pdo, int $idTicket): array
{
    if ($idTicket <= 0) {
        return [];
    }

    try {
        $stmt = $pdo->prepare(
            'SELECT id_diagnostico, detalle_diagnostico, trabajo_realizado, estado_registrado, fecha_actualizacion
            FROM Diagnosticos
            WHERE id_ticket = :id
            ORDER BY fecha_actualizacion ASC, id_diagnostico ASC'
        );
        $stmt->execute([':id' => $idTicket]);
        return $stmt->fetchAll();
    } catch (PDOException $e) {
        registrarError('Listar historial de ticket', $e);
        return [];
    }
}