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
$fila_ahora    = leer_ahora($conexion);
$ahora_mariadb = $fila_ahora['mariadb'];      // para comparar
$ahora         = $fila_ahora['formulario'];   // para el campo datetime-local

// ---------- FUNCIONES DE ESTA PAGINA ----------

// Deshace la transaccion, regresa a devoluciones.php con un codigo de
// error y termina el programa. Se usa cuando falla una comprobacion.
function cancelar_devolucion($conexion, $codigo)
{
    $conexion->rollback();
    header('Location: devoluciones.php?error=' . $codigo);
    exit;
}

// ---------- REGISTRAR UNA DEVOLUCION (POST) ----------
// Una devolucion NO crea una fila nueva: completa la fila del prestamo
// en Historial_Prestamo_Devolucion. Asi el historial se conserva.
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $accion = leer_texto($_POST, 'accion');
    if ($accion !== 'registrar') {
        header('Location: devoluciones.php?error=accion');
        exit;
    }

    // 1. Leer los datos del formulario.
    $id_historial         = (int) leer_texto($_POST, 'id_historial');
    $id_usuario_recepcion = (int) leer_texto($_POST, 'id_usuario_recepcion');
    $condicion_devolucion = leer_texto($_POST, 'condicion_devolucion');
    $fecha_devolucion     = convertir_fecha(leer_texto($_POST, 'fecha_devolucion'));

    // 2. Validaciones que no necesitan consultar la base.
    if ($id_historial <= 0 || $id_usuario_recepcion <= 0) {
        header('Location: devoluciones.php?error=vacios');
        exit;
    }
    if (!isset($nombres_condicion[$condicion_devolucion])) {
        header('Location: devoluciones.php?error=condicion');
        exit;
    }
    if ($fecha_devolucion === null) {
        header('Location: devoluciones.php?error=fecha_invalida');
        exit;
    }
    if ($fecha_devolucion > $ahora_mariadb) {
        header('Location: devoluciones.php?error=fecha_futura');
        exit;
    }

    // Si el equipo vuelve danado, pasa a mantenimiento; si no, queda disponible.
    $nuevo_estado = ($condicion_devolucion === 'danado') ? 'mantenimiento' : 'disponible';

    // 3. Transaccion: comprobaciones y cambios juntos.
    try {
        $conexion->begin_transaction();

        // 3.1 Bloquear el prestamo con FOR UPDATE. Si dos personas intentan
        //     registrar la misma devolucion, la segunda espera y despues
        //     vera que ya tiene fecha de devolucion.
        $consulta = $conexion->prepare(
            'SELECT id_equipo, fecha_prestamo, fecha_devolucion
             FROM Historial_Prestamo_Devolucion
             WHERE id_historial = ?
             FOR UPDATE'
        );
        $consulta->bind_param('i', $id_historial);
        $consulta->execute();
        $prestamo = $consulta->get_result()->fetch_assoc();

        if ($prestamo === null) {
            cancelar_devolucion($conexion, 'noexiste');
        }
        if ($prestamo['fecha_devolucion'] !== null) {
            cancelar_devolucion($conexion, 'ya_devuelto');
        }
        // La devolucion no puede ser anterior al prestamo
        // (el CHECK chk_historial_devolucion_fecha tambien lo exige).
        if ($fecha_devolucion < $prestamo['fecha_prestamo']) {
            cancelar_devolucion($conexion, 'fecha_anterior');
        }

        // 3.2 El usuario que recibe debe existir y estar activo.
        $consulta = $conexion->prepare('SELECT activo FROM Usuario WHERE id_usuario = ? FOR UPDATE');
        $consulta->bind_param('i', $id_usuario_recepcion);
        $consulta->execute();
        $usuario = $consulta->get_result()->fetch_assoc();

        if ($usuario === null) {
            cancelar_devolucion($conexion, 'usuario_noexiste');
        }
        if ((int) $usuario['activo'] !== 1) {
            cancelar_devolucion($conexion, 'usuario_inactivo');
        }

        // 3.3 Completar el prestamo con los 3 datos de la devolucion
        //     (el CHECK chk_historial_devolucion_completa exige los tres juntos).
        //     "AND fecha_devolucion IS NULL" es una segunda proteccion
        //     contra registrar dos veces la misma devolucion.
        $consulta = $conexion->prepare(
            'UPDATE Historial_Prestamo_Devolucion
             SET fecha_devolucion = ?, condicion_devolucion = ?, id_usuario_recepcion = ?
             WHERE id_historial = ? AND fecha_devolucion IS NULL'
        );
        $consulta->bind_param('ssii', $fecha_devolucion, $condicion_devolucion,
                              $id_usuario_recepcion, $id_historial);
        $consulta->execute();

        if ($consulta->affected_rows !== 1) {
            cancelar_devolucion($conexion, 'ya_devuelto');
        }

        // 3.4 Liberar el equipo: disponible o mantenimiento, con su condicion actual.
        $id_equipo = (int) $prestamo['id_equipo'];
        $consulta = $conexion->prepare('UPDATE Equipo SET estado = ?, condicion = ? WHERE id_equipo = ?');
        $consulta->bind_param('ssi', $nuevo_estado, $condicion_devolucion, $id_equipo);
        $consulta->execute();

        // 3.5 Todo salio bien: confirmar los cambios.
        $conexion->commit();

        $codigo_ok = ($nuevo_estado === 'mantenimiento') ? 'registrado_mantenimiento' : 'registrado';
        header('Location: devoluciones.php?ok=' . $codigo_ok . '&folio=' . $id_historial);
    } catch (mysqli_sql_exception $e) {
        // Cualquier error de MariaDB deshace TODO lo de la transaccion.
        $conexion->rollback();
        error_log('Control de Equipos: error al registrar devolucion: ' . $e->getMessage());
        header('Location: devoluciones.php?error=guardar');
    }
    exit;
}

// ---------- MENSAJES DESPUES DE REDIRIGIR ----------
$mensajes_ok = [
    'registrado'               => 'Devolución registrada correctamente. El equipo quedó disponible.',
    'registrado_mantenimiento' => 'Devolución registrada correctamente. El equipo se devolvió dañado y pasó a mantenimiento.',
];
$mensajes_error = [
    'vacios'           => 'Seleccione el préstamo y el usuario que recibe.',
    'condicion'        => 'La condición seleccionada no es válida.',
    'fecha_invalida'   => 'La fecha de devolución no es válida.',
    'fecha_futura'     => 'La fecha de devolución no puede ser posterior a la fecha y hora actuales.',
    'fecha_anterior'   => 'La fecha de devolución no puede ser anterior a la fecha del préstamo.',
    'noexiste'         => 'El préstamo seleccionado no existe.',
    'ya_devuelto'      => 'Ese préstamo ya tiene registrada su devolución.',
    'usuario_noexiste' => 'El usuario seleccionado no existe.',
    'usuario_inactivo' => 'El usuario seleccionado está desactivado y no puede recibir equipos.',
    'guardar'          => 'No fue posible registrar la devolución. Intente de nuevo.',
    'accion'           => 'Acción no válida.',
];
$ok    = leer_texto($_GET, 'ok');
$error = leer_texto($_GET, 'error');
$folio = (int) leer_texto($_GET, 'folio');

// Folio elegido con el boton "Devolver" de la tabla de pendientes (opcional).
$folio_elegido = (int) leer_texto($_GET, 'devolver');

// ---------- PRESTAMOS PENDIENTES (sin devolucion) ----------
// Se usan dos veces (en la lista del formulario y en la tabla), por eso
// se guardan todos en un arreglo con fetch_all().
$sql = 'SELECT h.id_historial,
               e.id_inventario, e.descripcion,
               s.id_solicitante, s.nombre,
               DATE_FORMAT(h.fecha_prestamo, \'%d/%m/%Y %H:%i\') AS fecha_prestamo,
               DATE_FORMAT(h.fecha_prev_dev, \'%d/%m/%Y %H:%i\') AS fecha_prev_dev,
               (h.fecha_prev_dev < NOW()) AS vencido
        FROM Historial_Prestamo_Devolucion h
        JOIN Equipo e      ON e.id_equipo = h.id_equipo
        JOIN Solicitante s ON s.id_solicitante = h.id_solicitante
        WHERE h.fecha_devolucion IS NULL
        ORDER BY h.fecha_prev_dev';
$pendientes = $conexion->query($sql)->fetch_all(MYSQLI_ASSOC);

// ---------- USUARIOS ACTIVOS (quien recibe el equipo) ----------
$usuarios_activos = $conexion->query(
    'SELECT id_usuario, nombre, usuario_login
     FROM Usuario
     WHERE activo = 1
     ORDER BY nombre'
);

// ---------- DEVOLUCIONES REGISTRADAS ----------
// JOIN con Usuario por id_usuario_recepcion: quien recibio el equipo.
$sql = 'SELECT h.id_historial,
               e.id_inventario, e.descripcion,
               s.id_solicitante, s.nombre,
               DATE_FORMAT(h.fecha_devolucion, \'%d/%m/%Y %H:%i\') AS fecha_devolucion,
               h.condicion_devolucion,
               u.nombre AS recibio
        FROM Historial_Prestamo_Devolucion h
        JOIN Equipo e      ON e.id_equipo = h.id_equipo
        JOIN Solicitante s ON s.id_solicitante = h.id_solicitante
        JOIN Usuario u     ON u.id_usuario = h.id_usuario_recepcion
        WHERE h.fecha_devolucion IS NOT NULL
        ORDER BY h.fecha_devolucion DESC';
$devoluciones = $conexion->query($sql);
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Devoluciones</title>
    <link rel="stylesheet" href="estilos.css">
</head>
<body>

<?php require 'encabezado.php'; ?>

<main>
    <h2>Devoluciones de equipos</h2>
    <p>Registro de equipos que fueron devueltos.</p>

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

    <h3>Registrar devolución</h3>

    <form action="devoluciones.php" method="post">
        <input type="hidden" name="accion" value="registrar">

        <label for="historial">Préstamo pendiente:</label>
        <select id="historial" name="id_historial" required>
            <option value="">Seleccionar préstamo</option>
            <?php foreach ($pendientes as $pendiente): ?>
                <option value="<?= (int) $pendiente['id_historial'] ?>"
                    <?= (int) $pendiente['id_historial'] === $folio_elegido ? 'selected' : '' ?>>
                    <?= htmlspecialchars('Folio ' . $pendiente['id_historial'] . ' - '
                        . $pendiente['id_inventario'] . ' ' . $pendiente['descripcion']
                        . ' - ' . $pendiente['nombre']
                        . ((int) $pendiente['vencido'] === 1 ? ' (VENCIDO)' : '')) ?>
                </option>
            <?php endforeach; ?>
        </select>
        <?php if (count($pendientes) === 0): ?>
            <p class="mensaje-error">No hay préstamos pendientes de devolución.</p>
        <?php endif; ?>

        <?php // value = ahora (MariaDB); max = ahora: no se permite una fecha futura. ?>
        <label for="fecha_devolucion">Fecha de devolución:</label>
        <input type="datetime-local" id="fecha_devolucion"
               name="fecha_devolucion" required
               value="<?= htmlspecialchars($ahora) ?>" max="<?= htmlspecialchars($ahora) ?>">

        <label for="condicion_devolucion">Condición al devolver:</label>
        <select id="condicion_devolucion"
                name="condicion_devolucion" required>
            <option value="bueno">Bueno</option>
            <option value="regular">Regular</option>
            <option value="danado">Dañado (el equipo pasará a mantenimiento)</option>
        </select>

        <label for="usuario_recepcion">Usuario que recibe:</label>
        <select id="usuario_recepcion"
                name="id_usuario_recepcion" required>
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

        <button type="submit">Registrar devolución</button>
    </form>

    <h3>Préstamos pendientes de devolución</h3>

    <div class="tabla-contenedor">
        <table>
            <thead>
                <tr>
                    <th>Folio</th>
                    <th>Equipo</th>
                    <th>Solicitante</th>
                    <th>Fecha de préstamo</th>
                    <th>Devolución prevista</th>
                    <th>Estado</th>
                    <th>Acciones</th>
                </tr>
            </thead>
            <tbody>
                <?php if (count($pendientes) === 0): ?>
                    <tr>
                        <td colspan="7">No hay préstamos pendientes.</td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($pendientes as $pendiente): ?>
                        <tr>
                            <td><?= (int) $pendiente['id_historial'] ?></td>
                            <td><?= htmlspecialchars($pendiente['id_inventario'] . ' - ' . $pendiente['descripcion']) ?></td>
                            <td><?= htmlspecialchars($pendiente['nombre'] . ' (' . $pendiente['id_solicitante'] . ')') ?></td>
                            <td><?= htmlspecialchars($pendiente['fecha_prestamo']) ?></td>
                            <td><?= htmlspecialchars($pendiente['fecha_prev_dev']) ?></td>
                            <td>
                                <?php if ((int) $pendiente['vencido'] === 1): ?>
                                    <strong>Vencido</strong>
                                <?php else: ?>
                                    Pendiente
                                <?php endif; ?>
                            </td>
                            <td>
                                <?php // Solo preselecciona el prestamo en el formulario (GET). ?>
                                <form action="devoluciones.php" method="get" class="form-accion">
                                    <input type="hidden" name="devolver" value="<?= (int) $pendiente['id_historial'] ?>">
                                    <button type="submit">Devolver</button>
                                </form>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>

    <h3>Historial de devoluciones</h3>

    <div class="tabla-contenedor">
        <table>
            <thead>
                <tr>
                    <th>Folio</th>
                    <th>Equipo</th>
                    <th>Solicitante</th>
                    <th>Fecha de devolución</th>
                    <th>Condición</th>
                    <th>Recibió</th>
                </tr>
            </thead>
            <tbody>
                <?php if ($devoluciones->num_rows === 0): ?>
                    <tr>
                        <td colspan="6">Todavía no hay devoluciones registradas.</td>
                    </tr>
                <?php else: ?>
                    <?php while ($devolucion = $devoluciones->fetch_assoc()): ?>
                        <tr>
                            <td><?= (int) $devolucion['id_historial'] ?></td>
                            <td><?= htmlspecialchars($devolucion['id_inventario'] . ' - ' . $devolucion['descripcion']) ?></td>
                            <td><?= htmlspecialchars($devolucion['nombre'] . ' (' . $devolucion['id_solicitante'] . ')') ?></td>
                            <td><?= htmlspecialchars($devolucion['fecha_devolucion']) ?></td>
                            <td><?= htmlspecialchars($nombres_condicion[$devolucion['condicion_devolucion']]) ?></td>
                            <td><?= htmlspecialchars($devolucion['recibio']) ?></td>
                        </tr>
                    <?php endwhile; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</main>

</body>
</html>
