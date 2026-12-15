<?php
defined('APP_ACCESO') or exit('Acceso denegado');

// Conexión única a MySQL con PDO. Usa sentencias preparadas y lanza excepciones
// en caso de error. Las credenciales se leen de config/config.php (no se sube a GitHub).
class Conexion
{
    private static ?PDO $pdo = null;

    public static function obtener(): PDO
    {
        if (self::$pdo === null) {
            $cfg = self::cargarConfig();
            $dsn = 'mysql:host=' . $cfg['host'] . ';port=' . $cfg['puerto']
                 . ';dbname=' . $cfg['base'] . ';charset=utf8mb4';
            try {
                self::$pdo = new PDO($dsn, $cfg['usuario'], $cfg['contrasena'], [
                    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                    PDO::ATTR_EMULATE_PREPARES => false,
                ]);
            } catch (PDOException $e) {
                // El detalle va al registro del servidor; al usuario se muestra un mensaje general.
                error_log('Error de conexión a MySQL: ' . $e->getMessage());
                // Se lanza PDOException para que las páginas lo capturen igual que los errores de consulta.
                throw new PDOException('No se pudo conectar con la base de datos.');
            }
        }
        return self::$pdo;
    }

    private static function cargarConfig(): array
    {
        $ruta = __DIR__ . '/../config/config.php';
        if (!file_exists($ruta)) {
            error_log('Falta config/config.php. Copia config/config.example.php y completa los datos.');
            throw new PDOException('No se pudo conectar con la base de datos.');
        }
        return require $ruta;
    }
}
