<?php
define('APP_ACCESO', true);
require_once 'includes/funciones.php';
require_once 'clases/Conexion.php';
require_once 'clases/Equipo.php';
require_once 'clases/Prestamo.php';

// Solo una cuenta con sesión puede pedir un préstamo, y solo para sí misma.
requerir_sesion(['estudiante', 'docente', 'laboratorista']);
$sesion = usuario_sesion();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirigir('principal_formulario.php');
}

$cedula = (isset($_POST['cedula_estudiante']) && is_string($_POST['cedula_estudiante'])) ? limpiar($_POST['cedula_estudiante']) : '';
$correo = (isset($_POST['correo_estudiante']) && is_string($_POST['correo_estudiante'])) ? limpiar($_POST['correo_estudiante']) : '';
$codigo = (isset($_POST['codigo_inventario']) && is_string($_POST['codigo_inventario'])) ? limpiar($_POST['codigo_inventario']) : '';
$tipo = (isset($_POST['tipo_item']) && is_string($_POST['tipo_item'])) ? limpiar($_POST['tipo_item']) : '';
$fecha_prestamo = (isset($_POST['fecha_prestamo']) && is_string($_POST['fecha_prestamo'])) ? fecha_iso(limpiar($_POST['fecha_prestamo'])) : '';
$fecha_devolucion = (isset($_POST['fecha_devolucion']) && is_string($_POST['fecha_devolucion'])) ? fecha_iso(limpiar($_POST['fecha_devolucion'])) : '';
$accesorios = (isset($_POST['cantidad_accesorios']) && is_string($_POST['cantidad_accesorios'])) ? limpiar($_POST['cantidad_accesorios']) : '';
$motivo = (isset($_POST['motivo']) && is_string($_POST['motivo'])) ? limpiar($_POST['motivo']) : '';

if ($accesorios === '') {
    $accesorios = '0';
}

// Reglas de la solicitud (las mismas que aplica el procedimiento sp_registrar_prestamo).
$max_equipos = 3;
$max_dias = 3;

$errores = [];

if (!preg_match('/^[0-9]{1,2}-[0-9]{1,4}-[0-9]{1,6}$/', $cedula)) {
    $errores[] = 'La cédula del estudiante debe escribirse con guiones, por ejemplo 8-123-4567.';
}
if (filter_var($correo, FILTER_VALIDATE_EMAIL) === false || !preg_match('/@utp\.ac\.pa$/', $correo)) {
    $errores[] = 'El correo del estudiante debe ser institucional, que termina en @utp.ac.pa.';
} elseif ($correo !== $sesion['correo']) {
    $errores[] = 'Solo puedes solicitar préstamos con tu propia cuenta de SIGEL.';
}

// Equipo: se busca en la base de datos con una sentencia preparada.
$fila = null;
$fallaBd = false;
if (!preg_match('/^[A-Z]{3}-[0-9]{5}$/', $codigo)) {
    $errores[] = 'El código de inventario debe tener 3 letras mayúsculas, guion y 5 números.';
} else {
    try {
        $consulta = Conexion::obtener()->prepare(
            "SELECT e.id_equipo, e.codigo_inventario, e.nombre, c.nombre AS categoria,
                    e.en_reparacion, e.lugar_retiro,
                    EXISTS (SELECT 1 FROM prestamos p WHERE p.id_equipo = e.id_equipo AND p.estado <> 'Devuelto') AS prestado
             FROM equipos e
             JOIN categorias c ON c.id_categoria = e.id_categoria
             WHERE e.codigo_inventario = :codigo"
        );
        $consulta->execute([':codigo' => $codigo]);
        $fila = $consulta->fetch() ?: null;
    } catch (Throwable $e) {
        error_log('Consulta de equipo: ' . $e->getMessage());
        $fallaBd = true;
        $errores[] = 'No se pudo consultar el inventario. Intenta más tarde.';
    }

    if (!$fallaBd && $fila === null) {
        $errores[] = 'El código de inventario no existe.';
    } elseif ($fila !== null) {
        $equipo = new Equipo($fila['codigo_inventario'], $fila['nombre'], $fila['categoria'], (bool) $fila['en_reparacion']);
        if (!$equipo->estaDisponible()) {
            $errores[] = 'Equipo no disponible.';
        }
        if ((bool) $fila['prestado']) {
            $errores[] = 'Equipo no disponible: ya está prestado.';
        }
    }
}

if ($tipo !== 'equipo' && $tipo !== 'kit') {
    $errores[] = 'Indica si el ítem es equipo o kit.';
}

$prestamo = new Prestamo($codigo, $correo, $fecha_prestamo, $fecha_devolucion, 'Activo');
if ($prestamo->getFechaPrestamo() === null || $prestamo->getFechaDevolucion() === null) {
    $errores[] = 'Las fechas del préstamo no son válidas.';
} else {
    $dias = (strtotime($prestamo->getFechaDevolucion()) - strtotime($prestamo->getFechaPrestamo())) / 86400;
    if ($dias < 0) {
        $errores[] = 'Las fechas del préstamo no son válidas: la devolución no puede ser anterior al préstamo.';
    } elseif ($dias > $max_dias) {
        $errores[] = 'La devolución no puede ser más de ' . $max_dias . ' días después del préstamo.';
    }
}

if (filter_var($accesorios, FILTER_VALIDATE_INT, ['options' => ['min_range' => 0, 'max_range' => 10]]) === false) {
    $errores[] = 'Los accesorios deben ser un número entre 0 y 10.';
}
if (strlen($motivo) < 10 || strlen($motivo) > 300) {
    $errores[] = 'El motivo debe tener entre 10 y 300 caracteres.';
}

// Si todo está bien, el procedimiento vuelve a revisar las reglas dentro de una transacción
// y registra el préstamo. Así una solicitud simultánea no puede tomar el mismo equipo.
$idPrestamo = null;
if (count($errores) === 0) {
    try {
        $pdo = Conexion::obtener();
        $llamada = $pdo->prepare('CALL sp_registrar_prestamo(:usuario, :equipo, :tipo, :salida, :devolucion, :motivo, @id_prestamo)');
        $llamada->execute([
            ':usuario' => $sesion['id'],
            ':equipo' => (int) $fila['id_equipo'],
            ':tipo' => $tipo,
            ':salida' => $fecha_prestamo,
            ':devolucion' => $fecha_devolucion,
            ':motivo' => $motivo,
        ]);
        $llamada->closeCursor();
        $idPrestamo = (int) $pdo->query('SELECT @id_prestamo')->fetchColumn();
    } catch (PDOException $e) {
        $errores[] = mensaje_error_bd($e);
    }
}

$titulo = 'Solicitud de préstamo';
$descripcion = 'Resultado de la solicitud de préstamo en SIGEL.';
$pagina_actual = 'principal_formulario.php';
require_once 'includes/encabezado.php';
?>
    <section class="eq02-formulario">
<?php if (count($errores) > 0): ?>
      <h1>No se pudo registrar el préstamo</h1>
      <?= mostrar_errores($errores) ?>
      <p><a href="principal_formulario.php?rol=<?= escapar($sesion['rol']) ?>" class="eq02-boton">Volver al formulario</a></p>
<?php else: ?>
      <h1>Préstamo registrado</h1>
      <ul>
        <li>Número de préstamo: <?= escapar((string) $idPrestamo) ?></li>
        <li>Equipo: <?= escapar($fila['codigo_inventario']) ?> (<?= escapar($fila['nombre']) ?>)</li>
        <li>Lugar de retiro: <?= escapar($fila['lugar_retiro']) ?></li>
        <li>Estudiante: <?= escapar($sesion['correo']) ?></li>
        <li>Préstamo: <?= escapar(formatear_fecha($fecha_prestamo)) ?></li>
        <li>Devolución: <?= escapar(formatear_fecha($fecha_devolucion)) ?></li>
        <li>Accesorios: <?= escapar($accesorios) ?></li>
      </ul>
      <p class="eq02-nota">El préstamo quedó guardado en la base de datos sigel.</p>
<?php endif; ?>
    </section>
<?php require_once 'includes/pie.php'; ?>
