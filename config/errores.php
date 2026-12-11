<?php
// ============================================================================
// Archivo: config/errores.php
// Propósito: Centralizar el manejo de errores y excepciones del sistema.
// Tolerancia a fallos: oculta errores técnicos en pantalla, registra detalles
//                      en el log del servidor y muestra avisos controlados.
// ============================================================================

ini_set('display_errors', '0');
ini_set('log_errors', '1');
error_reporting(E_ALL);

/**
 * Registra el detalle técnico de una excepción o error en el log del servidor.
 */
function registrarError(string $contexto, Throwable $e): void
{
    error_log(
        "[soporte_tecnico] {$contexto}: " . $e->getMessage()
        . ' en ' . $e->getFile() . ':' . $e->getLine()
    );
}

/**
 * Muestra una vista de error amigable y segura al usuario y detiene la ejecución.
 */
function mostrarErrorAmigable(string $mensaje, int $codigoHttp = 500): void
{
    while (ob_get_level() > 0) {
        ob_end_clean();
    }

    if (!headers_sent()) {
        http_response_code($codigoHttp);
        header('Content-Type: text/html; charset=utf-8');
    }

    echo '<!DOCTYPE html><html lang="es"><head><meta charset="UTF-8">'
        . '<meta name="viewport" content="width=device-width, initial-scale=1.0">'
        . '<title>Aviso del sistema</title></head>'
        . '<body style="font-family:Arial,sans-serif;padding:24px;line-height:1.5;max-width:600px;margin:auto">'
        . '<h2>No se pudo completar la operación</h2>'
        . '<p>' . htmlspecialchars($mensaje, ENT_QUOTES, 'UTF-8') . '</p>'
        . '<p><a href="javascript:history.back()">Volver atrás</a></p>'
        . '</body></html>';
    exit;
}

// Convierte errores PHP en ErrorException para unificar su registro y manejo
set_error_handler(function (int $severidad, string $mensaje, string $archivo, int $linea): bool {
    if (!(error_reporting() & $severidad)) {
        return false;
    }
    throw new ErrorException($mensaje, 0, $severidad, $archivo, $linea);
});

// Captura excepciones no controladas en cualquier parte de la aplicación
set_exception_handler(function (Throwable $e): void {
    registrarError('Error no controlado', $e);
    mostrarErrorAmigable(
        'Ocurrió un problema inesperado al procesar tu solicitud. Inténtalo de nuevo más tarde.',
        500
    );
});