
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Solicitantes</title>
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
    <h2>Solicitantes</h2>

    <h3>Registrar solicitante</h3>

    <form action="#" method="post">
        <label for="id_solicitante">Número institucional:</label>
        <input type="text" id="id_solicitante"
               name="id_solicitante" required>

        <label for="nombre">Nombre completo:</label>
        <input type="text" id="nombre"
               name="nombre" required>

        <label for="departamento">Departamento:</label>
        <input type="text" id="departamento"
               name="departamento" required>

        <button type="button">Registrar solicitante</button>
    </form>

    <h3>Lista de solicitantes</h3>

    <table>
        <tr>
            <th>Número</th>
            <th>Nombre</th>
            <th>Departamento</th>
            <th>Acciones</th>
        </tr>
        <tr>
            <td>01</td>
            <td>José Rey Sanchez Navarro</td>
            <td>Ing. Informática</td>
            <td>
                <button type="button">Editar</button>
                <button type="button">Eliminar</button>
            </td>
        </tr>
    </table>

    <p>Los registros mostrados son ejemplos.</p>
</main>

</body>
</html>
