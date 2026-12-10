<?php
/**
 * Conductor/finalizar_viaje.php
 * Shim de compatibilidad: la lógica vive en ViajeService::finalizar().
 * Solo POST, con token anti-CSRF, rol Conductor y comprobación de propiedad.
 */
declare(strict_types=1);

require_once dirname(__DIR__) . '/core/bootstrap.php';

$volver = static function (string $url, ?string $mensaje = null, string $tipo = 'error'): void {
    if ($mensaje !== null) {
        Flash::set($tipo, $mensaje);
    }
    sget_redirigir($url);
};

$destino = Config::basePath() . '/Conductor/viajes_conductor.php';

// Un GET ya no ejecuta nada: se avisa y se vuelve al listado.
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    $volver($destino, 'Para cerrar un viaje usa el botón «Finalizar» del viaje.', 'aviso');
}

Auth::requerirRol(Config::ROL_CONDUCTOR);

if (!Auth::validarToken((string)($_POST['_token'] ?? ''))) {
    http_response_code(403);
    $volver($destino, 'La sesión del formulario caducó. Vuelve a intentarlo.');
}

$idViaje = (int)($_POST['id'] ?? $_POST['id_viaje'] ?? 0);

// Permiso + propiedad del viaje, en el servidor.
Auth::exigirViaje('finalizar', $idViaje);

$resultado = ViajeService::finalizar($idViaje, true);

$volver(
    $destino,
    (string)($resultado['mensaje'] ?? 'No se pudo finalizar el viaje.'),
    !empty($resultado['ok']) ? 'exito' : 'error'
);
