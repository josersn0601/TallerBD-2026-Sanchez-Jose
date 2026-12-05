<?php
// Cada módulo usa $conexion para consultar MariaDB.
$config = require __DIR__ . '/config.php';

if (!is_array($config) || !isset($config['servidor'], $config['nombre'],
    $config['usuario'], $config['password']) || $config['usuario'] === '') {
    error_log('Control de Equipos: configuración de MariaDB incompleta.');
    http_response_code(503);
    exit('El sistema no está configurado. Avise al administrador.');
}

mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

try {
    $conexion = new mysqli(
        $config['servidor'], $config['usuario'], $config['password'], $config['nombre']
    );
    $conexion->set_charset('utf8mb4');
} catch (mysqli_sql_exception $e) {
    error_log('Control de Equipos: error de conexión con MariaDB (' . $e->getCode() . ').');
    http_response_code(503);
    exit('No fue posible conectar con la base de datos. Intente más tarde.');
}
