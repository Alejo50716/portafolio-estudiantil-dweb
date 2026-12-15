# Lab 12 – Desarrollo Web: Seguridad SQL, Procedimientos Almacenados e Integración PHP-MySQL

Jul 15, 2025 · @SarmientoEdu

## Datos del Laboratorio

| Campo | Detalle |
| --- | --- |
| **Curso** | Desarrollo Web |
| **Laboratorio** | 12 |
| **Módulo** | IV – Acceso a Base de Datos en PHP |
| **Unidad** | I – MySQL |
| **Temas** | 4.5 Seguridad SQL · 4.6 Procedimientos Almacenados · 4.7 Integración HTML/CSS/PHP/MySQL |
| **Modalidad** | Individual |
| **Duración estimada** | 60–90 minutos |
| **Repo plantilla** | [SarmientoEdu/Lab12-php](https://github.com/SarmientoEdu/Lab12-php) |
| **Rama de trabajo** | `lab12-apellido-nombre` |

## Objetivos de Aprendizaje

Al completar este laboratorio el estudiante será capaz de:

1. Prevenir la inyección SQL utilizando sentencias preparadas (`mysqli` con `prepare/bind_param/execute`) en PHP.
2. Crear y ejecutar procedimientos almacenados en MySQL desde PHP.
3. Construir una mini-aplicación web funcional que integre HTML, CSS, PHP y MySQL en un flujo CRUD completo.

> **Semilla personal.** Todos los datos de entrada de tus ejercicios se generan a partir de los **últimos 3 dígitos de tu cédula**. El autograde ejecuta tu código con múltiples semillas; cualquier resultado escrito a mano o *hardcodeado* será detectado automáticamente.

## Requisitos Previos

### Conocimientos

Antes de iniciar debes haber completado y comprendido:

- Instalación y configuración de XAMPP con PHP y MySQL (temas 4.1–4.2).
- Conexión a MySQL desde PHP usando `mysqli` y manejo de excepciones (tema 4.4.1).
- Operaciones CRUD: SELECT, INSERT, UPDATE, DELETE desde PHP (temas 4.4.2–4.4.5).
- HTML y CSS básico para formularios y tablas.

### Software instalado en tu máquina

| Herramienta | Versión mínima | Verificación |
| --- | --- | --- |
| XAMPP (Apache + MySQL) | 8.x | `http://localhost` responde |
| PHP | 8.0+ | `php -v` en terminal |
| Git | 2.x | `git --version` |
| Navegador web | Cualquier moderno | — |

### Cuenta de GitHub

Debes tener una cuenta activa en GitHub. Haz *fork* del repo plantilla antes de clonar.

## Qué NO Debes Usar

El autograde detecta automáticamente el uso de las siguientes restricciones. Su presencia activa la bandera **ALTA** de observación de plagio/incumplimiento.

| Prohibido | Razón |
| --- | --- |
| PDO (PHP Data Objects) | No visto en el curso; usar `mysqli` |
| Frameworks PHP (Laravel, Symfony, etc.) | Fuera del alcance del módulo |
| Librerías CSS externas (Bootstrap, Tailwind) | El CSS debe ser propio |
| Resultados *hardcodeados* (echo directo del valor esperado) | Invalida la evaluación |
| Modificar `autograde.php` o `.github/workflows/autograde.yml` | Genera bandera automática |
| Código de otro estudiante o copiado de IA sin adaptación | Ver política de integridad académica |
| `$_GET` o `$_POST` sin sanitizar directamente en SQL | Precisamente lo que estás aprendiendo a evitar |

> ✅ **Sí puedes usar:** `mysqli` con sentencias preparadas (`prepare`, `bind_param`, `execute`), procedimientos almacenados de MySQL, HTML5, CSS propio, `mysqli_multi_query` para stored procedures.

## Instrucciones de Git

Sigue cada paso en orden. El autograde verifica la existencia y los tiempos de los commits.

### 1. Fork del repositorio plantilla

1. Entra a [github.com/SarmientoEdu/Lab12-php](https://github.com/SarmientoEdu/Lab12-php).
2. Haz clic en **Fork** → tu copia queda en `github.com/TU_USUARIO/Lab12-php`.

### 2. Habilitar GitHub Actions en tu fork

1. En tu fork, ve a la pestaña **Actions**.
2. Si aparece el aviso de workflows deshabilitados, haz clic en **I understand my workflows, go ahead and enable them**.

### 3. Clonar tu fork

Ejecuta en tu terminal:

```
git clone https://github.com/TU_USUARIO/Lab12-php.git
cd Lab12-php
```

### 4. Configurar identidad de Git

```
git config user.name "Apellido Nombre"
git config user.email "tu@email.com"
```

### 5. Crear la rama de trabajo

```
git checkout -b lab12-apellido-nombre
```

Reemplaza `apellido-nombre` con tu apellido y nombre reales (minúsculas, sin tildes, sin espacios). Ejemplo: `lab12-rodriguez-carlos`.

### 6. Commits por ejercicio

Después de completar cada ejercicio, haz commit con el prefijo indicado:

```
git add ejercicio1/
git commit -m "ej1: sentencias preparadas - apellido nombre"

git add ejercicio2/
git commit -m "ej2: procedimientos almacenados - apellido nombre"

git add ejercicio3/
git commit -m "ej3: aplicacion web integrada - apellido nombre"
```

**Importante:** Debe haber al menos 25 minutos entre el primer y el último commit. Los commits demasiado juntos activan la bandera de plagio.

### 7. Subir evidencia (capturas de pantalla)

Guarda una captura por cada resultado solicitado en la carpeta `evidencias/`:

```
git add evidencias/
git commit -m "evidencias: capturas ejercicios 1-3 - apellido nombre"
```

Formato aceptado: `.png` o `.jpg`, resolución mínima 1280x720 px.

### 8. Push a tu fork

```
git push origin lab12-apellido-nombre
```

### 9. Abrir Pull Request

1. Ve a tu fork en GitHub y haz clic en **Compare & pull request**.
2. Base: `SarmientoEdu/Lab12-php` rama `main`.
3. Título del PR: `Lab12 - Apellido Nombre`.
4. Haz clic en **Create pull request**.

Los PR nunca se fusionan. Solo sirven para entregar y para que el autograde corra.

## Ejercicio 1 – Seguridad contra la Inyección SQL (25 pts)

### Contexto

Un sistema de registro de estudiantes guarda nombres y notas en una tabla MySQL. Tu tarea es demostrar la diferencia entre una consulta **insegura** (concatenación directa) y una **segura** (sentencia preparada), y luego convertir todas las operaciones CRUD al patrón seguro.

### Base de Datos

Ejecuta en phpMyAdmin (o MySQL Workbench) el script `ejercicio1/setup.sql` que ya viene en la plantilla. Crea la tabla `estudiantes` con al menos: `id INT AUTO_INCREMENT PRIMARY KEY`, `nombre VARCHAR(100)`, `nota DECIMAL(5,2)`.

### Tu semilla

Abre `ejercicio1/config_semilla.php` y coloca los últimos 3 dígitos de tu cédula:

```
define('SEMILLA', 123);  // Reemplaza 123 por tus 3 dígitos
```

Esta semilla determina: el nombre de estudiante de prueba, la nota a insertar y el `id` a consultar.

### Archivos a completar

`ejercicio1/inseguro.php` — demuestra la vulnerabilidad (ya viene parcialmente):

- Recibe `$_GET['nombre']` y lo concatena **directamente** en la consulta SQL.
- Imprime los resultados encontrados.
- Agrega el comentario `// INSEGURO: vulnerable a SQLi` en la línea de la consulta.

`ejercicio1/seguro.php` — versión corregida con sentencias preparadas:

```
TODO: Reemplaza la consulta concatenada por mysqli->prepare()
TODO: Usa bind_param() para enlazar el parámetro
TODO: Ejecuta con execute() y obtén los resultados con get_result()
```

`ejercicio1/crud_seguro.php` — implementa las 4 operaciones con sentencias preparadas:

- `insertar_estudiante($conn, $nombre, $nota)` — INSERT con prepare/bind\_param.
- `buscar_por_nombre($conn, $nombre)` — SELECT con prepare/bind\_param.
- `actualizar_nota($conn, $id, $nueva_nota)` — UPDATE con prepare/bind\_param.
- `eliminar_estudiante($conn, $id)` — DELETE con prepare/bind\_param.

### Formato de salida exacto

Al ejecutar `php ejercicio1/crud_seguro.php` desde la terminal (o `autograde.php` llama a las funciones), la salida debe seguir este patrón:

```
[INSERT] Estudiante '{nombre}' con nota {nota} insertado. ID generado: {id}
[SELECT] Encontrado: ID={id} | Nombre={nombre} | Nota={nota}
[UPDATE] Nota de ID={id} actualizada a {nueva_nota}
[DELETE] Estudiante ID={id} eliminado
```

Donde `{nombre}`, `{nota}`, `{id}` y `{nueva_nota}` dependen de tu semilla. Las notas van con 2 decimales.

### Captura de evidencia

Guarda en `evidencias/ej1_resultado.png`:

- Una captura que muestre la ejecución de `crud_seguro.php` en el navegador o terminal, con los 4 mensajes visibles.

### Commit

```
git add ejercicio1/ evidencias/ej1_resultado.png
git commit -m "ej1: sentencias preparadas - apellido nombre"
```

## Ejercicio 2 – Procedimientos Almacenados (25 pts)

### Contexto

Usarás la misma tabla `estudiantes` del ejercicio anterior. Crearás dos procedimientos almacenados en MySQL y los llamarás desde PHP usando `mysqli_multi_query` o `CALL` con sentencias preparadas.

### Script SQL de los procedimientos

Completa `ejercicio2/procedimientos.sql` con dos procedimientos:

**Procedimiento 1 — `sp_insertar_estudiante`**

```
DELIMITER //
CREATE PROCEDURE sp_insertar_estudiante(
    IN p_nombre VARCHAR(100),
    IN p_nota   DECIMAL(5,2)
)
BEGIN
    -- TODO: INSERT en tabla estudiantes con p_nombre y p_nota
END //
DELIMITER ;
```

**Procedimiento 2 — `sp_reporte_aprobados`**

```
DELIMITER //
CREATE PROCEDURE sp_reporte_aprobados(
    IN p_nota_minima DECIMAL(5,2)
)
BEGIN
    -- TODO: SELECT id, nombre, nota de estudiantes WHERE nota >= p_nota_minima
    -- TODO: ORDER BY nota DESC
END //
DELIMITER ;
```

Ejecuta este script en phpMyAdmin antes de continuar.

### Archivo PHP a completar

`ejercicio2/llamar_sp.php`:

```
TODO: Conectar a MySQL (reutiliza la conexión del ejercicio 1)
TODO: Llamar sp_insertar_estudiante con nombre y nota generados por tu semilla
TODO: Llamar sp_reporte_aprobados con nota_minima = 60.00
TODO: Mostrar en tabla HTML los resultados del reporte
```

### Semilla

En `ejercicio2/llamar_sp.php` la semilla determina el nombre y la nota del estudiante a insertar con el procedimiento. Usa la misma `SEMILLA` que en el ejercicio 1.

### Formato de salida exacto

La página HTML debe mostrar:

```
Procedimiento ejecutado: sp_insertar_estudiante('{nombre}', {nota})
```

Y luego una tabla HTML con la clase CSS `tabla-reporte`:

```
| ID | Nombre | Nota |
|----|--------|------|
| ...|  ...   | ...  |
```

Cada fila de la tabla debe tener la clase `fila-aprobado` si nota >= 70, o `fila-minimo` si nota < 70.

### Captura de evidencia

Guarda en `evidencias/ej2_resultado.png`:

- Captura del navegador mostrando la tabla del reporte con al menos 1 fila visible.

### Commit

```
git add ejercicio2/ evidencias/ej2_resultado.png
git commit -m "ej2: procedimientos almacenados - apellido nombre"
```

## Ejercicio 3 – Aplicación Web Integrada HTML/CSS/PHP/MySQL (30 pts)

### Descripción

Construirás una mini-aplicación web de gestión de estudiantes con las siguientes páginas, todas usando sentencias preparadas:

| Página | Archivo | Función |
| --- | --- | --- |
| Listar estudiantes | `ejercicio3/index.php` | Muestra tabla con todos los registros |
| Agregar estudiante | `ejercicio3/agregar.php` | Formulario + procesamiento INSERT |
| Editar estudiante | `ejercicio3/editar.php` | Formulario prellenado + UPDATE |
| Eliminar estudiante | `ejercicio3/eliminar.php` | Confirmación + DELETE |
| Estilos | `ejercicio3/css/estilo.css` | CSS propio, sin frameworks |

### Requerimientos funcionales

**index.php**

- Tabla con columnas: ID, Nombre, Nota, Acciones.
- Columna Acciones con enlaces a `editar.php?id=X` y `eliminar.php?id=X`.
- Enlace para ir a `agregar.php`.
- Clase CSS `nota-alta` en la fila si nota >= 90, `nota-media` si 70 <= nota < 90, `nota-baja` si nota < 70.

**agregar.php**

- Formulario con campos: Nombre (texto, requerido) y Nota (numero, min=0, max=100, requerido).
- Procesa el POST con INSERT usando sentencia preparada.
- Redirige a `index.php` tras insertar exitosamente.
- Valida en PHP que nota este entre 0 y 100; muestra mensaje de error si no.

**editar.php**

- Recibe `id` por GET; carga los datos del estudiante con sentencia preparada.
- Muestra formulario prellenado.
- Procesa POST con UPDATE usando sentencia preparada.
- Redirige a `index.php` tras actualizar.

**eliminar.php**

- Recibe `id` por GET; muestra nombre del estudiante y pide confirmacion.
- Procesa POST con DELETE usando sentencia preparada.
- Redirige a `index.php` tras eliminar.

### Requerimientos de estilo (CSS propio)

`ejercicio3/css/estilo.css` debe incluir al menos:

- Estilo de la tabla: bordes, encabezado con color de fondo distinto al cuerpo, filas alternadas (`:nth-child`).
- Clases `nota-alta`, `nota-media`, `nota-baja` con colores diferenciados (verde/amarillo/rojo o equivalentes).
- Estilo de formularios: campos alineados, botones con color.
- Una fuente del sistema (`font-family: Arial, sans-serif` o similar).

### Semilla en la aplicación

El archivo `ejercicio3/seed_data.php` (ya generado por la plantilla) inserta datos de prueba basados en tu semilla al inicializar la app. No modifiques este archivo.

### Formato de salida del autograde

El autograde verifica:

1. Que `index.php` retorna HTTP 200 y contiene la etiqueta `<table`.
2. Que agregar un estudiante vía POST funciona y aparece en el listado.
3. Que editar cambia el valor en la base de datos.
4. Que eliminar remueve el registro.
5. Que el archivo CSS existe y contiene las clases requeridas.
6. Que no hay concatenacion directa de variables en ninguna consulta SQL de los archivos.

### Capturas de evidencia

Guarda en `evidencias/`:

- `ej3_index.png` — pantalla de listado con al menos 3 estudiantes.
- `ej3_agregar.png` — formulario de agregar visible.
- `ej3_editar.png` — formulario de editar con datos prellenados.

### Commit

```
git add ejercicio3/ evidencias/ej3_index.png evidencias/ej3_agregar.png evidencias/ej3_editar.png
git commit -m "ej3: aplicacion web integrada - apellido nombre"
```

## Rúbrica de Evaluación (100 pts)

| Criterio | Puntos | Descripción |
| --- | --- | --- |
| **Ej1 – Sentencias preparadas** | 25 | CRUD completo con prepare/bind\_param/execute; sin concatenación directa |
| **Ej2 – Procedimientos almacenados** | 25 | Dos stored procedures correctos; llamada desde PHP; tabla HTML con clases CSS |
| **Ej3 – Aplicación web integrada** | 30 | 4 páginas funcionales; CSS propio con clases requeridas; flujo completo |
| **Git y commits** | 10 | Mínimo 3 commits con prefijos correctos; >25 min entre primero y último; nombre de rama correcto |
| **Evidencias (capturas)** | 10 | 4 capturas `.png`/`.jpg` en `evidencias/`; resolución >= 1280x720; nombres exactos |
| **TOTAL** | **100** |  |

> La nota mínima para pasar el job sin que falle es **60/100**. Si el job falla, revisa el Job Summary en la pestaña Actions de tu fork.

### Cómo leer el autograde

1. Abre tu PR en GitHub (el que apunta a `SarmientoEdu/Lab12-php`).
2. Ve a la pestaña **Checks** o haz clic en el ícono junto a tu commit.
3. Haz clic en **autograde** dentro de los checks.
4. En la sección **Summary** verás la tabla con la nota por criterio.
5. Descarga el artifact `resultado_autograde.json` para ver el detalle completo.

El archivo `resultado_autograde.json` tiene esta estructura:

```
{
  "semilla": 123,
  "nota_total": 85,
  "criterios": { ... },
  "observacion_plagio": "NINGUNA",
  "banderas": [],
  "hostname": "DESKTOP-XXXX",
  "timestamp": "2025-07-15 10:30:00"
}
```

Los niveles de observación de plagio son:

| Nivel | Significado |
| --- | --- |
| NINGUNA | Sin indicios detectados |
| BAJA | 1–2 banderas menores; sin acción inmediata |
| MEDIA | 3+ banderas; el profesor revisará en detalle |
| ALTA | Hardcode, funciones no vistas, o autograde modificado; defensa oral obligatoria |

## Integridad Académica

Este laboratorio es **individual**. Al hacer tu Pull Request confirmas que el trabajo es tuyo.

### Está permitido

- Consultar la documentación oficial de PHP y MySQL.
- Buscar ejemplos de sintaxis (asegúrate de entenderlos y adaptarlos).
- Pedir ayuda al profesor sobre conceptos.

### No está permitido

- Copiar código de otro estudiante o de una IA sin comprenderlo y adaptarlo.
- Compartir tu solución antes de la fecha de entrega.
- Modificar `autograde.php` o el workflow `.github/workflows/autograde.yml`.
- Hardcodear resultados (el autograde lo detecta con 15+ semillas distintas).

### Consecuencias

Las banderas del autograde son **indicios, no pruebas**. Si el nivel de observación es MEDIA o ALTA, el profesor realizará una defensa oral breve. Si se confirma deshonestidad académica, la nota del laboratorio será 0 y se reportará al departamento según el reglamento vigente.

## Solución de Problemas Frecuentes

| Síntoma | Causa probable | Solución |
| --- | --- | --- |
| `Call to undefined method mysqli::prepare()` | PHP en modo `mysqli` procedural mezclado con OO | Usa siempre `$conn->prepare()` (OO) o `mysqli_prepare($conn, ...)` (procedural); no mezcles |
| `Warning: mysqli_num_rows() expects parameter 1 to be mysqli_result` | No llamaste `get_result()` después de `execute()` | Agrega `$resultado = $stmt->get_result();` antes de iterar |
| El workflow no corre en mi fork | Actions deshabilitadas | Ve a tu fork → Actions → habilitar workflows |
| `Access denied for user 'root'@'localhost'` | Contraseña incorrecta en la conexión | Verifica las credenciales en `config.php`; en XAMPP por defecto la contraseña es vacía |
| El autograde marca mis resultados como hardcoded | Usaste `echo` con el valor exacto en lugar de calcularlo | El autograde corre con 15 semillas distintas; tu código debe funcionar con cualquiera |
| `CALL sp_insertar_estudiante` da error | El procedimiento no fue creado | Ejecuta `ejercicio2/procedimientos.sql` en phpMyAdmin; verifica con `SHOW PROCEDURE STATUS` |
| Las capturas son rechazadas | Resolución menor a 1280x720 | Usa la captura de pantalla completa o ajusta el zoom del navegador al 100% |
| Commit muy rápido (issue en GitHub) | Todos los commits en menos de 25 min | Trabaja cada ejercicio por separado; el issue es un indicio, no una calificación automática |

> Si tu problema no está en esta tabla, revisa el Job Summary del workflow en la pestaña Actions de tu fork para ver el mensaje de error exacto.
