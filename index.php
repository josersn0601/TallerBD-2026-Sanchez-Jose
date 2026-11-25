<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Control de Equipos</title>
    <link rel="stylesheet" href="estilos.css">
</head>
<body>

    <?php require 'encabezado.php'; ?>

    <main>
        <h2>Inicio</h2>

        <p>
            Bienvenido al sistema de control de equipos tecnológicos.
        </p>

        <p>
            Este sistema permite registrar equipos, solicitantes,
            préstamos y devoluciones, y conserva el historial de cada préstamo.
        </p>

        <h3>Funciones del sistema</h3>

        <ul>
            <li><a href="equipos.php">Equipos</a>: registrar, consultar, editar y dar de baja equipos.</li>
            <li><a href="solicitantes.php">Solicitantes</a>: registrar, consultar y editar solicitantes.</li>
            <li><a href="prestamos.php">Préstamos</a>: registrar la entrega de un equipo disponible. Un equipo no puede tener dos préstamos activos.</li>
            <li><a href="devoluciones.php">Devoluciones</a>: registrar la devolución de un préstamo pendiente o vencido.</li>
            <li><a href="usuarios.php">Usuarios</a>: registrar, editar, activar y desactivar a las personas que operan el sistema.</li>
            <li><a href="historial.php">Historial</a>: consultar los préstamos vencidos y el historial por equipo o por solicitante.</li>
        </ul>
    </main>

</body>
</html>
