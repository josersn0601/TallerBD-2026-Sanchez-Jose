
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Usuarios</title>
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
    <h2>Usuarios del sistema</h2>
    <p>Administración de las cuentas que utilizan el sistema.</p>

    <h3>Registrar usuario</h3>

    <form action="#" method="post">
        <label for="nombre">Nombre completo:</label>
        <input type="text" id="nombre" name="nombre" required>

        <label for="usuario_login">Nombre de usuario:</label>
        <input type="text" id="usuario_login"
               name="usuario_login" required>

        <label for="password">Contraseña:</label>
        <input type="password" id="password"
               name="password" required>

        <label for="rol">Rol:</label>
        <select id="rol" name="rol">
            <option value="administrador">Administrador</option>
            <option value="consulta">Consulta</option>
        </select>

        <label for="activo">Estado:</label>
        <select id="activo" name="activo">
            <option value="1">Activo</option>
            <option value="0">Inactivo</option>
        </select>

        <button type="button">Registrar usuario</button>
    </form>

    <h3>Lista de usuarios</h3>

    <table>
        <tr>
            <th>ID</th>
            <th>Nombre</th>
            <th>Usuario</th>
            <th>Rol</th>
            <th>Estado</th>
            <th>Acciones</th>
        </tr>
        <tr>
            <td>1</td>
            <td>Administrador</td>
            <td>admin</td>
            <td>Administrador</td>
            <td>Activo</td>
            <td>
                <button type="button">Editar</button>
                <button type="button">Desactivar</button>
            </td>
        </tr>
    </table>

    
</main>

</body>
</html>
