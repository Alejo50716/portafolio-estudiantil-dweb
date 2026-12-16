# Evidencia de instalación (Etapa 1)

- **Sistema operativo:** Windows.
- **Paquete usado:** PHP y MariaDB disponibles localmente, en carpetas de verificación.
- **Versión de PHP:** 8.2.35.
- **Servidor web:** servidor integrado de PHP (`php -S`), utilizado para las pruebas locales.
- **Base de datos:** MariaDB 11.4.13, instancia de prueba aislada.
- **Puerto de MariaDB:** 13318 en la prueba.
- **Ruta:** carpeta local `verification/lab8-revision` del equipo.
- **Problema encontrado y solución:** la plantilla no incluía un servidor configurado ni datos de conexión. Se habilitó la extensión mysqli en una configuración local y se preparó una instancia independiente de MariaDB para verificar la conexión, sin modificar bases existentes.

La guía solicita Apache o Nginx y capturas de phpinfo y phpMyAdmin; esta prueba con el servidor integrado no acredita esos requisitos. Las pruebas se realizaron al preparar el portafolio, no como constancia de una entrega anterior.
