<?php
// Conexion con MariaDB (crea $conexion) y funciones compartidas (leer_texto).
require 'conexion.php';
require 'funciones.php';

session_start();
$_SESSION['token_eliminar_equipo'] ??= bin2hex(random_bytes(32));

// ---------- LISTAS DE VALORES PERMITIDOS ----------

// Texto que se muestra para cada condicion guardada en la base.
$nombres_condicion = [
    'bueno'   => 'Bueno',
    'regular' => 'Regular',
    'danado'  => 'Dañado',
];

// Estados que el usuario puede elegir al editar.
// "prestado" NO esta: solo lo asignan los prestamos y devoluciones.
$estados_manuales = [
    'disponible'    => 'Disponible',
    'mantenimiento' => 'Mantenimiento',
    'baja'          => 'Baja',
];

// ---------- FUNCIONES DE ESTA PAGINA ----------
// (leer_texto esta en funciones.php)

// Valida los datos de un equipo (se usa al registrar y al editar).
// Devuelve un codigo de error, o '' (texto vacio) si todo es correcto.
function validar_equipo($id_inventario, $descripcion, $categoria, $marca, $modelo,
                        $condicion, $nombres_condicion)
{
    if ($id_inventario === '' || $descripcion === '' || $categoria === ''
        || $marca === '' || $modelo === '') {
        return 'vacios';
    }
    // Tamanos maximos de cada columna VARCHAR en base_datos.sql.
    if (!cabe_en_varchar($id_inventario, 30) || !cabe_en_varchar($descripcion, 255)
        || !cabe_en_varchar($categoria, 80) || !cabe_en_varchar($marca, 80)
        || !cabe_en_varchar($modelo, 80)) {
        return 'largo';
    }
    if (!isset($nombres_condicion[$condicion])) {
        return 'condicion';
    }
    return '';
}

// Busca un equipo por su id_equipo.
// Devuelve un arreglo con sus datos, o null si no existe.
function buscar_equipo($conexion, $id_equipo)
{
    $sql = 'SELECT id_equipo, id_inventario, descripcion, categoria,
                   marca, modelo, condicion, estado
            FROM Equipo
            WHERE id_equipo = ?';
    $consulta = $conexion->prepare($sql);
    $consulta->bind_param('i', $id_equipo);
    $consulta->execute();
    return $consulta->get_result()->fetch_assoc();
}

// ---------- ACCIONES DEL FORMULARIO (POST) ----------
// Este bloque solo se ejecuta cuando se envia un formulario.
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    // El campo oculto "accion" indica que se quiere hacer.
    $accion    = leer_texto($_POST, 'accion');
    $id_equipo = (int) leer_texto($_POST, 'id_equipo');

    // Datos del formulario (se usan al registrar y al editar).
    $id_inventario = leer_texto($_POST, 'id_inventario');
    $descripcion   = leer_texto($_POST, 'descripcion');
    $categoria     = leer_texto($_POST, 'categoria');
    $marca         = leer_texto($_POST, 'marca');
    $modelo        = leer_texto($_POST, 'modelo');
    $condicion     = leer_texto($_POST, 'condicion');
    $estado        = leer_texto($_POST, 'estado');

    // ===== A) REGISTRAR UN EQUIPO NUEVO =====
    if ($accion === 'registrar') {
        $error = validar_equipo($id_inventario, $descripcion, $categoria,
                                $marca, $modelo, $condicion, $nombres_condicion);
        if ($error !== '') {
            header('Location: equipos.php?error=' . $error);
            exit;
        }

        // No se envia "estado": MariaDB usa su valor DEFAULT 'disponible'.
        $sql = 'INSERT INTO Equipo (id_inventario, descripcion, categoria, marca, modelo, condicion)
                VALUES (?, ?, ?, ?, ?, ?)';
        try {
            $consulta = $conexion->prepare($sql);
            $consulta->bind_param('ssssss', $id_inventario, $descripcion, $categoria,
                                  $marca, $modelo, $condicion);
            $consulta->execute();
            header('Location: equipos.php?ok=registrado');
        } catch (mysqli_sql_exception $e) {
            if ($e->getCode() === 1062) {
                // 1062 = valor duplicado en una columna UNIQUE (id_inventario).
                header('Location: equipos.php?error=duplicado');
            } else {
                error_log('Control de Equipos: error al registrar equipo: ' . $e->getMessage());
                header('Location: equipos.php?error=guardar');
            }
        }
        exit;
    }

    // ===== B) EDITAR UN EQUIPO =====
    if ($accion === 'editar') {
        // Si hay un error, se regresa al formulario de edicion de ese equipo.
        $volver = 'equipos.php?editar=' . $id_equipo . '&error=';

        // 1. Buscar el equipo en la base para conocer su estado REAL
        //    (no se confia en lo que diga el formulario).
        $actual = buscar_equipo($conexion, $id_equipo);
        if ($actual === null) {
            header('Location: equipos.php?error=noexiste');
            exit;
        }
        $esta_prestado = ($actual['estado'] === 'prestado');

        // 2. Si esta prestado, se ignoran la condicion y el estado enviados:
        //    se conservan los que tiene en la base.
        if ($esta_prestado) {
            $condicion = $actual['condicion'];
        }

        // 3. Validar los datos.
        $error = validar_equipo($id_inventario, $descripcion, $categoria,
                                $marca, $modelo, $condicion, $nombres_condicion);
        if ($error !== '') {
            header('Location: ' . $volver . $error);
            exit;
        }
        if (!$esta_prestado && !isset($estados_manuales[$estado])) {
            header('Location: ' . $volver . 'estado');
            exit;
        }

        // 4. Guardar los cambios.
        try {
            if ($esta_prestado) {
                // Equipo prestado: solo datos descriptivos.
                // La condicion y el estado NO aparecen en el UPDATE.
                $sql = 'UPDATE Equipo
                        SET id_inventario = ?, descripcion = ?, categoria = ?,
                            marca = ?, modelo = ?
                        WHERE id_equipo = ?';
                $consulta = $conexion->prepare($sql);
                $consulta->bind_param('sssssi', $id_inventario, $descripcion, $categoria,
                                      $marca, $modelo, $id_equipo);
            } else {
                // Equipo no prestado: tambien condicion y estado.
                // El WHERE impide modificarlo si justo ahora lo prestaron.
                $sql = 'UPDATE Equipo
                        SET id_inventario = ?, descripcion = ?, categoria = ?,
                            marca = ?, modelo = ?, condicion = ?, estado = ?
                        WHERE id_equipo = ? AND estado <> \'prestado\'';
                $consulta = $conexion->prepare($sql);
                $consulta->bind_param('sssssssi', $id_inventario, $descripcion, $categoria,
                                      $marca, $modelo, $condicion, $estado, $id_equipo);
            }
            $consulta->execute();
        } catch (mysqli_sql_exception $e) {
            if ($e->getCode() === 1062) {
                header('Location: ' . $volver . 'duplicado');
            } else {
                error_log('Control de Equipos: error al editar equipo: ' . $e->getMessage());
                header('Location: ' . $volver . 'guardar');
            }
            exit;
        }

        // 5. Comprobar si el UPDATE se aplico.
        //    affected_rows = 0 puede significar dos cosas:
        //    a) el usuario no cambio ningun dato, o
        //    b) el WHERE lo bloqueo porque el equipo acaba de ser prestado.
        //    Para saber cual fue, se vuelve a leer el estado en la base.
        if (!$esta_prestado && $consulta->affected_rows === 0) {
            $ahora = buscar_equipo($conexion, $id_equipo);
            if ($ahora !== null && $ahora['estado'] === 'prestado') {
                header('Location: ' . $volver . 'ahora_prestado');
                exit;
            }
        }

        header('Location: equipos.php?ok=actualizado');
        exit;
    }

    // ===== C) DAR DE BAJA UN EQUIPO =====
    if ($accion === 'baja') {
        $actual = buscar_equipo($conexion, $id_equipo);
        if ($actual === null) {
            header('Location: equipos.php?error=noexiste');
            exit;
        }
        if ($actual['estado'] === 'prestado') {
            header('Location: equipos.php?error=prestado');
            exit;
        }
        if ($actual['estado'] === 'baja') {
            header('Location: equipos.php?error=yabaja');
            exit;
        }

        try {
            // UPDATE, no DELETE: el equipo y su historial se conservan.
            $sql = 'UPDATE Equipo SET estado = \'baja\'
                    WHERE id_equipo = ? AND estado <> \'prestado\'';
            $consulta = $conexion->prepare($sql);
            $consulta->bind_param('i', $id_equipo);
            $consulta->execute();

            if ($consulta->affected_rows === 1) {
                header('Location: equipos.php?ok=baja');
            } else {
                // El WHERE lo bloqueo: el equipo fue prestado justo en ese momento.
                header('Location: equipos.php?error=prestado');
            }
        } catch (mysqli_sql_exception $e) {
            error_log('Control de Equipos: error al dar de baja: ' . $e->getMessage());
            header('Location: equipos.php?error=guardar');
        }
        exit;
    }

    if ($accion === 'eliminar') {
        if (!hash_equals($_SESSION['token_eliminar_equipo'], leer_texto($_POST, 'token'))) {
            header('Location: equipos.php?error=confirmacion');
            exit;
        }

        try {
            $consulta = $conexion->prepare(
                "DELETE FROM Equipo
                 WHERE id_equipo = ? AND estado = 'baja'
                   AND NOT EXISTS (
                       SELECT 1 FROM Historial_Prestamo_Devolucion h
                       WHERE h.id_equipo = Equipo.id_equipo
                   )"
            );
            $consulta->bind_param('i', $id_equipo);
            $consulta->execute();
            if ($consulta->affected_rows === 1) {
                header('Location: equipos.php?ok=eliminado');
                exit;
            }

            $actual = buscar_equipo($conexion, $id_equipo);
            $error = match ($actual['estado'] ?? null) {
                null => 'noexiste',
                'prestado' => 'eliminar_prestado',
                'baja' => 'con_historial',
                default => 'requiere_baja',
            };
        } catch (mysqli_sql_exception $e) {
            $error = 'guardar';
            if ($e->getCode() === 1451) {
                $error = 'con_historial';
            } else {
                error_log('Control de Equipos: error al eliminar equipo (' . $e->getCode() . ').');
            }
        }
        header('Location: equipos.php?error=' . $error);
        exit;
    }

    // ===== Accion desconocida (por ejemplo, alterada con F12) =====
    header('Location: equipos.php?error=accion');
    exit;
}

// ---------- MENSAJES DESPUES DE REDIRIGIR ----------
$mensajes_ok = [
    'registrado'  => 'Equipo registrado correctamente.',
    'actualizado' => 'Equipo actualizado correctamente.',
    'baja'        => 'El equipo fue dado de baja. Su historial se conserva.',
    'eliminado'   => 'El equipo fue eliminado del inventario.',
];
$mensajes_error = [
    'vacios'         => 'Todos los campos son obligatorios.',
    'largo'          => 'Algún dato contiene texto UTF-8 inválido o supera el límite. Máximo: código 30 caracteres, descripción 255; categoría, marca y modelo 80.',
    'condicion'      => 'La condición seleccionada no es válida.',
    'estado'         => 'El estado seleccionado no es válido.',
    'duplicado'      => 'Ya existe un equipo con ese código de inventario.',
    'guardar'        => 'No fue posible guardar la información. Intente de nuevo.',
    'noexiste'       => 'El equipo solicitado no existe.',
    'prestado'       => 'No se puede dar de baja un equipo que está prestado.',
    'yabaja'         => 'Ese equipo ya estaba dado de baja.',
    'confirmacion'   => 'La solicitud de eliminación no es válida. Recargue la página e intente de nuevo.',
    'eliminar_prestado' => 'No se puede eliminar un equipo que está prestado.',
    'requiere_baja'  => 'Primero dé de baja el equipo para poder eliminarlo.',
    'con_historial'  => 'Este equipo tiene historial de préstamos y debe conservarse.',
    'ahora_prestado' => 'No se guardaron los cambios: el equipo acaba de ser prestado. Ahora solo puede editar sus datos descriptivos.',
    'accion'         => 'Acción no válida.',
];
$ok    = leer_texto($_GET, 'ok');
$error = leer_texto($_GET, 'error');

// ---------- MODO EDICION ----------
// Si la URL trae ?editar=ID, se cargan los datos de ese equipo.
$equipo_editar = null;
if (isset($_GET['editar'])) {
    $equipo_editar = buscar_equipo($conexion, (int) leer_texto($_GET, 'editar'));
    if ($equipo_editar === null) {
        header('Location: equipos.php?error=noexiste');
        exit;
    }
}

// ---------- CONSULTA DE EQUIPOS (Etapa 3) ----------
// Consulta de todos los equipos, ordenados por codigo de inventario.
$sql = 'SELECT e.id_equipo, e.id_inventario, e.descripcion, e.categoria,
               e.marca, e.modelo, e.condicion, e.estado,
               EXISTS (
                   SELECT 1 FROM Historial_Prestamo_Devolucion h WHERE h.id_equipo = e.id_equipo
               ) AS tiene_historial
        FROM Equipo e
        ORDER BY id_inventario';

$resultado = $conexion->query($sql);
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Inventario de Equipos</title>
    <link rel="stylesheet" href="estilos.css">
</head>
<body>

    <?php require 'encabezado.php'; ?>

    <main>
        <h2>Inventario de Equipos</h2>

        <?php if (isset($mensajes_ok[$ok])): ?>
            <p class="mensaje-ok"><?= htmlspecialchars($mensajes_ok[$ok]) ?></p>
        <?php endif; ?>

        <?php if (isset($mensajes_error[$error])): ?>
            <p class="mensaje-error"><?= htmlspecialchars($mensajes_error[$error]) ?></p>
        <?php endif; ?>

        <?php if ($equipo_editar !== null): ?>

            <?php $editar_prestado = ($equipo_editar['estado'] === 'prestado'); ?>

            <h3>Editar equipo</h3>

            <form action="equipos.php" method="post">
                <input type="hidden" name="accion" value="editar">
                <input type="hidden" name="id_equipo" value="<?= (int) $equipo_editar['id_equipo'] ?>">

                <label for="inventario">Código de inventario:</label>
                <input type="text" id="inventario" name="id_inventario" required
                       value="<?= htmlspecialchars($equipo_editar['id_inventario']) ?>">

                <label for="descripcion">Descripción:</label>
                <input type="text" id="descripcion" name="descripcion" required
                       value="<?= htmlspecialchars($equipo_editar['descripcion']) ?>">

                <label for="categoria">Categoría:</label>
                <input type="text" id="categoria" name="categoria" required
                       value="<?= htmlspecialchars($equipo_editar['categoria']) ?>">

                <label for="marca">Marca:</label>
                <input type="text" id="marca" name="marca" required
                       value="<?= htmlspecialchars($equipo_editar['marca']) ?>">

                <label for="modelo">Modelo:</label>
                <input type="text" id="modelo" name="modelo" required
                       value="<?= htmlspecialchars($equipo_editar['modelo']) ?>">

                <?php if ($editar_prestado): ?>

                    <p><strong>Condición:</strong>
                        <?= htmlspecialchars($nombres_condicion[$equipo_editar['condicion']]) ?></p>
                    <p><strong>Estado:</strong> Prestado</p>
                    <p>La condición y el estado no se pueden cambiar mientras el equipo esté prestado.</p>

                <?php else: ?>

                    <label for="condicion">Condición:</label>
                    <select id="condicion" name="condicion">
                        <?php foreach ($nombres_condicion as $valor => $texto): ?>
                            <option value="<?= $valor ?>"
                                <?= $valor === $equipo_editar['condicion'] ? 'selected' : '' ?>>
                                <?= htmlspecialchars($texto) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>

                    <label for="estado">Estado:</label>
                    <select id="estado" name="estado">
                        <?php foreach ($estados_manuales as $valor => $texto): ?>
                            <option value="<?= $valor ?>"
                                <?= $valor === $equipo_editar['estado'] ? 'selected' : '' ?>>
                                <?= htmlspecialchars($texto) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>

                <?php endif; ?>

                <button type="submit">Guardar cambios</button>
                <a href="equipos.php">Cancelar</a>
            </form>

        <?php else: ?>

            <h3>Registrar equipo</h3>

            <form action="equipos.php" method="post">
                <input type="hidden" name="accion" value="registrar">

                <label for="inventario">Código de inventario:</label>
                <input type="text" id="inventario" name="id_inventario" required>

                <label for="descripcion">Descripción:</label>
                <input type="text" id="descripcion" name="descripcion" required>

                <label for="categoria">Categoría:</label>
                <input type="text" id="categoria" name="categoria" required>

                <label for="marca">Marca:</label>
                <input type="text" id="marca" name="marca" required>

                <label for="modelo">Modelo:</label>
                <input type="text" id="modelo" name="modelo" required>

                <label for="condicion">Condición:</label>
                <select id="condicion" name="condicion">
                    <option value="bueno">Bueno</option>
                    <option value="regular">Regular</option>
                    <option value="danado">Dañado</option>
                </select>

                <button type="submit">Registrar equipo</button>
            </form>

        <?php endif; ?>

        <h3>Lista de equipos</h3>

        <div class="tabla-contenedor">
            <table>
                <thead>
                    <tr>
                        <th>Código</th>
                        <th>Descripción</th>
                        <th>Categoría</th>
                        <th>Marca</th>
                        <th>Modelo</th>
                        <th>Condición</th>
                        <th>Estado</th>
                        <th>Acciones</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if ($resultado->num_rows === 0): ?>
                        <tr>
                            <td colspan="8">No hay equipos registrados.</td>
                        </tr>
                    <?php else: ?>
                        <?php while ($equipo = $resultado->fetch_assoc()): ?>
                            <tr>
                                <td><?= htmlspecialchars($equipo['id_inventario']) ?></td>
                                <td><?= htmlspecialchars($equipo['descripcion']) ?></td>
                                <td><?= htmlspecialchars($equipo['categoria']) ?></td>
                                <td><?= htmlspecialchars($equipo['marca']) ?></td>
                                <td><?= htmlspecialchars($equipo['modelo']) ?></td>
                                <td><?= htmlspecialchars($nombres_condicion[$equipo['condicion']]) ?></td>
                                <td><?= htmlspecialchars(ucfirst($equipo['estado'])) ?></td>
                                <td>
                                    <?php // Editar: solo muestra datos, por eso usa GET. ?>
                                    <form action="equipos.php" method="get" class="form-accion">
                                        <input type="hidden" name="editar" value="<?= (int) $equipo['id_equipo'] ?>">
                                        <button type="submit">Editar</button>
                                    </form>

                                    <?php // Dar de baja: modifica datos, por eso usa POST. ?>
                                    <?php if ($equipo['estado'] !== 'prestado' && $equipo['estado'] !== 'baja'): ?>
                                        <form action="equipos.php" method="post" class="form-accion">
                                            <input type="hidden" name="accion" value="baja">
                                            <input type="hidden" name="id_equipo" value="<?= (int) $equipo['id_equipo'] ?>">
                                            <button type="submit"
                                                    onclick="return confirm('¿Dar de baja este equipo? Su historial se conservará.');">
                                                Dar de baja
                                            </button>
                                        </form>
                                    <?php endif; ?>
                                    <?php if ($equipo['estado'] === 'baja' && !(int) $equipo['tiene_historial']): ?>
                                        <form action="equipos.php" method="post" class="form-accion">
                                            <input type="hidden" name="accion" value="eliminar">
                                            <input type="hidden" name="id_equipo" value="<?= (int) $equipo['id_equipo'] ?>">
                                            <input type="hidden" name="token" value="<?= htmlspecialchars($_SESSION['token_eliminar_equipo']) ?>">
                                            <button type="submit"
                                                    onclick="return confirm('¿Eliminar definitivamente este equipo sin historial?');">
                                                Eliminar
                                            </button>
                                        </form>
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
