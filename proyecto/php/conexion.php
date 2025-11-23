<?php
/**
 * Archivo de conexión a la base de datos.
 * Mantengo la API mysqli porque otros scripts del proyecto usan $conn->prepare()
 * Mejora: activar reporte de errores y establecer charset utf8mb4.
 */
$host = "localhost";
$usuario = "root";
$contrasena = "";
$base_datos = "tiendadeportes";

// Hacer que mysqli lance excepciones en errores (mejor para debugging durante desarrollo)
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

try {
    $conn = new mysqli($host, $usuario, $contrasena, $base_datos);
    // Establecer charset adecuado
    $conn->set_charset('utf8mb4');
} catch (mysqli_sql_exception $e) {
    // Registrar el error en el log del servidor y mostrar un mensaje genérico
    error_log("DB connection error: " . $e->getMessage());
    // En producción no mostrar detalles de error
    die("Error de conexión a la base de datos.");
}
?>

