<?php
define('APP_ACCESO', true);
require_once 'includes/funciones.php';
require_once 'clases/Conexion.php';

requerir_sesion(['administrador']);
$sesion = usuario_sesion();

$titulo = 'Eliminar equipo';
$descripcion = 'Confirmación para eliminar un equipo del inventario de SIGEL.';
$pagina_actual = 'secundaria_formulario.php';

$errores = [];
$equipo = null;
$eliminado = false;

// Eliminar solo se hace con POST y con la casilla de confirmación marcada.
$esPost = $_SERVER['REQUEST_METHOD'] === 'POST';
$origen = $esPost ? $_POST : $_GET;
$id = filter_var(isset($origen['id']) ? $origen['id'] : '', FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);

if ($id === false) {
    $errores[] = 'El equipo indicado no es válido.';
} else {
    try {
        $pdo = Conexion::obtener();
        $consulta = $pdo->prepare('SELECT id_equipo, codigo_inventario, nombre FROM equipos WHERE id_equipo = :id');
        $consulta->execute([':id' => $id]);
        $equipo = $consulta->fetch() ?: null;
        if ($equipo === null) {
            $errores[] = 'El equipo no existe.';
        }
    } catch (PDOException $e) {
        $errores[] = mensaje_error_bd($e);
    }
}

if ($esPost && $equipo !== null) {
    if (!isset($_POST['confirmar']) || $_POST['confirmar'] !== '1') {
        $errores[] = 'Marca la casilla para confirmar que quieres eliminar este equipo.';
    } else {
        try {
            $pdo->beginTransaction();
            // Un equipo con préstamos registrados no se borra: se perdería el historial.
            $conteo = $pdo->prepare('SELECT COUNT(*) FROM prestamos WHERE id_equipo = :id');
            $conteo->execute([':id' => $id]);
            $prestamos = (int) $conteo->fetchColumn();
            if ($prestamos > 0) {
                $pdo->rollBack();
                $errores[] = 'No se puede eliminar: el equipo tiene ' . $prestamos . ' préstamo(s) registrados. Para sacarlo de uso, edítalo y desmarca "Disponible para préstamo".';
            } else {
                $borrar = $pdo->prepare('DELETE FROM equipos WHERE id_equipo = :id');
                $borrar->execute([':id' => $id]);
                registrar_auditoria($pdo, $sesion['id'], 'eliminar', 'equipos', $id, 'Equipo ' . $equipo['codigo_inventario']);
                $pdo->commit();
                $eliminado = true;
            }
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
      <h1>Equipo eliminado</h1>
      <p>Se eliminó el equipo <?= escapar($equipo['codigo_inventario']) ?> (<?= escapar($equipo['nombre']) ?>).</p>
      <p><a href="secundaria_formulario.php?rol=<?= escapar($sesion['rol']) ?>" class="eq02-boton">Volver al inventario</a></p>
<?php elseif ($equipo === null): ?>
      <h1>No se pudo eliminar</h1>
      <?= mostrar_errores($errores) ?>
      <p><a href="secundaria_formulario.php?rol=<?= escapar($sesion['rol']) ?>" class="eq02-boton">Volver al inventario</a></p>
<?php else: ?>
      <h1>Eliminar equipo <?= escapar($equipo['codigo_inventario']) ?></h1>
      <?= mostrar_errores($errores) ?>
      <p>Vas a eliminar <strong><?= escapar($equipo['nombre']) ?></strong>. Esta acción no se puede deshacer.</p>
      <form method="post" action="secundaria_eliminar.php">
        <input type="hidden" name="rol" value="<?= escapar($sesion['rol']) ?>">
        <input type="hidden" name="id" value="<?= (int) $equipo['id_equipo'] ?>">
        <div class="eq02-opcion">
          <input type="checkbox" id="confirmar" name="confirmar" value="1" required>
          <label for="confirmar">Confirmo que quiero eliminar este equipo</label>
        </div>
        <p class="eq02-acciones">
          <button type="submit" class="eq02-boton">Eliminar definitivamente</button>
          <a href="secundaria_formulario.php?rol=<?= escapar($sesion['rol']) ?>" class="eq02-boton eq02-boton-secundario">Cancelar</a>
        </p>
      </form>
<?php endif; ?>
    </section>
<?php require_once 'includes/pie.php'; ?>
