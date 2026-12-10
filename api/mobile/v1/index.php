<?php
declare(strict_types=1);
date_default_timezone_set('America/Bogota');

require_once __DIR__ . '/../../../core/Config.php';
require_once __DIR__ . '/../../../core/Database.php';
require_once __DIR__ . '/../../../core/TokenMovil.php';
require_once __DIR__ . '/../../../helpers/Logger.php';

require_once __DIR__ . '/AuthController.php';
require_once __DIR__ . '/ViajeController.php';
require_once __DIR__ . '/AsignacionController.php';

header('Content-Type: application/json; charset=utf-8');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, PATCH, DELETE, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, Authorization, Accept, X-Requested-With');

/** El cliente móvil aplica las mismas decisiones por usuario y por rol que la web. */
function movilTienePermiso(array $usuario, string $nombre): bool
{
    $fila = Database::one(
        "SELECT up.permitido, rp.id_permiso AS permiso_rol
           FROM permisos p
           LEFT JOIN rol_permiso rp ON rp.id_permiso=p.id_permiso AND rp.id_rol=?
           LEFT JOIN usuario_permisos up ON up.id_permiso=p.id_permiso AND up.id_usu=?
          WHERE p.nombre_permiso=? AND (p.id_rol=? OR rp.id_permiso IS NOT NULL OR ?=?)
          LIMIT 1",
        [(int)$usuario['id_rol_usu'], (int)$usuario['id_usu'], $nombre,
         (int)$usuario['id_rol_usu'], (int)$usuario['id_rol_usu'], Config::ROL_ADMIN]
    );
    return $fila !== null && ($fila['permitido'] !== null
        ? (int)$fila['permitido'] === 1
        : $fila['permiso_rol'] !== null);
}

function exigirPermisoMovil(array $usuario, string $permiso): void
{
    if (movilTienePermiso($usuario, $permiso)) return;
    http_response_code(403);
    echo json_encode(['success' => false, 'message' => 'Tu cuenta no tiene permiso para esta acción.'], JSON_UNESCAPED_UNICODE);
    exit;
}

// Preflight CORS
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit;
}

try {
    $tokenMovil = new TokenMovil();
    $authController = new AuthController($tokenMovil);
    $viajeController = new ViajeController();
    $asignacionController = new AsignacionController();

    $requestUri = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH) ?? '';
    if (preg_match('#api/mobile/v1/?(.*)$#i', $requestUri, $matches)) {
        $ruta = trim($matches[1], '/');
    } else {
        $ruta = trim($requestUri, '/');
    }

    $method = $_SERVER['REQUEST_METHOD'];

    // ── Health Check ──────────────────────────────────────────
    if ($ruta === 'health' || $ruta === '') {
        echo json_encode([
            'success'   => true,
            'status'    => true,
            'message'   => 'API SGET Móvil operativa',
            'timestamp' => date('c'),
        ], JSON_UNESCAPED_UNICODE);
        exit;
    }

    // ── Rutas Públicas ────────────────────────────────────────
    if ($ruta === 'auth/login' && $method === 'POST') {
        $authController->login();
        exit;
    }

    if ($ruta === 'auth/login-status' && $method === 'GET') {
        $authController->loginStatus();
        exit;
    }

    if ($ruta === 'auth/refresh' && $method === 'POST') {
        $authController->refresh();
        exit;
    }

    if ($ruta === 'public/stats' && $method === 'GET') {
        $rutasActivas = (int) Database::scalar("SELECT COUNT(*) FROM rutas WHERE estado = 1");
        $viajesPublicados = (int) Database::scalar(
            "SELECT COUNT(*) FROM viaje WHERE est_via IN ('Programado', 'En curso')"
        );
        echo json_encode([
            'success' => true,
            'datos'   => [
                'rutas_activas'     => $rutasActivas,
                'viajes_publicados' => $viajesPublicados,
                'fecha_consulta'    => date('c'),
            ],
        ], JSON_UNESCAPED_UNICODE);
        exit;
    }

    if ($ruta === 'public/viajes' && $method === 'GET') {
        $filas = Database::all(
            "SELECT v.id_via, v.fec_via, v.hor_sal_via, v.hor_lleg_via, v.val_via, v.est_via, v.cup_tot, v.cup_dis,
                    r.nom_rut, r.ori_rut, r.des_rut, r.duracion_min,
                    ve.pla_veh, ve.mode_veh, ve.cap_veh
             FROM viaje v
             LEFT JOIN rutas r ON r.id_rut = v.id_rut_via
             LEFT JOIN vehiculo ve ON ve.id_veh = v.id_veh
             WHERE v.est_via IN ('Programado', 'En curso')
             ORDER BY v.fec_via ASC, v.hor_sal_via ASC
             LIMIT 20"
        );
        $datos = array_map(static function (array $f): array {
            return [
                'id_via'       => (int)$f['id_via'],
                'fec_via'      => (string)$f['fec_via'],
                'hor_sal_via'  => (string)$f['hor_sal_via'],
                'hor_lleg_via' => $f['hor_lleg_via'] ? (string)$f['hor_lleg_via'] : null,
                'val_via'      => (float)$f['val_via'],
                'est_via'      => (string)$f['est_via'],
                'cup_tot'      => (int)$f['cup_tot'],
                'cup_dis'      => (int)$f['cup_dis'],
                'ruta'         => [
                    'nom_rut'      => (string)($f['nom_rut'] ?? ''),
                    'ori_rut'      => (string)($f['ori_rut'] ?? ''),
                    'des_rut'      => (string)($f['des_rut'] ?? ''),
                    'duracion_min' => $f['duracion_min'] !== null ? (int)$f['duracion_min'] : null,
                ],
                'vehiculo'     => $f['pla_veh'] ? [
                    'pla_veh'  => (string)$f['pla_veh'],
                    'mode_veh' => (string)($f['mode_veh'] ?? ''),
                    'cap_veh'  => (int)($f['cap_veh'] ?? 0),
                ] : null,
            ];
        }, $filas);
        echo json_encode(['success' => true, 'datos' => $datos], JSON_UNESCAPED_UNICODE);
        exit;
    }

    // ── Middleware: Token Bearer ──────────────────────────────
    $authHeader = $_SERVER['HTTP_AUTHORIZATION']
        ?? $_SERVER['REDIRECT_HTTP_AUTHORIZATION']
        ?? '';

    if (!preg_match('/^Bearer\s+(.+)$/i', $authHeader, $matches)) {
        http_response_code(401);
        echo json_encode([
            'success' => false,
            'status'  => false,
            'message' => 'Token de acceso requerido',
        ], JSON_UNESCAPED_UNICODE);
        exit;
    }

    $token = trim($matches[1]);
    $usuario = $tokenMovil->validar($token);

    if (!$usuario) {
        http_response_code(401);
        echo json_encode([
            'success' => false,
            'status'  => false,
            'message' => 'Token inválido o expirado',
        ], JSON_UNESCAPED_UNICODE);
        exit;
    }

    $rolId = (int)$usuario['id_rol_usu'];

    // ── Rutas Autenticadas Comunes ────────────────────────────
    if ($ruta === 'auth/logout' && $method === 'POST') {
        $authController->logout($usuario);
        exit;
    }

    if (($ruta === 'auth/me' || $ruta === 'me') && $method === 'GET') {
        $authController->me($usuario);
        exit;
    }

    // ── Rutas de Administrador ────────────────────────────────
    $esAdmin = ($rolId === Config::ROL_ADMIN);

    // Catálogos (rutas, conductores, vehículos)
    if (($ruta === 'viajes/catalogos' || $ruta === 'catalogos/viajes') && $method === 'GET') {
        if (!$esAdmin) {
            http_response_code(403);
            echo json_encode(['success' => false, 'message' => 'Acceso exclusivo para administradores'], JSON_UNESCAPED_UNICODE);
            exit;
        }
        exigirPermisoMovil($usuario, 'gestionar_viajes');
        $viajeController->catalogos($usuario);
        exit;
    }

    // Disponibilidad
    if (($ruta === 'viajes/disponibilidad' || $ruta === 'catalogos/viajes/disponibilidad') && $method === 'GET') {
        if (!$esAdmin) {
            http_response_code(403);
            echo json_encode(['success' => false, 'message' => 'Acceso exclusivo para administradores'], JSON_UNESCAPED_UNICODE);
            exit;
        }
        exigirPermisoMovil($usuario, 'gestionar_viajes');
        $viajeController->disponibilidad($usuario);
        exit;
    }

    // Cancelar viaje por POST (Admin)
    if (preg_match('#^viajes/(\d+)/cancelar$#', $ruta, $m) && $method === 'POST') {
        if (!$esAdmin) {
            http_response_code(403);
            echo json_encode(['success' => false, 'message' => 'Acceso exclusivo para administradores'], JSON_UNESCAPED_UNICODE);
            exit;
        }
        exigirPermisoMovil($usuario, 'cancelar_viaje_admin');
        $viajeController->cancelar((int)$m[1], $usuario);
        exit;
    }

    // Finalizar viaje por POST (Admin o Conductor asignado en estado En curso)
    if (preg_match('#^viajes/(\d+)/finalizar$#', $ruta, $m) && $method === 'POST') {
        $esConductor = ($rolId === Config::ROL_CONDUCTOR);
        if (!$esAdmin && !$esConductor) {
            http_response_code(403);
            echo json_encode(['success' => false, 'message' => 'No tienes permiso para finalizar viajes'], JSON_UNESCAPED_UNICODE);
            exit;
        }
        $viajeController->finalizar((int)$m[1], $usuario, $esConductor);
        exit;
    }

    // Suspender viaje por POST
    if (preg_match('#^viajes/(\d+)/suspender$#', $ruta, $m) && $method === 'POST') {
        if (!$esAdmin) {
            http_response_code(403);
            echo json_encode(['success' => false, 'message' => 'Acceso exclusivo para administradores'], JSON_UNESCAPED_UNICODE);
            exit;
        }
        exigirPermisoMovil($usuario, 'gestionar_viajes');
        $viajeController->suspender((int)$m[1], $usuario);
        exit;
    }

    // Despachar (adelantar) viaje por POST
    if (preg_match('#^viajes/(\d+)/despachar$#', $ruta, $m) && $method === 'POST') {
        if (!$esAdmin) {
            http_response_code(403);
            echo json_encode(['success' => false, 'message' => 'Acceso exclusivo para administradores'], JSON_UNESCAPED_UNICODE);
            exit;
        }
        exigirPermisoMovil($usuario, 'gestionar_viajes');
        $viajeController->despachar((int)$m[1], $usuario);
        exit;
    }

    // Reactivar viaje suspendido (POST)
    if (preg_match('#^viajes/(\d+)/reactivar$#', $ruta, $m) && $method === 'POST') {
        if (!$esAdmin) {
            http_response_code(403);
            echo json_encode(['success' => false, 'message' => 'Acceso exclusivo para administradores'], JSON_UNESCAPED_UNICODE);
            exit;
        }
        exigirPermisoMovil($usuario, 'gestionar_viajes');
        $viajeController->reactivar((int)$m[1], $usuario);
        exit;
    }

    // Viajes CRUD
    if ($ruta === 'viajes') {
        if (!$esAdmin) {
            http_response_code(403);
            echo json_encode(['success' => false, 'message' => 'Acceso exclusivo para administradores'], JSON_UNESCAPED_UNICODE);
            exit;
        }
        exigirPermisoMovil($usuario, $method === 'POST' ? 'crear_viaje' : 'gestionar_viajes');
        if ($method === 'GET') {
            $viajeController->listar($usuario);
            exit;
        }
        if ($method === 'POST') {
            $viajeController->crear($usuario);
            exit;
        }
    }

    if (preg_match('#^viajes/(\d+)$#', $ruta, $m)) {
        $idViaje = (int)$m[1];
        if (!$esAdmin) {
            http_response_code(403);
            echo json_encode(['success' => false, 'message' => 'Acceso exclusivo para administradores'], JSON_UNESCAPED_UNICODE);
            exit;
        }
        exigirPermisoMovil($usuario, $method === 'DELETE' ? 'cancelar_viaje_admin' : 'gestionar_viajes');
        if ($method === 'GET') {
            $viajeController->detalle($idViaje, $usuario);
            exit;
        }
        if ($method === 'PATCH') {
            $viajeController->actualizar($idViaje, $usuario);
            exit;
        }
        if ($method === 'DELETE') {
            $viajeController->cancelar($idViaje, $usuario);
            exit;
        }
    }

    // ── Rutas de Conductor ────────────────────────────────────
    $esConductor = ($rolId === Config::ROL_CONDUCTOR);

    // Reconocer asignación (POST o PATCH)
    if (
        (preg_match('#^asignaciones/(\d+)/reconocer$#', $ruta, $m) && $method === 'POST') ||
        (preg_match('#^conductor/asignaciones/(\d+)/estado$#', $ruta, $m) && $method === 'PATCH')
    ) {
        if (!$esConductor) {
            http_response_code(403);
            echo json_encode(['success' => false, 'message' => 'Acceso exclusivo para conductores'], JSON_UNESCAPED_UNICODE);
            exit;
        }
        $asignacionController->reconocer((int)$m[1], $usuario);
        exit;
    }

    // Mis asignaciones listado
    if (($ruta === 'asignaciones' || $ruta === 'conductor/asignaciones') && $method === 'GET') {
        if (!$esConductor) {
            http_response_code(403);
            echo json_encode(['success' => false, 'message' => 'Acceso exclusivo para conductores'], JSON_UNESCAPED_UNICODE);
            exit;
        }
        $asignacionController->misAsignaciones($usuario);
        exit;
    }

    // Detalle de asignación
    if (preg_match('#^(?:conductor/)?asignaciones/(\d+)$#', $ruta, $m) && $method === 'GET') {
        if (!$esConductor) {
            http_response_code(403);
            echo json_encode(['success' => false, 'message' => 'Acceso exclusivo para conductores'], JSON_UNESCAPED_UNICODE);
            exit;
        }
        $asignacionController->detalle((int)$m[1], $usuario);
        exit;
    }

    // ── 404 No Encontrado ─────────────────────────────────────
    http_response_code(404);
    echo json_encode([
        'success' => false,
        'status'  => false,
        'message' => "Ruta no encontrada: {$method} /{$ruta}",
    ], JSON_UNESCAPED_UNICODE);

} catch (Throwable $e) {
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'status'  => false,
        'message' => 'Error interno del servidor: ' . $e->getMessage(),
    ], JSON_UNESCAPED_UNICODE);
}
