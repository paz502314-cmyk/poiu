<?php
/**
 * controllers/auth_google.php
 * -----------------------------------------------------------------------------
 * Inicio y registro de sesión con Google (Google Identity Services).
 * -----------------------------------------------------------------------------
 * QUÉ COMPROBABA ANTES
 *   Solo `isset($payload['email'])`. Eso no es autenticación: es suposición.
 *   Un `tokeninfo` devuelve 200 para cualquier id_token bien formado, y el
 *   endpoint se quedaba ahí. Faltaba todo lo que hace que el token sea DE
 *   ESTA aplicación y no de otra:
 *
 *     · `aud` / `azp`  — el token se emitió para otro cliente distinto.
 *     · `iss`          — no lo emitió accounts.google.com.
 *     · `exp` / `iat`  — token caducado o emitido en el futuro.
 *     · `email_verified` — una cuenta sin correo verificado no demuestra nada.
 *     · `sub`          — la identidad estable; sin él no hay `google_id` fiable.
 *
 *   Además:
 *     · No comprobaba que la cuenta estuviera ACTIVA: una cuenta suspendida
 *       seguía entrando por Google.
 *     · No regeneraba el ID de sesión (session fixation).
 *     · No exigía CSRF, de modo que unthird-party podía forzar el enlace de
 *       una cuenta Google con el navegador de la víctima.
 *     · Construía el SQL concatenando cadenas escapadas a mano.
 *     · Las cuentas nuevas se creaban con documento sintético y contraseña
 *       aleatoria sin pedir las credenciales que el usuario necesita después.
 *
 * AHORA
 *   Valida el token por completo, usa PDO conSentencias preparadas, aplica el
 *   MISMO `Auth::establecerSesion()` que el login normal (mismos roles, mismos
 *   permisos, mismo control de inactividad). Una cuenta nueva se crea solo
 *   después de capturar documento y contraseña.
 * -----------------------------------------------------------------------------
 */
declare(strict_types=1);

require_once dirname(__DIR__) . '/core/bootstrap.php';

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store, no-cache, must-revalidate');

/** Responde y termina. */
$responder = static function (bool $ok, string $mensaje, array $extra = []): void {
    http_response_code($ok ? 200 : 401);
    echo json_encode(
        array_merge(['success' => $ok, 'message' => $mensaje], $extra),
        JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES
    );
    exit;
};

/* -------------------------------------------------------------------------- */
/* 1. Solo POST, con cuerpo JSON                                                */
/* -------------------------------------------------------------------------- */
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    $responder(false, 'Método no permitido.');
}

$entrada = json_decode((string) file_get_contents('php://input'), true);
$token   = trim((string) ($entrada['token'] ?? ''));

/* -------------------------------------------------------------------------- */
/* 2. CSRF                                                                     */
/* -------------------------------------------------------------------------- */
/*
 * El token se entrega al montar el botón (ver assets/js/sget-google.js, que lo
 * lee de `window.SGET_CSRF`). Sin esta comprobación, cualquier página podría
 * POSTear aquí con el token de un tercero y vincular su Google a la cuenta SGET
 * de la víctima (login CSRF).
 */
if (!Auth::validarToken((string) ($entrada['csrf'] ?? ''))) {
    $responder(false, 'La sesión caducó. Recarga la página e inténtalo de nuevo.');
}

/* -------------------------------------------------------------------------- */
/* 2.1 Completar datos la primera vez que se usa Google                       */
/* -------------------------------------------------------------------------- */
if (($entrada['accion'] ?? '') === 'completar') {
    $pendiente = $_SESSION['sget_google_pendiente'] ?? null;
    $claveTemporal = trim((string)($entrada['completion_key'] ?? ''));
    if (!is_array($pendiente)
        || (int)($pendiente['vence'] ?? 0) < time()
        || $claveTemporal === ''
        || !hash_equals((string)($pendiente['clave_hash'] ?? ''), hash('sha256', $claveTemporal))
    ) {
        unset($_SESSION['sget_google_pendiente']);
        $responder(false, 'El proceso de registro venció. Vuelve a iniciar sesión con Google.');
    }

    $documento = trim((string)($entrada['documento'] ?? ''));
    $clave = (string)($entrada['password'] ?? '');
    $tipoDocumento = strtoupper(trim((string)($entrada['tipo_doc'] ?? '')));
    if (mb_strlen($documento) < 5 || mb_strlen($documento) > 20) {
        $responder(false, 'El número de documento debe tener entre 5 y 20 caracteres.');
    }
    if (!in_array($tipoDocumento, ['CC', 'TI', 'CE', 'PP'], true)) {
        $responder(false, 'Selecciona un tipo de documento válido.');
    }
    if ($clave === '' || mb_strlen($clave) > Password::MAX) {
        $responder(false, 'Escribe una contraseña válida.');
    }

    $tipoPendiente = (string)($pendiente['tipo'] ?? 'nuevo');
    if ($tipoPendiente !== 'vincular') {
        if ($errorClave = Password::validar($clave, 'La contraseña')) {
            $responder(false, $errorClave);
        }
    }

    try {
        Database::begin();
        $sub = (string)$pendiente['sub'];
        $correoPendiente = (string)$pendiente['correo'];
        $usuarioIdPendiente = (int)($pendiente['id_usuario'] ?? 0);

        if ($usuarioIdPendiente > 0) {
            $usuario = Database::one('SELECT * FROM usuario WHERE id_usu = ? FOR UPDATE', [$usuarioIdPendiente]);
            if (!$usuario || strtolower((string)$usuario['corre_usu']) !== $correoPendiente) {
                Database::rollback();
                $responder(false, 'No encontramos la cuenta de SGET asociada a ese correo.');
            }
            if ((int)$usuario['estado'] !== Config::USU_ACTIVO) {
                Database::rollback();
                $responder(false, 'Tu cuenta está desactivada. Contacta al administrador de SGET.');
            }
            if (!empty($usuario['google_id']) && (string)$usuario['google_id'] !== $sub) {
                Database::rollback();
                $responder(false, 'Esa cuenta ya está vinculada a otra cuenta de Google.');
            }

            $cuentaGoogleIncompleta = str_starts_with(strtoupper((string)$usuario['num_doc_usu']), 'G-');
            if ($cuentaGoogleIncompleta) {
                $ocupado = Database::one('SELECT id_usu FROM usuario WHERE num_doc_usu = ? AND id_usu <> ? LIMIT 1', [$documento, $usuarioIdPendiente]);
                if ($ocupado) {
                    Database::rollback();
                    $responder(false, 'Ese número de documento ya está registrado en SGET.');
                }
                Database::query(
                    'UPDATE usuario SET tip_doc_usu = ?, num_doc_usu = ?, pass_usu = ?, google_id = ? WHERE id_usu = ?',
                    [$tipoDocumento, $documento, Password::hash($clave), $sub, $usuarioIdPendiente]
                );
            } else {
                if (!hash_equals((string)$usuario['num_doc_usu'], $documento)
                    || !Password::verify($clave, (string)$usuario['pass_usu'])
                ) {
                    Database::rollback();
                    $responder(false, 'El documento o la contraseña no coinciden con la cuenta de SGET.');
                }
                if (empty($usuario['google_id'])) {
                    Database::query('UPDATE usuario SET google_id = ? WHERE id_usu = ?', [$sub, $usuarioIdPendiente]);
                }
            }
            $idUsuario = $usuarioIdPendiente;
        } else {
            $ocupado = Database::one(
                'SELECT id_usu FROM usuario WHERE num_doc_usu = ? OR LOWER(corre_usu) = ? LIMIT 1 FOR UPDATE',
                [$documento, $correoPendiente]
            );
            if ($ocupado) {
                Database::rollback();
                $responder(false, 'El documento o el correo ya tiene una cuenta. Inicia sesión con esa cuenta y vincula Google desde allí.');
            }

            $idUsuario = Database::insert(
                'INSERT INTO usuario
                    (tip_doc_usu, num_doc_usu, nom_usu, corre_usu, pass_usu,
                     id_rol_usu, estado, est_con_usu, google_id, acepta_politica, fecha_acepta_politica)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, 1, NOW())',
                [
                    $tipoDocumento, $documento, mb_substr((string)$pendiente['nombre'], 0, 100),
                    $correoPendiente, Password::hash($clave), Config::ROL_PASAJERO,
                    Config::USU_ACTIVO, null, $sub,
                ]
            );
        }

        Database::commit();
    } catch (Throwable $e) {
        Database::rollback();
        error_log('[SGET][Google][completar] ' . $e->getMessage());
        if (Database::errorEs($e, [1062, 1586])) {
            $responder(false, 'El documento o el correo ya están registrados.');
        }
        $responder(false, 'No se pudieron guardar los datos. Inténtalo de nuevo.');
    }

    unset($_SESSION['sget_google_pendiente']);
    $fila = Database::one(
        'SELECT id_usu, tip_doc_usu, num_doc_usu, nom_usu, corre_usu, id_rol_usu, estado
           FROM usuario WHERE id_usu = ?',
        [$idUsuario]
    );
    if (!$fila) $responder(false, 'No encontramos la cuenta de SGET asociada.');

    Auth::establecerSesion($fila);
    Logger::registrar(Database::pdo(), 'COMPLETAR_CUENTA_GOOGLE', sprintf(
        'Cuenta Google completada/vinculada para el usuario #%d (%s).',
        (int)$fila['id_usu'], (string)$fila['num_doc_usu']
    ));
    $responder(true, 'Cuenta configurada correctamente.', ['redirect' => Auth::inicioDespuesLogin()]);
}

// Solo el primer paso OAuth requiere el id_token. El segundo paso se autoriza
// con la clave temporal guardada en sesión y la protección CSRF.
if ($token === '') {
    $responder(false, 'No se recibió el token de Google.');
}

/* -------------------------------------------------------------------------- */
/* 3. Verificación del id_token                                                */
/* -------------------------------------------------------------------------- */
const GOOGLE_CLIENT_ID = '916674198156-4uh6adhaklk2bpsvli6hnmrgg0bgktlp.apps.googleusercontent.com';
const GOOGLE_EMISORES  = ['https://accounts.google.com', 'accounts.google.com'];

$respuesta = @file_get_contents(
    'https://oauth2.googleapis.com/tokeninfo?id_token=' . rawurlencode($token),
    false,
    stream_context_create(['http' => ['timeout' => 8, 'ignore_errors' => true]])
);

if ($respuesta === false) {
    $responder(false, 'No se pudo contactar con Google. Revisa tu conexión e inténtalo de nuevo.');
}

$claims = json_decode((string) $respuesta, true);
if (!is_array($claims) || $claims === []) {
    $responder(false, 'La respuesta de Google no fue válida.');
}

// 3.1 Emisor
if (!in_array((string) ($claims['iss'] ?? ''), GOOGLE_EMISORES, true)) {
    $responder(false, 'El token no fue emitido por Google.');
}

// 3.2 Audiencia: debe ser NUESTRA aplicación web.
$aud = (string) ($claims['aud'] ?? '');
if ($aud !== GOOGLE_CLIENT_ID) {
    error_log('[SGET][Google] id_token con aud inesperada: ' . $aud);
    $responder(false, 'Ese token de Google no es válido para SGET.');
}

// 3.3 Parte autorizada (solo cuando hay varios clientes en la misma nube).
$azp = (string) ($claims['azp'] ?? '');
if ($azp !== '' && $azp !== GOOGLE_CLIENT_ID) {
    $responder(false, 'Ese token de Google no está autorizado para SGET.');
}

// 3.4 Caducidad. `tokeninfo` ya la aplica, pero se comprueba por si acaso.
$exp = (int) ($claims['exp'] ?? 0);
if ($exp > 0 && $exp < time() - 60) {
    $responder(false, 'La sesión de Google caducó. Vuelve a iniciar sesión.');
}

// 3.5 Identidad y correo verificado: sin esto no hay cuenta que crear.
$sub            = trim((string) ($claims['sub'] ?? ''));
$correo         = strtolower(trim((string) ($claims['email'] ?? '')));
$nombreGoogle   = trim((string) ($claims['name'] ?? ''));
$verificado     = ($claims['email_verified'] ?? null);

if ($sub === '') {
    $responder(false, 'Google no devolvió una identidad de usuario válida.');
}
if ($correo === '' || !filter_var($correo, FILTER_VALIDATE_EMAIL)) {
    $responder(false, 'Google no devolvió un correo válido.');
}
// `email_verified` llega como booleano o como cadena "true".
$esVerificado = ($verificado === true || $verificado === 1 || $verificado === 'true');
if (!$esVerificado) {
    $responder(false, 'El correo de esa cuenta de Google no está verificado.');
}

$nombre = $nombreGoogle !== '' ? $nombreGoogle : explode('@', $correo)[0];

/* -------------------------------------------------------------------------- */
/* 4. Cuenta vinculada, existente o nueva                                     */
/* -------------------------------------------------------------------------- */
try {
    $usuario = Database::one('SELECT * FROM usuario WHERE google_id = ? LIMIT 1', [$sub]);
    if (!$usuario) {
        $usuario = Database::one('SELECT * FROM usuario WHERE LOWER(corre_usu) = ? LIMIT 1', [$correo]);
    }
} catch (Throwable $e) {
    error_log('[SGET][Google] ' . $e->getMessage());
    $responder(false, 'No se pudo consultar la cuenta de SGET.');
}

$requiereCompletar = false;
$tipoPendiente = 'nuevo';
$idUsuarioPendiente = 0;

if ($usuario) {
    if (!empty($usuario['google_id']) && (string)$usuario['google_id'] !== $sub) {
        $responder(false, 'Esa cuenta ya está vinculada a otra cuenta de Google.');
    }
    if ((int)$usuario['estado'] !== Config::USU_ACTIVO) {
        $responder(false, 'Tu cuenta está desactivada. Contacta al administrador de SGET.');
    }

    $idUsuarioPendiente = (int)$usuario['id_usu'];
    if (str_starts_with(strtoupper((string)$usuario['num_doc_usu']), 'G-')) {
        // Cuentas creadas por la versión anterior del acceso Google tenían
        // documento sintético y contraseña aleatoria: se completan ahora.
        $requiereCompletar = true;
        $tipoPendiente = 'nuevo';
        $correo = strtolower((string)$usuario['corre_usu']);
    } elseif (empty($usuario['google_id'])) {
        // Una cuenta SGET previa solo se vincula después de verificar documento
        // y contraseña, evitando tomarla solo por conocer su correo.
        $requiereCompletar = true;
        $tipoPendiente = 'vincular';
        $correo = strtolower((string)$usuario['corre_usu']);
    }
}

if (!$usuario || $requiereCompletar) {
    $claveTemporal = bin2hex(random_bytes(32));
    $_SESSION['sget_google_pendiente'] = [
        'clave_hash' => hash('sha256', $claveTemporal),
        'sub' => $sub,
        'correo' => $correo,
        'nombre' => $nombre,
        'id_usuario' => $idUsuarioPendiente,
        'tipo' => $tipoPendiente,
        'vence' => time() + 600,
    ];
    $responder(true, 'Completa tu documento y contraseña para continuar.', [
        'needs_completion' => true,
        'completion_key' => $claveTemporal,
        'email' => $correo,
        'mode' => $tipoPendiente,
    ]);
}

$fila = Database::one(
    'SELECT id_usu, tip_doc_usu, num_doc_usu, nom_usu, corre_usu, id_rol_usu, estado
       FROM usuario WHERE id_usu = ?',
    [(int)$usuario['id_usu']]
);
if (!$fila) $responder(false, 'No encontramos la cuenta de SGET asociada.');

Auth::establecerSesion($fila);
Logger::registrar(Database::pdo(), 'LOGIN_GOOGLE', sprintf(
    'Acceso con Google del usuario #%d (%s, rol %d).',
    (int)$fila['id_usu'], (string)$fila['nom_usu'], (int)$fila['id_rol_usu']
));
$responder(true, 'Sesión iniciada correctamente.', ['redirect' => Auth::inicioDespuesLogin()]);
