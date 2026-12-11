<?php
// ============================================================================
// Archivo: logica/utilidades.php
// Propósito: Definir constantes de estado de tickets y funciones auxiliares
//            compartidas para escape seguro de salida y clases visuales.
// ============================================================================

const ESTADOS_TICKET = [
    'Recibido',
    'En diagnóstico',
    'En reparación',
    'Listo para entrega',
    'Entregado',
];

const ESTADO_INICIAL = 'Recibido';
const ESTADO_CIERRE  = 'Entregado';

/**
 * Escapa valores de texto para salida HTML segura (prevención básica de XSS).
 */
function e($texto): string
{
    return htmlspecialchars((string) $texto, ENT_QUOTES, 'UTF-8');
}

/**
 * Convierte el nombre de un estado en un slug válido para clase CSS (ej. "estado-en-diagnostico").
 */
function claseEstado(string $estado): string
{
    $limpio = trim($estado);
    $minusculas = function_exists('mb_strtolower')
        ? mb_strtolower($limpio, 'UTF-8')
        : strtolower($limpio);

    $sinTildes = strtr($minusculas, [
        'á' => 'a',
        'é' => 'e',
        'í' => 'i',
        'ó' => 'o',
        'ú' => 'u',
        'ü' => 'u',
        'ñ' => 'n',
    ]);

    $slug = preg_replace('/[^a-z0-9]+/', '-', $sinTildes);
    $slug = trim((string) $slug, '-');

    return 'estado-' . ($slug !== '' ? $slug : 'desconocido');
}