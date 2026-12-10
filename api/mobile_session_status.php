<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/core/bootstrap.php';

header('Cache-Control: no-store, no-cache, must-revalidate');

if (!Auth::estaLogueado()) {
    Auth::json(['status' => 'error', 'mensaje' => 'Sesión no iniciada.'], 401);
}

if (!in_array(Auth::rol(), [Config::ROL_ADMIN, Config::ROL_CONDUCTOR], true)) {
    Auth::json(['status' => 'error', 'mensaje' => 'Acceso no autorizado.'], 403);
}

try {
    // El conteo se limita al usuario de la sesión web y a tokens de acceso aún vigentes.
    $sesiones = (int)Database::scalar(
        'SELECT COUNT(*) FROM sget_tokens_movil
          WHERE id_usu = ? AND revocado_en IS NULL AND expira_en > NOW()',
        [Auth::id()]
    );
    Auth::json(['status' => 'ok', 'app_activa' => $sesiones > 0, 'sesiones_activas' => $sesiones]);
} catch (Throwable $e) {
    error_log('[SGET][mobile_session_status] ' . $e->getMessage());
    Auth::json(['status' => 'error', 'app_activa' => false, 'sesiones_activas' => 0], 503);
}
