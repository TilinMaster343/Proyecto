<?php

function conectarDB() {
    // Configuración de la base de datos (Producción)
    $host     = "localhost";
    $usuario  = "root";
    $password = "";
    $dbName   = "FitNotes"; // Respetando mayúsculas según la regla 1
    
    // Regla 5: Evitar Error 500 por Strict Mode o Fatal Errors de MySQLi
    mysqli_report(MYSQLI_REPORT_OFF);

    // Intentar crear la conexión
    $conexion = new mysqli($host, $usuario, $password, $dbName);
    
    // Verificar si hubo un error en la conexión
    if ($conexion->connect_error) {
        error_log("Error de conexión a la BD: " . $conexion->connect_error);
        // Regla 5: Mostrar mensaje amigable en vez de fallar
        die("Lo sentimos, estamos experimentando problemas técnicos. Por favor, intenta más tarde.");
    }
    
    // Configurar el juego de caracteres a UTF-8 (soluciona error de caracteres raros)
    $conexion->set_charset("utf8mb4");
    
    // Migración silenciosa: Asegurar que exista la columna CaloriasQuemadas
    try {
        $conexion->query("ALTER TABLE sesion ADD COLUMN CaloriasQuemadas DECIMAL(10,2) DEFAULT 0");
    } catch(Exception $e) {
        // Ignorar error si la columna ya existe
    }
    
    return $conexion;
}
?>