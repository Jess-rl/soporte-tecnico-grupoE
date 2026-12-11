<?php

// Obtiene el nombre del archivo actual para resaltar la sección activa
$actual = basename($_SERVER['PHP_SELF'] ?? '');

// Devuelve la clase activo si el enlace coincide con la vista abierta
function claseMenu(string $archivo, string $actual): string
{
    return $archivo === $actual ? ' class="activo"' : '';
}
?>
<!-- Menú principal de navegación entre módulos -->
<nav class="nav-principal">
    <a href="../../index.html">Inicio</a>
    <a href="../clientes/registrar_clientes.php"<?php echo claseMenu('registrar_clientes.php', $actual); ?>>Clientes</a>
    <a href="../equipos/registrar_equipos.php"<?php echo claseMenu('registrar_equipos.php', $actual); ?>>Equipos</a>
    <a href="../tickets/registrar_tickets.php"<?php echo claseMenu('registrar_tickets.php', $actual); ?>>Tickets</a>
</nav>