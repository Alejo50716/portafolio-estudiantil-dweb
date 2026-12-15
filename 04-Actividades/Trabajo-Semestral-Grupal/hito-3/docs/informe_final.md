# Informe final · Hito #3 · SIGEL (Equipo 02)

Desarrollo Web · Universidad Tecnológica de Panamá

Integrantes: Ariel Jimenez y Alejandro Saenz.

## 1. Problema, usuarios y alcance

SIGEL reemplaza la hoja de papel con la que se prestan los equipos del laboratorio. En el Hito #2 el sistema tenía PHP, formularios validados en el servidor y datos de ejemplo en un archivo. En este hito los datos se guardan en MySQL y la aplicación se conecta a la base de forma segura.

| Rol | Qué puede hacer en SIGEL |
|-----|--------------------------|
| Estudiante | Se registra, inicia sesión y solicita préstamos a su propia cuenta. |
| Docente | Inicia sesión, solicita préstamos a su cuenta y consulta el listado de préstamos. |
| Laboratorista | Consulta el listado, registra devoluciones (bueno o dañado) y ve los equipos dañados. |
| Administrador | Gestiona el inventario (crear, editar y eliminar equipos), elimina préstamos con confirmación y ve los equipos dañados. |

Alcance de este hito: registro e inicio de sesión contra la base, solicitud de préstamo con reglas en la base, listado con búsqueda, filtros y paginación, devolución con estado, listado de equipos dañados, CRUD completo de equipos y eliminación de préstamos, y bitácora de las acciones. Quedan fuera la recuperación de contraseña, el detalle del préstamo, el perfil.

## 2. Diseño de la base de datos

![Diagrama ER de SIGEL](diagrama_er.png)

La base `sigel` tiene 7 tablas. Su estructura está en `sql/schema.sql`.

### 2.1 Decisiones de diseño

- **Entidad principal:** `prestamos`. Es la que tiene más reglas (límite de equipos, devolución máxima de 3 días, préstamos vencidos).
- **Segunda entidad:** `equipos`, con CRUD completo para el administrador.
- **Tabla de catálogo:** `categorias`. Evita repetir el nombre de la categoría en cada equipo.
- **Tabla intermedia (N:M):** `prestamo_accesorio`. Un préstamo puede llevar varios accesorios y un accesorio puede estar en varios préstamos.
- **Tabla de auditoría:** `auditoria`. Guarda quién hizo qué, sobre qué registro y cuándo, en los inicios de sesión y en las inserciones, actualizaciones y eliminaciones.
- **Campo especial (de la personalización del Hito #1):** el código de inventario `AAA-00000`, con un `CHECK` que lo valida en la base.
- **Regla de negocio:** máximo 3 equipos activos por persona, devolución como máximo 3 días después del préstamo y bloqueo cuando hay un préstamo vencido. Se aplica en `sp_registrar_prestamo` y en un `CHECK` de fechas.

### 2.2 Claves y relaciones

| Relación | Tipo | Llave foránea | `ON UPDATE` | `ON DELETE` | Por qué |
|----------|------|---------------|-------------|-------------|---------|
| categorias → equipos | 1 a N | `equipos.id_categoria` | CASCADE | RESTRICT | Una categoría no se borra si tiene equipos. |
| usuarios → prestamos | 1 a N | `prestamos.id_usuario` | CASCADE | RESTRICT | Un usuario con historial no se borra. |
| equipos → prestamos | 1 a N | `prestamos.id_equipo` | CASCADE | RESTRICT | Un equipo con historial no se borra; la aplicación muestra un mensaje claro. |
| prestamos → prestamo_accesorio | 1 a N | `prestamo_accesorio.id_prestamo` | CASCADE | CASCADE | Los accesorios no tienen sentido sin su préstamo. |
| accesorios → prestamo_accesorio | 1 a N | `prestamo_accesorio.id_accesorio` | CASCADE | RESTRICT | Un accesorio en uso no se borra. |
| usuarios → auditoria | 1 a N | `auditoria.id_usuario` | CASCADE | SET NULL | Si se borra una cuenta, la bitácora se conserva sin el usuario. |

### 2.3 Normalización (3FN)

- Cada columna que no es clave depende de la clave completa de su tabla. El nombre de la categoría está en `categorias`, no repetido en los equipos.
- No hay dependencias transitivas: el lugar de retiro depende del equipo, y el correo y el rol dependen del usuario.
- `prestamo_accesorio` tiene como clave primaria el par (`id_prestamo`, `id_accesorio`). La cantidad depende de los dos.

### 2.4 Datos semilla

`sql/seed.sql` carga los 5 registros semilla dictados en clase: 5 equipos (RED-50201 a RED-50205, con RED-50205 en reparación), 4 solicitantes con su rol y 4 préstamos (activo, devuelto, vencido y reservado). Además crea 5 categorías, 3 accesorios y 4 cuentas de demostración (estudiante, docente, laboratorista y administrador, con la contraseña `Demo2026`). Los correos de los solicitantes y los motivos de los préstamos no venían en el enunciado; se usaron valores con el mismo formato institucional.

### 2.6 Cambio de requerimiento

El cambio dictado en clase está en `sql/cambio_requerimiento.sql`. Pide que al devolver un equipo se registre su estado (bueno, dañado o perdido) y que se listen los equipos dañados con su último solicitante. El script hace tres cosas:

1. `ALTER TABLE prestamos ADD COLUMN estado_devolucion ENUM('Bueno','Dañado','Perdido') NULL`.
2. Reemplaza `sp_devolver_equipo` para aceptar los tres estados. Un préstamo devuelto sin estado registrado sí puede marcarse como dañado (es el caso de RED-50202). Dañado o perdido dejan el equipo en reparación.
3. La consulta de equipos dañados une `equipos`, `prestamos` y `usuarios` para mostrar el último solicitante.

Orden de instalación: `schema.sql`, `procedimientos.sql`, `seed.sql` y `cambio_requerimiento.sql`. La columna se agrega con `ALTER` y no está en `schema.sql`, para que el cambio quede como un paso aparte.

### 2.5 Diccionario de datos

| Tabla | Campo | Tipo | Restricciones | Descripción |
|-------|-------|------|---------------|-------------|
| usuarios | id_usuario | INT UNSIGNED | PK, AUTO_INCREMENT | Identificador de la cuenta. |
| usuarios | nombre | VARCHAR(100) | NOT NULL | Nombre y apellido. |
| usuarios | correo | VARCHAR(120) | NOT NULL, UNIQUE, CHECK termina en @utp.ac.pa | Correo institucional de acceso. |
| usuarios | contrasena_hash | VARCHAR(255) | NOT NULL | Hash de `password_hash()`. Nunca la contraseña. |
| usuarios | rol | ENUM | NOT NULL; estudiante, docente, laboratorista, administrador | Rol que determina los permisos. |
| usuarios | activo | TINYINT(1) | NOT NULL, DEFAULT 1, CHECK 0 o 1 | La cuenta puede iniciar sesión solo si está activa. |
| usuarios | creado_en | TIMESTAMP | DEFAULT CURRENT_TIMESTAMP | Fecha de creación. |
| categorias | id_categoria | INT UNSIGNED | PK, AUTO_INCREMENT | Identificador de la categoría. |
| categorias | nombre | VARCHAR(40) | NOT NULL, UNIQUE | Nombre de la categoría. |
| equipos | id_equipo | INT UNSIGNED | PK, AUTO_INCREMENT | Identificador del equipo. |
| equipos | codigo_inventario | CHAR(9) | NOT NULL, UNIQUE, CHECK formato AAA-00000 | Campo especial de la personalización. |
| equipos | nombre | VARCHAR(120) | NOT NULL | Nombre del equipo. |
| equipos | id_categoria | INT UNSIGNED | NOT NULL, FK a categorias | Categoría del equipo. |
| equipos | en_reparacion | TINYINT(1) | NOT NULL, DEFAULT 0, CHECK 0 o 1 | 1 si el equipo no está disponible para préstamo. |
| equipos | lugar_retiro | VARCHAR(120) | NOT NULL, DEFAULT | Dónde se retira el equipo. |
| equipos | marca | VARCHAR(60) | NULL | Marca y modelo. |
| equipos | numero_serie | VARCHAR(40) | NULL | Número de serie del fabricante. |
| equipos | fecha_adquisicion | DATE | NULL | Fecha de compra. |
| equipos | url_manual | VARCHAR(200) | NULL | Enlace al manual. |
| accesorios | id_accesorio | INT UNSIGNED | PK, AUTO_INCREMENT | Identificador del accesorio. |
| accesorios | nombre | VARCHAR(80) | NOT NULL, UNIQUE | Nombre del accesorio. |
| prestamos | id_prestamo | INT UNSIGNED | PK, AUTO_INCREMENT | Número del préstamo. |
| prestamos | id_usuario | INT UNSIGNED | NOT NULL, FK a usuarios | Quién pidió el préstamo. |
| prestamos | id_equipo | INT UNSIGNED | NOT NULL, FK a equipos | Equipo prestado. |
| prestamos | tipo_item | ENUM | NOT NULL; equipo, kit | Si cuenta para el límite de equipos. |
| prestamos | fecha_prestamo | DATE | NOT NULL | Día de salida. |
| prestamos | fecha_devolucion | DATE | NOT NULL, CHECK entre 0 y 3 días después | Día previsto de devolución. |
| prestamos | motivo | VARCHAR(300) | NOT NULL, CHECK entre 10 y 300 caracteres | Para qué se pide el equipo. |
| prestamos | estado | ENUM | NOT NULL, DEFAULT Activo; Activo, Reservado, Vencido, Devuelto | Estado del préstamo. |
| prestamos | estado_devolucion | ENUM | NULL; Bueno, Dañado, Perdido | Agregada por el cambio de requerimiento. NULL hasta la devolución. |
| prestamo_accesorio | id_prestamo | INT UNSIGNED | PK, FK a prestamos | Préstamo. |
| prestamo_accesorio | id_accesorio | INT UNSIGNED | PK, FK a accesorios | Accesorio. |
| prestamo_accesorio | cantidad | TINYINT UNSIGNED | NOT NULL, DEFAULT 1, CHECK entre 1 y 10 | Unidades del accesorio. |
| auditoria | id_auditoria | BIGINT UNSIGNED | PK, AUTO_INCREMENT | Número del registro de bitácora. |
| auditoria | id_usuario | INT UNSIGNED | NULL, FK a usuarios | Quién hizo la acción. |
| auditoria | accion | ENUM | NOT NULL; login, insertar, actualizar, eliminar | Tipo de acción. |
| auditoria | tabla | VARCHAR(40) | NOT NULL | Tabla afectada. |
| auditoria | id_registro | INT UNSIGNED | NULL | Registro afectado. |
| auditoria | detalle | VARCHAR(255) | NULL | Descripción breve. |
| auditoria | creado_en | TIMESTAMP | DEFAULT CURRENT_TIMESTAMP | Fecha y hora de la acción. |

Nota: `prestamo_accesorio` existe en el modelo, pero el formulario de préstamo todavía no guarda los accesorios. Esa tabla queda vacía por ahora (ver la sección 7).

## 3. Acceso seguro a la base de datos

- **Conexión centralizada:** `clases/Conexion.php` usa PDO con `ERRMODE_EXCEPTION` y `EMULATE_PREPARES` apagado.
- **Credenciales fuera del repositorio:** `config/config.php` está en `.gitignore`. En el repositorio solo está `config/config.example.php`, con valores ficticios.
- **Usuario de MySQL con privilegios mínimos:** `sigel_app` tiene SELECT, INSERT, UPDATE, DELETE y EXECUTE sobre `sigel`. Nunca se usa root.
- **Sentencias preparadas:** todas las consultas con datos del usuario van con parámetros. No se concatena ninguna variable dentro del SQL.
- **Lista blanca:** las columnas y el orden de los listados son fijos. Lo que elige el usuario solo entra como valor de un parámetro o se compara contra una lista.
- **Transacciones:** `sp_registrar_prestamo` y `sp_devolver_equipo` hacen `START TRANSACTION`, `COMMIT` y `ROLLBACK` con `DECLARE EXIT HANDLER`. La creación y edición de equipos y la eliminación también van en transacción desde PHP.
- **Errores:** el detalle técnico se registra con `error_log()`. Al usuario se le muestra un mensaje general. Solo se muestran los mensajes que los procedimientos lanzan a propósito (SQLSTATE 45000).

## 4. Mapa de seguridad (amenazas OWASP)

| Amenaza | Mitigación | Dónde (archivo y línea) |
|---------|------------|-------------------------|
| Inyección SQL | Sentencias preparadas con parámetros. | `procesar_login.php:32` y `:65`; `procesar_principal.php:51` y `:109`; `principal_listado.php:76` y `:89`; `procesar_secundaria.php:81` y `:104`; `secundaria_eliminar.php:52`; `principal_eliminar.php:52`; `procesar_devolucion.php:28`; `includes/funciones.php:88` (bitácora). |
| Inyección en el listado | Búsqueda con `INSTR()` y parámetros, no con `LIKE` concatenado. Paginación con `LIMIT` y `OFFSET` enteros (`PDO::PARAM_INT`). | `principal_listado.php:89`. |
| Cross-Site Scripting (XSS) | `strip_tags()` al recibir (`limpiar`) y `htmlspecialchars()` al mostrar (`escapar`) en todas las páginas, incluidos los datos que vienen de la base. | `includes/funciones.php:5-6` y `:10-12`; uso en las 12 páginas con datos. |
| Fallas criptográficas | Contraseñas con `password_hash()` y verificación con `password_verify()`. Sin secretos en el repositorio. | `clases/Usuario.php:50` y `:56`; `procesar_registro.php:132`. |
| Fallas de autenticación | Mensaje genérico ante credenciales inválidas. Regeneración del identificador de sesión al entrar. Cookie `HttpOnly` y `SameSite=Lax`. | `procesar_login.php:45` y `:49`; `procesar_login.php:57`; `includes/funciones.php:59-61`. |
| Control de acceso roto | `requerir_sesion()` en cada página y acción protegida, con el rol de la sesión (no de la dirección). Eliminar solo con POST y confirmación. | `includes/funciones.php:74-82`; llamadas en `secundaria_formulario.php:7`, `secundaria_eliminar.php:6`, `principal_eliminar.php:7`, `procesar_secundaria.php:7`, `procesar_devolucion.php:7`, `equipos_danados.php:6`, `principal_listado.php:7`, `principal_formulario.php:6`, `procesar_principal.php:9`. |
| Configuración insegura | Usuario de MySQL con privilegios mínimos. Carpetas internas bloqueadas (`.htaccess` y guarda `APP_ACCESO`). `config.php` fuera del repositorio. | `sql/usuario.sql`; `includes/.htaccess`, `clases/.htaccess`, `config/.htaccess`; `clases/Conexion.php:2`. |
| Divulgación de errores | Detalle en el registro del servidor; mensaje genérico al usuario. | `clases/Conexion.php:24` y `:36`; `includes/funciones.php:104-110`. |
| Registro y monitoreo insuficientes | Bitácora de inicios de sesión, inserciones, actualizaciones y eliminaciones con usuario, tabla, registro y fecha. | `includes/funciones.php:87-99`; llamadas en `procesar_login.php`, `procesar_registro.php:146`, `procesar_secundaria.php:92` y `:117`, `secundaria_eliminar.php:54`, `principal_eliminar.php:54`. |
| Validación de datos | Validación en el servidor de cada campo, con listas blancas para los `select`. Restricciones `CHECK` en la base. | `procesar_principal.php`, `procesar_secundaria.php`, `procesar_registro.php`; `sql/schema.sql`. |

## 5. Matriz de permisos por rol implementada

Sí = permitido. No = el servidor responde 403 o redirige a iniciar sesión.

| Acción | Estudiante | Docente | Laboratorista | Administrador |
|--------|------------|---------|---------------|---------------|
| Registrarse (crea una cuenta de estudiante) | Público | Público | Público | Público |
| Iniciar sesión | Sí | Sí | Sí | Sí |
| Solicitar préstamo (solo a la propia cuenta) | Sí | Sí | Sí | No |
| Ver listado de préstamos | No | Sí | Sí | Sí |
| Registrar devolución (bueno o dañado) | No | No | Sí | Sí en el servidor; el botón aparece solo para laboratorista |
| Ver equipos dañados | No | No | Sí | Sí |
| Ver inventario y gestionarlo (crear, editar, eliminar equipos) | No | No | No | Sí |
| Eliminar préstamo (con confirmación) | No | No | No | Sí |

Todas las páginas con datos de la base llaman a `requerir_sesion()`. Un usuario sin sesión llega a `login.php`. Un usuario con otro rol recibe 403.

## 6. Pruebas realizadas

Las pruebas están en `docs/pruebas_seguridad.md` (y su PDF). Se ejecutaron el 29/11/2026 contra el servidor local y MariaDB 10.4.32. En total son 64 casos:

- **Cambio de requerimiento y registros semilla (10 casos):** instalación desde cero, vencido, devolución dañada, equipo perdido, repetición, lista de dañados con su último solicitante, escape de caracteres especiales, filtro de reservados y 403 por rol.

- **Seguridad (20 casos):** inyección SQL en el inicio de sesión y en el buscador, XSS, acceso sin sesión y con rol insuficiente, eliminación por GET, datos inválidos, cookie `HttpOnly`, caída de MySQL, límite de equipos y préstamo vencido.
- **CRUD y registro (14 casos):** crear, editar y eliminar equipos; eliminar préstamos; registro de estudiante con correo repetido; inicio de sesión con la cuenta nueva.
- **Funcionales (20 casos):** inicio de sesión por rol, préstamo válido y rechazos, devolución dañada, listado de dañados, restricciones de la base y restauración del respaldo.



## 7. Manual de instalación



1. Instalar XAMPP y encender MySQL o MariaDB desde el panel.
2. Ejecutar en este orden, con el cliente de MySQL: `sql/schema.sql`, `sql/procedimientos.sql`, `sql/seed.sql` y `sql/cambio_requerimiento.sql`.
3. Editar `sql/usuario.sql`, cambiar el placeholder por una contraseña propia y ejecutarlo.
4. Copiar `config/config.example.php` como `config/config.php` y escribir la misma contraseña.
5. Desde la carpeta del proyecto, ejecutar `"C:\xampp\php\php.exe" -S localhost:8000` y abrir `http://localhost:8000/login.php`.
6. Entrar con `demo.estudiante@utp.ac.pa`, `demo.docente@utp.ac.pa`, `demo.laboratorista@utp.ac.pa` o `demo.administrador@utp.ac.pa` (contraseña `Demo2026`).


## 8. Respaldo y restauración

`docs/respaldo.md` tiene los comandos exactos de `mysqldump` y del cliente de MySQL, y la evidencia de una restauración exitosa en una base temporal (3 usuarios, 5 equipos, 2 préstamos y los 2 procedimientos).

## 9. Limitaciones y mejoras futuras

- **Cédula y accesorios:** el formulario de préstamo los valida El esquema no tiene columnas para la cédula, y la tabla `prestamo_accesorio` queda vacía.
- **Maqueta:** el detalle del préstamo, el perfil, la recuperación de contraseña y el panel siguen con datos de `config/datos_demo.php`.
- **CSRF:** los formularios POST no tienen token. Mejora futura: un token por sesión en cada formulario.
- **Foto del equipo:** el formulario de la maqueta tenía campo de foto; no se guarda.
- **Registro de equipos:** el campo de "disponible" se guarda como `en_reparacion`, sin historial de cambios de estado.
- **Capturas:** hay 5 capturas del navegador en `docs/capturas_hito3/`.  
- **Diagrama ER:** `docs/diagrama_er.png` se exportó desde MySQL Workbench 8.0 CE, con ingeniería inversa de la base `sigel`. Se usó MariaDB 10.4, que no es la versión oficialmente soportada por Workbench 8.0; la conexión funcionó con una advertencia.
- **Respuesta 403:** es texto plano, sin el diseño del sitio.

## 10. Reflexión individual y retrospectiva

**Ariel Jimenez:**  En este hito el primer intento de conectar las pantallas a la base no mostró el error que tenía. Cuando apagué MySQL para probar las páginas, el listado no mostraba su mensaje, porque la clase de conexión lanzaba una excepción que las páginas no capturaban. Aprendí a probar los caminos de error con la base apagada.

**Alejandro Saenz:**  En este hito el reto fue que la base rechazara datos malos aunque el formulario fallara. Revisé cada restricción `CHECK` con un caso que debía fallar y comprobé que fallaba.

## 11. Conclusión

El sistema guarda sus datos en MySQL, aplica las reglas de préstamo dentro de la base, exige sesión y rol en cada página protegida y deja registro de las acciones. Tiene pruebas con resultados que se pueden repetir y un respaldo que se restauró con éxito.

