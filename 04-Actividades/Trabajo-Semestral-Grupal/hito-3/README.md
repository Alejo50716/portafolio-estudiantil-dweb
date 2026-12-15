# SIGEL · Sistema de Gestión de Préstamos de Equipos del Laboratorio

Equipo 02 · Desarrollo Web · Hito #3 (Persistencia de datos: sistema conectado a MySQL de forma segura)

## Integrantes

| Integrante | Usuario GitHub |
|------------|----------------|
| Ariel Jimenez | [arieljimenezthx-glitch](https://github.com/arieljimenezthx-glitch) |
| Alejandro Saenz | [Alejo50716](https://github.com/Alejo50716) |

La distribución de roles del hito está en `docs/matriz_responsabilidades_hito3.pdf`.

## Descripción

SIGEL reemplaza la hoja de papel con la que hoy se prestan los equipos del laboratorio (osciloscopios, multímetros, kits, routers y laptops). El estudiante solicita el préstamo en línea, el laboratorista sabe quién tiene cada equipo y cuándo debe devolverlo, y el administrador gestiona el inventario y los parámetros de préstamo.

## Requisitos

- PHP 8.2 o superior. Probado con PHP 8.2.12 de XAMPP.
- MySQL o MariaDB (XAMPP). La base `sigel` se crea con los archivos de `sql/`.
- Sin frameworks ni Composer.

## Cómo ejecutar el proyecto

Opción 1: servidor de PHP incluido. Desde la carpeta del proyecto:

```bash
php -S localhost:8000
```

Si PHP está instalado con XAMPP, usa la ruta completa:

```bash
"C:\xampp\php\php.exe" -S localhost:8000
```

Luego abre en el navegador: `http://localhost:8000/index.php?rol=estudiante`

Opción 2: XAMPP con Apache. Copia la carpeta del proyecto a `C:\xampp\htdocs\` y abre `http://localhost/proyecto-semestral-equipo2/index.php?rol=estudiante`

### Roles simulados

El rol se pasa en la dirección con `?rol=`: `estudiante`, `docente`, `laboratorista` o `administrador`. El menú cambia según el rol. Si el valor no es válido, se usa `estudiante`.

### Usuarios de demostración

Para probar el inicio de sesión. La contraseña de las cuatro cuentas es `Demo2026`.

| Correo | Rol |
|--------|-----|
| `demo.estudiante@utp.ac.pa` | Estudiante |
| `demo.docente@utp.ac.pa` | Docente |
| `demo.laboratorista@utp.ac.pa` | Laboratorista |
| `demo.administrador@utp.ac.pa` | Administrador |

## Base de datos

Los préstamos, los equipos, los usuarios y la bitácora viven en MySQL. Los archivos de `sql/` crean la base `sigel`, en este orden:

1. `sql/schema.sql`: tablas, claves primarias y foráneas, restricciones (`CHECK`, `UNIQUE`, `NOT NULL`) y `utf8mb4`.
2. `sql/procedimientos.sql`: `sp_registrar_prestamo` y `sp_devolver_equipo`. Cada uno hace sus cambios en una transacción.
3. `sql/seed.sql`: los registros semilla dictados en clase (equipos, solicitantes y préstamos), categorías, accesorios y las 4 cuentas de demostración.
4. `sql/cambio_requerimiento.sql`: el cambio de requerimiento dictado en clase. Agrega la columna `estado_devolucion` (bueno, dañado o perdido) y actualiza `sp_devolver_equipo`. Se ejecuta después de `seed.sql`.
5. `sql/usuario.sql`: usuario `sigel_app` con solo los privilegios necesarios. Antes de ejecutarlo, cambia la contraseña del placeholder por una propia.

Después copia `config/config.example.php` como `config/config.php` y escribe la misma contraseña. `config/config.php` está en `.gitignore` y no se sube al repositorio.

Con XAMPP encendido, desde la carpeta del proyecto (la primera vez como root local):

```powershell
cmd /c 'C:\xampp\mysql\bin\mysql.exe -u root --default-character-set=utf8mb4 < sql\schema.sql'
```

```powershell
cmd /c 'C:\xampp\mysql\bin\mysql.exe -u root --default-character-set=utf8mb4 < sql\procedimientos.sql'
```

```powershell
cmd /c 'C:\xampp\mysql\bin\mysql.exe -u root --default-character-set=utf8mb4 < sql\seed.sql'
```

```powershell
cmd /c 'C:\xampp\mysql\bin\mysql.exe -u root --default-character-set=utf8mb4 < sql\cambio_requerimiento.sql'
```

Límites conocidos: la cédula y los accesorios se validan en el formulario, pero no se guardan porque el esquema no tiene esas columnas.

## Estructura del proyecto

```
proyecto-semestral-equipo2/
├── index.php
├── login.php
├── registro.php
├── recuperar.php
├── principal_formulario.php
├── principal_listado.php
├── principal_detalle.php
├── principal_eliminar.php
├── procesar_devolucion.php
├── equipos_danados.php
├── secundaria_formulario.php
├── secundaria_eliminar.php
├── panel.php
├── perfil.php
├── procesar_registro.php
├── procesar_login.php
├── procesar_principal.php
├── procesar_secundaria.php
├── includes/
│   ├── encabezado.php
│   ├── menu.php
│   ├── pie.php
│   ├── funciones.php
│   └── .htaccess
├── clases/
│   ├── Conexion.php
│   ├── Validador.php
│   ├── Usuario.php
│   ├── Prestamo.php
│   ├── Equipo.php
│   └── .htaccess
├── sql/                 (esquema, procedimientos, semillas, cambio de requerimiento y usuario de MySQL)
├── config/
│   ├── .htaccess
│   ├── config.example.php
│   └── datos_demo.php
├── css/
├── img/
└── docs/
```

## Páginas

| Archivo | Pantalla | Roles |
|---------|----------|-------|
| `index.php` | Inicio con accesos por rol y reglas de préstamo | Todos |
| `login.php` | Inicio de sesión | Todos |
| `registro.php` | Registro de estudiante | Estudiante |
| `recuperar.php` | Recuperación de contraseña (maqueta) | Todos |
| `principal_formulario.php` | Solicitar préstamo | Estudiante, docente, laboratorista |
| `principal_listado.php` | Listado de préstamos con búsqueda, filtros y paginación | Docente, laboratorista, administrador |
| `principal_detalle.php` | Detalle del préstamo (maqueta) | Laboratorista |
| `principal_eliminar.php` | Eliminar un préstamo con confirmación | Administrador |
| `secundaria_formulario.php` | Registro, edición y listado de equipos | Administrador |
| `secundaria_eliminar.php` | Eliminar un equipo con confirmación (no se elimina si tiene préstamos) | Administrador |
| `equipos_danados.php` | Equipos en reparación con su último solicitante | Laboratorista, administrador |
| `panel.php` | Panel de administración con resumen | Administrador |
| `perfil.php` | Perfil del estudiante (maqueta) | Estudiante |

Las pantallas de recuperación, detalle y perfil todavía muestran datos de la maqueta.

## Formularios y procesamiento

| Formulario | Método | Script | Qué valida |
|------------|--------|--------|------------|
| Registro de estudiante | POST | `procesar_registro.php` | Campos obligatorios, cédula, correo institucional, teléfono, carrera de lista blanca, fecha de nacimiento en dd/mm/aaaa, contraseña con `password_hash()` |
| Inicio de sesión | POST | `procesar_login.php` | Correo institucional, contraseña verificada con `password_verify()`, rol de lista blanca |
| Solicitar préstamo | POST | `procesar_principal.php` | Sesión iniciada; el préstamo solo puede ser a nombre de la propia cuenta. Cédula, correo, equipo de la base, equipo en reparación, equipo ya prestado, fechas en dd/mm/aaaa (devolución de 0 a 3 días). El procedimiento `sp_registrar_prestamo` vuelve a revisar las reglas (vencido, límite de 3 equipos) dentro de una transacción |
| Registrar devolución | POST | `procesar_devolucion.php` | Sesión de laboratorista o administrador. Estado `Bueno`, `Dañado` o `Perdido`; si no es `Bueno`, el equipo queda en reparación (`sp_devolver_equipo`) |
| Registro de equipo | POST | `procesar_secundaria.php` | Código único, categoría de lista blanca, fecha de adquisición en dd/mm/aaaa, enlace al manual |
| Eliminar equipo | POST | `secundaria_eliminar.php` | Solo administrador; pide confirmación; no elimina un equipo con préstamos |
| Eliminar préstamo | POST | `principal_eliminar.php` | Solo administrador; pide confirmación |
| Búsqueda de préstamos | GET | `principal_listado.php` | Estudiante o código de inventario |
| Filtro de préstamos | GET | `principal_listado.php` | Estado y rango de fechas en dd/mm/aaaa |
| Paginación | GET | `principal_listado.php?pagina=N` | 5 préstamos por página; números inválidos o fuera de rango caen en una página válida |

## Datos de demostración

`config/datos_demo.php` queda solo para las pantallas de maqueta. Los datos reales están en MySQL, creados con `sql/seed.sql`. La solicitud de préstamo, el listado, los equipos dañados y el inventario leen la base de datos.

## Reglas de préstamo

- Máximo 3 equipos prestados a la vez. Un kit cuenta como 1; los cables y accesorios no cuentan.
- Cada préstamo dura máximo 3 días. Se puede devolver el mismo día del préstamo.
- Quien tenga un préstamo vencido no puede solicitar otro hasta devolverlo.
- `RED-50205` (Router 1941) está en reparación en la base: no se puede solicitar y el sistema responde "Equipo no disponible.".
- Un equipo que ya está prestado no se puede volver a solicitar.

Los límites de equipos y de vencidos se revisan en la base, dentro de `sp_registrar_prestamo`.

## Seguridad

- Toda salida en pantalla pasa por `escapar()`, que usa `htmlspecialchars()`.
- Las contraseñas se guardan solo como hash con `password_hash()` y se verifican con `password_verify()`. Nunca se muestran.
- Los archivos de `includes/` y `clases/` tienen una guarda y un `.htaccess` que bloquea el acceso directo. La guarda funciona también con `php -S`; el `.htaccess` solo con Apache.
- Todos los campos se validan en el servidor. Los `select` se validan contra listas blancas.
- Las consultas usan sentencias preparadas (PDO con `ATTR_EMULATE_PREPARES` apagado). Ningún dato del usuario se pega dentro del SQL.
- Las páginas con datos de la base exigen sesión y rol con `requerir_sesion()`. Sin sesión se envía a `login.php`; con un rol que no corresponde responde 403.
- La aplicación se conecta con el usuario `sigel_app`, nunca con root. Su contraseña solo está en `config/config.php`, fuera del repositorio.
- Los inicios de sesión y los cambios de inserción, actualización y eliminación quedan en la tabla `auditoria`.
- Los errores de MySQL se registran en el servidor. Al usuario solo se muestran mensajes genéricos o los que lanzan los procedimientos.

## Clases

En `clases/`: `Conexion` (conexión PDO centralizada, con excepciones), `Validador` (reglas reutilizables), `Usuario` (correo, rol y verificación de contraseña), `Prestamo` (código, correo, fechas y estado) y `Equipo` (código, nombre, categoría y reparación). Las clases tienen propiedades privadas, constructor y métodos get y set con validación. Las usan `procesar_login.php` y `procesar_principal.php`.

## Funciones propias

En `includes/funciones.php`: `limpiar()`, `escapar()`, `redirigir()`, `obtener_rol()`, `formatear_fecha()`, `mostrar_errores()`, `fecha_iso()`, `requerir_sesion()` y `registrar_auditoria()`.

## Pruebas y trazabilidad

- `docs/pruebas_seguridad.md`: 64 casos de prueba (seguridad, funciones, CRUD y cambio de requerimiento) con su resultado. Las capturas del navegador están en `docs/capturas_hito3/`; no todos los casos tienen captura.
- `docs/respaldo.md`: procedimiento de respaldo y restauración con `mysqldump`, probado con una restauración.
- `docs/trazabilidad.md`: matriz que relaciona cada requerimiento funcional de la propuesta con su archivo y su prueba (Hito #2).

## Documentos

- `docs/informe_final.pdf`: informe técnico del Hito #3.
- `docs/pruebas_seguridad.pdf`: plan de pruebas del Hito #3.
- `docs/respaldo.pdf`: respaldo y restauración.
- `docs/diagrama_er.png`: diagrama entidad-relación exportado desde MySQL Workbench.
- `docs/SIGEL_Hito3_presentacion.pptx`: presentación del Hito #3.
- `docs/matriz_responsabilidades_hito3.pdf`: tareas del Hito #3 con responsable, revisor, fecha y estado.
- `docs/propuesta.pdf`: propuesta del sistema.
- `docs/wireframes.pdf`: wireframes de las 10 pantallas, versiones móviles y flujo por rol.
- `docs/guia_estilo.pdf`: paleta, tipografías, componentes y contraste.
- `docs/matriz_responsabilidades.pdf`: tareas del Hito #2 con responsable, revisor, fecha y estado.
- `docs/usabilidad.pdf`: resultados de la prueba de usabilidad del 20/10/2026.
- `docs/bitacora.md`: bitácora de las sesiones de trabajo.

Las capturas de validación W3C del Hito #1 están en `docs/capturas_w3c/`.

## Declaración de herramientas

- Editor: Visual Studio Code. Navegador: Google Chrome. Control de versiones: Git y GitHub.
- Servidor local: XAMPP con PHP 8.2.12. Base de datos: MariaDB de XAMPP; diagrama ER con MySQL Workbench 8.0.
- Validadores (Hito #1): W3C Nu HTML Checker y W3C CSS Validation Service.
- Inteligencia artificial: se usó Claude  para tener una organización progresiva del trabajo, revisar la ortografía.
