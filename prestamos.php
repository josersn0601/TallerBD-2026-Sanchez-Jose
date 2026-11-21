
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Préstamos</title>
    <link rel="stylesheet" href="estilos.css">
</head>
<body>

<header class="header">
    <nav class="nav">
        <h1 class="nav__titulo">Control de Equipos</h1>

        <input type="checkbox" id="menu" class="nav__input">
        <label for="menu" class="nav__label">
            <span></span>
            <span></span>
            <span></span>
        </label>

        <ul class="nav__list">
            <li><a href="index.php">Inicio</a></li>
            <li><a href="equipos.php">Equipos</a></li>
            <li><a href="solicitantes.php">Solicitantes</a></li>
            <li><a href="prestamos.php">Préstamos</a></li>
            <li><a href="devoluciones.php">Devoluciones</a></li>
            <li><a href="usuarios.php">Usuarios</a></li>
        </ul>
    </nav>
</header>

<main>
    <h2>Préstamos de equipos</h2>
    <p>Formulario para registrar la entrega de un equipo.</p>

    <h3>Registrar préstamo</h3>

    <form action="#" method="post">
        <label for="equipo">Equipo:</label>
        <select id="equipo" name="id_equipo" required>
            <option value="">Seleccionar equipo</option>
            <option value="1">EQ001 - Laptop Dell</option>
            <option value="2">EQ002 - Proyector Epson</option>
        </select>

        <label for="solicitante">Solicitante:</label>
        <select id="solicitante" name="id_solicitante" required>
            <option value="">Seleccionar solicitante</option>
            <option value="S001">S001 - Juan Pérez</option>
        </select>

        <label for="usuario">Usuario que registra:</label>
        <select id="usuario" name="id_usuario" required>
            <option value="">Seleccionar usuario</option>
            <option value="1">Administrador</option>
        </select>

        <label for="fecha_prestamo">Fecha de préstamo:</label>
        <input type="datetime-local" id="fecha_prestamo"
               name="fecha_prestamo" required>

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

        <button type="button">Registrar préstamo</button>
    </form>

    <h3>Préstamos registrados</h3>

    <table>
        <tr>
            <th>Folio</th>
            <th>Equipo</th>
            <th>Solicitante</th>
            <th>Fecha</th>
            <th>Devolución prevista</th>
            <th>Estado</th>
        </tr>
        <tr>
            <td>1</td>
            <td>EQ01</td>
            <td>José Rey</td>
            <td>18/11/2026</td>
            <td>20/11/2026</td>
            <td>Pendiente</td>
        </tr>
    </table>

</main>

</body>
</html>
