<?php
/**
 * Ejercicio 2: Formulario POST Seguro con CSRF y Sanitizacion
 */
session_start([
    'cookie_httponly' => true,
    'cookie_samesite' => 'Lax',
    'cookie_secure' => !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
    'use_strict_mode' => true,
]);

require_once __DIR__ . '/includes/seguridad.php';
require_once __DIR__ . '/includes/CalculadoraFinanciera.php';

if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

$mensajeError = "";
$resultadoJSON = null;
$resultadoData = null;
$valores = ['cedula_semilla' => '', 'monto' => '', 'tasa' => '', 'plazo' => ''];

function escapar(string $valor): string
{
    return htmlspecialchars($valor, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
    $tokenEnviado = $_POST['csrf_token'] ?? '';
    if (!is_string($tokenEnviado) || !hash_equals($_SESSION['csrf_token'], $tokenEnviado)) {
        http_response_code(403);
        exit('Error de validacion CSRF: Token invalido o expirado.');
    }

    foreach ($valores as $campo => $valor) {
        $entrada = $_POST[$campo] ?? null;
        if (!is_string($entrada)) {
            $mensajeError = 'Todos los campos deben contener un valor simple.';
            break;
        }
        $valores[$campo] = trim($entrada);
    }

    // Validar evita convertir entradas como "1abc00" en un monto aceptado.
    $semilla = $valores['cedula_semilla'];
    $monto = filter_var($valores['monto'], FILTER_VALIDATE_FLOAT);
    $tasa = filter_var($valores['tasa'], FILTER_VALIDATE_FLOAT);
    $plazo = filter_var($valores['plazo'], FILTER_VALIDATE_INT);

    if ($mensajeError === '' && preg_match('/\A[0-9]{3}\z/', $semilla) === 1
        && $monto !== false && is_finite($monto) && $monto >= 100
        && $tasa !== false && is_finite($tasa) && $tasa >= 1
        && $plazo !== false && $plazo >= 1 && $plazo <= 1200) {
        try {
            $calc = new CalculadoraFinanciera((float)$monto, (float)$tasa, (int)$plazo);
            $cuota = round($calc->calcularCuotaMensual(), 2);
            $interesTotal = round($calc->calcularInteresTotal(), 2);

            $resultadoData = [
                'semilla'       => $semilla,
                'cuota'         => $cuota,
                'interes_total' => $interesTotal
            ];

            $resultadoJSON = json_encode($resultadoData,
                JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_THROW_ON_ERROR);
        } catch (Exception $e) {
            $mensajeError = $e->getMessage();
        }
    } elseif ($mensajeError === '') {
        $mensajeError = 'Ingrese una semilla de 3 digitos, monto desde 100, tasa desde 1 y plazo entero de 1 a 1200 meses.';
    }

    if ($mensajeError !== '') {
        http_response_code(400);
    }
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Laboratorio #10 - Ejercicio 2</title>
    <style>
        body { font-family: Arial, sans-serif; margin: 30px; background-color: #f4f4f9; }
        .container { max-width: 600px; background: #fff; padding: 25px; border-radius: 8px; box-shadow: 0 2px 5px rgba(0,0,0,0.1); }
        .form-group { margin-bottom: 15px; }
        label { display: block; margin-bottom: 5px; font-weight: bold; }
        input[type="text"], input[type="number"] { width: 100%; padding: 8px; box-sizing: border-box; }
        button { background: #0056b3; color: white; padding: 10px 15px; border: none; border-radius: 4px; cursor: pointer; }
        .error { color: red; margin-bottom: 15px; }
        .resultado { background: #e9ecef; padding: 15px; border-radius: 4px; margin-top: 20px; }
    </style>
</head>
<body>
<div class="container">
    <h1>Calculadora financiera</h1>
    <p>Laboratorio 10 · Formulario POST seguro</p>
    <?php if ($mensajeError): ?>
        <div class="error" role="alert"><?php echo escapar($mensajeError); ?></div>
    <?php endif; ?>

    <form action="ejercicio2.php" method="POST">
        <input type="hidden" name="csrf_token" value="<?php echo escapar($_SESSION['csrf_token']); ?>">
        
        <div class="form-group">
            <label for="cedula_semilla">Ultimos 3 digitos de Cedula (Semilla):</label>
            <input type="text" id="cedula_semilla" name="cedula_semilla" required maxlength="3" pattern="[0-9]{3}" inputmode="numeric" value="<?php echo escapar($valores['cedula_semilla']); ?>">
        </div>

        <div class="form-group">
            <label for="monto">Monto del Prestamo ($):</label>
            <input type="number" id="monto" name="monto" step="0.01" required min="100" value="<?php echo escapar($valores['monto']); ?>">
        </div>

        <div class="form-group">
            <label for="tasa">Tasa de Interes Anual (%):</label>
            <input type="number" id="tasa" name="tasa" step="any" required min="1" value="<?php echo escapar($valores['tasa']); ?>">
        </div>

        <div class="form-group">
            <label for="plazo">Plazo en Meses:</label>
            <input type="number" id="plazo" name="plazo" required min="1" max="1200" step="1" value="<?php echo escapar($valores['plazo']); ?>">
            <small>De 1 a 1200 meses.</small>
        </div>

        <button type="submit">Calcular Cuota</button>
    </form>

    <?php if ($resultadoJSON): ?>
        <div class="resultado">
            <h3>Resultado del Calculo</h3>
            <p><strong>Semilla:</strong> <?php echo escapar($resultadoData['semilla']); ?></p>
            <p><strong>Cuota Mensual:</strong> $<?php echo number_format($resultadoData['cuota'], 2); ?></p>
            <p><strong>Interes Total:</strong> $<?php echo number_format($resultadoData['interes_total'], 2); ?></p>
            <p><a href="ejercicio3.php?<?php echo escapar(http_build_query($valores)); ?>">Ver tabla de amortización y resumen cifrado</a></p>
        </div>
        <!-- Bloque estructurado exigido para validacion del Autograde -->
        <script type="application/json" id="resultado-ej2">
            <?php echo $resultadoJSON; ?>
        </script>
    <?php endif; ?>
    <p><a href="ejercicio3.php">Abrir ejercicio 3</a></p>
</div>
</body>
</html>
