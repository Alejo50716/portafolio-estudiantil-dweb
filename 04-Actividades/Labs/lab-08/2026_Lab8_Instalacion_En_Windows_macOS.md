# Guía de instalación: servidor web, PHP y base de datos

**Laboratorio #8 · Etapa 1 · Punto 3.6**

Objetivo: tener en tu computadora **Apache + PHP 8.1 o superior + MariaDB/MySQL + phpMyAdmin**.

> Descarga **siempre desde el sitio oficial**. Los sitios de terceros suelen empaquetar publicidad o programas no deseados.

---

## Parte A: Windows (XAMPP)

### A.1 Descargar

1. Entra a **https://www.apachefriends.org/download.html**
2. Elige el instalador de **Windows** cuya versión de PHP sea **8.1 o superior** (el número de versión de XAMPP coincide con el de PHP; por ejemplo, XAMPP 8.2.x trae PHP 8.2.x).
3. Guarda el archivo `.exe` (unos 150 MB).

### A.2 Instalar

1. Ejecuta el instalador. Si Windows muestra una advertencia del **Control de cuentas de usuario**, acéptala.
2. Si aparece un aviso sobre el antivirus o sobre UAC, pulsa **OK** y continúa.
3. En la pantalla de componentes deja los valores por defecto. Como mínimo necesitas **Apache, MySQL, PHP y phpMyAdmin**.
4. En la carpeta de instalación usa **`C:\xampp`**. **No** instales en `C:\Program Files`: Windows restringe permisos y causa errores.
5. Cuando termine, deja marcada la opción de abrir el **Panel de control de XAMPP**.
6. Si el Firewall de Windows pregunta, pulsa **Permitir acceso** (redes privadas) para Apache y MySQL.

### A.3 Iniciar los servicios

1. En el Panel de control de XAMPP pulsa **Start** junto a **Apache** y junto a **MySQL**.
2. Los dos nombres deben ponerse en **verde** y mostrar sus puertos (normalmente Apache `80, 443` y MySQL `3306`).
3. Abre en el navegador **http://localhost**. Debes ver la página de bienvenida de XAMPP.
4. Abre **http://localhost/phpmyadmin**. Debes ver phpMyAdmin (usuario `root`, **sin contraseña** por defecto).

### A.4 Verificar PHP en la terminal (agregar al PATH)

1. Abre **PowerShell** y escribe `php -v`.
2. Si responde con la versión, listo. Si dice que `php` no se reconoce, agrega PHP al PATH:
   1. Presiona la tecla Windows y busca **Editar las variables de entorno del sistema**.
   2. Pulsa **Variables de entorno**.
   3. En **Variables del usuario**, selecciona `Path` → **Editar** → **Nuevo** y escribe `C:\xampp\php`.
   4. Acepta todo y **cierra y abre una terminal nueva**.
   5. Vuelve a probar `php -v`.
3. Anota la versión que muestra: la necesitas en `evidencias/instalacion.md`.

### A.5 Colocar tu repositorio donde Apache pueda servirlo

1. Cierra tu editor.
2. Corta y pega la carpeta completa de tu repositorio dentro de **`C:\xampp\htdocs\`**.
3. Vuelve a abrirla en VS Code desde esa nueva ubicación (Git sigue funcionando igual).
4. Prueba en el navegador: `http://localhost/NOMBRE-DE-TU-CARPETA/public/` (cuando ya exista `entorno.php`, será `.../public/entorno.php`).

### A.6 Valores para `config/db.php` en XAMPP

```php
return [
    'host' => '127.0.0.1',
    'user' => 'root',
    'pass' => '',        // vacío por defecto en XAMPP
    'name' => 'lab8_web',
    'port' => 3306,
];
```

### A.7 Problemas frecuentes en Windows

| Síntoma | Causa probable | Solución |
|---|---|---|
| Apache no inicia (el puerto 80 aparece ocupado) | Skype, IIS, VMware u otro programa usa el puerto 80 | En el panel, **Config → Apache (httpd.conf)**: cambia `Listen 80` por `Listen 8080` y `ServerName localhost:80` por `localhost:8080`. Reinicia Apache y entra por `http://localhost:8080` |
| Apache no inicia por el puerto 443 | Otro programa usa el 443 | En **Config → Apache (httpd-ssl.conf)** cambia `Listen 443` por `Listen 4433` |
| MySQL no inicia (puerto 3306 ocupado) | Otro MySQL instalado | Detén el otro servicio o cambia el puerto de XAMPP en `my.ini` y ajusta `'port'` en `config/db.php` |
| MySQL se detiene solo | Datos corruptos tras cerrar mal el equipo | Mira el **Logs** del panel y pide ayuda al docente antes de borrar nada |
| `php` no se reconoce | PHP no está en el PATH | Repite el paso A.4 |
| Los permisos fallan al guardar archivos | Instalaste en `Program Files` | Reinstala en `C:\xampp` |

> Si cambiaste el puerto de Apache, **anótalo en `instalacion.md`** (campo "Puerto del servidor web") y úsalo en las URLs, por ejemplo `http://localhost:8080/...`.

---

## Parte B: macOS (MAMP)

En macOS recomendamos **MAMP** porque funciona tanto en Mac con chip Intel como en Apple Silicon (M1, M2, M3…).

### B.1 Descargar e instalar

1. Entra a **https://www.mamp.info/en/downloads/** y descarga **MAMP & MAMP PRO** (la versión gratuita es **MAMP**).
2. Abre el `.pkg`, sigue el asistente y acepta los valores por defecto. Se instala en `/Applications/MAMP`.
3. Abre **MAMP** (no MAMP PRO). Si macOS pide confirmación por ser una app descargada de internet, pulsa **Abrir**.

### B.2 Elegir PHP 8.1 o superior

1. En MAMP abre **Preferences** (Cmd + ,) → pestaña **PHP**.
2. Selecciona una versión de PHP **8.1 o superior** y pulsa **OK**.

### B.3 Iniciar los servicios

1. Pulsa **Start**. Los indicadores de Apache y MySQL deben ponerse en verde.
2. Se abre la página de inicio de MAMP. Por defecto MAMP usa estos **puertos**:
   - Apache: **8888**
   - MySQL: **8889**
3. Abre **http://localhost:8888/phpMyAdmin/**. Si pide credenciales: usuario `root`, contraseña `root`.

### B.4 Verificar PHP en la terminal

MAMP no agrega PHP al PATH. Ejecútalo con su ruta completa (ajusta el número de versión a la que elegiste):

```bash
/Applications/MAMP/bin/php/php8.3.x/bin/php -v
```

(Escribe `ls /Applications/MAMP/bin/php/` para ver cómo se llama tu carpeta.) Para usar solo `php`, agrega esta línea al final de `~/.zshrc` y abre una terminal nueva:

```bash
export PATH="/Applications/MAMP/bin/php/php8.3.x/bin:$PATH"
```

### B.5 Colocar tu repositorio en la carpeta del servidor

1. Mueve la carpeta de tu repositorio a **`/Applications/MAMP/htdocs/`**.
2. Ábrela de nuevo en VS Code desde ahí.
3. Prueba: `http://localhost:8888/NOMBRE-DE-TU-CARPETA/public/`.

### B.6 Valores para `config/db.php` en MAMP

```php
return [
    'host' => '127.0.0.1',
    'user' => 'root',
    'pass' => 'root',    // en MAMP la contraseña por defecto es root
    'name' => 'lab8_web',
    'port' => 8889,      // puerto de MySQL en MAMP
];
```

### B.7 Problemas frecuentes en macOS

| Síntoma | Solución |
|---|---|
| macOS bloquea la app | Ve a **Ajustes del Sistema → Privacidad y seguridad** y pulsa **Abrir de todos modos** |
| Un servicio no se pone en verde | Algún programa usa ese puerto; en MAMP → Preferences → **Ports**, cambia el puerto |
| `php: command not found` | Usa la ruta completa de MAMP o agrega el PATH (paso B.4) |
| `mysqli` no aparece en `phpinfo()` | Revisa que elegiste una versión de PHP de MAMP (no la de macOS) |

---

## Parte C: Verificación final (todos los sistemas)

Antes de pasar al paso 1.2 del laboratorio, confirma estas cinco cosas:

- [ ] Apache y MySQL aparecen **iniciados**.
- [ ] `php -v` muestra una versión **8.1 o superior**.
- [ ] Puedes abrir phpMyAdmin en el navegador.
- [ ] Tu repositorio está dentro de `htdocs`.
- [ ] Puedes abrir un archivo PHP de tu repositorio en el navegador, desde `localhost`.

### Captura `phpinfo.png`

1. Crea un archivo **temporal** `public/info.php` con exactamente una línea: `<?php phpinfo();`
2. Ábrelo desde el navegador (`http://localhost/.../public/info.php`).
3. Toma una captura donde se vea la **versión de PHP** y la barra de direcciones, y guárdala como `evidencias/phpinfo.png`.
4. **Borra `info.php`** y asegúrate de no subirlo a GitHub (muestra información sensible de tu equipo).

### Captura `phpmyadmin.png`

Más adelante, cuando hayas ejecutado tu `base_datos.sql`: abre phpMyAdmin, selecciona la base `lab8_web`, abre la tabla `estudiantes` y captura la pantalla donde se vea **tu fila**. Guárdala como `evidencias/phpmyadmin.png`.

---

## Alternativas

Si tu equipo no permite instalar XAMPP o MAMP, consulta con tu docente **antes** de empezar. Opciones posibles: Laragon (Windows), Docker, o un servidor LAMP en Linux. Recuerda que el laboratorio exige demostrar un **servidor web instalado** (Apache o Nginx), no solo el servidor embebido de PHP (`php -S`).
