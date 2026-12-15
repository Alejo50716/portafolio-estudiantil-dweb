<?php
define('APP_ACCESO', true);
require_once 'includes/funciones.php';
require_once 'clases/Conexion.php';

// Registrar una devolución es cosa del laboratorio o de la administración.
requerir_sesion(['laboratorista', 'administrador']);
$sesion = usuario_sesion();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirigir('principal_listado.php');
}

$idPrestamo = filter_var(isset($_POST['id_prestamo']) ? $_POST['id_prestamo'] : '', FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
$estado = (isset($_POST['estado_devolucion']) && is_string($_POST['estado_devolucion'])) ? limpiar($_POST['estado_devolucion']) : '';

$errores = [];
if ($idPrestamo === false) {
    $errores[] = 'El préstamo indicado no es válido.';
}
if ($estado !== 'Bueno' && $estado !== 'Dañado' && $estado !== 'Perdido') {
    $errores[] = 'Indica si el equipo volvió bueno, dañado o perdido.';
}

// El procedimiento marca el préstamo como devuelto y, si el equipo está dañado, lo pone en reparación.
if (count($errores) === 0) {
    try {
        $llamada = Conexion::obtener()->prepare('CALL sp_devolver_equipo(:id, :estado)');
        $llamada->execute([':id' => $idPrestamo, ':estado' => $estado]);
        $llamada->closeCursor();
    } catch (PDOException $e) {
        $errores[] = mensaje_error_bd($e);
    }
}

$titulo = 'Registrar devolución';
$descripcion = 'Resultado de registrar la devolución de un equipo en SIGEL.';
$pagina_actual = 'principal_listado.php';
require_once 'includes/encabezado.php';
?>
    <section class="eq02-formulario">
<?php if (count($errores) > 0): ?>
      <h1>No se pudo registrar la devolución</h1>
      <?= mostrar_errores($errores) ?>
      <p><a href="principal_listado.php?rol=<?= escapar($sesion['rol']) ?>" class="eq02-boton">Volver al listado</a></p>
<?php else: ?>
      <h1>Devolución registrada</h1>
      <ul>
        <li>Préstamo: <?= escapar((string) $idPrestamo) ?></li>
        <li>Estado del equipo: <?= escapar($estado) ?></li>
      </ul>
<?php if ($estado !== 'Bueno'): ?>
      <p class="eq02-nota">El equipo quedó en reparación y no aparece como disponible para nuevos préstamos.</p>
      <p><a href="equipos_danados.php?rol=<?= escapar($sesion['rol']) ?>" class="eq02-boton">Ver equipos dañados</a></p>
<?php endif; ?>
      <p><a href="principal_listado.php?rol=<?= escapar($sesion['rol']) ?>" class="eq02-boton eq02-boton-secundario">Volver al listado</a></p>
<?php endif; ?>
    </section>
<?php require_once 'includes/pie.php'; ?>
