<?php
declare(strict_types=1);

require_once 'controladorAdmin.php';

$controlador = new ControladorAdmin();
$contenidoMain = $controlador->obtenerContenidoMain();
?>

<!DOCTYPE HTML>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>LaVuelta2026: Administración</title>
    <meta name="author" content="Lidia García">
    <meta name="description" content="Administración de la base de datos">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <link rel="icon" href="../multimedia/iconoweb.ico">
    <link rel="stylesheet" type="text/css" href="../estilo/estilo.css">
    <link rel="stylesheet" type="text/css" href="../estilo/layout.css">

    <script src="../js/buscador.js" defer></script>
    <script src="../js/menu.js" defer></script>
</head>

<body>

<header>
    <h1>
        <a href="../index.html">LaVuelta2026</a>
    </h1>

    <button type="button" aria-label="Abrir menú de navegación" aria-expanded="false">☰</button>

    <nav>
        <a title="Inicio de la página" href="../index.html">Inicio</a>
        <a title="Información sobre un ciclista" href="../ciclista.html">Ciclista</a>
        <a title="Información sobre un equipo" href="../equipo.html">Equipo</a>
        <a title="Información sobre una etapa" href="../etapa.html">Etapa</a>
        <a title="Información sobre la meteorología" href="../meteorologia.html">Meteorología</a>
        <a title="Clasificaciones de la vuelta" href="clasificaciones.php">Clasificaciones</a>
        <a title="Juegos relacionados a la vuelta ciclista" href="../juegos.html">Juegos</a>
        <a title="Información de ayuda para utilizar la página" href="../ayuda.html">Ayuda</a>
    </nav>
</header>

<!-- Herramientas -->
<div>
    <search aria-label="Buscador">
        <label for="busqueda"><img src="../multimedia/buscador.png" alt="icono lupa" width="16" height="16"/></label>
        <input type="search" id="busqueda" aria-label="Buscar" placeholder="Buscar…"/>
    </search>
    <a href="admin.php" title="Acceso a la zona de administración" aria-current="page"><img src="../multimedia/admin.png" alt="icono admin" width="16" height="16"/>Admin</a>
</div>

<nav aria-label="migas">
    <ol>
        <li><a href="../index.html">Inicio</a></li>
        <li>&gt;&gt;</li>
        <li>Admin</li>
    </ol>
</nav>

<main>

    <?= $contenidoMain ?>

</main>

<footer>
    <p>Lidia García</p>
    <address>
        <a href="mailto:UO306108@uniovi.es">UO306108@uniovi.es</a>
    </address>
</footer>

</body>
</html>
