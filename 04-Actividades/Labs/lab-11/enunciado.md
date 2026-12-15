# Lab 11 – Acceso a Base de Datos en PHP

## Información del Laboratorio

| Campo | Detalle |
| --- | --- |
| **Curso** | Desarrollo Web |
| **Módulo** | IV – Acceso a Base de Datos en PHP |
| **Laboratorio** | Lab 11 |
| **Repo base** | `https://github.com/SarmientoEdu/Lab11-php` |
| **Rama** | `lab11-apellido-nombre` |
| **Duración** | 60–90 minutos |
| **Modalidad** | Individual |
| **Tecnología** | PHP 8+, XAMPP, PhpMyAdmin |

## Objetivos

Al finalizar este taller el estudiante será capaz de:

1. Crear y diseñar una base de datos relacional en MySQL usando PhpMyAdmin.
2. Conectar una aplicación PHP a MySQL mediante PDO con manejo de excepciones.
3. Implementar las operaciones CRUD (SELECT, INSERT, UPDATE, DELETE) desde PHP.
4. Separar la capa de acceso a datos usando clases PHP (POO básica ya vista).
5. Personalizar la lógica con una semilla derivada de su cédula para producir datos únicos.

## Requisitos Previos

Antes de comenzar, verifica que tienes:

- **XAMPP** instalado y funcionando (Apache + MySQL activos en el Panel de Control de XAMPP).
- **PHP 8+** disponible (el que trae XAMPP).
- Conocimientos de PHP vistos en clase: variables, funciones, estructuras de control, formularios, POO básica (clases, objetos, constructores, `include`/`require`).
- Una cuenta de **GitHub** con acceso a Internet.
- **Git** instalado y accesible desde la terminal/cmd.
- Haber leído todo este documento antes de escribir código.

## Restricciones (Qué NO usar)

> ⚠️ El autograde penaliza automáticamente el uso de cualquiera de los siguientes elementos.

| ❌ Prohibido | Motivo |
| --- | --- |
| `mysqli_*` (API procedural) | Solo se permite PDO orientado a objetos |
| Frameworks de PHP (Laravel, Symfony, CodeIgniter, etc.) | No vistos en el curso |
| ORMs (Eloquent, Doctrine) | No vistos en el curso |
| Valores hardcodeados que ignoren la semilla | Se detecta con 15+ semillas en el autograde |
| Modificar `autograde.php` o `.github/workflows/autograde.yml` | El workflow descarga la versión oficial y compara |
| `eval()`, `exec()`, `shell_exec()` u otras ejecuciones de sistema | Riesgo de seguridad |
| Librerías externas no incluidas en XAMPP | El entorno de prueba no las tiene |

> 💡 **Sí puedes usar:** PDO, clases PHP, `include`/`require`, HTML, CSS inline o en `<style>`, y todo lo visto en clase hasta el Módulo III.

## Configuración de Git y Flujo de Entrega

### Paso 1 — Fork del repositorio

1. Ve a `https://github.com/SarmientoEdu/Lab11-php`.
2. Haz clic en **Fork** → **Create fork**.
3. El fork quedará en `https://github.com/TU-USUARIO/Lab11-php`.

### Paso 2 — Habilitar GitHub Actions en tu fork

1. En tu fork, ve a la pestaña **Actions**.
2. Si aparece el aviso de workflows deshabilitados, haz clic en **I understand my workflows, go ahead and enable them**.

### Paso 3 — Clonar y configurar identidad

```
git clone https://github.com/TU-USUARIO/Lab11-php.git
cd Lab11-php
git config user.name  "Apellido Nombre"
git config user.email "tu@email.com"
```

### Paso 4 — Crear tu rama de trabajo

```
git checkout -b lab11-apellido-nombre
```

### Paso 5 — Commits por ejercicio (prefijos obligatorios)

Al terminar cada ejercicio: `git add .` y luego:

```
git commit -m "ej1: crear base de datos y tabla productos"
git commit -m "ej2: insert datos con semilla"
git commit -m "ej3: select y listado HTML"
git commit -m "ej4: update precio"
git commit -m "ej5: delete y confirmacion"
```

El autograde exige al menos 25 minutos entre el primer y el último commit. Commits muy juntos generan una alerta automática en el PR.

### Paso 6 — Capturas de pantalla (obligatorias)

Guarda una captura por ejercicio en la carpeta `capturas/` con nombre `ej1.png`, `ej2.png`, etc. Resolución mínima 800x600 px, formato PNG o JPG, con tu nombre y semilla visibles en pantalla. Súbelas en el commit de cada ejercicio.

### Paso 7 — Push y Pull Request

```
git push origin lab11-apellido-nombre
```

Luego en GitHub: **Compare and pull request** → base `SarmientoEdu/Lab11-php:main` → título `[Lab11] Apellido Nombre - Cedula` → **Create Pull Request**.

El PR nunca se fusiona; es el mecanismo de entrega. El autograde corre automáticamente al abrir el PR y en cada push posterior.

## Ejercicios

> Todos los ejercicios trabajan sobre la **misma base de datos** que creas en el Ejercicio 1. Tu semilla (últimos 3 dígitos de tu cédula) controla los valores iniciales.

---

### Ejercicio 1 — Diseño y creación de la base de datos (20 pts)

**Archivo a crear:** `ej1_crear_bd.php`

Usando **PhpMyAdmin** (o sentencias SQL ejecutadas desde PHP), crea:

- Base de datos llamada `tienda_lab11`.
- Tabla `productos` con las columnas:

| Columna | Tipo | Restricciones |
| --- | --- | --- |
| `id` | INT | PRIMARY KEY, AUTO\_INCREMENT |
| `nombre` | VARCHAR(100) | NOT NULL |
| `precio` | DECIMAL(10,2) | NOT NULL |
| `stock` | INT | NOT NULL, DEFAULT 0 |
| `semilla` | INT | NOT NULL |

El archivo `ej1_crear_bd.php` debe conectarse a MySQL via PDO, crear la base de datos y la tabla si no existen, e imprimir en HTML:

```
Base de datos: tienda_lab11
Tabla: productos
Estado: Creada correctamente
Semilla usada: [tu semilla]
Ejecutado en: [nombre de la computadora] - [YYYY-MM-DD HH:MM:SS]
```

**Cómo calcular los datos de tu semilla:**

- Número de productos a insertar en Ej2: `(semilla % 5) + 3` (entre 3 y 7 productos).
- Precio base del primer producto: `semilla * 1.5` redondeado a 2 decimales.

**Commit:** `ej1: crear base de datos y tabla productos` **Captura:** `capturas/ej1.png` mostrando la salida HTML en el navegador.

---

### Ejercicio 2 — Insertar datos (20 pts)

**Archivo a crear:** `ej2_insertar.php`

Inserta en la tabla `productos` exactamente `(semilla % 5) + 3` filas con los siguientes datos calculados a partir de tu semilla:

- `nombre`: `"Producto_" . ($semilla * ($i + 1))` donde `$i` va de 0 al total-1.
- `precio`: `round($semilla * 1.5 + $i * 3.75, 2)`.
- `stock`: `($semilla + $i * 7) % 50 + 1`.
- `semilla`: tu semilla.

Usa una **sentencia preparada PDO** (`prepare` + `execute`) dentro de un bloque `try/catch`. Muestra en HTML una tabla con los registros insertados:

```html
<h2>Productos insertados</h2>
<table border="1">
  <tr><th>ID</th><th>Nombre</th><th>Precio</th><th>Stock</th></tr>
  <tr><td>1</td><td>Producto_823</td><td>1234.50</td><td>23</td></tr>
  ...
</table>
<p>Total insertado: N registros</p>
<p>Ejecutado en: [computadora] - [YYYY-MM-DD HH:MM:SS]</p>
```

**Commit:** `ej2: insert datos con semilla` **Captura:** `capturas/ej2.png`.

---

### Ejercicio 3 — Seleccionar y mostrar datos (20 pts)

**Archivo a crear:** `ej3_listar.php`

Consulta todos los productos de la tabla `productos` donde `semilla = [tu semilla]`, ordena por `precio ASC` y muéstralos en una tabla HTML con estilos básicos (cabecera con color de fondo, filas alternas). Al final muestra el precio promedio y el stock total:

```
Total de productos: N
Precio promedio: B/. XXXX.XX
Stock total: NNN unidades
Ejecutado en: [computadora] - [YYYY-MM-DD HH:MM:SS]
```

- El precio promedio se calcula en PHP (no en SQL) con la función `array_sum` y `count`.
- Usa `fetchAll(PDO::FETCH_ASSOC)` para obtener los datos.

**Commit:** `ej3: select y listado HTML` **Captura:** `capturas/ej3.png`.

---

### Ejercicio 4 — Actualizar datos (20 pts)

**Archivo a crear:** `ej4_actualizar.php`

Actualiza el precio de **todos** los productos de tu semilla aplicando un incremento porcentual calculado así:

```
porcentaje = (semilla % 20) + 5    // entre 5% y 24%
nuevo_precio = precio_actual * (1 + porcentaje / 100)
```

Usa una sentencia preparada PDO. Muestra en HTML una tabla comparativa antes/después:

```
Incremento aplicado: XX%

| Nombre | Precio anterior | Precio nuevo |
|--------|----------------|---------------|
| ...    | B/. XXXX.XX    | B/. XXXX.XX   |

Total filas actualizadas: N
Ejecutado en: [computadora] - [YYYY-MM-DD HH:MM:SS]
```

**Commit:** `ej4: update precio con porcentaje` **Captura:** `capturas/ej4.png`.

---

### Ejercicio 5 — Eliminar datos y confirmación (20 pts)

**Archivo a crear:** `ej5_eliminar.php`

Elimina los productos cuyo `stock` sea **menor** a `(semilla % 10) + 1` (un umbral calculado por semilla). Muestra:

```
Umbral de stock: N

Productos eliminados:
| ID | Nombre | Stock |
|----|--------|-------|
| .. | ...    | N     |

Total eliminados: N
Productos restantes: N
Ejecutado en: [computadora] - [YYYY-MM-DD HH:MM:SS]
```

Si no hay productos por eliminar, imprime: `No hay productos con stock menor a N`.

Usa sentencia preparada. Primero haz `SELECT` para saber qué se va a borrar, luego `DELETE`, y verifica con un `SELECT COUNT(*)` final.

**Commit:** `ej5: delete por umbral de stock` **Captura:** `capturas/ej5.png`.

## Formato de Salida Exacto

El autograde compara tu salida con la salida de referencia usando tolerancia de ±0.01 en valores monetarios. Respeta mayúsculas, tildes, dos puntos y el formato `B/. XXXX.XX`.

**Semilla de ejemplo: 823**

Ej1 esperado:

```
Base de datos: tienda_lab11
Tabla: productos
Estado: Creada correctamente
Semilla usada: 823
```

Ej2: 6 productos (`823 % 5 + 3 = 6`), precio inicial `823 * 1.5 = 1234.50`.

Ej3 — precio promedio calculado en PHP sobre los valores actuales, formato `B/. XXXX.XX`.

Ej4 — porcentaje `823 % 20 + 5 = 18%`.

Ej5 — umbral `823 % 10 + 1 = 4` (elimina productos con stock menor a 4).

## Rúbrica (100 puntos)

| Criterio | Pts | Descripción |
| --- | --- | --- |
| **Ej1 — Crear BD** | 20 | BD y tabla creadas; salida exacta; semilla visible; captura presente |
| **Ej2 — INSERT** | 20 | N filas correctas según semilla; sentencia preparada PDO; salida HTML |
| **Ej3 — SELECT** | 20 | Listado correcto ordenado; promedio y stock calculados en PHP; estilos básicos |
| **Ej4 — UPDATE** | 20 | Porcentaje correcto; tabla antes/después; filas actualizadas |
| **Ej5 — DELETE** | 20 | Umbral correcto; productos eliminados mostrados; conteo final |
| **Git** | Incluido | Mín. 5 commits con prefijos; ≥25 min entre primero y último; identidad configurada |
| **Capturas** | Incluido | 5 capturas en `capturas/`, resolución ≥800×600 |

La nota final la asigna automáticamente el autograde. Cualquier criterio que no pase se descuenta proporcionalmente. El job falla (marca ❌) si la nota es menor a 60.

> **Nota sobre integridad:** El autograde ejecuta tu código con 15 semillas distintas. Si tus valores no cambian con la semilla, el sistema detecta hardcode y baja la nota.

## Cómo Leer el Autograde

Cuando abras o actualices tu PR, GitHub Actions ejecuta el autograde automáticamente. Para ver los resultados:

1. Ve a tu PR → pestaña **Checks** → haz clic en **autograde**.
2. Busca la sección **Summary** (ícono de hoja) → ahí está tu nota y los detalles.
3. También hay un **artifact** adjunto (`resultado_autograde.json`) que puedes descargar.

### Qué significa cada campo del resultado

| Campo | Significado |
| --- | --- |
| `nota_total` | Tu calificación sobre 100 |
| `ejercicios` | Desglose por ejercicio |
| `observacion_plagio` | NINGUNA / BAJA / MEDIA / ALTA |
| `banderas` | Razones de la observación (son indicios, no pruebas) |
| `computadora` | Nombre del equipo donde se ejecutó |
| `fecha_ejecucion` | Fecha y hora de la ejecución |

### Observación de plagio (indicios, no pruebas)

El autograde puede mostrar una observación de plagio. Esta observación **NO** es automáticamente una acusación; el profesor la evalúa con criterio pedagógico. Las banderas posibles son:

- **hardcode**: valores fijos que no cambian con la semilla.
- **estructura\_no\_vista**: uso de funciones o estructuras no vistas en clase.
- **commits\_insuficientes**: menos de 2 commits o todos juntos (< 25 min total).
- **tiempo\_sospechoso**: tiempo entre commits menor al mínimo estimado por ejercicio.
- **autor\_multiple**: más de una identidad Git en los commits.
- **control\_ausente**: falta el nombre de la computadora o la fecha/hora en la salida.
- **autograde\_modificado**: el archivo `autograde.php` o el workflow fueron alterados.

> Si tu nota es 0 y hay un error de PHP, revisa los logs en la pestaña Checks → ver el output completo del job.

## Integridad Académica

Este taller es individual. Al subir tu PR confirmas que:

1. El código fue escrito por ti.
2. No compartiste tu solución con otros compañeros antes de la fecha límite.
3. No usaste soluciones de talleres anteriores de otros estudiantes.
4. Entiendes que el autograde corre tu código con 15 semillas distintas y detecta valores hardcodeados.
5. Aceptas que una observación de plagio MEDIA o ALTA puede resultar en una defensa oral o en una calificación de 0.

> El profesor puede solicitar una **defensa oral** de tu solución en cualquier momento. Durante la defensa se te pedirá explicar cualquier parte de tu código. Si no puedes explicarlo, se aplicarán las sanciones del reglamento de la universidad.

## Solución de Problemas

| Síntoma | Causa probable | Solución |
| --- | --- | --- |
| `SQLSTATE[HY000]: Access denied` | Credenciales incorrectas de MySQL | Verifica usuario `root` sin contraseña en XAMPP local |
| `Class 'PDO' not found` | PDO no habilitado | Descomenta `extension=pdo_mysql` en `php.ini` y reinicia Apache |
| El autograde da 0 en todos los ejercicios | Error de PHP que aborta | Ve a Checks → job → output completo; busca el mensaje de error |
| `Could not find driver` | Driver PDO MySQL deshabilitado | Igual que arriba: `extension=pdo_mysql` en `php.ini` |
| Workflow no se ejecuta en el fork | Actions deshabilitadas | Ir a tu fork → Actions → Enable workflows |
| Captura no encontrada | Nombre de archivo incorrecto | Deben llamarse exactamente `ej1.png` ... `ej5.png` en la carpeta `capturas/` |
| Observación ALTA por `autor_multiple` | Commits con emails distintos | `git config user.email` debe ser siempre el mismo; corrige antes del push |

> Si el problema persiste después de revisar esta tabla, copia el mensaje de error completo y consulta a tu profesor en clase.
