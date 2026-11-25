<?php
// Menu de navegacion compartido.
// Cada pagina lo incluye con: require 'encabezado.php';
?>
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
            <li><a href="historial.php">Historial</a></li>
        </ul>
    </nav>
</header>
