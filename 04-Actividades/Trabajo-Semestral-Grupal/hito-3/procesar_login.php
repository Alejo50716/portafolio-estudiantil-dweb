<?php
define('APP_ACCESO', true);
require_once 'includes/funciones.php';
require_once 'clases/Usuario.php';
require_once 'clases/Conexion.php';
iniciar_sesion_sigel();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirigir('login.php');
}

$correo = (isset($_POST['correo']) && is_string($_POST['correo'])) ? limpiar($_POST['correo']) : '';
$contrasena = (isset($_POST['contrasena']) && is_string($_POST['contrasena'])) ? $_POST['contrasena'] : '';
$rol = (isset($_POST['rol']) && is_string($_POST['rol'])) ? limpiar($_POST['rol']) : '';

$errores = [];

if (filter_var($correo, FILTER_VALIDATE_EMAIL) === false || !preg_match('/@utp\.ac\.pa$/', $correo)) {
    $errores[] = 'Usa tu correo institucional, que termina en @utp.ac.pa.';
}
if (strlen($contrasena) < 8) {
    $errores[] = 'La contraseña debe tener al menos 8 caracteres.';
}
if (!in_array($rol, ['estudiante', 'docente', 'laboratorista', 'administrador'], true)) {
    $errores[] = 'Selecciona un rol válido.';
}

// La cuenta se busca en la base de datos con una sentencia preparada.
$cuenta = null;
if (count($errores) === 0) {
    try {
        $stmt = Conexion::obtener()->prepare(
            'SELECT id_usuario, correo, contrasena_hash, rol FROM usuarios WHERE correo = :correo AND activo = 1'
        );
        $stmt->execute([':correo' => $correo]);
        $cuenta = $stmt->fetch() ?: null;
    } catch (Throwable $e) {
        error_log('Inicio de sesión: ' . $e->getMessage());
        $errores[] = 'No se pudo revisar tu cuenta. Intenta más tarde.';
    }
}

if (count($errores) === 0) {
    if ($cuenta === null) {
        $errores[] = 'Correo o contraseña incorrectos.';
    } else {
        $usuario = new Usuario($cuenta['correo'], $cuenta['rol'], $cuenta['contrasena_hash']);
        if (!$usuario->verificarContrasena($contrasena)) {
            $errores[] = 'Correo o contraseña incorrectos.';
        } elseif ($usuario->getRol() !== $rol) {
            $errores[] = 'El rol elegido no corresponde a tu cuenta.';
        }
    }
}

if (count($errores) === 0) {
    session_regenerate_id(true);
    $_SESSION['usuario'] = [
        'id' => (int) $cuenta['id_usuario'],
        'correo' => $cuenta['correo'],
        'rol' => $cuenta['rol'],
    ];
    try {
        // Bitácora del inicio de sesión. Si falla, el inicio de sesión sigue.
        Conexion::obtener()->prepare(
            "INSERT INTO auditoria (id_usuario, accion, tabla, id_registro, detalle)
             VALUES (:usuario, 'login', 'usuarios', :registro, 'Inicio de sesión correcto')"
        )->execute([':usuario' => $cuenta['id_usuario'], ':registro' => $cuenta['id_usuario']]);
    } catch (Throwable $e) {
        error_log('Auditoría de inicio de sesión: ' . $e->getMessage());
    }
    redirigir('index.php?rol=' . $rol);
}

$titulo = 'Revisa tu inicio de sesión';
$descripcion = 'Inicio de sesión en SIGEL.';
$pagina_actual = 'login.php';
require_once 'includes/encabezado.php';
?>
    <section class="eq02-formulario">
      <h1>No se pudo iniciar sesión</h1>
      <?= mostrar_errores($errores) ?>
      <p><a href="login.php?rol=<?= escapar($rol) ?>" class="eq02-boton">Volver a iniciar sesión</a></p>
    </section>
<?php require_once 'includes/pie.php'; ?>
