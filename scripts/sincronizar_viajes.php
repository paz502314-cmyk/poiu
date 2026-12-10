<?php
/**
 * Ejecuta el mantenimiento de viajes desde el Programador de tareas de Windows
 * o cron. Se ejecuta cada minuto para persistir estados aunque no haya páginas
 * de SGET abiertas.
 */
declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

$archivoBloqueo = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'sget-sincronizar-viajes.lock';
$bloqueo = fopen($archivoBloqueo, 'c');
if ($bloqueo === false || !flock($bloqueo, LOCK_EX | LOCK_NB)) {
    exit(0);
}

try {
    require_once dirname(__DIR__) . '/core/bootstrap.php';
    $resultado = ViajeService::sincronizarEstado(true);
    echo sprintf(
        "Viajes sincronizados. En curso: %d; finalizados: %d.%s",
        (int)$resultado['marcar'],
        (int)$resultado['cerrar'],
        PHP_EOL
    );
} catch (Throwable $e) {
    error_log('[SGET][cron sincronizar viajes] ' . $e->getMessage());
    fwrite(STDERR, "Error al sincronizar viajes: " . $e->getMessage() . PHP_EOL);
    exit(1);
} finally {
    flock($bloqueo, LOCK_UN);
    fclose($bloqueo);
}
