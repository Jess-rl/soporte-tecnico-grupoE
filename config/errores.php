<?php
// Manejo central de errores de la aplicación.
// Los detalles técnicos van al log del servidor; al usuario solo se le muestra un aviso simple.

ini_set('display_errors', '0');
ini_set('log_errors', '1');
error_reporting(E_ALL);

function registrarError(string $contexto, Throwable $e): void
{
    error_log(
        "[soporte_tecnico] {$contexto}: " . $e->getMessage()
        . ' en ' . $e->getFile() . ':' . $e->getLine()
    );
}

function mostrarErrorAmigable(string $mensaje): void
{
    if (!headers_sent()) {
        http_response_code(503);
        header('Content-Type: text/html; charset=utf-8');
    }

    echo '<!DOCTYPE html><html lang="es"><meta charset="UTF-8"><title>Aviso</title>'
        . '<body style="font-family:Arial,sans-serif;padding:24px;line-height:1.5">'
        . '<h2>No se pudo completar la operación</h2>'
        . '<p>' . htmlspecialchars($mensaje, ENT_QUOTES, 'UTF-8') . '</p>'
        . '</body></html>';
    exit;
}

set_exception_handler(function (Throwable $e): void {
    registrarError('Error no controlado', $e);
    mostrarErrorAmigable('Ocurrió un problema inesperado. Inténtalo de nuevo en unos minutos.');
});