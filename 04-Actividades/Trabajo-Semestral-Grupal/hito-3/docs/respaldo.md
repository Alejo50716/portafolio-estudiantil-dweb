# Respaldo y restauración de la base de datos · SIGEL (Hito #3)

La base de datos se llama `sigel`. Este documento explica cómo sacar una copia, cómo restaurarla y cómo se probó.

## Qué incluye el respaldo

`mysqldump` genera un archivo `.sql` con:

- Las tablas (`usuarios`, `categorias`, `equipos`, `accesorios`, `prestamos`, `prestamo_accesorio` y `auditoria`) con sus datos.
- Los procedimientos `sp_registrar_prestamo` y `sp_devolver_equipo` (por la opción `--routines`).

El respaldo contiene los hashes de las contraseñas. **No se sube a GitHub** y se guarda fuera del repositorio.

## Cómo sacar un respaldo

Con XAMPP encendido, desde la carpeta del proyecto, con el usuario root local (el usuario `sigel_app` no tiene permisos para `mysqldump`):

```powershell
cmd /c 'C:\xampp\mysql\bin\mysqldump.exe -u root --default-character-set=utf8mb4 --routines --single-transaction sigel > C:\respaldos\sigel_respaldo.sql'
```

Antes de ejecutarlo, crea la carpeta `C:\respaldos` si no existe. El nombre del archivo puede incluir la fecha, por ejemplo `sigel_2026-11-30.sql`.

## Cómo restaurarlo

Restaurar reemplaza las tablas que estén en el archivo. Úsalo solo si de verdad quieres volver a ese estado:

```powershell
cmd /c 'C:\xampp\mysql\bin\mysql.exe -u root --default-character-set=utf8mb4 sigel < C:\respaldos\sigel_respaldo.sql'
```

El respaldo no crea la base, solo sus tablas y procedimientos. Por eso la base `sigel` debe existir antes de restaurar. Si no existe, créala con `sql/schema.sql` y después restaura.

## Cómo se probó

Se hizo el 29/11/2026 con la base `sigel` ya cargada:

1. `mysqldump` generó el archivo de prueba (385 líneas, 7 tablas).
2. El archivo se restauró en una base temporal `sigel_restauracion_prueba`.
3. La base temporal tenía los mismos datos: 3 usuarios, 5 equipos, 2 préstamos y los 2 procedimientos.
4. La base temporal se eliminó después de la prueba.

## Frecuencia sugerida

- Antes de cada entrega o cambio en `sql/`.
- Antes de cualquier prueba que cambie datos reales (por ejemplo, préstamos de prueba).
