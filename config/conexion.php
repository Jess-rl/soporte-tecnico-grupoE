<?php
// ============================================================================
// Archivo: config/conexion.php
// Propósito: Establecer y validar la conexión PDO hacia MySQL.
// Tolerancia a fallos: captura PDOException, registra el detalle técnico en
//                      el log sin exponerlo al usuario y detiene el flujo si
//                      la conexión no está disponible.
// ============================================================================

// Cargamos primero el manejo de errores para cubrir fallos desde el inicio
require_once __DIR__ . '/errores.php';

// Configuración de conexión (toma variables de entorno si existen o usa valores locales por defecto)
$host    = getenv('DB_HOST') ?: 'localhost';
$db      = getenv('DB_NAME') ?: 'bd_soporte_tecnico';
$user    = getenv('DB_USER') ?: 'root';
$pass    = getenv('DB_PASS') ?: '';
$charset = getenv('DB_CHARSET') ?: 'utf8mb4';

// Cadena DSN y opciones seguras de PDO
$dsn = "mysql:host={$host};dbname={$db};charset={$charset}";

$options = [
    PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION, // Lanza excepciones ante errores SQL
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,       // Devuelve filas como arreglos asociativos
    PDO::ATTR_EMULATE_PREPARES   => false,                  // Usa sentencias preparadas nativas
    PDO::ATTR_TIMEOUT            => 5,                      // Evita esperas colgadas si el servidor no responde
];

$pdo = null;

try {
    // Crea la instancia PDO e impone utf8mb4 en la sesión para evitar caracteres corruptos
    $pdo = new PDO($dsn, $user, $pass, $options);
    $pdo->exec("SET NAMES {$charset}");
} catch (PDOException $e) {
    // Registra el error técnico en el log del servidor y muestra un mensaje seguro al usuario
    registrarError('Conexión a la base de datos', $e);
    mostrarErrorAmigable(
        'No se pudo establecer conexión con la base de datos en este momento. Verifica que el servicio de base de datos esté activo e inténtalo de nuevo.'
    );
    exit;
}