<?php
// Conexion con MariaDB (crea $conexion) y funciones compartidas
// (leer_texto, convertir_fecha, leer_ahora).
require 'conexion.php';
require 'funciones.php';

// ---------- LISTAS DE VALORES PERMITIDOS ----------

// Texto que se muestra para cada condicion guardada en la base.
$nombres_condicion = [
    'bueno'   => 'Bueno',
    'regular' => 'Regular',
    'danado'  => 'Dañado',
];

// ---------- FECHA Y HORA ACTUAL (reloj de MariaDB) ----------
// Se usa SOLO el reloj de MariaDB: en este servidor PHP esta en UTC y
// MariaDB en hora de Mexico. Asi todo el sistema usa un mismo reloj.
// - ahora_mariadb: formato de MariaDB 'AAAA-MM-DD HH:MM:SS' (para comparar).
// - ahora: formato 'AAAA-MM-DDTHH:MM' que entiende <input type="datetime-local">.
// (leer_ahora y convertir_fecha estan en funciones.php)
$fila_ahora    = leer_ahora($conexion);
$ahora_mariadb = $fila_ahora['mariadb'];
$ahora         = $fila_ahora['formulario'];

// ---------- FUNCIONES DE ESTA PAGINA ----------

// Deshace la transaccion, regresa a prestamos.php con un codigo de error
// y termina el programa. Se usa cuando falla una comprobacion.
function cancelar_prestamo($conexion, $codigo)
{
    $conexion->rollback();
    header('Location: prestamos.php?error=' . $codigo);
    exit;
}

// ---------- REGISTRAR UN PRESTAMO (POST) ----------
// Este bloque solo se ejecuta cuando se envia el formulario.
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $accion = leer_texto($_POST, 'accion');
    if ($accion !== 'registrar') {
        header('Location: prestamos.php?error=accion');
        exit;
    }

    // 1. Leer los datos del formulario.
    $id_equipo          = (int) leer_texto($_POST, 'id_equipo');
    $id_solicitante     = leer_texto($_POST, 'id_solicitante');
    $id_usuario         = (int) leer_texto($_POST, 'id_usuario');
    $condicion_prestamo = leer_texto($_POST, 'condicion_prestamo');
    $fecha_prestamo     = convertir_fecha(leer_texto($_POST, 'fecha_prestamo'));
    $fecha_prev_dev     = convertir_fecha(leer_texto($_POST, 'fecha_prev_dev'));

    // 2. Validaciones que no necesitan consultar la base.
    if ($id_equipo <= 0 || $id_solicitante === '' || $id_usuario <= 0) {
        header('Location: prestamos.php?error=vacios');
        exit;
    }
    if (!isset($nombres_condicion[$condicion_prestamo])) {
        header('Location: prestamos.php?error=condicion');
        exit;
    }
    if ($fecha_prestamo === null || $fecha_prev_dev === null) {
        header('Location: prestamos.php?error=fecha_invalida');
        exit;
    }
    // Las fechas tienen el formato 'AAAA-MM-DD HH:MM:SS', por eso se
    // pueden comparar como textos: el orden del texto es el orden del tiempo.
    if ($fecha_prestamo > $ahora_mariadb) {
        header('Location: prestamos.php?error=fecha_futura');
        exit;
    }
    if ($fecha_prev_dev < $fecha_prestamo) {
        header('Location: prestamos.php?error=fechas');
        exit;
    }

    // 3. Transaccion: todas las comprobaciones y los cambios juntos.
    try {
        $conexion->begin_transaction();

        // 3.1 Bloquear el equipo con FOR UPDATE y revisar que este disponible.
        //     Si otra persona intenta prestar el mismo equipo al mismo tiempo,
        //     MariaDB la hace esperar hasta el commit o rollback de esta.
        $consulta = $conexion->prepare('SELECT estado FROM Equipo WHERE id_equipo = ? FOR UPDATE');
        $consulta->bind_param('i', $id_equipo);
        $consulta->execute();
        $equipo = $consulta->get_result()->fetch_assoc();

        if ($equipo === null) {
            cancelar_prestamo($conexion, 'equipo_noexiste');
        }
        if ($equipo['estado'] !== 'disponible') {
            cancelar_prestamo($conexion, 'no_disponible');
        }

        // 3.2 Segunda comprobacion en el historial: el equipo no debe tener
        //     ningun prestamo sin fecha de devolucion (prestamo activo).
        $consulta = $conexion->prepare(
            'SELECT COUNT(*) AS activos
             FROM Historial_Prestamo_Devolucion
             WHERE id_equipo = ? AND fecha_devolucion IS NULL'
        );
        $consulta->bind_param('i', $id_equipo);
        $consulta->execute();
        $fila = $consulta->get_result()->fetch_assoc();

        if ((int) $fila['activos'] > 0) {
            cancelar_prestamo($conexion, 'prestamo_activo');
        }

        // 3.2b Evitar prestamos que se solapen en el tiempo: el nuevo prestamo
        //      no puede empezar antes de la ULTIMA devolucion de este equipo.
        //      Basta con revisar la ultima: el equipo no tiene prestamos activos
        //      (paso 3.2), asi que todos los anteriores ya terminaron.
        //      MAX() devuelve NULL si el equipo nunca se ha prestado.
        $consulta = $conexion->prepare(
            'SELECT MAX(fecha_devolucion) AS ultima_devolucion
             FROM Historial_Prestamo_Devolucion
             WHERE id_equipo = ?'
        );
        $consulta->bind_param('i', $id_equipo);
        $consulta->execute();
        $fila = $consulta->get_result()->fetch_assoc();

        if ($fila['ultima_devolucion'] !== null && $fecha_prestamo < $fila['ultima_devolucion']) {
            cancelar_prestamo($conexion, 'solapamiento');
        }

        // 3.3 El usuario que entrega debe existir y estar activo.
        //     FOR UPDATE evita que lo desactiven mientras se registra el prestamo.
        $consulta = $conexion->prepare('SELECT activo FROM Usuario WHERE id_usuario = ? FOR UPDATE');
        $consulta->bind_param('i', $id_usuario);
        $consulta->execute();
        $usuario = $consulta->get_result()->fetch_assoc();

        if ($usuario === null) {
            cancelar_prestamo($conexion, 'usuario_noexiste');
        }
        if ((int) $usuario['activo'] !== 1) {
            cancelar_prestamo($conexion, 'usuario_inactivo');
        }

        // 3.4 El solicitante debe existir.
        $consulta = $conexion->prepare('SELECT id_solicitante FROM Solicitante WHERE id_solicitante = ?');
        $consulta->bind_param('s', $id_solicitante);
        $consulta->execute();

        if ($consulta->get_result()->fetch_assoc() === null) {
            cancelar_prestamo($conexion, 'solicitante_noexiste');
        }

        // 3.5 Guardar el prestamo en el historial.
        //     Los datos de devolucion no se envian: quedan en NULL.
        $consulta = $conexion->prepare(
            'INSERT INTO Historial_Prestamo_Devolucion
                (id_equipo, id_solicitante, id_usuario, fecha_prestamo, fecha_prev_dev, condicion_prestamo)
             VALUES (?, ?, ?, ?, ?, ?)'
        );
        $consulta->bind_param('isisss', $id_equipo, $id_solicitante, $id_usuario,
                              $fecha_prestamo, $fecha_prev_dev, $condicion_prestamo);
        $consulta->execute();
        $folio = $conexion->insert_id;   // id_historial que asigno AUTO_INCREMENT

        // 3.6 Marcar el equipo como prestado y guardar su condicion actual.
        $consulta = $conexion->prepare(
            'UPDATE Equipo SET estado = \'prestado\', condicion = ? WHERE id_equipo = ?'
        );
        $consulta->bind_param('si', $condicion_prestamo, $id_equipo);
        $consulta->execute();

        // 3.7 Todo salio bien: confirmar los cambios.
        $conexion->commit();
        header('Location: prestamos.php?ok=registrado&folio=' . $folio);
    } catch (mysqli_sql_exception $e) {
        // Cualquier error de MariaDB deshace TODO lo de la transaccion.
        $conexion->rollback();
        error_log('Control de Equipos: error al registrar prestamo: ' . $e->getMessage());
        header('Location: prestamos.php?error=guardar');
    }
    exit;
}

// ---------- MENSAJES DESPUES DE REDIRIGIR ----------
$mensajes_ok = [
    'registrado' => 'Préstamo registrado correctamente.',
];
$mensajes_error = [
    'vacios'               => 'Seleccione el equipo, el solicitante y el usuario.',
    'condicion'            => 'La condición seleccionada no es válida.',
    'fecha_invalida'       => 'Alguna fecha no es válida.',
    'fecha_futura'         => 'La fecha de préstamo no puede ser posterior a la fecha y hora actuales.',
    'fechas'               => 'La fecha prevista de devolución no puede ser anterior a la fecha de préstamo.',
    'equipo_noexiste'      => 'El equipo seleccionado no existe.',
    'no_disponible'        => 'El equipo ya no está disponible: está prestado, en mantenimiento o dado de baja.',
    'prestamo_activo'      => 'El equipo ya tiene un préstamo activo.',
    'solapamiento'         => 'La fecha de préstamo no puede ser anterior a la última devolución de este equipo. Consulte su historial y elija una fecha posterior.',
    'usuario_noexiste'     => 'El usuario seleccionado no existe.',
    'usuario_inactivo'     => 'El usuario seleccionado está desactivado y no puede registrar préstamos.',
    'solicitante_noexiste' => 'El solicitante seleccionado no existe.',
    'guardar'              => 'No fue posible registrar el préstamo. Intente de nuevo.',
    'accion'               => 'Acción no válida.',
];
$ok    = leer_texto($_GET, 'ok');
$error = leer_texto($_GET, 'error');
$folio = (int) leer_texto($_GET, 'folio');

// ---------- DATOS PARA LAS LISTAS DEL FORMULARIO ----------

// Solo equipos disponibles (los prestados, en mantenimiento o de baja no aparecen).
$equipos_disponibles = $conexion->query(
    'SELECT id_equipo, id_inventario, descripcion, condicion
     FROM Equipo
     WHERE estado = \'disponible\'
     ORDER BY id_inventario'
);

// Todos los solicitantes.
$solicitantes = $conexion->query(
    'SELECT id_solicitante, nombre
     FROM Solicitante
     ORDER BY nombre'
);

// Solo usuarios activos (los desactivados no pueden registrar prestamos).
$usuarios_activos = $conexion->query(
    'SELECT id_usuario, nombre, usuario_login
     FROM Usuario
     WHERE activo = 1
     ORDER BY nombre'
);

// ---------- CONSULTA DE PRESTAMOS (con JOIN) ----------
// El historial guarda numeros (id_equipo, id_solicitante). Con JOIN se
// traen el codigo del equipo y el nombre del solicitante.
// CASE calcula el estado con el reloj de MariaDB (NOW()).
// DATE_FORMAT muestra las fechas como dia/mes/anio hora:minutos.
$sql = 'SELECT h.id_historial,
               e.id_inventario, e.descripcion,
               s.id_solicitante, s.nombre,
               DATE_FORMAT(h.fecha_prestamo,   \'%d/%m/%Y %H:%i\') AS fecha_prestamo,
               DATE_FORMAT(h.fecha_prev_dev,   \'%d/%m/%Y %H:%i\') AS fecha_prev_dev,
               DATE_FORMAT(h.fecha_devolucion, \'%d/%m/%Y %H:%i\') AS fecha_devolucion,
               CASE
                   WHEN h.fecha_devolucion IS NOT NULL THEN \'Devuelto\'
                   WHEN h.fecha_prev_dev < NOW()       THEN \'Vencido\'
                   ELSE \'Pendiente\'
               END AS estado
        FROM Historial_Prestamo_Devolucion h
        JOIN Equipo e      ON e.id_equipo = h.id_equipo
        JOIN Solicitante s ON s.id_solicitante = h.id_solicitante
        ORDER BY h.id_historial DESC';

$prestamos = $conexion->query($sql);
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Préstamos</title>
    <link rel="stylesheet" href="estilos.css">
</head>
<body>

<?php require 'encabezado.php'; ?>

<main>
    <h2>Préstamos de equipos</h2>
    <p>Formulario para registrar la entrega de un equipo.</p>

    <?php if (isset($mensajes_ok[$ok])): ?>
        <p class="mensaje-ok">
            <?= htmlspecialchars($mensajes_ok[$ok]) ?>
            <?php if ($folio > 0): ?>
                Folio: <?= $folio ?>
            <?php endif; ?>
        </p>
    <?php endif; ?>

    <?php if (isset($mensajes_error[$error])): ?>
        <p class="mensaje-error"><?= htmlspecialchars($mensajes_error[$error]) ?></p>
    <?php endif; ?>

    <h3>Registrar préstamo</h3>

    <form action="prestamos.php" method="post">
        <input type="hidden" name="accion" value="registrar">

        <label for="equipo">Equipo:</label>
        <select id="equipo" name="id_equipo" required>
            <option value="">Seleccionar equipo</option>
            <?php while ($equipo = $equipos_disponibles->fetch_assoc()): ?>
                <option value="<?= (int) $equipo['id_equipo'] ?>">
                    <?= htmlspecialchars($equipo['id_inventario'] . ' - ' . $equipo['descripcion']
                        . ' (' . $nombres_condicion[$equipo['condicion']] . ')') ?>
                </option>
            <?php endwhile; ?>
        </select>
        <?php if ($equipos_disponibles->num_rows === 0): ?>
            <p class="mensaje-error">No hay equipos disponibles para prestar.</p>
        <?php endif; ?>

        <label for="solicitante">Solicitante:</label>
        <select id="solicitante" name="id_solicitante" required>
            <option value="">Seleccionar solicitante</option>
            <?php while ($solicitante = $solicitantes->fetch_assoc()): ?>
                <option value="<?= htmlspecialchars($solicitante['id_solicitante']) ?>">
                    <?= htmlspecialchars($solicitante['id_solicitante'] . ' - ' . $solicitante['nombre']) ?>
                </option>
            <?php endwhile; ?>
        </select>
        <?php if ($solicitantes->num_rows === 0): ?>
            <p class="mensaje-error">No hay solicitantes registrados.</p>
        <?php endif; ?>

        <label for="usuario">Usuario que registra:</label>
        <select id="usuario" name="id_usuario" required>
            <option value="">Seleccionar usuario</option>
            <?php while ($usuario = $usuarios_activos->fetch_assoc()): ?>
                <option value="<?= (int) $usuario['id_usuario'] ?>">
                    <?= htmlspecialchars($usuario['nombre'] . ' (' . $usuario['usuario_login'] . ')') ?>
                </option>
            <?php endwhile; ?>
        </select>
        <?php if ($usuarios_activos->num_rows === 0): ?>
            <p class="mensaje-error">No hay usuarios activos.</p>
        <?php endif; ?>

        <?php // value = ahora (MariaDB); max = ahora: el navegador no deja elegir una fecha futura. ?>
        <label for="fecha_prestamo">Fecha de préstamo:</label>
        <input type="datetime-local" id="fecha_prestamo"
               name="fecha_prestamo" required
               value="<?= htmlspecialchars($ahora) ?>" max="<?= htmlspecialchars($ahora) ?>">

        <label for="fecha_prev_dev">Fecha prevista de devolución:</label>
        <input type="datetime-local" id="fecha_prev_dev"
               name="fecha_prev_dev" required>

        <label for="condicion_prestamo">Condición del equipo:</label>
        <select id="condicion_prestamo"
                name="condicion_prestamo" required>
            <option value="bueno">Bueno</option>
            <option value="regular">Regular</option>
            <option value="danado">Dañado</option>
        </select>

        <button type="submit">Registrar préstamo</button>
    </form>

    <h3>Préstamos registrados</h3>

    <div class="tabla-contenedor">
        <table>
            <thead>
                <tr>
                    <th>Folio</th>
                    <th>Equipo</th>
                    <th>Solicitante</th>
                    <th>Fecha</th>
                    <th>Devolución prevista</th>
                    <th>Devolución real</th>
                    <th>Estado</th>
                </tr>
            </thead>
            <tbody>
                <?php if ($prestamos->num_rows === 0): ?>
                    <tr>
                        <td colspan="7">No hay préstamos registrados.</td>
                    </tr>
                <?php else: ?>
                    <?php while ($prestamo = $prestamos->fetch_assoc()): ?>
                        <tr>
                            <td><?= (int) $prestamo['id_historial'] ?></td>
                            <td><?= htmlspecialchars($prestamo['id_inventario'] . ' - ' . $prestamo['descripcion']) ?></td>
                            <td><?= htmlspecialchars($prestamo['nombre'] . ' (' . $prestamo['id_solicitante'] . ')') ?></td>
                            <td><?= htmlspecialchars($prestamo['fecha_prestamo']) ?></td>
                            <td><?= htmlspecialchars($prestamo['fecha_prev_dev']) ?></td>
                            <td>
                                <?php // NULL = todavia no se devuelve: se muestra un guion. ?>
                                <?= $prestamo['fecha_devolucion'] === null ? '—' : htmlspecialchars($prestamo['fecha_devolucion']) ?>
                            </td>
                            <td>
                                <?php if ($prestamo['estado'] === 'Vencido'): ?>
                                    <strong>Vencido</strong>
                                <?php else: ?>
                                    <?= htmlspecialchars($prestamo['estado']) ?>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endwhile; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>

</main>

</body>
</html>
