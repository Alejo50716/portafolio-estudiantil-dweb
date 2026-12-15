Si al ejecutar `git --version` en el CMD aparece el error `'git' no se reconoce como un comando interno o externo`, significa que Git no está instalado o no está agregado a las variables de entorno de Windows.

Para resolverlo rápidamente en la clase (90 minutos), deben seguir estos pasos:

---

### Opción 1: Instalación ultra rápida por consola (Recomendada)

Si están usando Windows 10 u 11, abran el CMD como administrador o usuario estándar y ejecuten el Administrador de Paquetes de Windows (*winget*):

```cmd
winget install --id Git.Git -e --source winget

```

---

### Opción 2: Instalación tradicional por interfaz gráfica

1. **Descargar el instalador:**
Ingresar a [git-scm.com/download/win](https://git-scm.com/download/win) y descargar la versión **64-bit Git for Windows Setup**.
2. **Ejecutar el instalador (`.exe`):**
Hacer clic en **Next** a casi todas las pantallas dejando las opciones por defecto, asegurándose de tener en cuenta estos 2 puntos clave:
* **Adjusting your PATH environment:** Asegurarse de que esté seleccionada la opción **Git from the command line and also from 3rd-party software** (es la recomendada por defecto para que funcione desde el CMD de Windows).
* **Choosing the default editor:** Pueden seleccionar **Use Visual Studio Code as Git's default editor**.



---

### PASO CRÍTICO (Muy importante para la clase)

Una vez terminada la instalación, **deben cerrar completamente la ventana de CMD y Visual Studio Code que tenían abierta y volver a abrirla**.

Si no reinician el CMD/VS Code, la consola no detectará la nueva variable de entorno de Git aunque ya esté instalado.

---

### Verificación final

Abran una **nueva** ventana de CMD y ejecuten:

```cmd
git --version

```

Debe responder algo como `git version 2.4X.X.windows.1`. Una vez verificado, pueden continuar con la **Parte 1** del laboratorio para configurar el `user.name` y `user.email`.