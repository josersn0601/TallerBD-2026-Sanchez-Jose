<?php
// Conexion con MariaDB (crea $conexion) y funciones compartidas (leer_texto).
require 'conexion.php';
require 'funciones.php';

// Esta pagina SOLO consulta (SELECT): no modifica ningun dato.

// Texto que se muestra para cada condicion guardada en la base.
$nombres_condicion = [
    'bueno'   => 'Bueno',
    'regular' => 'Regular',
    'danado'  => 'Dañado',
];

// ---------- 1. PRESTAMOS VENCIDOS ----------
// Vencido = todavia no se devuelve (fecha_devolucion IS NULL)
//           y su fecha prevista ya paso (fecha_prev_dev < NOW()).
// DATEDIFF cuenta los dias de calendario entre dos fechas.
$sql = 'SELECT h.id_historial,
               e.id_inventario, e.descripcion,
               s.id_solicitante, s.nombre,
               DATE_FORMAT(h.fecha_prestamo, \'%d/%m/%Y %H:%i\') AS fecha_prestamo,
               DATE_FORMAT(h.fecha_prev_dev, \'%d/%m/%Y %H:%i\') AS fecha_prev_dev,
               DATEDIFF(NOW(), h.fecha_prev_dev) AS dias_retraso
        FROM Historial_Prestamo_Devolucion h
        JOIN Equipo e      ON e.id_equipo = h.id_equipo
        JOIN Solicitante s ON s.id_solicitante = h.id_solicitante
        WHERE h.fecha_devolucion IS NULL
          AND h.fecha_prev_dev < NOW()
        ORDER BY h.fecha_prev_dev';
$vencidos = $conexion->query($sql);

// ---------- 2. FILTROS DEL HISTORIAL (vienen por GET) ----------
// 0 o '' significan "sin filtro" (todos).
$filtro_equipo      = (int) leer_texto($_GET, 'equipo');
$filtro_solicitante = leer_texto($_GET, 'solicitante');

// Listas para los filtros: TODOS los equipos (aun dados de baja) y
// todos los solicitantes, porque su historial tambien se consulta.
$lista_equipos = $conexion->query(
    'SELECT id_equipo, id_inventario, descripcion FROM Equipo ORDER BY id_inventario'
);
$lista_solicitantes = $conexion->query(
    'SELECT id_solicitante, nombre FROM Solicitante ORDER BY nombre'
);

// ---------- 3. HISTORIAL COMPLETO (con filtros) ----------
// - JOIN Usuario u_entrega: quien registro el prestamo (id_usuario, nunca NULL).
// - LEFT JOIN Usuario u_recibe: quien recibio la devolucion. Es LEFT JOIN
//   porque id_usuario_recepcion es NULL mientras no se devuelve; con un
//   JOIN normal esos prestamos desaparecerian del resultado.
// - Filtros: "(? = 0 OR h.id_equipo = ?)" significa: si no se eligio equipo
//   (0), la condicion siempre es verdadera; si se eligio, filtra por el.
$sql = 'SELECT h.id_historial,
               e.id_inventario, e.descripcion,
               s.id_solicitante, s.nombre AS solicitante,
               DATE_FORMAT(h.fecha_prestamo,   \'%d/%m/%Y %H:%i\') AS fecha_prestamo,
               DATE_FORMAT(h.fecha_prev_dev,   \'%d/%m/%Y %H:%i\') AS fecha_prev_dev,
               DATE_FORMAT(h.fecha_devolucion, \'%d/%m/%Y %H:%i\') AS fecha_devolucion,
               h.condicion_prestamo, h.condicion_devolucion,
               u_entrega.nombre AS registro,
               u_recibe.nombre  AS recibio,
               CASE
                   WHEN h.fecha_devolucion IS NOT NULL THEN \'Devuelto\'
                   WHEN h.fecha_prev_dev < NOW()       THEN \'Vencido\'
                   ELSE \'Pendiente\'
               END AS estado
        FROM Historial_Prestamo_Devolucion h
        JOIN Equipo e              ON e.id_equipo = h.id_equipo
        JOIN Solicitante s         ON s.id_solicitante = h.id_solicitante
        JOIN Usuario u_entrega     ON u_entrega.id_usuario = h.id_usuario
        LEFT JOIN Usuario u_recibe ON u_recibe.id_usuario = h.id_usuario_recepcion
        WHERE (? = 0  OR h.id_equipo = ?)
          AND (? = \'\' OR h.id_solicitante = ?)
        ORDER BY h.id_historial DESC';

$consulta = $conexion->prepare($sql);
$consulta->bind_param('iiss', $filtro_equipo, $filtro_equipo,
                      $filtro_solicitante, $filtro_solicitante);
$consulta->execute();
$historial = $consulta->get_result();
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Historial de préstamos</title>
    <link rel="stylesheet" href="estilos.css">
</head>
<body>

<?php require 'encabezado.php'; ?>

<main>
    <h2>Historial de préstamos</h2>
    <p>Consulta de préstamos vencidos y del historial completo de préstamos y devoluciones.</p>

    <h3>Préstamos vencidos</h3>

    <div class="tabla-contenedor">
        <table>
            <thead>
                <tr>
                    <th>Folio</th>
                    <th>Equipo</th>
                    <th>Solicitante</th>
                    <th>Fecha de préstamo</th>
                    <th>Devolución prevista</th>
                    <th>Días de retraso</th>
                </tr>
            </thead>
            <tbody>
                <?php if ($vencidos->num_rows === 0): ?>
                    <tr>
                        <td colspan="6">No hay préstamos vencidos.</td>
                    </tr>
                <?php else: ?>
                    <?php while ($vencido = $vencidos->fetch_assoc()): ?>
                        <tr>
                            <td><?= (int) $vencido['id_historial'] ?></td>
                            <td><?= htmlspecialchars($vencido['id_inventario'] . ' - ' . $vencido['descripcion']) ?></td>
                            <td><?= htmlspecialchars($vencido['nombre'] . ' (' . $vencido['id_solicitante'] . ')') ?></td>
                            <td><?= htmlspecialchars($vencido['fecha_prestamo']) ?></td>
                            <td><?= htmlspecialchars($vencido['fecha_prev_dev']) ?></td>
                            <td>
                                <?php // 0 dias = vencio hoy (unas horas de retraso). ?>
                                <?= (int) $vencido['dias_retraso'] === 0 ? 'Vence hoy' : (int) $vencido['dias_retraso'] ?>
                            </td>
                        </tr>
                    <?php endwhile; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>

    <h3>Historial de préstamos y devoluciones</h3>

    <?php // Formulario de filtros: usa GET porque solo consulta datos. ?>
    <form action="historial.php" method="get">
        <label for="filtro_equipo">Equipo:</label>
        <select id="filtro_equipo" name="equipo">
            <option value="0">Todos los equipos</option>
            <?php while ($equipo = $lista_equipos->fetch_assoc()): ?>
                <option value="<?= (int) $equipo['id_equipo'] ?>"
                    <?= (int) $equipo['id_equipo'] === $filtro_equipo ? 'selected' : '' ?>>
                    <?= htmlspecialchars($equipo['id_inventario'] . ' - ' . $equipo['descripcion']) ?>
                </option>
            <?php endwhile; ?>
        </select>

        <label for="filtro_solicitante">Solicitante:</label>
        <select id="filtro_solicitante" name="solicitante">
            <option value="">Todos los solicitantes</option>
            <?php while ($solicitante = $lista_solicitantes->fetch_assoc()): ?>
                <option value="<?= htmlspecialchars($solicitante['id_solicitante']) ?>"
                    <?= $solicitante['id_solicitante'] === $filtro_solicitante ? 'selected' : '' ?>>
                    <?= htmlspecialchars($solicitante['id_solicitante'] . ' - ' . $solicitante['nombre']) ?>
                </option>
            <?php endwhile; ?>
        </select>

        <button type="submit">Filtrar</button>
        <a href="historial.php">Quitar filtros</a>
    </form>

    <p>Registros encontrados: <?= (int) $historial->num_rows ?></p>

    <div class="tabla-contenedor">
        <table>
            <thead>
                <tr>
                    <th>Folio</th>
                    <th>Equipo</th>
                    <th>Solicitante</th>
                    <th>Fecha de préstamo</th>
                    <th>Devolución prevista</th>
                    <th>Devolución real</th>
                    <th>Registró</th>
                    <th>Recibió</th>
                    <th>Condición al prestar</th>
                    <th>Condición al devolver</th>
                    <th>Estado</th>
                </tr>
            </thead>
            <tbody>
                <?php if ($historial->num_rows === 0): ?>
                    <tr>
                        <td colspan="11">No hay préstamos que coincidan con la consulta.</td>
                    </tr>
                <?php else: ?>
                    <?php while ($fila = $historial->fetch_assoc()): ?>
                        <?php $devuelto = ($fila['fecha_devolucion'] !== null); ?>
                        <tr>
                            <td><?= (int) $fila['id_historial'] ?></td>
                            <td><?= htmlspecialchars($fila['id_inventario'] . ' - ' . $fila['descripcion']) ?></td>
                            <td><?= htmlspecialchars($fila['solicitante'] . ' (' . $fila['id_solicitante'] . ')') ?></td>
                            <td><?= htmlspecialchars($fila['fecha_prestamo']) ?></td>
                            <td><?= htmlspecialchars($fila['fecha_prev_dev']) ?></td>
                            <?php // Los datos de devolucion son NULL mientras no se devuelve: se muestra un guion. ?>
                            <td><?= $devuelto ? htmlspecialchars($fila['fecha_devolucion']) : '—' ?></td>
                            <td><?= htmlspecialchars($fila['registro']) ?></td>
                            <td><?= $devuelto ? htmlspecialchars($fila['recibio']) : '—' ?></td>
                            <td><?= htmlspecialchars($nombres_condicion[$fila['condicion_prestamo']]) ?></td>
                            <td><?= $devuelto ? htmlspecialchars($nombres_condicion[$fila['condicion_devolucion']]) : '—' ?></td>
                            <td>
                                <?php if ($fila['estado'] === 'Vencido'): ?>
                                    <strong>Vencido</strong>
                                <?php else: ?>
                                    <?= htmlspecialchars($fila['estado']) ?>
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
