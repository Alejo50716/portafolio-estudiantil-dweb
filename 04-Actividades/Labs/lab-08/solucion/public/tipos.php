<?php
declare(strict_types=1);

// La semilla fija permite repetir el cálculo usando la misma cédula.
define('SEMILLA_LAB8', 'WEB2026-L8');
const LAB_NUMERO = 8;
require_once __DIR__ . '/../lib/estudiante.php';
$est = cargar_estudiante();
if (empty($est['cedula'])) {
    throw new RuntimeException('Indica LAB8_CEDULA en el entorno local.');
}

// Cada fragmento de la huella se utiliza para obtener un valor del ejercicio.
$huella = hash('sha256', $est['cedula'] . '|' . SEMILLA_LAB8);
$codigo = substr($huella, 0, 8);
$n1 = hexdec(substr($huella, 8, 2)) % 90 + 10;
$n2 = hexdec(substr($huella, 10, 2)) % 90 + 10;
$precio = round(hexdec(substr($huella, 12, 4)) / 100, 2);
$activo = ($n1 % 2 === 0);

// La división redondeada conserva decimales; intdiv obtiene el cociente entero.
$suma = $n1 + $n2;
$division = round($n1 / $n2, 2);
$resto = $n1 % $n2;
$cociente = intdiv($n1, $n2);

// Estos valores permiten comparar null y un arreglo con los tipos anteriores.
$nulo = null;
$lista = [1, 2, 3];
var_dump($codigo, $n1, $precio, $activo, $nulo, $lista);

// El operador + interpreta las dos cadenas numéricas como números y suma 15.
$suma_str = "5" + "10";
// El punto une los textos, por eso conserva una cadena con el contenido 510.
$concat = "5" . "10";
// La conversión explícita conserva el prefijo numérico 12 y descarta abc.
$cast_int = (int) "12abc";
// Los decimales se aproximan en binario; la suma no coincide exactamente con 0.3.
$float_eq = (0.1 + 0.2 == 0.3);
// La comparación flexible interpreta ambas cadenas como el mismo número diez.
$loose = ("10" == "1e1");
// La comparación estricta compara las cadenas sin conversión: su texto es distinto.
$strict = ("10" === "1e1");

// Una constante ya definida mantiene su valor y el segundo define devuelve false.
$redefinir = @define('SEMILLA_LAB8', 'otra');
$resultado = [
    'codigo' => $codigo,
    'n1' => $n1,
    'n2' => $n2,
    'suma' => $suma,
    'division' => $division,
    'resto' => $resto,
    'cociente' => $cociente,
    'precio' => $precio,
    'activo' => $activo,
    'tipos' => [
        'codigo' => gettype($codigo),
        'n1' => gettype($n1),
        'precio' => gettype($precio),
        'activo' => gettype($activo),
        'nulo' => gettype($nulo),
        'lista' => gettype($lista),
    ],
    'juggling' => [
        'suma_str' => $suma_str,
        'concat' => $concat,
        'cast_int' => $cast_int,
        'float_eq' => $float_eq,
        'loose' => $loose,
        'strict' => $strict,
    ],
    'constantes' => [
        'SEMILLA_LAB8' => constant('SEMILLA_LAB8'),
        'LAB_NUMERO' => LAB_NUMERO,
        'redefinir' => $redefinir,
    ],
];
echo "\n##JSON## " . json_encode($resultado) . "\n";
