# Laboratorio #9 – Estructuras de control en PHP

**Desarrollo Web · Módulo III · Unidad II (PHP) · Modalidad individual**

| Dato | Detalle |
| --- | --- |
| Duración estimada | 80 minutos (el trabajo real no debe tomar menos de 60) |
| Herramientas | XAMPP (Apache + PHP 8 o superior), Git, VS Code, cuenta de GitHub |
| Entrega | URL de tu rama en tu fork de GitHub |
| Calificación | Autograde automático sobre 100 puntos (no se guarda en ninguna base de datos externa) |

## 1. ¿De qué trata el laboratorio?

Construirás una sola página, `index.php`, que toma decisiones con PHP: calcula la tarifa de un cine, las notas de un estudiante, el día de la semana, la estación del año y la caja de una tienda. Cada resultado se muestra dentro de una página HTML5 con CSS.

Usarás únicamente lo que ya hemos visto: **HTML5, integración de CSS con HTML, variables, constantes, tipos de datos e introducción a PHP**, más las estructuras de control de este laboratorio: `if / elseif / else`, operador ternario, `switch` y `match`.

### Lo que NO debes usar

Bucles (`for`, `while`, `foreach`), funciones propias (`function`), clases, `include/require`, formularios (`$_GET`, `$_POST`) ni funciones de PHP que no aparezcan en esta guía. El autograde las detecta y lo reporta como observación de integridad.

Funciones permitidas: `number_format()`, `gettype()`, `var_dump()`, `round()` y `define()`.

## 2. Antes de empezar

1. XAMPP instalado y Apache funcionando (lo configuraste en el laboratorio anterior).
2. Git instalado. Comprueba en una terminal: `git --version`.
3. Verifica tu versión de PHP: `php -v` (en Windows, si no reconoce el comando, usa `C:\xampp\php\php.exe -v`). Debe ser **PHP 8.0 o superior**, porque usarás `match`.
4. Cuenta de GitHub con sesión iniciada.

## 3. Parte A – Fork, clon y rama (paso a paso)

Usarás **fork** y no solo clonar: clonar el repositorio del profesor no te da permiso para subir tus cambios, y el fork crea una copia tuya donde se ejecuta tu autograde.

**Paso 1. Fork.** Abre `https://github.com/SarmientoEdu/lab9-estructuras-control-php`, pulsa **Fork** y luego **Create fork**.

**Paso 2. Activa Actions en tu fork.** Entra a la pestaña **Actions** de *tu* fork y pulsa el botón verde *I understand my workflows, go ahead and enable them*. Sin esto no verás el resultado oficial.

**Paso 3. Clona tu fork dentro de `htdocs`.** Abre una terminal en la carpeta `htdocs` de XAMPP (Windows: `C:\xampp\htdocs`):

```
git clone https://github.com/TU_USUARIO/lab9-estructuras-control-php.git
cd lab9-estructuras-control-php
```

**Paso 4. Crea tu rama personal.** El nombre es `lab9-apellido-nombre`, en minúsculas, sin tildes ni espacios (ejemplo: `lab9-perez-ana`):

```
git checkout -b lab9-perez-ana
```

**Paso 5. Identifícate en Git** (usa los mismos datos de tu cuenta de GitHub):

```
git config user.name "Ana Pérez"
git config user.email "tu_correo@ejemplo.com"
```

**Paso 6. Abre el proyecto.** Ejecuta `code .` para abrir VS Code. Inicia Apache desde el panel de XAMPP y visita `http://localhost/lab9-estructuras-control-php/` para ver tu página.

**Paso 7. Primer commit y primer push.**

```
git add .
git commit -m "setup: rama personal creada"
git push -u origin lab9-perez-ana
```

### Regla de commits (parte de la nota)

Haz **un commit por ejercicio**, con el mensaje empezando por el prefijo indicado, y haz `git push` después de cada uno:

| Cuándo | Prefijo del mensaje | Ejemplo |
| --- | --- | --- |
| Parte 0 | `ej0:` | `ej0: datos personales y tabla de tipos` |
| Ejercicio 1 | `ej1:` | `ej1: boleto de cine` |
| Ejercicio 2 | `ej2:` | `ej2: notas con elseif y ternario` |
| Ejercicio 3 | `ej3:` | `ej3: switch de dias` |
| Ejercicio 4 | `ej4:` | `ej4: match de meses` |
| Ejercicio 5 | `ej5:` | `ej5: caja de la tienda` |
| CSS | `css:` | `css: tres formas de integrar estilos` |
| Cierre | `final:` | `final: revision y autograde` |

Comando de cada ciclo: `git add .` → `git commit -m "ejN: ..."` → `git push`.

## 4. Parte B – Tu semilla personal

Todos los valores de tu laboratorio se calculan a partir de una **semilla**: los **últimos 3 dígitos de tu cédula**, escritos como número (si terminan en `007`, tu semilla es `7`). Por eso cada estudiante obtiene resultados distintos y el autograde prueba tu lógica con otras semillas.

### Ejercicio 0 – Datos, tipos y estructura de la página (10 pts) · \~10 min

**0.1** Al inicio de `index.php` define tres constantes (reemplaza con tus datos):

```php
const SEMILLA = 427;
const NOMBRE = "Ana";
const APELLIDO = "Pérez";
```

**0.2** Crea estas variables con exactamente estas fórmulas (`%` es el residuo de la división):

| Variable | Fórmula |
| --- | --- |
| `$nombreCompleto` | `NOMBRE . " " . APELLIDO` |
| `$edad` | `8 + (SEMILLA % 70)` |
| `$dia` | `(SEMILLA % 7) + 1` |
| `$mes` | `(SEMILLA % 12) + 1` |
| `$nota1` | `40 + (SEMILLA % 61)` |
| `$nota2` | `40 + ((SEMILLA * 3) % 61)` |
| `$nota3` | `40 + ((SEMILLA * 7) % 61)` |
| `$monto` | `20 + (SEMILLA % 181)` |
| `$esMiembro` | `(SEMILLA % 2) == 0` |
| `$hora` | `SEMILLA % 24` |
| `$huella` | `(SEMILLA * 13 + 91) % 1000` |
| `$descuento` | `SEMILLA * 0.001` |
| `$vacio` | `null` |

**0.3** En el `<head>`, agrega `<meta name="lab9-huella" content="...">` mostrando el valor de `$huella` con PHP.

**0.4** En `<p id="autor">` escribe ` Autor:  ` seguido de tu nombre completo.

**0.5** Detalle de control: el `id` de la etiqueta `<main>` debe ser `lab9-` seguido de tu apellido en minúsculas, sin tildes y con guiones en lugar de espacios. Ejemplo: apellido «Pérez» → `lab9-perez`; «De León» → `lab9-de-leon`.

**0.6** Completa la tabla `ej0-tipos`: 5 filas dentro de `<tbody>`, con el nombre de la variable (con el `$`) y su tipo obtenido con `gettype()`. Orden obligatorio: `$nombreCompleto`, `$edad`, `$esMiembro`, `$descuento`, `$vacio`.

**0.7** En `<footer id="firma">` escribe: `Lab 9 · Nombre Apellido · Semilla N` (con tus valores, generados con PHP).

> Commit: `ej0: datos personales y tabla de tipos`

### Ejercicio 1 – Boleto de cine (12 pts) · \~10 min

Estructura requerida: `if / elseif / else`.

Define las constantes `PRECIO_NINO = 3.00`, `PRECIO_JOVEN = 4.50`, `PRECIO_ADULTO = 7.00`, `PRECIO_JUBILADO = 3.50`.

| Edad | Categoría | Precio |
| --- | --- | --- |
| menor de 12 | Niño | PRECIO\_NINO |
| 12 a 17 | Joven | PRECIO\_JOVEN |
| 18 a 59 | Adulto | PRECIO\_ADULTO |
| 60 o más | Jubilado | PRECIO\_JUBILADO |

Si `$dia` es 3 (miércoles) el precio final se reduce al **50 %**.

Muestra en `<p id="ej1-res">` exactamente este formato:

`Categoría: Adulto | Precio final: B/. 7.00 | Miércoles 50%: No`

(El precio se muestra con `number_format($precio, 2)`; en la última parte escribe `Sí` o `No`.)

> Commit: `ej1: boleto de cine`

### Ejercicio 2 – Notas (15 pts) · \~10 min

Estructuras requeridas: cadena de `elseif`, operador ternario `? :` y el operador lógico `&&`.

1. `$promedio = ($nota1 + $nota2 + $nota3) / 3`.
2. Letra con `if/elseif/else`: 90 o más = A, 80 o más = B, 70 o más = C, 60 o más = D, menos de 60 = F (compara el promedio **sin redondear**).
3. Estado con **ternario**: `Aprobado` si el promedio es 70 o más; si no, `Reprobado`.
4. Cuadro de honor: `Sí` solo si el promedio es 90 o más **y** las tres notas son 80 o más (usa `&&`); si no, `No`.

Formato en `<p id="ej2-res">`:

`Promedio: 78.33 | Letra: C | Estado: Aprobado | Cuadro de honor: No`

> Commit: `ej2: notas con elseif y ternario`

### Ejercicio 3 – Día de la semana (10 pts) · \~8 min

Estructura requerida: `switch` con al menos 7 `case` y un `default`.

- Primer `switch` sobre `$dia`: 1 = Lunes, 2 = Martes, 3 = Miércoles, 4 = Jueves, 5 = Viernes, 6 = Sábado, 7 = Domingo.
- Segundo `switch` sobre `$dia` con **casos agrupados**: del 1 al 5 es `Laboral`; 6 y 7 es `Fin de semana`. (Pista: varios `case` seguidos comparten un solo `break`.)

Formato en `<p id="ej3-res">`:

`Día: Miércoles | Tipo: Laboral`

> Commit: `ej3: switch de dias`

### Ejercicio 4 – Mes y estación (10 pts) · \~8 min

Estructura requerida: la expresión `match` de PHP 8, al menos **dos veces**.

- Primer `match` sobre `$mes` que devuelva el nombre del mes (Enero ... Diciembre).
- Segundo `match` que devuelva la estación en Panamá: meses 12, 1, 2, 3 y 4 → `Seca`; meses 5 a 11 → `Lluviosa`. (Pista: un brazo del `match` puede agrupar valores separados por coma.)

Formato en `<p id="ej4-res">`:

`Mes: Agosto | Estación: Lluviosa`

> Commit: `ej4: match de meses`

### Ejercicio 5 – Caja de la tienda, reto integrador (18 pts) · \~12 min

Estructuras requeridas: varios `if` / `elseif` y el operador `||`. Define la constante `ITBMS = 0.07`.

Sigue estos pasos **en este orden**:

1. Porcentaje de descuento por monto: 150 o más = 15; 100 o más = 10; 50 o más = 5; menos de 50 = 0.
2. Si `$esMiembro` es verdadero, súmale 5 puntos porcentuales.
3. `$base = $monto - ($monto * $pct / 100)`.
4. Recargo nocturno: si `$hora` es 22 o más **o** menor que 6, aumenta `$base` en 3 %.
5. `$total = $base + ($base * ITBMS)`.

Muestra cuatro párrafos con estos ids y formatos (dinero con 2 decimales):

| Id | Formato |
| --- | --- |
| `ej5-monto` | `Monto de compra: B/. 87.00` |
| `ej5-descuento` | `Descuento aplicado: 5%` |
| `ej5-recargo` | `Recargo nocturno: No` |
| `ej5-total` | `Total a pagar: B/. 88.44` |

> Commit: `ej5: caja de la tienda`

### Parte CSS – Tres formas de integrar estilos (8 pts) · \~7 min

1. **CSS externo:** enlaza `css/estilos.css` con `<link rel="stylesheet" href="css/estilos.css">`.
2. **CSS interno:** agrega un bloque `<style>` en el `<head>` con al menos 2 reglas.
3. **CSS en línea:** agrega un atributo `style="..."` al `<h1>`.
4. En `css/estilos.css` define las clases `.ok` (fondo verde claro) y `.error` (fondo rojo claro).
5. Con PHP, agrega a `<p id="ej2-res" class="resultado ...">` la clase `ok` si el estudiante aprobó o `error` si reprobó (puedes usar el ternario).

> Commit: `css: tres formas de integrar estilos`

## 5. Cierre y entrega (5 min)

1. Ejecuta tu autograde local desde la carpeta del proyecto: `php autograde.php` (Windows: `C:\xampp\php\php.exe autograde.php`). Corrige lo que indique.
2. Haz el commit `final: revision y autograde` y `git push`.
3. En GitHub abre la pestaña **Actions** de tu fork, entra a la última ejecución y revisa el resumen: ese es el resultado oficial.
4. Entrega en la plataforma el URL de tu rama (por ejemplo `https://github.com/TU_USUARIO/lab9-estructuras-control-php/tree/lab9-perez-ana`).

## 6. Rúbrica (100 puntos)

| Criterio | Puntos |
| --- | --- |
| HTML5 semántico (doctype, lang, charset, title, header, main, footer, 6 secciones, tabla con thead/tbody) | 7 |
| CSS integrado (externo, interno, en línea, clases .ok/.error) | 8 |
| Ejercicio 0 – datos y tipos | 10 |
| Ejercicio 1 | 12 |
| Ejercicio 2 | 15 |
| Ejercicio 3 | 10 |
| Ejercicio 4 | 10 |
| Ejercicio 5 | 18 |
| Git: rama correcta, commits por ejercicio, tiempo entre commits | 10 |

En cada ejercicio, 70 % de los puntos corresponde a que la salida sea correcta y 30 % a usar la estructura de control pedida.

## 7. Cómo se califica y por qué importa tu lógica

El autograde ejecuta tu `index.php` **con 15 semillas de prueba** (no solo la tuya) y compara cada resultado. Un programa que solo escribe a mano los valores de tu semilla falla en las demás. Por eso debes usar las variables y las estructuras de control, no resultados fijos.

## 8. Integridad académica

- El trabajo es **individual**. Compartir código o copiarlo de otro compañero es plagio.
- Se revisa el historial de commits: cantidad, mensajes, autor y tiempo transcurrido entre ellos.
- Se detectan estructuras y funciones no vistas en clase, y se compara la similitud entre entregas.
- Si una entrega genera observaciones, el profesor puede pedirte una **defensa oral breve**: explicar tu código y modificar un valor en vivo. Si no puedes explicar lo que entregaste, la nota del laboratorio puede ser anulada.
- Puedes usar la documentación y tus apuntes. Entender cada línea es lo que se evalúa.

## 9. Solución de problemas frecuentes

| Problema | Qué hacer |
| --- | --- |
| `php` no se reconoce como comando | Usa la ruta completa `C:\xampp\php\php.exe` o agrega `C:\xampp\php` a la variable de entorno PATH. |
| La página muestra el código PHP en vez del resultado | Abre la página por `http://localhost/...`, no con doble clic en el archivo. |
| No aparece nada en la pestaña Actions | Verifica que habilitaste Actions en tu fork y que hiciste `git push` de tu rama. |
| `git push` pide configurar la rama | Usa `git push -u origin lab9-apellido-nombre` la primera vez. |
| Error `Parse error` | Falta un `;`, una llave o un `?>`. Revisa la línea que indica PHP. |
| El autograde dice que no lee la SEMILLA | Escríbela como número literal: `const SEMILLA = 427;` (sin comillas). |
