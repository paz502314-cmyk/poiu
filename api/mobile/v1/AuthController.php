<?php
declare(strict_types=1);

require_once __DIR__ . '/../../../core/Config.php';
require_once __DIR__ . '/../../../core/Database.php';
require_once __DIR__ . '/../../../core/Password.php';
require_once __DIR__ . '/../../../core/TokenMovil.php';
require_once __DIR__ . '/../../../helpers/Logger.php';
require_once __DIR__ . '/../../../services/NotificacionService.php';

class AuthController
{
    private TokenMovil $tokenMovil;

    public function __construct(TokenMovil $tokenMovil)
    {
        $this->tokenMovil = $tokenMovil;
    }

    private const MAX_INTENTOS = 3;
    private const BLOQUEO_SEGUNDOS = 60;

    private function obtenerArchivoBloqueo(string $identificador): string
    {
        $ip = $_SERVER['REMOTE_ADDR'] ?? '127.0.0.1';
        $clave = 'sget_login_block_' . md5(mb_strtolower(trim($identificador)) . '_' . $ip);
        return sys_get_temp_dir() . DIRECTORY_SEPARATOR . $clave . '.json';
    }

    private function leerEstadoBloqueo(string $identificador): array
    {
        $archivo = $this->obtenerArchivoBloqueo($identificador);
        $ahora = time();
        $data = ['intentos' => 0, 'bloqueadoHasta' => 0];

        if (file_exists($archivo)) {
            $raw = @file_get_contents($archivo);
            if ($raw !== false) {
                $decoded = json_decode($raw, true);
                if (is_array($decoded)) {
                    $data = array_merge($data, $decoded);
                }
            }
        }

        if ($data['bloqueadoHasta'] > 0 && $data['bloqueadoHasta'] <= $ahora) {
            $data = ['intentos' => 0, 'bloqueadoHasta' => 0];
            @unlink($archivo);
        }

        return $data;
    }

    public function loginStatus(): void
    {
        $identificador = trim((string)($_GET['identificador'] ?? ''));
        if ($identificador === '') {
            $this->exito([
                'intentos_restantes' => self::MAX_INTENTOS,
                'bloqueado'          => false,
                'bloqueado_segundos' => 0,
            ]);
            return;
        }

        $estado = $this->leerEstadoBloqueo($identificador);
        $ahora = time();
        $bloqueado = $estado['bloqueadoHasta'] > $ahora;
        $segundos = $bloqueado ? ($estado['bloqueadoHasta'] - $ahora) : 0;
        $restantes = $bloqueado ? 0 : max(0, self::MAX_INTENTOS - (int)$estado['intentos']);

        $this->exito([
            'intentos_restantes' => $restantes,
            'bloqueado'          => $bloqueado,
            'bloqueado_segundos' => $segundos,
        ]);
    }

    public function login(): void
    {
        $input = json_decode(file_get_contents('php://input'), true);
        if (!is_array($input)) {
            $this->error('Datos de entrada inválidos', 400);
            return;
        }

        $identificador = trim((string)($input['identificador'] ?? ''));
        $password      = (string)($input['password'] ?? '');
        $dispositivo   = mb_substr(trim((string)($input['dispositivo'] ?? 'Móvil')), 0, 60) ?: 'Móvil';
        $deviceId      = mb_substr(trim((string)($input['device_id'] ?? '')), 0, 100);

        if ($identificador === '' || $password === '') {
            $this->error('Identificador y contraseña son requeridos', 422);
            return;
        }

        // ── Control de intentos fallidos (backend) ────────────────────────────
        $ip           = $_SERVER['REMOTE_ADDR'] ?? '127.0.0.1';
        $archivoCache = $this->obtenerArchivoBloqueo($identificador);
        $ahora        = time();
        $intentosData = $this->leerEstadoBloqueo($identificador);

        // Si está bloqueado y el tiempo no ha expirado, rechazar inmediatamente
        if ($intentosData['bloqueadoHasta'] > $ahora) {
            $restantesSeg = $intentosData['bloqueadoHasta'] - $ahora;
            $this->error(
                "Has agotado tus intentos. Tu acceso está bloqueado durante {$restantesSeg} segundos",
                429,
                [
                    'intentos_restantes' => 0,
                    'bloqueado'          => true,
                    'bloqueado_segundos' => $restantesSeg,
                ]
            );
            return;
        }
        // ── Fin del control de intentos ───────────────────────────────────────

        $usuario = Database::one(
            "SELECT u.*, r.nom_rol
             FROM usuario u
             INNER JOIN rol r ON u.id_rol_usu = r.id_rol
             WHERE (u.num_doc_usu = :id1 OR u.corre_usu = :id2)
             LIMIT 1",
            [':id1' => $identificador, ':id2' => $identificador]
        );

        // Verificar contraseña con Password::verify (soporta bcrypt, MD5 y texto plano)
        $credencialesOk = $usuario && Password::verify($password, (string)$usuario['pass_usu']);

        if (!$credencialesOk) {
            $intentosData['intentos'] = (int)$intentosData['intentos'] + 1;

            if ($intentosData['intentos'] >= self::MAX_INTENTOS) {
                $intentosData['bloqueadoHasta'] = $ahora + self::BLOQUEO_SEGUNDOS;
                @file_put_contents($archivoCache, json_encode($intentosData));
                $this->error(
                    'Has agotado tus intentos. Tu acceso está bloqueado durante ' . self::BLOQUEO_SEGUNDOS . ' segundos',
                    429,
                    [
                        'intentos_restantes' => 0,
                        'bloqueado'          => true,
                        'bloqueado_segundos' => self::BLOQUEO_SEGUNDOS,
                    ]
                );
                return;
            }

            @file_put_contents($archivoCache, json_encode($intentosData));
            $restantes = self::MAX_INTENTOS - $intentosData['intentos'];
            $msg = $restantes === 1
                ? 'Contraseña incorrecta. Te queda 1 intento'
                : "Contraseña incorrecta. Te quedan {$restantes} intentos";

            $this->error($msg, 401, [
                'intentos_restantes' => $restantes,
                'bloqueado'          => false,
                'bloqueado_segundos' => 0,
            ]);
            return;
        }

        // Verificar cuenta activa
        if ((int)$usuario['estado'] !== Config::USU_ACTIVO) {
            $this->error('Cuenta inactiva. Contacte al administrador.', 403);
            return;
        }

        // Roles permitidos en la app móvil: Admin (1) y Conductor (2)
        $rolId = (int)$usuario['id_rol_usu'];
        if (!in_array($rolId, [Config::ROL_ADMIN, Config::ROL_CONDUCTOR], true)) {
            $this->error('Acceso exclusivo para Administradores y Conductores', 403);
            return;
        }

        // Resetear intentos fallidos tras inicio de sesión exitoso
        @unlink($archivoCache);

        // ── Verificación de sesión única por dispositivo ──────────────────────
        // Si el device_id viene en el request y el usuario ya tiene una sesión
        // activa en OTRO dispositivo, bloquear el acceso.
        if ($deviceId !== '') {
            $sesionOtroDispositivo = $this->tokenMovil->obtenerSesionActivaOtroDispositivo(
                (int)$usuario['id_usu'],
                $deviceId
            );
            if ($sesionOtroDispositivo) {
                $this->error(
                    'Ya existe una sesión activa en otro dispositivo. Cierra sesión en ese dispositivo para continuar.',
                    409,
                    ['sesion_activa' => true]
                );
                return;
            }
        }
        // ── Fin verificación sesión única ─────────────────────────────────────

        $tokens = $this->tokenMovil->emitir((int)$usuario['id_usu'], $dispositivo, $ip, $deviceId ?: null);

        // Registro de auditoría
        Logger::registrar(
            Database::pdo(),
            'LOGIN_MOVIL',
            "Inicio de sesión exitoso en la aplicación móvil desde {$dispositivo}",
            (int)$usuario['id_usu'],
            (string)$usuario['nom_usu'],
            (string)$usuario['nom_rol']
        );
        NotificacionService::notificarInicioSesionApp(
            (int)$usuario['id_usu'],
            (string)$usuario['nom_usu'],
            (string)$usuario['nom_rol'],
            $dispositivo
        );

        $usuarioData = [
            'id_usu'    => (int)$usuario['id_usu'],
            'nombre'    => (string)$usuario['nom_usu'],
            'documento' => (string)$usuario['num_doc_usu'],
            'correo'    => (string)$usuario['corre_usu'],
            'rol'       => (string)$usuario['nom_rol'],
            'rol_id'    => $rolId,
        ];

        $this->exito([
            'token'   => $tokens,
            'usuario' => $usuarioData,
        ], 'Inicio de sesión exitoso');
    }

    public function refresh(): void
    {
        $input = json_decode(file_get_contents('php://input'), true);
        $refreshToken = trim((string)($input['refresh_token'] ?? ''));

        if ($refreshToken === '') {
            $this->error('Token de refresco requerido', 422);
            return;
        }

        $ip = $_SERVER['REMOTE_ADDR'] ?? '127.0.0.1';
        $tokens = $this->tokenMovil->rotar($refreshToken, 'Móvil', $ip);

        if (!$tokens) {
            $this->error('Token de refresco inválido o expirado', 401);
            return;
        }

        $this->exito(['token' => $tokens], 'Token renovado exitosamente');
    }

    public function logout(array $usuario): void
    {
        $this->tokenMovil->revocarPorUsuario((int)$usuario['id_usu']);

        Logger::registrar(
            Database::pdo(),
            'LOGOUT_MOVIL',
            'Cierre de sesión móvil',
            (int)$usuario['id_usu'],
            (string)$usuario['nom_usu'],
            (string)$usuario['nom_rol']
        );
        NotificacionService::notificarCierreSesionApp(
            (int)$usuario['id_usu'],
            (string)$usuario['nom_usu'],
            (string)$usuario['nom_rol']
        );

        $this->exito(null, 'Sesión cerrada exitosamente');
    }

    public function me(array $usuario): void
    {
        $u = Database::one(
            "SELECT u.id_usu, u.nom_usu, u.num_doc_usu, u.corre_usu, u.id_rol_usu, r.nom_rol
             FROM usuario u
             INNER JOIN rol r ON u.id_rol_usu = r.id_rol
             WHERE u.id_usu = ?",
            [(int)$usuario['id_usu']]
        );

        if (!$u) {
            $this->error('Usuario no encontrado', 404);
            return;
        }

        $usuarioData = [
            'id_usu'    => (int)$u['id_usu'],
            'nombre'    => (string)$u['nom_usu'],
            'documento' => (string)$u['num_doc_usu'],
            'correo'    => (string)$u['corre_usu'],
            'rol'       => (string)$u['nom_rol'],
            'rol_id'    => (int)$u['id_rol_usu'],
        ];

        $this->exito(['usuario' => $usuarioData], 'Perfil de usuario obtenido');
    }

    private function exito($datos = null, string $mensaje = 'Operación exitosa', int $codigo = 200): void
    {
        http_response_code($codigo);
        $res = [
            'success' => true,
            'status'  => true,
            'message' => $mensaje,
            'mensaje' => $mensaje,
            'data'    => $datos,
            'datos'   => $datos,
        ];
        echo json_encode($res, JSON_UNESCAPED_UNICODE);
        exit;
    }

    private function error(string $mensaje, int $codigo = 400, $errores = null): void
    {
        http_response_code($codigo);
        $res = [
            'success' => false,
            'status'  => false,
            'message' => $mensaje,
            'mensaje' => $mensaje,
            'errors'  => $errores,
            'errores' => $errores,
        ];
        echo json_encode($res, JSON_UNESCAPED_UNICODE);
        exit;
    }
}
