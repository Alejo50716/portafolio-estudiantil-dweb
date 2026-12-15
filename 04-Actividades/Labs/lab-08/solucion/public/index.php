<?php
declare(strict_types=1);
// Incluyo la función que lee los datos del archivo del estudiante.
require_once __DIR__ . '/../lib/estudiante.php';
$est = cargar_estudiante();

# La fecha de esta página usa la hora local de Panamá.
date_default_timezone_set('America/Panama');

/* Escapo los datos antes de escribirlos en HTML para que se muestren
   como texto, incluso si contienen comillas o símbolos especiales. */
$nombre = htmlspecialchars($est['nombre'], ENT_QUOTES, 'UTF-8');
$apellido = htmlspecialchars($est['apellido'], ENT_QUOTES, 'UTF-8');
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <?php // El apellido del título se obtiene del JSON, sin repetirlo a mano. ?>
    <title>Lab 8 - <?php echo $apellido; ?></title>
</head>
<body>
    <main>
        <?php // El encabezado identifica a la persona que realiza el laboratorio. ?>
        <h1><?php echo $nombre . ' ' . $apellido; ?></h1>

        <?php # Este párrafo presenta el propósito de la página. ?>
        <p>Laboratorio 8: mi primer servidor PHP.</p>

        <?php /* PHP_VERSION muestra la versión que está ejecutando esta página. */ ?>
        <p>Versión de PHP: <?php echo PHP_VERSION; ?></p>

        <?php // print también permite insertar una expresión PHP dentro del HTML. ?>
        <p>Fecha y hora: <?php print date('d/m/Y H:i'); ?></p>

        <?php // Este enlace permite revisar la conexión con la base de datos. ?>
        <p><a href="entorno.php">Consultar el entorno del servidor</a></p>
    </main>
</body>
</html>
