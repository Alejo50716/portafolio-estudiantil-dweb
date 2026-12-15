<?php
define('APP_ACCESO', true);
require_once 'includes/funciones.php';
require_once 'clases/Conexion.php';

// Eliminar un préstamo es solo para el administrador.
requerir_sesion(['administrador']);
$sesion = usuario_sesion();

$titulo = 'Eliminar préstamo';
$descripcion = 'Confirmación para eliminar un préstamo registrado en SIGEL.';
$pagina_actual = 'principal_listado.php';

$errores = [];
$prestamo = null;
$eliminado = false;

// Eliminar solo se hace con POST y con la casilla de confirmación marcada.
$esPost = $_SERVER['REQUEST_METHOD'] === 'POST';
$origen = $esPost ? $_POST : $_GET;
$id = filter_var(isset($origen['id']) ? $origen['id'] : '', FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);

if ($id === false) {
    $errores[] = 'El préstamo indicado no es válido.';
} else {
    try {
        $pdo = Conexion::obtener();
        $consulta = $pdo->prepare(
            'SELECT p.id_prestamo, e.codigo_inventario, e.nombre AS equipo, u.correo, p.fecha_prestamo, p.fecha_devolucion
             FROM prestamos p
             JOIN equipos e ON e.id_equipo = p.id_equipo
             JOIN usuarios u ON u.id_usuario = p.id_usuario
             WHERE p.id_prestamo = :id'
        );
        $consulta->execute([':id' => $id]);
        $prestamo = $consulta->fetch() ?: null;
        if ($prestamo === null) {
            $errores[] = 'El préstamo no existe.';
        }
    } catch (PDOException $e) {
        $errores[] = mensaje_error_bd($e);
    }
}

if ($esPost && $prestamo !== null) {
    if (!isset($_POST['confirmar']) || $_POST['confirmar'] !== '1') {
        $errores[] = 'Marca la casilla para confirmar que quieres eliminar este préstamo.';
    } else {
        try {
            $pdo->beginTransaction();
            // Los accesorios del préstamo se borran solos (ON DELETE CASCADE).
            $borrar = $pdo->prepare('DELETE FROM prestamos WHERE id_prestamo = :id');
            $borrar->execute([':id' => $id]);
            registrar_auditoria($pdo, $sesion['id'], 'eliminar', 'prestamos', $id, 'Préstamo de ' . $prestamo['codigo_inventario']);
            $pdo->commit();
            $eliminado = true;
        } catch (PDOException $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            $errores[] = mensaje_error_bd($e);
        }
    }
}

require_once 'includes/encabezado.php';
?>
    <section class="eq02-formulario">
<?php if ($eliminado): ?>
      <h1>Préstamo eliminado</h1>
      <p>Se eliminó el préstamo <?= escapar((string) $prestamo['id_prestamo']) ?> del equipo <?= escapar($prestamo['codigo_inventario']) ?>.</p>
      <p><a href="principal_listado.php?rol=<?= escapar($sesion['rol']) ?>" class="eq02-boton">Volver al listado</a></p>
<?php elseif ($prestamo === null): ?>
      <h1>No se pudo eliminar</h1>
      <?= mostrar_errores($errores) ?>
      <p><a href="principal_listado.php?rol=<?= escapar($sesion['rol']) ?>" class="eq02-boton">Volver al listado</a></p>
<?php else: ?>
      <h1>Eliminar préstamo <?= escapar((string) $prestamo['id_prestamo']) ?></h1>
      <?= mostrar_errores($errores) ?>
      <ul>
        <li>Equipo: <?= escapar($prestamo['codigo_inventario']) ?> (<?= escapar($prestamo['equipo']) ?>)</li>
        <li>Estudiante: <?= escapar($prestamo['correo']) ?></li>
        <li>Préstamo: <?= escapar(formatear_fecha($prestamo['fecha_prestamo'])) ?> · Devolución: <?= escapar(formatear_fecha($prestamo['fecha_devolucion'])) ?></li>
      </ul>
      <p>Esta acción borra el registro del préstamo y no se puede deshacer. Úsala solo para corregir un error de registro.</p>
      <form method="post" action="principal_eliminar.php">
        <input type="hidden" name="id" value="<?= (int) $prestamo['id_prestamo'] ?>">
        <div class="eq02-opcion">
          <input type="checkbox" id="confirmar" name="confirmar" value="1" required>
          <label for="confirmar">Confirmo que quiero eliminar este préstamo</label>
        </div>
        <p class="eq02-acciones">
          <button type="submit" class="eq02-boton">Eliminar definitivamente</button>
          <a href="principal_listado.php?rol=<?= escapar($sesion['rol']) ?>" class="eq02-boton eq02-boton-secundario">Cancelar</a>
        </p>
      </form>
<?php endif; ?>
    </section>
<?php require_once 'includes/pie.php'; ?>
