<?php
/**
 * api/inactividad.php
 * -----------------------------------------------------------------------------
 * API DEL BLOQUEO POR INACTIVIDAD
 * -----------------------------------------------------------------------------
 * ACCIONES (POST + _token CSRF):
 *   estado      -> devuelve el estado del temporizador y bloquea la pantalla
 *   desbloquear -> valida la contraseña y libera la sesión
 *   reiniciar   -> reinicia el temporizador (el usuario sigue trabajando)
 * -----------------------------------------------------------------------------
 */
declare(strict_types=1);

require_once dirname(__DIR__) . '/core/bootstrap.php';

header('Content-Type: application/json; charset=utf-8');

if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
    http_response_code(405);
    Auth::json(['status' => 'error', 'mensaje' => 'Método no permitido.'], 405);
}

if (Auth::id() <= 0) {
    Auth::json([
        'status' => 'error',
        'cerrarSesion' => true,
        'mensaje' => 'Sesión cerrada. Volviendo a la página principal.',
        'redirect' => Config::basePath() . '/index.php',
    ], 401);
}

if (!Auth::validarToken((string)($_POST['_token'] ?? ''))) {
    Auth::json(['status' => 'error', 'mensaje' => 'Token de seguridad no válido.'], 403);
}

$accion = (string)($_POST['accion'] ?? 'estado');

switch ($accion) {

    /* ------------------------------------------------------------------ */
    case 'estado': {
        if (empty($_SESSION['sesion_bloqueada'])) {
            $_SESSION['inactividad_intentos_fallidos'] = 0;
        }
        $bloqueadaEn = (int)($_SESSION['inactividad_bloqueada_en'] ?? time());
        // Ventana de gracia para que el usuario pueda seguir escribiendo
        // la contraseña antes de que expire la sesión.
        $temporizador = $bloqueadaEn + Config::SEGUNDOS_GRACIA_INACTIVIDAD;
        $cierra       = $temporizador + Config::SEGUNDOS_GRACIA_INACTIVIDAD;

        $_SESSION['sesion_bloqueada']                     = true;
        $_SESSION['inactividad_bloqueada_en']             = $bloqueadaEn;
        $_SESSION['inactividad_temporizador_inicia_en']   = $temporizador;
        $_SESSION['inactividad_cierra_en']                = $cierra;

        Auth::json([
            'status'                => 'ok',
            'bloqueada'             => true,
            'bloqueadaEn'           => $bloqueadaEn,
            'temporizadorIniciaEn'  => $temporizador,
            'cierraEn'              => $cierra,
            'minutosInactividad'    => Config::MINUTOS_INACTIVIDAD,
        ]);
        break;
    }

    /* ------------------------------------------------------------------ */
    case 'desbloquear': {
        $password = (string)($_POST['password'] ?? '');
        [$ok, $mensaje] = Auth::desbloquear($password);

        if (!$ok) {
            if (trim($password) !== '') {
                $intentosFallidos = (int)($_SESSION['inactividad_intentos_fallidos'] ?? 0) + 1;
                $_SESSION['inactividad_intentos_fallidos'] = $intentosFallidos;

                if ($intentosFallidos >= 3) {
                    Auth::cerrar();
                    Auth::json([
                        'status' => 'error',
                        'cerrarSesion' => true,
                        'mensaje' => 'Fallaste 3 intentos. Tu sesión se cerró por seguridad.',
                        'redirect' => Config::basePath() . '/index.php',
                    ], 401);
                }

                $mensaje .= ' Te quedan ' . (3 - $intentosFallidos) . ' intentos.';
            }
            Auth::json(['status' => 'error', 'mensaje' => $mensaje], 401);
        }

        unset($_SESSION['inactividad_intentos_fallidos']);

        $destino = (string)($_SESSION['url_redirect'] ?? '');
        unset($_SESSION['url_redirect']);

        Auth::json([
            'status'   => 'ok',
            'mensaje'  => $mensaje,
            'redirect' => $destino !== '' ? $destino : Config::basePath() . '/index.php',
        ]);
        break;
    }

    /* ------------------------------------------------------------------ */
    case 'reiniciar': {
        $_SESSION['ultimo_acceso'] = time();
        unset($_SESSION['sesion_bloqueada'], $_SESSION['inactividad_bloqueada_en'],
              $_SESSION['inactividad_temporizador_inicia_en'], $_SESSION['inactividad_cierra_en']);

        Auth::json(['status' => 'ok', 'mensaje' => 'Temporizador reiniciado.']);
        break;
    }
}

Auth::json(['status' => 'error', 'mensaje' => "Acción «{$accion}» no reconocida."], 400);
