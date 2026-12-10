<?php
/**
 * migraciones/migrar.php
 * -----------------------------------------------------------------------------
 * RUNNER DE MIGRACIONES DEL PROYECTO SGET
 * -----------------------------------------------------------------------------
 * Uso:
 *     php migraciones/migrar.php            -> aplica las pendientes
 *     php migraciones/migrar.php --estado   -> solo muestra el estado
 *     php migraciones/migrar.php --adoptar-esquema-existente -> registra el esquema actual
 *     php migraciones/migrar.php --instalacion-limpia -> ejecuta todas tras importar sget.sql
 *     php migraciones/migrar.php --reset    -> reinicia el registro (no revierte cambios)
 *
 * Por qué un runner en PHP y no un .sql suelto:
 *   MySQL/MariaDB no puede convertir de forma fiable una fecha CERO
 *   ('0000-00-00 00:00:00') a texto, así que cualquier UPDATE con REGEXP,
 *   DATE() o TIME() sobre esas filas devuelve basura. El saneo de datos tiene
 *   que hacerse leyendo el valor crudo desde PHP; el DDL sí se puede aplicar
 *   con SQL normal.
 *
 * Cada migración queda registrada en la tabla `migracion` y solo corre una vez.
 * -----------------------------------------------------------------------------
 */
declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    header('Content-Type: text/plain; charset=utf-8');
}

define('SGET_MIGRACIONES', __DIR__);
require_once dirname(__DIR__) . '/core/Config.php';
require_once dirname(__DIR__) . '/core/Database.php';

$opciones = $argv ?? [];

/* -------------------------------------------------------------------------- */
/* 1) Estado                                                                   */
/* -------------------------------------------------------------------------- */
function registrarMigracion(string $archivo): void
{
    Database::query(
        "INSERT INTO migracion (archivo, descripcion) VALUES (?, ?)",
        [$archivo, descripcionDe($archivo)]
    );
}

function migracionAplicada(string $archivo): bool
{
    return Database::scalar("SELECT COUNT(*) FROM migracion WHERE archivo = ?", [$archivo]) > 0;
}

function descripcionDe(string $archivo): string
{
    $lineas = @file(SGET_MIGRACIONES . '/' . $archivo, FILE_IGNORE_NEW_LINES) ?: [];
    foreach ($lineas as $l) {
        // Se admite `DESC:` y ` * DESC:` / `// DESC:`: lo normal es que la
        // etiqueta esté dentro del bloque de comentario de la cabecera.
        $linea = trim($l);
        $linea = preg_replace('~^(?:\*+|//+|#+)\s*~', '', $linea) ?? $linea;

        if (str_starts_with($linea, 'DESC:')) {
            return trim(substr($linea, 5));
        }
    }
    return pathinfo($archivo, PATHINFO_FILENAME);
}

/**
 * Carga y ejecuta UNA migración en un ÁMBITO AISLADO.
 *
 * POR QUÉ ES UNA FUNCIÓN Y NO UN `require` SUELTO
 *   Con `require $archivo;` la migración se ejecuta en el ÁMBITO GLOBAL del
 *   runner: cualquier variable que use se come las del runner. Pasó de verdad:
 *   la 009 hace
 *
 *       foreach ($cuentas as [$tipo, $documento, $nombre, $rol, $clave]) { … }
 *
 *   y `$nombre` también es la variable del bucle principal, así que después de
 *   ejecutarla el runner registraba la migración con el nombre del último
 *   usuario de prueba:
 *
 *       INSERT INTO migracion (archivo, …) VALUES ('Pasajero de Prueba', …)
 *
 *   Es un fallo silencioso y peligroso: la migración queda mal registrada (o no
 *   queda) y la siguiente ejecución la vuelve a aplicar.
 *
 *   Aquí el `require` ocurre DENTRO de una función, así que las variables de
 *   la migración viven solo en su ámbito.
 */
function aplicarMigracion(string $ruta): void
{
    $migrar = null;
    require $ruta;

    if (is_callable($migrar)) {
        $migrar();
    }
}

function prepararTablaMigraciones(): void
{
    Database::query(
        "CREATE TABLE IF NOT EXISTS migracion (
            id          INT(11) NOT NULL AUTO_INCREMENT,
            archivo     VARCHAR(190) NOT NULL,
            descripcion VARCHAR(255) NOT NULL,
            fec_aplicada DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (id),
            UNIQUE KEY uk_migracion_archivo (archivo)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4"
    );
}

function listarMigraciones(): array
{
    $archivos = glob(SGET_MIGRACIONES . '/*.php') ?: [];
    // El runner mismo no es una migración
    $archivos = array_values(array_filter($archivos, fn($f) => basename($f) !== 'migrar.php'));
    sort($archivos);
    return $archivos;
}

function imprimir(string $texto): void
{
    echo $texto . PHP_EOL;
}

/* -------------------------------------------------------------------------- */

try {
    $registroPrevio = (int) Database::scalar(
        "SELECT COUNT(*) FROM information_schema.tables WHERE table_schema=DATABASE() AND table_name='migracion'"
    ) > 0;
    $tablasPrevias = (int) Database::scalar(
        "SELECT COUNT(*) FROM information_schema.tables WHERE table_schema=DATABASE() AND table_name IN ('usuario','viaje','reserva','rutas','vehiculo')"
    );
    // Motor permisivo SOLO para poder leer los valores "cero" heredados
    Database::pdo()->exec("SET SESSION sql_mode = 'NO_ENGINE_SUBSTITUTION'");
    prepararTablaMigraciones();
    // Limpieza defensiva; debe ejecutarse DESPUÉS de crear la tabla.
    Database::query("DELETE FROM migracion WHERE archivo NOT LIKE '%.php'");
} catch (Throwable $e) {
    imprimir('ERROR: no se pudo conectar con la base de datos. ' . $e->getMessage());
    exit(1);
}

if (!$registroPrevio && $tablasPrevias === 5 && !in_array('--adoptar-esquema-existente', $opciones, true) && !in_array('--instalacion-limpia', $opciones, true)) {
    imprimir('ERROR: esta base SGET ya tiene tablas y no registra migraciones. Si conserva datos, ejecuta --adoptar-esquema-existente; si acabas de importar sget.sql en una base nueva, ejecuta --instalacion-limpia.');
    exit(1);
}

$migraciones = listarMigraciones();

/* Una base con datos pero sin registro no puede reproducir las migraciones
   históricas de forma segura (algunas retiran tablas legacy). Esta opción
   permite adoptar explícitamente su estado actual y ejecutar solo las nuevas. */
if (in_array('--adoptar-esquema-existente', $opciones, true)) {
    $baseExistente = (int) Database::scalar(
        "SELECT COUNT(*) FROM information_schema.tables WHERE table_schema=DATABASE() AND table_name IN ('usuario','viaje','reserva','rutas','vehiculo')"
    );
    if ($baseExistente < 5) {
        imprimir('ERROR: la base no contiene el esquema SGET existente completo; no se adoptó.');
        exit(1);
    }
    foreach ($migraciones as $f) {
        if (basename($f) === '020_esquema_sincronizacion.php') continue;
        if (!migracionAplicada(basename($f))) registrarMigracion(basename($f));
    }
    imprimir('Esquema existente registrado como línea base. Se ejecutarán las migraciones nuevas pendientes.');
}
$pendientes  = array_values(array_filter($migraciones, fn($f) => !migracionAplicada(basename($f))));

if (in_array('--estado', $opciones, true)) {
    imprimir(str_repeat('=', 70));
    imprimir(' ESTADO DE MIGRACIONES · base ' . Config::DB_NAME);
    imprimir(str_repeat('=', 70));
    foreach ($migraciones as $f) {
        $hecha = migracionAplicada(basename($f));
        imprimir(sprintf(' %s  %-42s %s', $hecha ? '[OK]' : '[--]', basename($f), descripcionDe(basename($f))));
    }
    imprimir(str_repeat('-', 70));
    imprimir(' Total: ' . count($migraciones) . ' | Pendientes: ' . count($pendientes));
    exit(0);
}

if (in_array('--reset', $opciones, true)) {
    foreach ($migraciones as $f) {
        Database::query("DELETE FROM migracion WHERE archivo = ?", [basename($f)]);
    }
    imprimir('Registro de migraciones reiniciado. Se volveran a aplicar en la proxima ejecucion.');
    exit(0);
}

if (empty($pendientes)) {
    imprimir('No hay migraciones pendientes. Base de datos al día.');
    exit(0);
}

imprimir('Aplicando ' . count($pendientes) . ' migración(es)...');
imprimir('');

foreach ($pendientes as $rutaMigracion) {
    $migArchivo = basename($rutaMigracion);
    imprimir(' -> ' . $migArchivo . ' : ' . descripcionDe($migArchivo));
    $inicio = microtime(true);

    // Modo estricto ya normalizado por la migración de datos
    Database::pdo()->exec("SET SESSION sql_mode = 'STRICT_ALL_TABLES,NO_ZERO_DATE,NO_ZERO_IN_DATE,ERROR_FOR_DIVISION_BY_ZERO,NO_ENGINE_SUBSTITUTION'");

    aplicarMigracion($rutaMigracion);

    Database::pdo()->exec("SET SESSION sql_mode = 'NO_ENGINE_SUBSTITUTION'");
    registrarMigracion($migArchivo);
    imprimir(sprintf('    OK (%.2fs)', microtime(true) - $inicio));
    imprimir('');
}

imprimir('Migraciones completadas correctamente.');
