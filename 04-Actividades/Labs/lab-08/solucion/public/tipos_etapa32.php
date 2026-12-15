<?php
declare(strict_types=1);

// La semilla fija permite repetir el cálculo usando la misma cédula.
define('SEMILLA_LAB8', 'WEB2026-L8');
const LAB_NUMERO = 8;
require_once __DIR__ . '/../lib/estudiante.php';
$est = cargar_estudiante();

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
