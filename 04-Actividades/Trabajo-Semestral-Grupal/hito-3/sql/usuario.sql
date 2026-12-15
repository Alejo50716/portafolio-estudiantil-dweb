-- SIGEL · Hito #3 · Usuario de MySQL para la aplicación
-- La aplicación NO se conecta como root. Este usuario solo puede leer, escribir y
-- ejecutar los procedimientos de la base sigel.
-- Cambia la contraseña del placeholder por una propia antes de ejecutar este archivo,
-- y guárdala solo en config/config.php (que no se sube a GitHub).

CREATE USER IF NOT EXISTS 'sigel_app'@'localhost' IDENTIFIED BY 'CAMBIAR_POR_CONTRASENA_PROPIA';

GRANT SELECT, INSERT, UPDATE, DELETE ON sigel.* TO 'sigel_app'@'localhost';
GRANT EXECUTE ON sigel.* TO 'sigel_app'@'localhost';

FLUSH PRIVILEGES;
