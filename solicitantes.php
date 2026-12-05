<?php
// Conexion con MariaDB (crea $conexion) y funciones compartidas (leer_texto).
require 'conexion.php';
require 'funciones.php';

// ---------- FUNCIONES DE ESTA PAGINA ----------

// Valida nombre y departamento (se usa al registrar y al editar).
// Devuelve un codigo de error, o '' (texto vacio) si todo es correcto.
function validar_solicitante($nombre, $departamento)
{
    if ($nombre === '' || $departamento === '') {
        return 'vacios';
    }
    // Tamanos maximos de las columnas VARCHAR en base_datos.sql.
    if (!cabe_en_varchar($nombre, 120) || !cabe_en_varchar($departamento, 100)) {
        return 'largo';
    }
    return '';
}

// Busca un solicitante por su numero institucional.
// Devuelve un arreglo con sus datos, o null si no existe.
function buscar_solicitante($conexion, $id_solicitante)
{
    $sql = 'SELECT id_solicitante, nombre, departamento
            FROM Solicitante
            WHERE id_solicitante = ?';
    $consulta = $conexion->prepare($sql);
    $consulta->bind_param('s', $id_solicitante);
    $consulta->execute();
    return $consulta->get_result()->fetch_assoc();
}

// ---------- ACCIONES DEL FORMULARIO (POST) ----------
// Este bloque solo se ejecuta cuando se envia un formulario.
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    // El campo oculto "accion" indica que se quiere hacer.
    $accion         = leer_texto($_POST, 'accion');
    $id_solicitante = leer_texto($_POST, 'id_solicitante');
    $nombre         = leer_texto($_POST, 'nombre');
    $departamento   = leer_texto($_POST, 'departamento');

    // ===== REGISTRAR UN SOLICITANTE NUEVO =====
    if ($accion === 'registrar') {
        // El numero institucional es obligatorio y mide maximo 30 (VARCHAR(30)).
        if ($id_solicitante === '') {
            header('Location: solicitantes.php?error=vacios');
            exit;
        }
        if (!cabe_en_varchar($id_solicitante, 30)) {
            header('Location: solicitantes.php?error=largo');
            exit;
        }
        $error = validar_solicitante($nombre, $departamento);
        if ($error !== '') {
            header('Location: solicitantes.php?error=' . $error);
            exit;
        }

        $sql = 'INSERT INTO Solicitante (id_solicitante, nombre, departamento)
                VALUES (?, ?, ?)';
        try {
            $consulta = $conexion->prepare($sql);
            $consulta->bind_param('sss', $id_solicitante, $nombre, $departamento);
            $consulta->execute();
            header('Location: solicitantes.php?ok=registrado');
        } catch (mysqli_sql_exception $e) {
            if ($e->getCode() === 1062) {
                // 1062 = la clave primaria (id_solicitante) ya existe.
                header('Location: solicitantes.php?error=duplicado');
            } else {
                error_log('Control de Equipos: error al registrar solicitante: ' . $e->getMessage());
                header('Location: solicitantes.php?error=guardar');
            }
        }
        exit;
    }

    // ===== EDITAR NOMBRE Y DEPARTAMENTO =====
    // El numero institucional NO se modifica: es la clave primaria y el
    // historial de prestamos depende de el. Solo se usa en el WHERE para
    // saber a quien editar.
    if ($accion === 'editar') {
        // Si hay un error, se regresa al formulario de edicion de esa persona.
        // urlencode prepara el numero para ponerlo dentro de la URL.
        $volver = 'solicitantes.php?editar=' . urlencode($id_solicitante) . '&error=';

        if (buscar_solicitante($conexion, $id_solicitante) === null) {
            header('Location: solicitantes.php?error=noexiste');
            exit;
        }
        $error = validar_solicitante($nombre, $departamento);
        if ($error !== '') {
            header('Location: ' . $volver . $error);
            exit;
        }

        $sql = 'UPDATE Solicitante
                SET nombre = ?, departamento = ?
                WHERE id_solicitante = ?';
        try {
            $consulta = $conexion->prepare($sql);
            $consulta->bind_param('sss', $nombre, $departamento, $id_solicitante);
            $consulta->execute();
            header('Location: solicitantes.php?ok=actualizado');
        } catch (mysqli_sql_exception $e) {
            error_log('Control de Equipos: error al editar solicitante: ' . $e->getMessage());
            header('Location: ' . $volver . 'guardar');
        }
        exit;
    }

    // ===== Accion desconocida (por ejemplo, alterada con F12) =====
    header('Location: solicitantes.php?error=accion');
    exit;
}

// ---------- MENSAJES DESPUES DE REDIRIGIR ----------
$mensajes_ok = [
    'registrado'  => 'Solicitante registrado correctamente.',
    'actualizado' => 'Solicitante actualizado correctamente.',
];
$mensajes_error = [
    'vacios'    => 'Todos los campos son obligatorios.',
    'largo'     => 'Algún dato contiene texto UTF-8 inválido o supera el límite. Máximo: número 30 caracteres, nombre 120, departamento 100.',
    'duplicado' => 'Ya existe un solicitante con ese número institucional.',
    'guardar'   => 'No fue posible guardar la información. Intente de nuevo.',
    'noexiste'  => 'El solicitante solicitado no existe.',
    'accion'    => 'Acción no válida.',
];
$ok    = leer_texto($_GET, 'ok');
$error = leer_texto($_GET, 'error');

// ---------- MODO EDICION ----------
// Si la URL trae ?editar=NUMERO, se cargan los datos de esa persona.
$solicitante_editar = null;
if (isset($_GET['editar'])) {
    $solicitante_editar = buscar_solicitante($conexion, leer_texto($_GET, 'editar'));
    if ($solicitante_editar === null) {
        header('Location: solicitantes.php?error=noexiste');
        exit;
    }
}

// ---------- CONSULTA DE SOLICITANTES ----------
// Todos los solicitantes, ordenados alfabeticamente por nombre.
$sql = 'SELECT id_solicitante, nombre, departamento
        FROM Solicitante
        ORDER BY nombre';

$resultado = $conexion->query($sql);
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Solicitantes</title>
    <link rel="stylesheet" href="estilos.css">
</head>
<body>

<?php require 'encabezado.php'; ?>

<main>
    <h2>Solicitantes</h2>

    <?php if (isset($mensajes_ok[$ok])): ?>
        <p class="mensaje-ok"><?= htmlspecialchars($mensajes_ok[$ok]) ?></p>
    <?php endif; ?>

    <?php if (isset($mensajes_error[$error])): ?>
        <p class="mensaje-error"><?= htmlspecialchars($mensajes_error[$error]) ?></p>
    <?php endif; ?>

    <?php if ($solicitante_editar !== null): ?>

        <h3>Editar solicitante</h3>

        <form action="solicitantes.php" method="post">
            <input type="hidden" name="accion" value="editar">

            <?php // readonly: solo para la interfaz. PHP nunca modifica el numero. ?>
            <label for="id_solicitante">Número institucional (no se puede cambiar):</label>
            <input type="text" id="id_solicitante" name="id_solicitante" readonly
                   value="<?= htmlspecialchars($solicitante_editar['id_solicitante']) ?>">

            <label for="nombre">Nombre completo:</label>
            <input type="text" id="nombre" name="nombre" required
                   value="<?= htmlspecialchars($solicitante_editar['nombre']) ?>">

            <label for="departamento">Departamento:</label>
            <input type="text" id="departamento" name="departamento" required
                   value="<?= htmlspecialchars($solicitante_editar['departamento']) ?>">

            <button type="submit">Guardar cambios</button>
            <a href="solicitantes.php">Cancelar</a>
        </form>

    <?php else: ?>

        <h3>Registrar solicitante</h3>

        <form action="solicitantes.php" method="post">
            <input type="hidden" name="accion" value="registrar">

            <label for="id_solicitante">Número institucional:</label>
            <input type="text" id="id_solicitante"
                   name="id_solicitante" required>

            <label for="nombre">Nombre completo:</label>
            <input type="text" id="nombre"
                   name="nombre" required>

            <label for="departamento">Departamento:</label>
            <input type="text" id="departamento"
                   name="departamento" required>

            <button type="submit">Registrar solicitante</button>
        </form>

    <?php endif; ?>

    <h3>Lista de solicitantes</h3>

    <div class="tabla-contenedor">
        <table>
            <thead>
                <tr>
                    <th>Número</th>
                    <th>Nombre</th>
                    <th>Departamento</th>
                    <th>Acciones</th>
                </tr>
            </thead>
            <tbody>
                <?php if ($resultado->num_rows === 0): ?>
                    <tr>
                        <td colspan="4">No hay solicitantes registrados.</td>
                    </tr>
                <?php else: ?>
                    <?php while ($solicitante = $resultado->fetch_assoc()): ?>
                        <tr>
                            <td><?= htmlspecialchars($solicitante['id_solicitante']) ?></td>
                            <td><?= htmlspecialchars($solicitante['nombre']) ?></td>
                            <td><?= htmlspecialchars($solicitante['departamento']) ?></td>
                            <td>
                                <?php // Editar: solo muestra datos, por eso usa GET. ?>
                                <form action="solicitantes.php" method="get" class="form-accion">
                                    <input type="hidden" name="editar"
                                           value="<?= htmlspecialchars($solicitante['id_solicitante']) ?>">
                                    <button type="submit">Editar</button>
                                </form>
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
