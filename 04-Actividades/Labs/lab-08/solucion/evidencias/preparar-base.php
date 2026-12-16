<?php
declare(strict_types=1);
require_once __DIR__ . '/../lib/estudiante.php';
$est = cargar_estudiante();
if (empty($est['cedula'])) {
    throw new RuntimeException('Indica LAB8_CEDULA en el entorno local.');
}
$config = require __DIR__ . '/../config/db.php';
$db = new mysqli($config['host'], $config['user'], $config['pass'], $config['name'], (int) $config['port']);
$db->set_charset('utf8mb4');
$codigo = substr(hash('sha256', $est['cedula'] . '|WEB2026-L8'), 0, 8);
$stmt = $db->prepare('INSERT INTO estudiantes (cedula, nombre, apellido, codigo) VALUES (?, ?, ?, ?) ON DUPLICATE KEY UPDATE nombre=VALUES(nombre), apellido=VALUES(apellido), codigo=VALUES(codigo)');
$stmt->bind_param('ssss', $est['cedula'], $est['nombre'], $est['apellido'], $codigo);
$stmt->execute();
$stmt->close();
$db->close();
echo "Registro de prueba preparado.\n";
