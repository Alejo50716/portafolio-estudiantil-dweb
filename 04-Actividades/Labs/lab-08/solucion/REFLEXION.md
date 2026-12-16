# Reflexión (Etapa 4)

## Pregunta 1

El código personal se obtiene tomando los primeros ocho caracteres de la huella SHA-256 calculada a partir de la cédula y la semilla del laboratorio. Su tipo es `string`: `substr()` devuelve una porción de texto, incluso cuando algunos caracteres parecen números. Una suma no es apropiada para este identificador, porque PHP intentaría convertir el texto a número y podría fallar si contiene letras. En la versión pública se calcula localmente para evitar publicar la cédula.

## Pregunta 2

PHP representa el valor decimal de `$precio` como `double` en el resultado de `gettype()`, aunque habitualmente se hable del tipo `float`. Los números decimales se aproximan en representación binaria, de modo que `0.1 + 0.2 == 0.3` puede ser falso. En cambio, `$n1` es `integer`. El operador `/` puede devolver decimales, mientras que `intdiv()` devuelve el cociente entero de una división, sin la parte fraccionaria.

## Pregunta 3

`define()` crea una constante durante la ejecución utilizando una llamada de función, mientras que `const` la declara con la sintaxis propia de PHP. Una vez definida `SEMILLA_LAB8`, un segundo intento de definirla con otro valor devuelve `false` y conserva el valor original. En la prueba local se utilizó PHP 8.2.35 con su servidor web integrado; la guía pedía Apache o Nginx, por lo que esta diferencia se documenta en la evidencia de instalación.

Estas explicaciones son un borrador para revisión personal; las pruebas documentadas corresponden a la preparación del portafolio.
