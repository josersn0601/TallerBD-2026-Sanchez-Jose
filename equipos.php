
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Inventario de Equipos</title>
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
        <h2>Inventario de Equipos</h2>

        <h3>Registrar equipo</h3>

        <form action="#" method="post">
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

            <label for="estado">Estado:</label>
            <select id="estado" name="estado">
                <option value="disponible">Disponible</option>
                <option value="prestado">Prestado</option>
                <option value="mantenimiento">Mantenimiento</option>
                <option value="baja">Baja</option>
            </select>

            <button type="submit">Registrar equipo</button>
        </form>

        <h3>Lista de equipos</h3>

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
                <tr>
                    <td>EQ001</td>
                    <td>Laptop de laboratorio</td>
                    <td>Computadora</td>
                    <td>Dell</td>
                    <td>Latitude</td>
                    <td>Bueno</td>
                    <td>Disponible</td>
                    <td>
                        <button type="button">Editar</button>
                        <button type="button">Eliminar</button>
                    </td>
                </tr>
            </tbody>
        </table>

        <p>Los datos mostrados son ejemplos para la interfaz.</p>
    </main>

</body>
</html>
