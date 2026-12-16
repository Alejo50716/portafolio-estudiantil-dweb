<?php
declare(strict_types=1);

function cargar_estudiante(): array
{
    $ruta = __DIR__ . '/../estudiante.json';
    $datos = json_decode((string) file_get_contents($ruta), true);
    if (!is_array($datos)) {
        throw new RuntimeException('estudiante.json no es un JSON válido');
    }
    // En el portafolio público, la cédula se proporciona solo en el entorno local.
    $cedulaLocal = getenv('LAB8_CEDULA');
    if (is_string($cedulaLocal) && $cedulaLocal !== '') {
        $datos['cedula'] = $cedulaLocal;
    }
    return $datos;
}
