<?php
/**
 * Ejercicio 3: Procesamiento GET, Tabla de Amortizacion y Cifrado OpenSSL.
 */
require_once __DIR__ . '/includes/seguridad.php';
require_once __DIR__ . '/includes/CalculadoraFinanciera.php';

$escapar = static function ($valor): string {
    return htmlspecialchars((string) $valor, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
};
$entradas = ['cedula_semilla' => '', 'monto' => '', 'tasa' => '', 'plazo' => ''];
$error = '';
$tablaAmortizacion = [];
$textoCifrado = '';

try {
    foreach ($entradas as $nombre => $valor) {
        if (!isset($_GET[$nombre]) || !is_scalar($_GET[$nombre]) || is_bool($_GET[$nombre])) {
            throw new InvalidArgumentException('Complete los cuatro campos con valores individuales.');
        }
        $entradas[$nombre] = trim((string) $_GET[$nombre]);
        if ($entradas[$nombre] === '') {
            throw new InvalidArgumentException('Complete los cuatro campos.');
        }
    }

    // Se conserva como texto: la semilla 001 es diferente de 1.
    $semilla = filter_var($entradas['cedula_semilla'], FILTER_VALIDATE_REGEXP, [
        'options' => ['regexp' => '/^[0-9]{3}$/D'],
    ]);
    $monto = filter_var($entradas['monto'], FILTER_VALIDATE_FLOAT);
    $tasa = filter_var($entradas['tasa'], FILTER_VALIDATE_FLOAT);
    $plazo = filter_var($entradas['plazo'], FILTER_VALIDATE_INT);

    if ($semilla === false) {
        throw new InvalidArgumentException('La semilla debe contener exactamente tres digitos.');
    }
    if ($monto === false || !is_finite($monto) || $monto <= 0
        || $tasa === false || !is_finite($tasa) || $tasa <= 0) {
        throw new InvalidArgumentException('El monto y la tasa deben ser numeros finitos mayores que cero.');
    }
    if ($plazo === false || $plazo < 1 || $plazo > 1200) {
        throw new InvalidArgumentException('El plazo debe ser un entero entre 1 y 1200 meses.');
    }

    // Los centavos enteros evitan acumular errores de coma flotante en el saldo.
    $monto = round($monto, 2);
    $limiteCentavos = min(PHP_INT_MAX / 2, 9007199254740991);
    if ($monto < 0.01 || $monto * 100 > $limiteCentavos) {
        throw new InvalidArgumentException('El monto redondeado debe ser al menos 0.01 y estar dentro del rango monetario admitido.');
    }

    $calc = new CalculadoraFinanciera($monto, $tasa, $plazo);
    $cuota = round($calc->calcularCuotaMensual(), 2);
    if (!is_finite($cuota) || $cuota < 0 || $cuota * 100 > $limiteCentavos) {
        throw new InvalidArgumentException('Los valores ingresados producen una cuota fuera del rango admitido.');
    }

    $saldoCentavos = (int) round($monto * 100);
    $cuotaCentavos = (int) round($cuota * 100);
    $r = ($tasa / 100) / 12;

    for ($mes = 1; $mes <= $plazo; $mes++) {
        $interesCalculado = round($saldoCentavos * $r);
        if (!is_finite($interesCalculado) || $interesCalculado > $limiteCentavos) {
            throw new InvalidArgumentException('Los valores ingresados producen intereses fuera del rango admitido.');
        }
        $interesCentavos = (int) $interesCalculado;
        $principalCentavos = $mes === $plazo
            ? $saldoCentavos
            : min($saldoCentavos, max(0, $cuotaCentavos - $interesCentavos));
        $pagoCentavos = $principalCentavos + $interesCentavos;
        $saldoCentavos -= $principalCentavos;

        $tablaAmortizacion[] = [
            'mes' => $mes,
            'cuota' => $pagoCentavos / 100,
            'interes' => $interesCentavos / 100,
            'principal' => $principalCentavos / 100,
            'saldo' => $saldoCentavos / 100,
        ];
    }

    $claveCifrado = hash('sha256', $semilla);
    $iv = substr(hash('sha256', 'UTP_IV_' . $semilla), 0, 16);
    $textoPlano = "Monto: {$monto} | Cuota: {$cuota}";
    if (!function_exists('openssl_encrypt')) {
        throw new RuntimeException('La extension OpenSSL no esta disponible en el servidor.');
    }
    $textoCifrado = openssl_encrypt($textoPlano, 'AES-256-CBC', $claveCifrado, 0, $iv);
    if ($textoCifrado === false) {
        throw new RuntimeException('No fue posible cifrar el resumen.');
    }
} catch (InvalidArgumentException | DomainException | OverflowException $e) {
    http_response_code(400);
    $error = $e->getMessage();
} catch (RuntimeException $e) {
    http_response_code(500);
    $error = $e->getMessage();
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Laboratorio #10 - Ejercicio 3</title>
    <style>
        * { box-sizing: border-box; }
        body { font-family: Arial, sans-serif; margin: 24px; background-color: #f8f9fa; color: #212529; }
        .container { max-width: 850px; margin: auto; background: white; padding: 24px; border-radius: 8px; box-shadow: 0 2px 4px rgba(0,0,0,0.1); }
        form { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 14px; }
        label { display: block; font-weight: bold; margin-bottom: 5px; }
        input, button { width: 100%; padding: 10px; font: inherit; border: 1px solid #adb5bd; border-radius: 4px; }
        button { background: #0056b3; color: white; cursor: pointer; }
        .error { padding: 12px; background: #f8d7da; color: #842029; border-radius: 4px; }
        .tabla { overflow-x: auto; }
        table { width: 100%; border-collapse: collapse; margin-top: 20px; }
        th, td { border: 1px solid #dee2e6; padding: 8px; text-align: right; white-space: nowrap; }
        th { background-color: #0056b3; color: white; }
        .cifrado-box { background: #e2e3e5; padding: 10px; overflow-wrap: anywhere; font-family: monospace; border-radius: 4px; }
        @media (max-width: 550px) { body { margin: 10px; } .container { padding: 16px; } form { grid-template-columns: 1fr; } }
    </style>
</head>
<body>
<main class="container">
    <h1>Tabla de amortizacion</h1>
    <p>Ejercicio 3: parametros por GET y cifrado del resumen.</p>
    <p><a href="ejercicio2.php">Ir al formulario seguro del ejercicio 2</a></p>
    <?php if ($error !== ''): ?>
        <p class="error" role="alert"><?php echo $escapar($error); ?></p>
    <?php endif; ?>
    <form method="get" action="ejercicio3.php">
        <div>
            <label for="cedula_semilla">Tres ultimos digitos de la cedula</label>
            <input id="cedula_semilla" name="cedula_semilla" type="text" inputmode="numeric" pattern="[0-9]{3}" minlength="3" maxlength="3" value="<?php echo $escapar($entradas['cedula_semilla']); ?>" required>
        </div>
        <div>
            <label for="monto">Monto ($, redondeado a centavos)</label>
            <input id="monto" name="monto" type="number" min="0.01" step="0.01" value="<?php echo $escapar($entradas['monto']); ?>" required>
        </div>
        <div>
            <label for="tasa">Tasa anual (%)</label>
            <input id="tasa" name="tasa" type="number" min="0" step="any" value="<?php echo $escapar($entradas['tasa']); ?>" required>
        </div>
        <div>
            <label for="plazo">Plazo en meses (1 a 1200)</label>
            <input id="plazo" name="plazo" type="number" min="1" max="1200" step="1" value="<?php echo $escapar($entradas['plazo']); ?>" required>
        </div>
        <button type="submit">Calcular tabla y cifrar resumen</button>
    </form>

    <?php if ($error === ''): ?>
        <p><strong>Semilla de cedula:</strong> <?php echo $escapar($semilla); ?></p>
        <p><strong>Monto:</strong> $<?php echo number_format($monto, 2); ?> |
            <strong>Cuota mensual de referencia:</strong> $<?php echo number_format($cuota, 2); ?></p>
        <p>Los importes se redondean a centavos. La ultima cuota se ajusta al principal pendiente mas el interes del mes para que el saldo termine en cero y el principal pagado coincida con el monto. Si el redondeo liquida el saldo antes, las cuotas restantes son cero.</p>
        <p><strong>Resumen cifrado (AES-256-CBC):</strong></p>
        <div id="cifrado-resultado" class="cifrado-box"><?php echo $escapar($textoCifrado); ?></div>

        <div class="tabla">
            <table>
                <caption>Amortizacion mensual en dolares</caption>
                <thead>
                    <tr>
                        <th scope="col">Mes</th>
                        <th scope="col">Cuota ($)</th>
                        <th scope="col">Interes ($)</th>
                        <th scope="col">Principal ($)</th>
                        <th scope="col">Saldo restante ($)</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($tablaAmortizacion as $row): ?>
                    <tr>
                        <td><?php echo $row['mes']; ?></td>
                        <td><?php echo number_format($row['cuota'], 2); ?></td>
                        <td><?php echo number_format($row['interes'], 2); ?></td>
                        <td><?php echo number_format($row['principal'], 2); ?></td>
                        <td><?php echo number_format($row['saldo'], 2); ?></td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</main>
</body>
</html>
