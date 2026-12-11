<?php

const ESTADOS_TICKET = [
    'Recibido',
    'En diagnóstico',
    'En reparación',
    'Listo para entrega',
    'Entregado',
];

const ESTADO_INICIAL = 'Recibido';
const ESTADO_CIERRE  = 'Entregado';

function e($texto): string
{
    return htmlspecialchars((string) $texto, ENT_QUOTES, 'UTF-8');
}

// Convierte el estado al nombre de clase CSS correspondiente
function claseEstado(string $estado): string
{
    $sinTildes = strtr(mb_strtolower($estado, 'UTF-8'), [
        'á' => 'a',
        'é' => 'e',
        'í' => 'i',
        'ó' => 'o',
        'ú' => 'u',
    ]);
    return 'estado-' . str_replace(' ', '-', $sinTildes);
}