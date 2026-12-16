<?php
declare(strict_types=1);
require_once __DIR__ . '/../lib/estudiante.php';

// Los datos personales y la conexión se guardan fuera de esta página.
$est = cargar_estudiante();
if (empty($est['cedula'])) {
    throw new RuntimeException('Indica LAB8_CEDULA en el entorno local.');
}
$cfg = require __DIR__ . '/../config/db.php';
$db = new mysqli($cfg['host'], $cfg['user'], $cfg['pass'], $cfg['name'], (int) $cfg['port']);
$db->set_charset('utf8mb4');

// Las consultas comprueban la base que realmente está usando la conexión.
$versionDb = $db->query('SELECT VERSION()')->fetch_row()[0];
$nombreDb = $db->query('SELECT DATABASE()')->fetch_row()[0];
$filas = (int) $db->query('SELECT COUNT(*) FROM estudiantes')->fetch_row()[0];
$token = substr(hash('sha256', $est['cedula'] . '|' . $est['github_user'] . '|WEB2026-L8'), 0, 10);
$db->close();

// El navegador recibe JSON; en la terminal no hacen falta encabezados HTTP.
if (PHP_SAPI !== 'cli') {
    header('Content-Type: application/json; charset=utf-8');
}
echo json_encode([
    'php_version' => PHP_VERSION,
    'sapi' => php_sapi_name(),
    'os_family' => PHP_OS_FAMILY,
    'servidor' => $_SERVER['SERVER_SOFTWARE'] ?? 'cli',
    'mysqli' => extension_loaded('mysqli'),
    'db_version' => $versionDb,
    'db_nombre' => $nombreDb,
    'filas' => $filas,
    'token' => $token,
], JSON_PRETTY_PRINT);
