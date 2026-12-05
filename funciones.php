<?php
// Funciones que se usan en varias paginas.
// Cada pagina lo incluye con: require 'funciones.php';

// Lee un dato de $_POST o $_GET y le quita los espacios sobrantes.
// Si el dato no existe o no es texto (por ejemplo, si lo alteraron
// con F12), devuelve '' (texto vacio).
function leer_texto($datos, $nombre)
{
    $valor = $datos[$nombre] ?? '';
    return is_string($valor) ? trim($valor) : '';
}

// Cuenta puntos de código UTF-8, incluidos los saltos de línea.
// PCRE forma parte de PHP. Devuelve false si el texto no es UTF-8 válido.
function longitud_utf8($texto)
{
    return preg_match_all('/./su', $texto);
}

function cabe_en_varchar($texto, $maximo)
{
    $longitud = longitud_utf8($texto);
    return $longitud !== false && $longitud <= $maximo;
}

// Convierte la fecha de un campo datetime-local ('2026-11-25T10:30')
// al formato de MariaDB ('2026-11-25 10:30:00').
// Devuelve null si el texto no es una fecha valida.
// (Se usa en prestamos.php y devoluciones.php.)
function convertir_fecha($texto)
{
    if (str_contains($texto, "\0")) {
        return null;
    }
    $fecha = DateTime::createFromFormat('Y-m-d\TH:i', $texto);
    // Si la fecha no existe (por ejemplo 31 de febrero), PHP la "corrige"
    // a otro dia; al volver a darle formato ya no coincide con el texto.
    if ($fecha === false || $fecha->format('Y-m-d\TH:i') !== $texto) {
        return null;
    }
    return $fecha->format('Y-m-d H:i:s');
}

// Lee "ahora" del reloj de MariaDB, en dos formatos:
// - 'mariadb':    'AAAA-MM-DD HH:MM:SS' (para comparar fechas).
// - 'formulario': 'AAAA-MM-DDTHH:MM'    (para <input type="datetime-local">).
// En este servidor PHP esta en UTC y MariaDB en hora de Mexico; por eso
// todo el sistema usa un solo reloj: el de MariaDB.
function leer_ahora($conexion)
{
    return $conexion->query(
        "SELECT NOW() AS mariadb,
                DATE_FORMAT(NOW(), '%Y-%m-%dT%H:%i') AS formulario"
    )->fetch_assoc();
}
