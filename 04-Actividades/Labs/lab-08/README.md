# Laboratorio 8 — Mi primer servidor PHP

La carpeta `solucion/` contiene código encontrado en la computadora y completado durante la preparación del portafolio. La tarea original figuraba como no entregada en Teams; estas pruebas no son evidencia de una entrega anterior.

## Uso local

1. Instala PHP con `mysqli` y MariaDB o MySQL. Crea el esquema ejecutando `solucion/evidencias/base_datos.sql`.
2. Copia `solucion/config/db.example.php` como `solucion/config/db.php` y configura la conexión local. Ese archivo queda excluido de Git.
3. En PowerShell, configura temporalmente `$env:LAB8_CEDULA = 'tu-cédula'`; este valor no se publica en `estudiante.json`. Conserva la ventana abierta para los siguientes comandos.
4. Desde `solucion/`, ejecuta `php evidencias/preparar-base.php` para insertar el registro con una consulta preparada; ejecuta `php -S 127.0.0.1:8000 -t public` y abre `http://127.0.0.1:8000/index.php`, `tipos.php` y `entorno.php`.

Se verificaron localmente PHP 8.2.35, MariaDB 11.4.13, la inserción y las respuestas de las tres páginas. Los valores derivados y las operaciones de `tipos.php` se comprobaron de forma independiente. El archivo `estudiante.json` no contiene la cédula por privacidad; la validación original puede requerirla en ese archivo.

**Pendientes de la rúbrica original:** la prueba realizada utilizó el servidor integrado de PHP; la guía requiere Apache o Nginx. No se encontraron las capturas de `phpinfo` y phpMyAdmin ni una salida HTTP que acredite ese entorno. La reflexión debe revisarse personalmente antes de entregarla.
