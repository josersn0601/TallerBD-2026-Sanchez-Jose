
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Devoluciones</title>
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
    <h2>Devoluciones de equipos</h2>
    <p>Registro de equipos que fueron devueltos.</p>

    <h3>Registrar devolución</h3>

    <form action="#" method="post">
        <label for="historial">Préstamo pendiente:</label>
        <select id="historial" name="id_historial" required>
            <option value="">Seleccionar préstamo</option>
            <option value="1">Folio 1 - EQ001</option>
        </select>

        <label for="fecha_devolucion">Fecha de devolución:</label>
        <input type="datetime-local" id="fecha_devolucion"
               name="fecha_devolucion" required>

        <label for="condicion_devolucion">Condición al devolver:</label>
        <select id="condicion_devolucion"
                name="condicion_devolucion" required>
            <option value="bueno">Bueno</option>
            <option value="regular">Regular</option>
            <option value="danado">Dañado</option>
        </select>

        <label for="usuario_recepcion">Usuario que recibe:</label>
        <select id="usuario_recepcion"
                name="id_usuario_recepcion" required>
            <option value="">Seleccionar usuario</option>
            <option value="1">Administrador</option>
        </select>

        <button type="button">Registrar devolución</button>
    </form>

    <h3>Historial de devoluciones</h3>

    <table>
        <tr>
            <th>Folio</th>
            <th>Equipo</th>
            <th>Solicitante</th>
            <th>Fecha de devolución</th>
            <th>Condición</th>
        </tr>
        <tr>
            <td>1</td>
            <td>EQ01</td>
            <td>José Rey</td>
            <td>20/11/2026</td>
            <td>Bueno</td>
        </tr>
    </table>
    
</main>

</body>
</html>
