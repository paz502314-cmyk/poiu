# Agentes.md - Reglas y restricciones para el proyecto SGET-CLI

## Stack Tecnológico
- Lenguaje: PHP (CLI)
- Base de datos: MySQL / MariaDB (PDO)
- Estructura: Monolito modular
- Entorno: XAMPP (Apache + PHP + MySQL)

## Restricciones Obligatorias

### 1. Organización del Código
- Mantener siempre la organización de **monolito modular**.
- No crear carpetas ni archivos fuera de la estructura establecida sin consultar.
- Los archivos de configuración van en `config/`, las vistas en `views/`, y los puntos de entrada en la raíz.

### 2. Base de Datos
- **Nunca** realizar cambios en la base de datos (CREATE, ALTER, DROP, INSERT, UPDATE, DELETE) sin consultarme primero.
- Usar exclusivamente **consultas preparadas (PDO prepared statements)** con binding de parámetros.
- Prohibida la concatenación de variables directamente en sentencias SQL.
- No crear tablas nuevas ni modificar la estructura existente sin autorización.

### 3. Seguridad y Autenticación
- **Nunca** almacenar contraseñas en texto plano. Usar `password_hash()` para almacenar y `password_verify()` para validar.
- No usar clases inexistentes (ej. `Password::verify()` no existe en PHP; usar la función nativa `password_verify()`).
- Validar y sanitizar toda entrada del usuario antes de usarla.
- No exponer detalles internos de errores (stack traces, rutas, credenciales) al usuario final. Registrarlos en `error_log()` y mostrar mensajes genéricos.
- No hardcodear credenciales de base de datos en el código fuente; usar `config/conexion.php`.

### 4. Manejo de Errores
- Usar bloques `try-catch` con `Throwable` para capturar errores críticos.
- No dejar errores PHP sin controlar que muestren advertencias o notificaciones al usuario.
- Mantener los mensajes de error consistentes y en español.

### 5. Sesión y Navegación
- El flujo de navegación debe respetar los `require` de `index.php`, `login.php` y `validar.php`.
- No redirigir ni incluir archivos fuera del directorio raíz del proyecto.

### 6. Compatibilidad PHP
- Escribir código compatible con PHP 7.4 o superior.
- Usar `declare(strict_types=1)` en archivos de configuración y utilidades.

### 7. Revisión de Cambios
- Cualquier cambio estructural, de seguridad o de base de datos debe ser revisado antes de aplicarse.
- No eliminar restricciones de este archivo sin consenso.

### 8. Seguridad de entrada y manejo de contraseñas en PHP CLI

**Incidente corregido:** La contraseña aparecía en texto plano en la terminal de Windows CMD durante el inicio de sesión.

**Causa raíz real:** `EntradaSegura::leerContrasenaSilenciosa()` utilizaba `fread(STDIN, 1)` para leer la contraseña carácter por carácter, pero **no desactivaba el echo de la terminal**. En Windows CMD, `fread(STDIN)` no puede desactivar el eco de los caracteres, por lo que todo lo que el usuario escribía se mostraba en pantalla en texto plano. Además, el script anterior de PowerShell tenía problemas de flujo con pipes redirigidos que impedían que `Read-Host -AsSecureString` funcionara correctamente.

**Medidas aplicadas:**
- `EntradaSegura::leerContrasena()` utiliza exclusivamente PowerShell `Read-Host -AsSecureString` en Windows, que es el único mecanismo nativo capaz de desactivar el echo de la terminal durante la captura de contraseña.
- El prompt se pasa a PowerShell mediante variable de entorno `SGET_PROMPT`, nunca como argumento de línea de comandos (evita exposición en la tabla de procesos del sistema).
- `login.php` llama a `EntradaSegura::leerContrasena()` exactamente una vez y nunca imprime el valor de retorno.
- No existe fallback inseguro con `fread(STDIN)` en Windows: si PowerShell falla, se retorna `false` y se informa del error sin mostrar la contraseña.
- La variable de entorno se restaura correctamente tras la ejecución, incluso en caso de error.

**Reglas obligatorias:**
- Las contraseñas nunca se imprimen, registran ni muestran en texto plano.
- `EntradaSegura::leerContrasena()` es el único componente autorizado para capturar contraseñas. Ningún otro módulo debe solicitar nuevamente la misma contraseña.
- La función debe devolver el valor capturado sin imprimirlo.
- No se permite depurar contraseñas mediante `echo`, `var_dump`, `print_r`, registros ni argumentos de procesos.
- Cualquier proceso auxiliar, incluido PowerShell, debe proteger la entrada y su salida.
- No se considera resuelto el problema si solamente se muestran asteriscos después de leer el texto. Los caracteres deben estar ocultos durante la escritura.
- Los cambios futuros en autenticación deben reutilizar el componente centralizado (`modules/consola/EntradaSegura.php`).
- Antes de dar por terminado un cambio de autenticación, se debe comprobar visualmente en Windows CMD que no aparezcan caracteres mientras se escribe la contraseña.
- `EntradaSegura::leerContrasena()` imprime el prompt exactamente una vez al iniciar la captura oculta. `login.php` NO debe imprimir `Contraseña: ` antes ni después de llamar a esta función, para evitar etiquetas duplicadas o ausentes.
- Debe ejecutarse la revisión de sintaxis PHP (`php -l`) después de modificar los archivos.
- Si una prueba no se pudo ejecutar, debe quedar declarada como pendiente, no como exitosa.>>>>>>

### 9. Unicidad de etiquetas de entrada

**Regla:** Antes de imprimir una etiqueta de entrada (prompt), comprobar si el componente que captura el dato ya la imprime. Cada etiqueta debe tener un único responsable para evitar duplicados visuales.

- Si `EntradaSegura::leerEntrada()` o `EntradaSegura::leerContrasena()` reciben un `$prompt`, ellos mismos lo imprimen mediante `echo`. No se debe imprimir la misma etiqueta desde el archivo que las llama.
- No usar `lineaContenido()` u otra función de visualización para imprimir una etiqueta que ya será impresa por la función de captura.
- Esto aplica tanto a `Documento:` como a `Contraseña:` y cualquier otro campo de entrada.

---

### 9. Captura temporal de contraseña mediante fgets(STDIN) (desarrollo solamente)

**Estado:** Solución temporal de desarrollo — **NO para producción**.

**Descripción:** `EntradaSegura::leerContrasena()` utiliza temporalmente `fgets(STDIN)` para leer la contraseña desde la consola PHP, en lugar del mecanismo seguro basado en PowerShell (`Read-Host -AsSecureString`).

**Advertencia de seguridad:** Esta implementación muestra la contraseña en pantalla mientras el usuario escribe. No debe utilizarse en entornos de producción ni en terminales compartidas.

**Comportamiento:**
- Se muestra el prompt `Contraseña: ` exactamente una vez.
- La entrada se lee con `fgets(STDIN)` y se eliminan los saltos de línea con `rtrim($entrada, "\r\n")`.
- No se imprimen asteriscos ni se ocultan los caracteres.
- Si la lectura falla, se retorna `false` y se informa del error sin revelar la contraseña.
- Si el usuario no ingresa nada (solo Enter), se retorna una cadena vacía.

**Obligatorio:** Antes de desplegar el sistema, debe sustituirse este método por un mecanismo seguro de captura de contraseña (por ejemplo, restaurando el uso de PowerShell `Read-Host -AsSecureString` en Windows o una alternativa equivalente que oculte los caracteres durante la escritura).

---

### Diagnóstico y reglas permanentes

**Causa raíz definitive del incidente:** El script anterior de `EntradaSegura::leerContrasenaPowerShell()` utilizaba `Write-Host` en el script embebido, el cual escribe en la consola interactiva y **no en stdout redirigido**. Por lo tanto, `php` nunca recibió el valor codificado en Base64 que el script intentaba transmitir. Además, la versión anterior pasaba el prompt como argumento `$args[0]` de línea de comandos a PowerShell, lo que (a) exponía el prompt en la tabla de procesos del sistema y (b) podía causar fallos de ejecución dependiendo de cómo se invocara PowerShell desde PHP `proc_open()`.

**Regla permanente de captura y validación:** 
- `EntradaSegura::leerContrasena()` imprime el prompt exactamente una vez al iniciar la captura oculta mediante `echo $prompt`; `login.php` y cualquier otro módulo **NO deben** imprimir `Contraseña: ` antes ni después de llamar a esta función, para evitar etiquetas duplicadas o ausentes.
- El prompt se transfiere a PowerShell mediante variable de entorno `SGET_PROMPT`, nunca como argumento de línea de comandos. Esto protege la privacidad al no dejar rastro en la tabla de procesos y evita fallos de ejecución por comillas u caracteres especiales en la línea de comandos.
- La contraseña se codifica en Base64 después del marcador `SGETPW:` dentro del script PowerShell; PHP extrae únicamente esa línea con un regex, ignorando cualquier otro texto que PowerShell escriba en stdout.
- Si `EntradaSegura::leerContrasena()` retorna `false`, indica que PowerShell falló (consola no interactiva o error en el proceso); en ese caso no se debe intentar autenticar y deben informarse errores de forma genérica sin revelar la contraseña.
- Antes de cambiar cualquier lógica de validación, debe comprobarse que `EntradaSegura::leerContrasena()` haya capturado la contraseña correctamente (puede probarse intentando que el usuario ingrese un valor y verificando que no aparezca en pantalla).
- No se consideran resueltas las pruebas de captura de contraseña si solo se muestran asteriscos después de leer el texto; los caracteres deben estar ocultos durante la escritura en la terminal Windows CMD.
- Las pruebas que involucren entrada interactiva de contraseña en Windows CMD deben declararse como pendientes si no se puede ejecutar el diagnóstico en ese entorno, y no como aprobadas.
