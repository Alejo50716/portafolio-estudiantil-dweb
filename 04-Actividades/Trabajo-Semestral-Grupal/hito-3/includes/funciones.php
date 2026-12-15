<?php
defined('APP_ACCESO') or exit('Acceso denegado');

// Quita espacios y etiquetas HTML de la entrada del usuario.
function limpiar($dato) {
    return strip_tags(trim($dato));
}

// Escapa todo lo que se muestra en pantalla.
function escapar($dato) {
    return htmlspecialchars($dato, ENT_QUOTES, 'UTF-8');
}

// Envía al navegador a otra página y detiene el script.
function redirigir($pagina) {
    header('Location: ' . $pagina);
    exit;
}

// Devuelve el rol simulado solo si está en la lista blanca; si no, estudiante.
function obtener_rol() {
    $roles_validos = ['estudiante', 'docente', 'laboratorista', 'administrador'];
    $rol = isset($_GET['rol']) ? limpiar($_GET['rol']) : 'estudiante';
    return in_array($rol, $roles_validos, true) ? $rol : 'estudiante';
}

// Convierte una fecha AAAA-MM-DD a DD/MM/AAAA.
function formatear_fecha($fecha) {
    return date('d/m/Y', strtotime($fecha));
}

// Devuelve el HTML de la lista de errores de validación, con cada mensaje escapado.
function mostrar_errores($errores) {
    if (empty($errores)) {
        return '';
    }
    $html = '<div class="eq02-errores" role="alert"><ul>';
    foreach ($errores as $error) {
        $html .= '<li>' . escapar($error) . '</li>';
    }
    $html .= '</ul></div>';
    return $html;
}

function fecha_iso($texto) {
    if (!preg_match('/^([0-9]{2})\/([0-9]{2})\/([0-9]{4})$/', $texto, $m)) {
        return '';
    }
    if (!checkdate((int) $m[2], (int) $m[1], (int) $m[3])) {
        return '';
    }
    return $m[3] . '-' . $m[2] . '-' . $m[1];
}

// Inicia la sesión si todavía no está iniciada.
function iniciar_sesion_sigel() {
    if (session_status() === PHP_SESSION_NONE) {
        // La cookie de sesión no es accesible desde JavaScript y solo viaja con cookies del mismo sitio.
        ini_set('session.cookie_httponly', '1');
        ini_set('session.use_only_cookies', '1');
        ini_set('session.cookie_samesite', 'Lax');
        session_start();
    }
}

// Devuelve los datos de la cuenta que inició sesión, o null si nadie lo hizo.
function usuario_sesion() {
    iniciar_sesion_sigel();
    return isset($_SESSION['usuario']) ? $_SESSION['usuario'] : null;
}

// Exige una sesión iniciada con un rol de la lista. Sin sesión envía a iniciar sesión;
// con un rol que no corresponde muestra 403. El rol de la sesión reemplaza al de la dirección.
function requerir_sesion(array $roles) {
    $usuario = usuario_sesion();
    if ($usuario === null) {
        redirigir('login.php');
    }
    if (!in_array($usuario['rol'], $roles, true)) {
        http_response_code(403);
        exit('No tienes permiso para ver esta página.');
    }
    $_GET['rol'] = $usuario['rol'];
}

// Guarda una fila en la bitácora (tabla auditoria): quién hizo qué, sobre qué registro y cuándo.
function registrar_auditoria($pdo, $idUsuario, $accion, $tabla, $idRegistro, $detalle) {
    $consulta = $pdo->prepare(
        'INSERT INTO auditoria (id_usuario, accion, tabla, id_registro, detalle)
         VALUES (:usuario, :accion, :tabla, :registro, :detalle)'
    );
    $consulta->execute([
        ':usuario' => $idUsuario,
        ':accion' => $accion,
        ':tabla' => $tabla,
        ':registro' => $idRegistro,
        ':detalle' => mb_substr($detalle, 0, 255),
    ]);
}

// Convierte un error de MySQL en un mensaje para el usuario.
// Solo se muestran tal cual los mensajes que los procedimientos lanzan a propósito (SQLSTATE 45000).
// Cualquier otro error se registra en el servidor y se muestra un mensaje general.
function mensaje_error_bd($e) {
    if (isset($e->errorInfo[0]) && $e->errorInfo[0] === '45000' && !empty($e->errorInfo[2])) {
        return $e->errorInfo[2];
    }
    error_log('Error de base de datos: ' . $e->getMessage());
    return 'No se pudo completar la operación. Intenta más tarde.';
}
