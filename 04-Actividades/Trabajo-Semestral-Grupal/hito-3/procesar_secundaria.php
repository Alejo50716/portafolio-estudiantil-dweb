<?php
define('APP_ACCESO', true);
require_once 'includes/funciones.php';
require_once 'clases/Conexion.php';

// Guardar equipos es solo para el administrador. El rol se revisa en cada petición.
requerir_sesion(['administrador']);
$sesion = usuario_sesion();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirigir('secundaria_formulario.php?rol=' . $sesion['rol']);
}

$accion = (isset($_POST['accion']) && is_string($_POST['accion'])) ? limpiar($_POST['accion']) : '';
$idEquipo = filter_var(isset($_POST['id_equipo']) ? $_POST['id_equipo'] : '', FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
$codigo = (isset($_POST['codigo_inventario']) && is_string($_POST['codigo_inventario'])) ? limpiar($_POST['codigo_inventario']) : '';
$nombre = (isset($_POST['nombre_equipo']) && is_string($_POST['nombre_equipo'])) ? limpiar($_POST['nombre_equipo']) : '';
$marca = (isset($_POST['marca']) && is_string($_POST['marca'])) ? limpiar($_POST['marca']) : '';
$serie = (isset($_POST['numero_serie']) && is_string($_POST['numero_serie'])) ? limpiar($_POST['numero_serie']) : '';
$categoria = filter_var(isset($_POST['categoria']) ? $_POST['categoria'] : '', FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
$fecha = (isset($_POST['fecha_adquisicion']) && is_string($_POST['fecha_adquisicion'])) ? limpiar($_POST['fecha_adquisicion']) : '';
$manual = (isset($_POST['url_manual']) && is_string($_POST['url_manual'])) ? limpiar($_POST['url_manual']) : '';
$disponible = isset($_POST['disponible']) && $_POST['disponible'] === '1';

$errores = [];

if ($accion !== 'crear' && $accion !== 'editar') {
    $errores[] = 'La acción solicitada no es válida.';
}
if ($accion === 'editar' && $idEquipo === false) {
    $errores[] = 'El equipo que intentas editar no es válido.';
}
if ($accion === 'crear' && !preg_match('/^[A-Z]{3}-[0-9]{5}$/', $codigo)) {
    $errores[] = 'El código debe tener 3 letras mayúsculas, guion y 5 números, por ejemplo RED-00123.';
}
if (strlen($nombre) < 3 || strlen($nombre) > 80) {
    $errores[] = 'El nombre del equipo debe tener entre 3 y 80 caracteres.';
}
if (strlen($marca) > 60) {
    $errores[] = 'La marca y el modelo no pueden pasar de 60 caracteres.';
}
if (strlen($serie) > 40) {
    $errores[] = 'El número de serie no puede pasar de 40 caracteres.';
}
$fechaIso = null;
if ($fecha !== '') {
    $fechaIso = fecha_iso($fecha);
    if ($fechaIso === '' || $fechaIso > date('Y-m-d')) {
        $errores[] = 'La fecha de adquisición no es válida ni puede ser posterior a hoy.';
    }
    $fechaIso = $fechaIso === '' ? null : $fechaIso;
}
$urlValida = $manual === '' || (strlen($manual) <= 200 && filter_var($manual, FILTER_VALIDATE_URL) !== false && preg_match('#^https?://#i', $manual));
if (!$urlValida) {
    $errores[] = 'El enlace al manual debe ser una dirección web http o https de hasta 200 caracteres.';
}

if (count($errores) === 0) {
    try {
        $pdo = Conexion::obtener();

        // La categoría debe existir en la tabla de categorías.
        $existe = $pdo->prepare('SELECT COUNT(*) FROM categorias WHERE id_categoria = :id');
        $existe->execute([':id' => $categoria]);
        if ((int) $existe->fetchColumn() === 0) {
            $errores[] = 'Selecciona una categoría de la lista.';
        }
    } catch (PDOException $e) {
        $errores[] = mensaje_error_bd($e);
    }
}

$resultado = null;
if (count($errores) === 0) {
    try {
        $pdo = Conexion::obtener();
        $pdo->beginTransaction();
        $enReparacion = $disponible ? 0 : 1;

        if ($accion === 'crear') {
            $insertar = $pdo->prepare(
                'INSERT INTO equipos (codigo_inventario, nombre, id_categoria, en_reparacion, marca, numero_serie, fecha_adquisicion, url_manual)
                 VALUES (:codigo, :nombre, :categoria, :reparacion, :marca, :serie, :fecha, :manual)'
            );
            $insertar->execute([
                ':codigo' => $codigo, ':nombre' => $nombre, ':categoria' => $categoria, ':reparacion' => $enReparacion,
                ':marca' => $marca !== '' ? $marca : null, ':serie' => $serie !== '' ? $serie : null,
                ':fecha' => $fechaIso, ':manual' => $manual !== '' ? $manual : null,
            ]);
            $idEquipo = (int) $pdo->lastInsertId();
            $codigoGuardado = $codigo;
            registrar_auditoria($pdo, $sesion['id'], 'insertar', 'equipos', $idEquipo, 'Equipo ' . $codigo);
        } else {
            // El equipo debe existir. Se bloquea su fila para que nadie lo cambie a la vez.
            $existeEquipo = $pdo->prepare('SELECT codigo_inventario FROM equipos WHERE id_equipo = :id FOR UPDATE');
            $existeEquipo->execute([':id' => $idEquipo]);
            $codigoAntes = $existeEquipo->fetchColumn();
            if ($codigoAntes === false) {
                $pdo->rollBack();
                $errores[] = 'El equipo no existe.';
            }

            // El código de inventario no se cambia al editar: solo se actualizan los demás datos.
            $actualizar = $codigoAntes === false ? null : $pdo->prepare(
                'UPDATE equipos
                 SET nombre = :nombre, id_categoria = :categoria, en_reparacion = :reparacion, marca = :marca,
                     numero_serie = :serie, fecha_adquisicion = :fecha, url_manual = :manual
                 WHERE id_equipo = :id'
            );
            if ($actualizar !== null) {
                $actualizar->execute([
                    ':nombre' => $nombre, ':categoria' => $categoria, ':reparacion' => $enReparacion,
                    ':marca' => $marca !== '' ? $marca : null, ':serie' => $serie !== '' ? $serie : null,
                    ':fecha' => $fechaIso, ':manual' => $manual !== '' ? $manual : null, ':id' => $idEquipo,
                ]);
                $codigoGuardado = (string) $codigoAntes;
                registrar_auditoria($pdo, $sesion['id'], 'actualizar', 'equipos', $idEquipo, 'Equipo ' . $codigoGuardado);
            }
        }

        if (count($errores) === 0) {
            $pdo->commit();
            $resultado = ['codigo' => $codigoGuardado, 'accion' => $accion];
        }
    } catch (PDOException $e) {
        if (isset($pdo) && $pdo->inTransaction()) {
            $pdo->rollBack();
        }
        // 1062 es la violación de una clave única: el código ya existe.
        if (isset($e->errorInfo[1]) && (int) $e->errorInfo[1] === 1062) {
            $errores[] = 'Ya existe un equipo con ese código.';
        } else {
            $errores[] = mensaje_error_bd($e);
        }
    }
}

$titulo = 'Registro de equipo';
$descripcion = 'Resultado de guardar un equipo del inventario en SIGEL.';
$pagina_actual = 'secundaria_formulario.php';
require_once 'includes/encabezado.php';
?>
    <section class="eq02-formulario">
<?php if (count($errores) > 0): ?>
      <h1>No se pudo guardar el equipo</h1>
      <?= mostrar_errores($errores) ?>
      <p><a href="secundaria_formulario.php?rol=<?= escapar($sesion['rol']) ?>" class="eq02-boton">Volver al inventario</a></p>
<?php else: ?>
      <h1><?= $resultado['accion'] === 'crear' ? 'Equipo registrado' : 'Equipo actualizado' ?></h1>
      <ul>
        <li>Código: <?= escapar($resultado['codigo']) ?></li>
        <li>Equipo: <?= escapar($nombre) ?></li>
        <li>Fecha de adquisición: <?= $fechaIso !== null ? escapar(formatear_fecha($fechaIso)) : 'No indicada' ?></li>
        <li>Disponible para préstamo: <?= $disponible ? 'Sí' : 'No (en reparación)' ?></li>
      </ul>
      <p><a href="secundaria_formulario.php?rol=<?= escapar($sesion['rol']) ?>" class="eq02-boton">Volver al inventario</a></p>
<?php endif; ?>
    </section>
<?php require_once 'includes/pie.php'; ?>
