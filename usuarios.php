<?php
// Conexion con MariaDB (crea $conexion) y funciones compartidas (leer_texto).
require 'conexion.php';
require 'funciones.php';

// ---------- LISTAS DE VALORES PERMITIDOS ----------

// Roles permitidos (igual que el CHECK chk_usuario_rol de base_datos.sql).
$nombres_rol = [
    'administrador' => 'Administrador',
    'consulta'      => 'Consulta',
];

// ---------- FUNCIONES DE ESTA PAGINA ----------

// Lee una contrasena de $_POST. A diferencia de leer_texto, NO usa trim:
// los espacios forman parte de la contrasena.
// Si el dato no existe o no es texto, devuelve '' (texto vacio).
function leer_password($datos, $nombre)
{
    $valor = $datos[$nombre] ?? '';
    return is_string($valor) ? $valor : '';
}

// Valida nombre, nombre de usuario y rol (se usa al registrar y al editar).
// Devuelve un codigo de error, o '' si todo es correcto.
function validar_usuario($nombre, $usuario_login, $rol, $nombres_rol)
{
    if ($nombre === '' || $usuario_login === '') {
        return 'vacios';
    }
    // Tamanos maximos de las columnas VARCHAR en base_datos.sql.
    if (!cabe_en_varchar($nombre, 120) || !cabe_en_varchar($usuario_login, 80)) {
        return 'largo';
    }
    // Solo letras sin acentos, numeros, punto, guion y guion bajo.
    if (preg_match('/^[A-Za-z0-9._-]+$/', $usuario_login) !== 1) {
        return 'login';
    }
    if (!isset($nombres_rol[$rol])) {
        return 'rol';
    }
    return '';
}

// Valida una contrasena nueva y su confirmacion.
// Devuelve un codigo de error, o '' si todo es correcto.
function validar_password($password, $confirmacion)
{
    $longitud = longitud_utf8($password);
    if ($longitud === false || str_contains($password, "\0")) {
        return 'password_invalida';
    }
    if ($longitud < 8) {
        return 'password_corta';
    }
    // bcrypt admite como máximo 72 bytes. strlen mide bytes.
    if (strlen($password) > 72) {
        return 'password_larga';
    }
    if ($password !== $confirmacion) {
        return 'password_distinta';
    }
    return '';
}

// Busca un usuario por su id_usuario. NO trae password_hash.
// Devuelve un arreglo con sus datos, o null si no existe.
function buscar_usuario($conexion, $id_usuario)
{
    $sql = 'SELECT id_usuario, nombre, usuario_login, rol, activo
            FROM Usuario
            WHERE id_usuario = ?';
    $consulta = $conexion->prepare($sql);
    $consulta->bind_param('i', $id_usuario);
    $consulta->execute();
    return $consulta->get_result()->fetch_assoc();
}

// Cuenta los administradores activos. Se usa DENTRO de una transaccion:
// FOR UPDATE bloquea esas filas hasta el commit o rollback, para que dos
// personas no puedan quitar al mismo tiempo a los dos ultimos administradores.
function contar_admins_activos($conexion)
{
    $sql = 'SELECT id_usuario
            FROM Usuario
            WHERE rol = \'administrador\' AND activo = 1
            FOR UPDATE';
    return $conexion->query($sql)->num_rows;
}

// ---------- ACCIONES DEL FORMULARIO (POST) ----------
// Este bloque solo se ejecuta cuando se envia un formulario.
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    // El campo oculto "accion" indica que se quiere hacer.
    $accion        = leer_texto($_POST, 'accion');
    $id_usuario    = (int) leer_texto($_POST, 'id_usuario');
    $nombre        = leer_texto($_POST, 'nombre');
    $usuario_login = leer_texto($_POST, 'usuario_login');
    $rol           = leer_texto($_POST, 'rol');
    $password      = leer_password($_POST, 'password');
    $confirmacion  = leer_password($_POST, 'confirmar_password');

    // ===== A) REGISTRAR UN USUARIO NUEVO =====
    if ($accion === 'registrar') {
        $error = validar_usuario($nombre, $usuario_login, $rol, $nombres_rol);
        if ($error === '') {
            $error = validar_password($password, $confirmacion);
        }
        if ($error !== '') {
            header('Location: usuarios.php?error=' . $error);
            exit;
        }

        // Se guarda el HASH, nunca la contrasena.
        $hash = password_hash($password, PASSWORD_DEFAULT);

        // No se envia "activo": MariaDB usa su valor DEFAULT TRUE (activo).
        $sql = 'INSERT INTO Usuario (nombre, usuario_login, password_hash, rol)
                VALUES (?, ?, ?, ?)';
        try {
            $consulta = $conexion->prepare($sql);
            $consulta->bind_param('ssss', $nombre, $usuario_login, $hash, $rol);
            $consulta->execute();
            header('Location: usuarios.php?ok=registrado');
        } catch (mysqli_sql_exception $e) {
            if ($e->getCode() === 1062) {
                // 1062 = valor duplicado en la columna UNIQUE usuario_login.
                header('Location: usuarios.php?error=duplicado');
            } else {
                error_log('Control de Equipos: error al registrar usuario: ' . $e->getMessage());
                header('Location: usuarios.php?error=guardar');
            }
        }
        exit;
    }

    // ===== B) EDITAR NOMBRE, NOMBRE DE USUARIO Y ROL =====
    // No cambia la contrasena ni el estado activo/inactivo.
    if ($accion === 'editar') {
        $volver = 'usuarios.php?editar=' . $id_usuario . '&error=';

        $actual = buscar_usuario($conexion, $id_usuario);
        if ($actual === null) {
            header('Location: usuarios.php?error=noexiste');
            exit;
        }
        $error = validar_usuario($nombre, $usuario_login, $rol, $nombres_rol);
        if ($error !== '') {
            header('Location: ' . $volver . $error);
            exit;
        }

        // ¿Se le quita el rol de administrador a un administrador ACTIVO?
        $deja_de_ser_admin = ($actual['rol'] === 'administrador'
                              && (int) $actual['activo'] === 1
                              && $rol !== 'administrador');

        try {
            $conexion->begin_transaction();

            // Proteccion: siempre debe quedar al menos un administrador activo.
            if ($deja_de_ser_admin && contar_admins_activos($conexion) <= 1) {
                $conexion->rollback();
                header('Location: ' . $volver . 'ultimo_admin');
                exit;
            }

            $sql = 'UPDATE Usuario
                    SET nombre = ?, usuario_login = ?, rol = ?
                    WHERE id_usuario = ?';
            $consulta = $conexion->prepare($sql);
            $consulta->bind_param('sssi', $nombre, $usuario_login, $rol, $id_usuario);
            $consulta->execute();

            $conexion->commit();
            header('Location: usuarios.php?ok=actualizado');
        } catch (mysqli_sql_exception $e) {
            $conexion->rollback();
            if ($e->getCode() === 1062) {
                header('Location: ' . $volver . 'duplicado');
            } else {
                error_log('Control de Equipos: error al editar usuario: ' . $e->getMessage());
                header('Location: ' . $volver . 'guardar');
            }
        }
        exit;
    }

    // ===== C) CAMBIAR LA CONTRASENA =====
    if ($accion === 'cambiar_password') {
        $volver = 'usuarios.php?password=' . $id_usuario . '&error=';

        if (buscar_usuario($conexion, $id_usuario) === null) {
            header('Location: usuarios.php?error=noexiste');
            exit;
        }
        $error = validar_password($password, $confirmacion);
        if ($error !== '') {
            header('Location: ' . $volver . $error);
            exit;
        }

        $hash = password_hash($password, PASSWORD_DEFAULT);

        $sql = 'UPDATE Usuario SET password_hash = ? WHERE id_usuario = ?';
        try {
            $consulta = $conexion->prepare($sql);
            $consulta->bind_param('si', $hash, $id_usuario);
            $consulta->execute();
            header('Location: usuarios.php?ok=password');
        } catch (mysqli_sql_exception $e) {
            error_log('Control de Equipos: error al cambiar contrasena: ' . $e->getMessage());
            header('Location: ' . $volver . 'guardar');
        }
        exit;
    }

    // ===== D) DESACTIVAR UN USUARIO (no se borra) =====
    if ($accion === 'desactivar') {
        $actual = buscar_usuario($conexion, $id_usuario);
        if ($actual === null) {
            header('Location: usuarios.php?error=noexiste');
            exit;
        }
        if ((int) $actual['activo'] === 0) {
            header('Location: usuarios.php?error=yainactivo');
            exit;
        }

        try {
            $conexion->begin_transaction();

            // Proteccion: no desactivar al ultimo administrador activo.
            if ($actual['rol'] === 'administrador' && contar_admins_activos($conexion) <= 1) {
                $conexion->rollback();
                header('Location: usuarios.php?error=ultimo_admin');
                exit;
            }

            $sql = 'UPDATE Usuario SET activo = 0 WHERE id_usuario = ?';
            $consulta = $conexion->prepare($sql);
            $consulta->bind_param('i', $id_usuario);
            $consulta->execute();

            $conexion->commit();
            header('Location: usuarios.php?ok=desactivado');
        } catch (mysqli_sql_exception $e) {
            $conexion->rollback();
            error_log('Control de Equipos: error al desactivar usuario: ' . $e->getMessage());
            header('Location: usuarios.php?error=guardar');
        }
        exit;
    }

    // ===== E) ACTIVAR UN USUARIO =====
    if ($accion === 'activar') {
        $actual = buscar_usuario($conexion, $id_usuario);
        if ($actual === null) {
            header('Location: usuarios.php?error=noexiste');
            exit;
        }
        if ((int) $actual['activo'] === 1) {
            header('Location: usuarios.php?error=yaactivo');
            exit;
        }

        $sql = 'UPDATE Usuario SET activo = 1 WHERE id_usuario = ?';
        try {
            $consulta = $conexion->prepare($sql);
            $consulta->bind_param('i', $id_usuario);
            $consulta->execute();
            header('Location: usuarios.php?ok=activado');
        } catch (mysqli_sql_exception $e) {
            error_log('Control de Equipos: error al activar usuario: ' . $e->getMessage());
            header('Location: usuarios.php?error=guardar');
        }
        exit;
    }

    // ===== Accion desconocida (por ejemplo, alterada con F12) =====
    header('Location: usuarios.php?error=accion');
    exit;
}

// ---------- MENSAJES DESPUES DE REDIRIGIR ----------
$mensajes_ok = [
    'registrado'  => 'Usuario registrado correctamente.',
    'actualizado' => 'Usuario actualizado correctamente.',
    'password'    => 'Contraseña actualizada correctamente.',
    'desactivado' => 'Usuario desactivado. Su historial se conserva.',
    'activado'    => 'Usuario activado correctamente.',
];
$mensajes_error = [
    'vacios'            => 'Todos los campos son obligatorios.',
    'largo'             => 'Algún dato contiene texto UTF-8 inválido o supera el límite. Máximo: nombre 120 caracteres, nombre de usuario 80.',
    'login'             => 'El nombre de usuario solo puede tener letras sin acentos, números, punto (.), guion (-) y guion bajo (_), sin espacios.',
    'rol'               => 'El rol seleccionado no es válido.',
    'password_corta'    => 'La contraseña debe tener al menos 8 caracteres.',
    'password_invalida' => 'La contraseña debe ser texto UTF-8 válido sin bytes nulos.',
    'password_larga'    => 'La contraseña es demasiado larga (máximo 72 bytes).',
    'password_distinta' => 'La contraseña y su confirmación no coinciden.',
    'duplicado'         => 'Ya existe un usuario con ese nombre de usuario.',
    'guardar'           => 'No fue posible guardar la información. Intente de nuevo.',
    'noexiste'          => 'El usuario solicitado no existe.',
    'yainactivo'        => 'Ese usuario ya estaba desactivado.',
    'yaactivo'          => 'Ese usuario ya estaba activo.',
    'ultimo_admin'      => 'Debe existir al menos un administrador activo. No se puede desactivar ni quitar el rol al último.',
    'accion'            => 'Acción no válida.',
];
$ok    = leer_texto($_GET, 'ok');
$error = leer_texto($_GET, 'error');

// ---------- MODO EDICION Y MODO CAMBIO DE CONTRASENA ----------
// ?editar=ID   -> formulario para editar nombre, usuario y rol.
// ?password=ID -> formulario para cambiar la contrasena.
$usuario_editar = null;
if (isset($_GET['editar'])) {
    $usuario_editar = buscar_usuario($conexion, (int) leer_texto($_GET, 'editar'));
    if ($usuario_editar === null) {
        header('Location: usuarios.php?error=noexiste');
        exit;
    }
}

$usuario_password = null;
if ($usuario_editar === null && isset($_GET['password'])) {
    $usuario_password = buscar_usuario($conexion, (int) leer_texto($_GET, 'password'));
    if ($usuario_password === null) {
        header('Location: usuarios.php?error=noexiste');
        exit;
    }
}

// ---------- CONSULTA DE USUARIOS ----------
// Nunca se consulta password_hash: la lista no lo necesita.
$sql = 'SELECT id_usuario, nombre, usuario_login, rol, activo
        FROM Usuario
        ORDER BY nombre';

$resultado = $conexion->query($sql);
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Usuarios</title>
    <link rel="stylesheet" href="estilos.css">
</head>
<body>

<?php require 'encabezado.php'; ?>

<main>
    <h2>Usuarios del sistema</h2>
    <p>Administración de las cuentas que utilizan el sistema.</p>

    <?php if (isset($mensajes_ok[$ok])): ?>
        <p class="mensaje-ok"><?= htmlspecialchars($mensajes_ok[$ok]) ?></p>
    <?php endif; ?>

    <?php if (isset($mensajes_error[$error])): ?>
        <p class="mensaje-error"><?= htmlspecialchars($mensajes_error[$error]) ?></p>
    <?php endif; ?>

    <?php if ($usuario_editar !== null): ?>

        <?php // ===== MODO 1: EDITAR NOMBRE, NOMBRE DE USUARIO Y ROL ===== ?>
        <h3>Editar usuario</h3>

        <form action="usuarios.php" method="post">
            <input type="hidden" name="accion" value="editar">
            <input type="hidden" name="id_usuario" value="<?= (int) $usuario_editar['id_usuario'] ?>">

            <label for="nombre">Nombre completo:</label>
            <input type="text" id="nombre" name="nombre" required
                   value="<?= htmlspecialchars($usuario_editar['nombre']) ?>">

            <label for="usuario_login">Nombre de usuario:</label>
            <input type="text" id="usuario_login" name="usuario_login" required
                   value="<?= htmlspecialchars($usuario_editar['usuario_login']) ?>">

            <label for="rol">Rol:</label>
            <select id="rol" name="rol">
                <?php foreach ($nombres_rol as $valor => $texto): ?>
                    <option value="<?= $valor ?>"
                        <?= $valor === $usuario_editar['rol'] ? 'selected' : '' ?>>
                        <?= htmlspecialchars($texto) ?>
                    </option>
                <?php endforeach; ?>
            </select>

            <p>La contraseña y el estado se cambian con sus propios botones en la lista.</p>

            <button type="submit">Guardar cambios</button>
            <a href="usuarios.php">Cancelar</a>
        </form>

    <?php elseif ($usuario_password !== null): ?>

        <?php // ===== MODO 2: CAMBIAR LA CONTRASENA ===== ?>
        <h3>Cambiar contraseña</h3>

        <p>
            Usuario: <strong><?= htmlspecialchars($usuario_password['nombre']) ?></strong>
            (<?= htmlspecialchars($usuario_password['usuario_login']) ?>)
        </p>

        <form action="usuarios.php" method="post">
            <input type="hidden" name="accion" value="cambiar_password">
            <input type="hidden" name="id_usuario" value="<?= (int) $usuario_password['id_usuario'] ?>">

            <label for="password">Nueva contraseña (mínimo 8 caracteres):</label>
            <input type="password" id="password" name="password"
                   required minlength="8" autocomplete="new-password">

            <label for="confirmar_password">Confirmar nueva contraseña:</label>
            <input type="password" id="confirmar_password" name="confirmar_password"
                   required minlength="8" autocomplete="new-password">

            <button type="submit">Cambiar contraseña</button>
            <a href="usuarios.php">Cancelar</a>
        </form>

    <?php else: ?>

        <?php // ===== MODO NORMAL: REGISTRAR UN USUARIO NUEVO ===== ?>
        <h3>Registrar usuario</h3>

        <form action="usuarios.php" method="post">
            <input type="hidden" name="accion" value="registrar">

            <label for="nombre">Nombre completo:</label>
            <input type="text" id="nombre" name="nombre" required>

            <label for="usuario_login">Nombre de usuario (letras sin acentos, números, . - _):</label>
            <input type="text" id="usuario_login"
                   name="usuario_login" required>

            <label for="password">Contraseña (mínimo 8 caracteres):</label>
            <input type="password" id="password" name="password"
                   required minlength="8" autocomplete="new-password">

            <label for="confirmar_password">Confirmar contraseña:</label>
            <input type="password" id="confirmar_password" name="confirmar_password"
                   required minlength="8" autocomplete="new-password">

            <label for="rol">Rol:</label>
            <select id="rol" name="rol">
                <option value="administrador">Administrador</option>
                <option value="consulta">Consulta</option>
            </select>

            <button type="submit">Registrar usuario</button>
        </form>

    <?php endif; ?>

    <h3>Lista de usuarios</h3>

    <div class="tabla-contenedor">
        <table>
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Nombre</th>
                    <th>Usuario</th>
                    <th>Rol</th>
                    <th>Estado</th>
                    <th>Acciones</th>
                </tr>
            </thead>
            <tbody>
                <?php if ($resultado->num_rows === 0): ?>
                    <tr>
                        <td colspan="6">No hay usuarios registrados.</td>
                    </tr>
                <?php else: ?>
                    <?php while ($usuario = $resultado->fetch_assoc()): ?>
                        <?php $esta_activo = ((int) $usuario['activo'] === 1); ?>
                        <tr>
                            <td><?= (int) $usuario['id_usuario'] ?></td>
                            <td><?= htmlspecialchars($usuario['nombre']) ?></td>
                            <td><?= htmlspecialchars($usuario['usuario_login']) ?></td>
                            <td><?= htmlspecialchars($nombres_rol[$usuario['rol']]) ?></td>
                            <td><?= $esta_activo ? 'Activo' : 'Inactivo' ?></td>
                            <td>
                                <?php // Editar y Cambiar contraseña: solo muestran un formulario (GET). ?>
                                <form action="usuarios.php" method="get" class="form-accion">
                                    <input type="hidden" name="editar" value="<?= (int) $usuario['id_usuario'] ?>">
                                    <button type="submit">Editar</button>
                                </form>

                                <form action="usuarios.php" method="get" class="form-accion">
                                    <input type="hidden" name="password" value="<?= (int) $usuario['id_usuario'] ?>">
                                    <button type="submit">Cambiar contraseña</button>
                                </form>

                                <?php // Activar y Desactivar: modifican datos (POST). ?>
                                <?php if ($esta_activo): ?>
                                    <form action="usuarios.php" method="post" class="form-accion">
                                        <input type="hidden" name="accion" value="desactivar">
                                        <input type="hidden" name="id_usuario" value="<?= (int) $usuario['id_usuario'] ?>">
                                        <button type="submit"
                                                onclick="return confirm('¿Desactivar este usuario? Su historial se conservará.');">
                                            Desactivar
                                        </button>
                                    </form>
                                <?php else: ?>
                                    <form action="usuarios.php" method="post" class="form-accion">
                                        <input type="hidden" name="accion" value="activar">
                                        <input type="hidden" name="id_usuario" value="<?= (int) $usuario['id_usuario'] ?>">
                                        <button type="submit">Activar</button>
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
