<?php
// ============================================================================
// Archivo: vistas/compartido/menu.php
// Propósito: Renderizar la barra de navegación principal y marcar la vista
//            activa según el script PHP en ejecución.
// ============================================================================

// Obtiene el nombre del archivo actual para resaltar la sección activa
$actual = basename((string) ($_SERVER['PHP_SELF'] ?? ''));

if (!function_exists('claseMenu')) {
    /**
     * Devuelve la clase CSS "activo" si el enlace coincide con la vista abierta.
     */
    function claseMenu(string $archivo, string $actual): string
    {
        return $archivo === $actual ? ' class="activo"' : '';
    }
}

if (!function_exists('ariaActualMenu')) {
    /**
     * Devuelve aria-current="page" cuando el enlace corresponde a la vista actual.
     */
    function ariaActualMenu(string $archivo, string $actual): string
    {
        return $archivo === $actual ? ' aria-current="page"' : '';
    }
}
?>
<!-- Menú principal de navegación entre módulos -->
<nav class="nav-principal" aria-label="Navegación principal">
    <a href="../../index.html">Inicio</a>
    <a href="../clientes/registrar_clientes.php"<?php echo claseMenu('registrar_clientes.php', $actual); ?><?php echo ariaActualMenu('registrar_clientes.php', $actual); ?>>Clientes</a>
    <a href="../equipos/registrar_equipos.php"<?php echo claseMenu('registrar_equipos.php', $actual); ?><?php echo ariaActualMenu('registrar_equipos.php', $actual); ?>>Equipos</a>
    <a href="../tickets/registrar_tickets.php"<?php echo claseMenu('registrar_tickets.php', $actual); ?><?php echo ariaActualMenu('registrar_tickets.php', $actual); ?>>Tickets</a>
</nav>