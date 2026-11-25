<?php
// Abre la conexion con MariaDB.
// Cada pagina que necesite la base de datos escribe al inicio:
//   require 'conexion.php';
// y despues usa la variable $conexion.

// 1. Verificar que exista el archivo de configuracion.
if (!file_exists(__DIR__ . '/config.php')) {
    error_log('Control de Equipos: falta el archivo config.php en ' . __DIR__);
    die('El sistema no esta configurado. Avise al administrador.');
}

require __DIR__ . '/config.php';

// 2. Hacer que los errores de MariaDB se conviertan en excepciones.
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

// 3. Intentar conectar.
try {
    $conexion = new mysqli($db_servidor, $db_usuario, $db_password, $db_nombre);
    $conexion->set_charset('utf8mb4');
} catch (mysqli_sql_exception $e) {
    // El detalle tecnico se guarda en el registro de errores del servidor.
    error_log('Control de Equipos: error de conexion con MariaDB: ' . $e->getMessage());
    // Al usuario solo se le muestra un mensaje sencillo.
    die('No fue posible conectar con la base de datos. Intente mas tarde.');
}
