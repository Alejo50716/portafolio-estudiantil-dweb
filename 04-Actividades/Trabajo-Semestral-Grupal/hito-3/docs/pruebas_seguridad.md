# Pruebas de seguridad y de base de datos · Hito #3 · SIGEL (Equipo 02)

Hice las pruebas el 29/11/2026.
Usé PHP 8.2.12 con servidor `php -S localhost:8001`, MariaDB 10.4.32 de XAMPP, base `sigel` con los archivos de `sql/`.
Probé la aplicación con `curl` contra mi servidor local. En "Resultado obtenido" anoté lo que me devolvió la aplicación cada vez.

## Pruebas de seguridad

| ID | Qué se prueba | Entrada | Resultado esperado | Resultado obtenido | Estado |
|----|---------------|---------|--------------------|--------------------|--------|
| SEG-01 | Inyección SQL en el login (correo con comillas) | Correo `demo.estudiante@utp.ac.pa' OR '1'='1` | Rechazado por el formato del correo | "Usa tu correo institucional, que termina en @utp.ac.pa." | Pasa |
| SEG-02 | Inyección SQL en el login con correo de formato válido | Correo `x'or'1'='1@utp.ac.pa` | No inicia sesión; la consulta va preparada | "Correo o contraseña incorrectos." | Pasa |
| SEG-03 | Inyección SQL en el buscador del listado | `buscar=' OR 1=1 --` (sesión de laboratorista) | Ningún préstamo, porque el texto se busca literal | "Préstamos encontrados (0)" | Pasa |
| SEG-04 | XSS en el buscador | `buscar=<script>alert(1)</script>` | La página no contiene `<script>` | 0 apariciones de `<script>alert` en la página | Pasa |
| SEG-05 | Listado sin sesión | `GET principal_listado.php` sin cookie | Redirige a `login.php` | 302 hacia `login.php` | Pasa |
| SEG-06 | Listado con un rol que no corresponde | Sesión de estudiante | Respuesta 403 | 403 | Pasa |
| SEG-07 | Devolución con un rol que no corresponde | Sesión de estudiante, `POST procesar_devolucion.php` | Respuesta 403 y no cambia la base | 403 | Pasa |
| SEG-08 | Devolución sin sesión | `POST procesar_devolucion.php` sin cookie | Redirige a `login.php` | 302 hacia `login.php` | Pasa |
| SEG-09 | Préstamo a nombre de otra cuenta | Sesión de estudiante, correo de la laboratorista | Rechazado | "Solo puedes solicitar préstamos con tu propia cuenta de SIGEL." | Pasa |
| SEG-10 | Código de inventario malicioso | `RED-50201' OR '1'='1` | Rechazado por el formato | "El código de inventario debe tener 3 letras mayúsculas, guion y 5 números." | Pasa |
| SEG-11 | Acceso directo a `clases/Conexion.php` | `GET /clases/Conexion.php` | Sin ejecutar la clase | "Acceso denegado" | Pasa |
| SEG-12 | Acceso directo a `config/config.php` | `GET /config/config.php` | La contraseña no se muestra | "Acceso denegado" | Pasa |
| SEG-13 | Acceso directo a `includes/funciones.php` | `GET /includes/funciones.php` | Sin mostrar código | "Acceso denegado" | Pasa |
| SEG-14 | Cookie de sesión no accesible desde JavaScript | Inicio de sesión de estudiante | La cookie `PHPSESSID` aparece como `HttpOnly` | `#HttpOnly_localhost ... PHPSESSID` | Pasa (tras corregir la configuración de sesión) |
| SEG-15 | Límite de 3 equipos activos (regla en la base) | Estudiante con 3 préstamos activos pide otro | Rechazado por `sp_registrar_prestamo` | "Ya tienes el máximo de 3 equipos prestados." (prueba en SQL) | Pasa |
| SEG-16 | Préstamo con préstamo vencido | Laboratorista con préstamo marcado como vencido | Rechazado | "Tienes un préstamo vencido. No puedes solicitar otro hasta devolverlo." (prueba en SQL) | Pasa |

## Pruebas funcionales y de reglas

| ID | Qué se prueba | Entrada | Resultado esperado | Resultado obtenido | Estado |
|----|---------------|---------|--------------------|--------------------|--------|
| FUN-01 | Login con cada rol | Cuentas `demo.estudiante`, `demo.laboratorista`, `demo.administrador`, clave `Demo2026` | Redirige a `index.php` con su rol | 302 en las tres (antes de agregar el docente) | Pasa |
| FUN-20 | Login del docente y permisos | `demo.docente` con rol docente | Entra; ve el listado y el formulario; no ve equipos dañados | 302 a `index.php?rol=docente`; listado 200; formulario 200; equipos dañados 403. Antes de la corrección, el login rechazaba el rol `docente` ("Selecciona un rol válido.") | Pasa (tras corregir la lista de roles del login) |
| FUN-02 | Login con clave incorrecta | Clave `Otra2026` | Mensaje general | "Correo o contraseña incorrectos." | Pasa |
| FUN-03 | Login con un rol que no corresponde | Estudiante con rol administrador | Mensaje de rol | "El rol elegido no corresponde a tu cuenta." | Pasa |
| FUN-04 | Login con correo que no existe | `nadie@utp.ac.pa` | Mensaje general | "Correo o contraseña incorrectos." | Pasa |
| FUN-05 | Inicio de sesión queda en la bitácora | Login correcto | Fila `login` en `auditoria` | Fila `login` con el id del usuario | Pasa |
| FUN-06 | Préstamo válido | RED-50203 (kit), 01/12/2026 a 03/12/2026 | Préstamo registrado con número | "Préstamo registrado" y número 3 | Pasa |
| FUN-07 | Equipo ya prestado | Mismo equipo otra vez | Rechazado | "Equipo no disponible: ya está prestado." | Pasa |
| FUN-08 | Devolución de más de 3 días | 01/12/2026 a 05/12/2026 | Rechazado | "La devolución no puede ser más de 3 días después del préstamo." | Pasa |
| FUN-09 | Fecha inexistente | 31/02/2026 | Rechazado | "Las fechas del préstamo no son válidas." | Pasa |
| FUN-10 | Tipo de ítem fuera de la lista | `moto` | Rechazado | "Indica si el ítem es equipo o kit." | Pasa |
| FUN-11 | Motivo demasiado corto | `corto` | Rechazado | "El motivo debe tener entre 10 y 300 caracteres." | Pasa |
| FUN-12 | Devolución dañada | Préstamo 3, estado `Dañado` | El préstamo queda devuelto y el equipo en reparación | "Devolución registrada" y RED-50203 en reparación | Pasa |
| FUN-13 | Listado de equipos dañados | Laboratorista | Muestra RED-50203 con su último solicitante | "Equipos en reparación (1)" | Pasa |
| FUN-14 | Equipo en reparación no se puede pedir | Laboratorista pide RED-50202 en reparación (prueba en SQL) | Rechazado | "Equipo no disponible." | Pasa (en SQL; en el navegador no se repitió después de dañar el equipo) |
| FUN-15 | Devolución de un préstamo ya devuelto | Préstamo 1 (ya devuelto) | Rechazado | "El préstamo ya fue devuelto." | Pasa |
| FUN-16 | Estado de devolución fuera de la lista | `Roto` | Rechazado | "Indica si el equipo volvió en buen estado o dañado." | Pasa |
| FUN-17 | Restricción de código en la tabla | `red-1` directo en SQL | Rechaza la fila | `CHECK chk_equipos_codigo` | Pasa |
| FUN-18 | Restricción de fechas en la tabla | Devolución antes del préstamo | Rechaza la fila | `CHECK chk_prestamos_fechas` | Pasa |
| FUN-19 | Restauración del respaldo | `mysqldump` y restauración en base temporal | Mismas tablas y datos | 3 usuarios, 5 equipos, 2 préstamos y 2 procedimientos | Pasa |

## Pruebas de CRUD, registro, XSS almacenado y caída de la base

Estas también las hice el 29/11/2026 en mi servidor local con MariaDB encendido. La única diferencia fue la prueba de caída: ahí apagué MariaDB a propósito y después lo volví a encender.

| ID | Qué se prueba | Entrada | Resultado esperado | Resultado obtenido | Estado |
|----|---------------|---------|--------------------|--------------------|--------|
| CRUD-01 | Listar equipos desde la base | Administrador abre el inventario | Muestra los 5 equipos semilla | RED-50201 a RED-50205 | Pasa |
| CRUD-02 | Crear equipo | Código RED-50206, categoría Electrónica, fecha, enlace al manual | Equipo registrado y fila en `auditoria` (insertar) | "Equipo registrado" con código RED-50206 | Pasa |
| CRUD-03 | Código repetido | Crear de nuevo RED-50206 | Rechazado sin error técnico | "Ya existe un equipo con ese código" (error 1062 traducido) | Pasa |
| CRUD-04 | Editar equipo y marcarlo en reparación | Cambiar el nombre y desmarcar "Disponible" | Cambio guardado con `en_reparacion = 1` y fila en `auditoria` (actualizar) | "Equipo actualizado"; en la base, nombre nuevo y `en_reparacion = 1` | Pasa |
| CRUD-05 | Editar sin cambiar nada | Enviar el mismo formulario | Sigue siendo éxito (no se confunde con "no existe") | "Equipo actualizado" | Pasa |
| CRUD-06 | Eliminar: GET solo muestra la confirmación | `GET secundaria_eliminar.php?id=N` | No borra | Página de confirmación; el equipo sigue en la base | Pasa |
| CRUD-07 | Eliminar: POST sin confirmar | `POST` sin la casilla | No borra | "Marca la casilla para confirmar..."; el equipo sigue en la base | Pasa |
| CRUD-08 | Eliminar: POST confirmado | `POST` con `confirmar=1` | Borra y registra en `auditoria` (eliminar) | "Equipo eliminado"; la fila ya no existe | Pasa |
| CRUD-09 | Eliminar equipo con préstamos | RED-50201 (tiene un préstamo) | No borra; mensaje claro | "No se puede eliminar: el equipo tiene 1 préstamo(s) registrados" | Pasa |
| CRUD-10 | Eliminar préstamo: GET solo confirma | `GET principal_eliminar.php?id=N` | No borra | Página de confirmación; el préstamo sigue en la base | Pasa |
| CRUD-11 | Eliminar préstamo: POST confirmado | `POST` con `confirmar=1` | Borra y registra en `auditoria` (eliminar) | "Préstamo eliminado"; la fila ya no existe | Pasa |
| CRUD-12 | Registro de estudiante guarda en la base | Cuenta nueva con correo `@utp.ac.pa` | Fila en `usuarios` con hash y rol estudiante, fila en `auditoria` (insertar) | "La cuenta quedó guardada en la base de datos"; hash `$2y$10$...`; rol `estudiante` | Pasa |
| CRUD-13 | Registro con correo repetido | Mismo correo otra vez | Rechazado sin error técnico | "Ya existe una cuenta con ese correo" | Pasa |
| CRUD-14 | Entrar con la cuenta recién registrada | Correo y contraseña nuevos | Inicia sesión con rol estudiante | 302 a `index.php?rol=estudiante` | Pasa |
| SEG-17 | XSS almacenado en el nombre de un equipo | Nombre `<script>alert(1)</script>` | El script no se guarda ni se ejecuta | Se guarda `alert(1)` sin etiquetas (la entrada se limpia con `limpiar()`); la página no contiene `<script>` | Pasa |
| SEG-18 | Acción destructiva por GET | `GET` a las páginas de eliminar | No borra | Ver CRUD-06 y CRUD-10 | Pasa |
| SEG-19 | MySQL apagado | Abrir listado, inventario, equipos dañados, formulario de préstamo y login | Mensaje genérico, sin datos técnicos | "No se pudo cargar el listado", "No se pudo cargar el inventario", "No se pudo revisar tu cuenta"; 0 apariciones de `SQLSTATE`, `Uncaught`, `Access denied`, `2002` | Pasa (tras corregir que la conexión lanzaba `RuntimeException`) |
| SEG-20 | Estudiante intenta crear un equipo | `POST procesar_secundaria.php` con sesión de estudiante | 403 y no se crea | 403; el equipo no existe en la base | Pasa |

## Registros semilla y cambio de requerimiento

Los 5 registros semilla y el cambio de requerimiento son los que nos dictaron en clase. Instalé la base desde cero en este orden: `schema.sql`, `procedimientos.sql`, `seed.sql` y `cambio_requerimiento.sql`.

| ID | Qué se prueba | Entrada | Resultado esperado | Resultado obtenido | Estado |
|----|---------------|---------|--------------------|--------------------|--------|
| CAM-01 | Instalación desde cero | Los 4 scripts en orden | Sin errores; 5 equipos, 4 préstamos y la columna `estado_devolucion` | Sin errores; 5 equipos, 4 préstamos; columna creada | Pasa |
| CAM-02 | Equipo en reparación sin solicitante | RED-50205 en la lista de dañados | Aparece con "Sin préstamos" | "Sin préstamos" en la lista | Pasa |
| CAM-03 | Préstamo vencido bloquea una solicitud nueva | Mª José (préstamo vencido) pide RED-50202 libre | Rechazado | "Tienes un préstamo vencido. No puedes solicitar otro hasta devolverlo." | Pasa |
| CAM-04 | Préstamo devuelto marcado como dañado | Préstamo 2 (RED-50202, devuelto sin estado), estado Dañado, desde el listado | Se registra y el equipo queda en reparación | "Devolución registrada"; RED-50202 en reparación (captura 02) | Pasa |
| CAM-05 | Equipo perdido | Préstamo 1 (RED-50201, activo), estado Perdido | Se registra y el equipo queda en reparación | "Devolución registrada"; RED-50201 en reparación | Pasa |
| CAM-06 | Repetir la devolución de un préstamo que ya tiene estado | Préstamo 2 otra vez | Rechazado | "El préstamo ya fue devuelto." | Pasa |
| CAM-07 | Lista de dañados con su último solicitante (JOIN) | Laboratorista abre "Equipos dañados" | RED-50202 con la profesora Iris; RED-50201 con Nicolás; RED-50205 sin préstamos | Los tres aparecen con nombre y correo (captura 03) | Pasa |
| CAM-08 | Datos especiales de la base se muestran como texto | `<i>1941</i>`, `&`, apóstrofe y ñ en la base | Se escapan; no se ejecuta HTML | `&lt;i&gt;1941&lt;/i&gt;`, `Access Point &amp; antena`, `Mª José Peña-D&#039;Alessandro`, `Ángel Núñez-Ibáñez` | Pasa |
| CAM-09 | Filtro por estado reservado | `estado=reservado` | Solo el préstamo de Ángel | "Préstamos encontrados (1)" | Pasa |
| CAM-10 | Acceso a la administración de inventario con rol laboratorista | Laboratorista abre el inventario | 403 | "No tienes permiso para ver esta página." (captura 04) | Pasa |

Guardé las capturas de pantalla en `docs/capturas_hito3/`:

- `01_listado_laboratorista_antes_del_cambio.jpg`: listado del laboratorista con los 4 préstamos de la semilla.
- `02_devolucion_dañada_registrada.jpg`: devolución registrada como dañado.
- `03_equipos_danados.jpg`: lista de equipos dañados con el último solicitante.
- `04_acceso_denegado_403.jpg`: respuesta 403 al entrar a una página de otro rol.
- `05_listado_estados_y_escape.jpg`: listado con los estados reservado, vencido y devuelto con dañado, y los nombres con apóstrofe y ñ.

![Captura 01: listado del laboratorista antes del cambio](capturas_hito3/01_listado_laboratorista_antes_del_cambio.jpg)

![Captura 02: devolución dañada registrada](capturas_hito3/02_devolucion_dañada_registrada.jpg)

![Captura 03: equipos dañados con su último solicitante](capturas_hito3/03_equipos_danados.jpg)

![Captura 04: acceso denegado (403)](capturas_hito3/04_acceso_denegado_403.jpg)

![Captura 05: listado con estados y escape](capturas_hito3/05_listado_estados_y_escape.jpg)

Las pruebas sin cookie de sesión (SEG-05 y SEG-08) las hice con `curl`, por eso no tengo captura de esa redirección.

## Capturas por caso

En `docs/capturas_hito3/` puse las capturas de los casos que pude probar en el navegador. Las tomé con la extensión de Chrome sobre mi servidor local.

| Caso | Captura |
|------|---------|
| SEG-02 Inyección SQL en el inicio de sesión | `seg02_login_inyeccion_sql.jpg` |
| SEG-03 Inyección SQL en el buscador | `seg03_buscador_inyeccion_sql.jpg` |
| SEG-04 XSS en el buscador | `seg04_buscador_xss.jpg` |
| SEG-06 y CAM-10 Rol insuficiente (laboratorista en el inventario de administrador) | `04_acceso_denegado_403.jpg` |
| SEG-11 Acceso directo a `clases/Conexion.php` | `seg11_acceso_directo_clases.jpg` |
| SEG-12 Acceso directo a `config/config.php` (no muestra la contraseña) | `seg12_acceso_directo_config.jpg` |
| SEG-13 Acceso directo a `includes/funciones.php` | `seg13_acceso_directo_includes.jpg` |
| SEG-17 XSS almacenado en el nombre de un equipo | `seg17_xss_almacenado_equipo.jpg` |
| SEG-19 MySQL apagado: mensaje genérico | `seg19_mysql_apagado_mensaje_generico.jpg` |
| CRUD-06 Eliminar: GET muestra la confirmación | `crud06_confirmacion_eliminar_equipo.jpg` |
| CRUD-08 Eliminar: POST confirmado | `crud08_equipo_eliminado.jpg` |
| CRUD-09 Equipo con préstamos no se elimina | `crud09_no_elimina_equipo_con_prestamos.jpg` |
| CAM-04 Devolución dañada registrada | `02_devolucion_dañada_registrada.jpg` |
| CAM-07 Equipos dañados con último solicitante | `03_equipos_danados.jpg` |
| CAM-08 Listado con estados y datos escapados | `05_listado_estados_y_escape.jpg` |

No tengo captura de los casos que probé solo con `curl` o con scripts SQL (por ejemplo SEG-01, SEG-05, SEG-07 a SEG-10, SEG-14 a SEG-16, SEG-18, SEG-20, CRUD-01 a CRUD-05, CRUD-07, CRUD-10 a CRUD-14, FUN-01 a FUN-20, CAM-01 a CAM-03, CAM-05, CAM-06 y CAM-09). El enunciado pide una captura por cada caso de seguridad, así que esas todavía me faltan.

![Captura SEG-02: inyección SQL en el inicio de sesión](capturas_hito3/seg02_login_inyeccion_sql.jpg)

![Captura SEG-03: inyección SQL en el buscador](capturas_hito3/seg03_buscador_inyeccion_sql.jpg)

![Captura SEG-04: XSS en el buscador](capturas_hito3/seg04_buscador_xss.jpg)

![Captura SEG-11: acceso directo a clases/Conexion.php](capturas_hito3/seg11_acceso_directo_clases.jpg)

![Captura SEG-12: acceso directo a config/config.php](capturas_hito3/seg12_acceso_directo_config.jpg)

![Captura SEG-13: acceso directo a includes/funciones.php](capturas_hito3/seg13_acceso_directo_includes.jpg)

![Captura SEG-17: XSS almacenado en el nombre de un equipo](capturas_hito3/seg17_xss_almacenado_equipo.jpg)

![Captura SEG-19: MySQL apagado con mensaje genérico](capturas_hito3/seg19_mysql_apagado_mensaje_generico.jpg)

![Captura CRUD-06: confirmación antes de eliminar](capturas_hito3/crud06_confirmacion_eliminar_equipo.jpg)

![Captura CRUD-09: equipo con préstamos no se elimina](capturas_hito3/crud09_no_elimina_equipo_con_prestamos.jpg)

![Captura CRUD-08: equipo eliminado](capturas_hito3/crud08_equipo_eliminado.jpg)

## Notas de la ejecución

- La primera vez me falló la prueba de devolución dañada porque la palabra `Dañado` llegaba con otra codificación desde la consola de Windows. No era un error de la aplicación. La repetí con el valor en UTF-8 y pasó (FUN-12).
- Las pruebas de límite, préstamo vencido y reparación (SEG-15, SEG-16 y FUN-14) las hice con scripts SQL directo en la base, no con el navegador.
- Cuando probé con MySQL apagado, la primera vez salió un error sin mensaje, porque `Conexion` lanzaba `RuntimeException` y mis páginas solo capturaban `PDOException`. Corregí la clase y repetí la prueba (SEG-19).
- Al enviar la letra ñ desde la consola de Windows llega con otra codificación, así que en las pruebas usé el valor codificado en porcentaje (UTF-8) para que la comparación saliera bien.
