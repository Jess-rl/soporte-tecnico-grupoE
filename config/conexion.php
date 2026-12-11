<?php
// ============================================================================
// Archivo: config/conexion.php
// Propósito: Establecer la conexión PDO hacia MySQL en el entorno local XAMPP
// Parte 4: se carga el manejo de errores y, si la conexión falla, el detalle
//          técnico se guarda en el log y al usuario se le muestra un aviso claro
// ============================================================================

// (Parte 4) Cargamos primero el manejo de errores para que también cubra la conexión
require_once __DIR__ . '/errores.php';

// Datos de conexión local para MySQL en XAMPP
$host = 'localhost';
$db   = 'bd_soporte_tecnico';
$user = 'root';     // Usuario por defecto en XAMPP
$pass = '';         // Contraseña vacía por defecto en XAMPP
$charset = 'utf8mb4';

// Cadena de conexión (DSN) y opciones de PDO
$dsn = "mysql:host={$host};dbname={$db};charset={$charset}";

$options = [
    PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION, // Lanza excepciones si hay error SQL
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,       // Devuelve resultados como arreglo asociativo
    PDO::ATTR_EMULATE_PREPARES   => false,                  // Usa consultas preparadas reales de MySQL
];

// Intentamos abrir la conexión
try {
    $pdo = new PDO($dsn, $user, $pass, $options);
} catch (PDOException $e) {
    // (Parte 4) Antes se mostraba $e->getMessage() en pantalla, lo que revelaba datos del servidor.
    // Ahora el detalle va al log de PHP y el usuario solo ve un aviso que puede entender.
    registrarError('Conexión a la base de datos', $e);
    mostrarErrorAmigable('No se pudo conectar con la base de datos. Verifica que MySQL esté encendido en XAMPP e inténtalo de nuevo.');
}
