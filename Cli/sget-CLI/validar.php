<?php
declare(strict_types=1);

require_once __DIR__ . '/config/conexion.php';
require_once __DIR__ . '/modules/consola/Colores.php';
require_once __DIR__ . '/modules/consola/ConsolaUI.php';
require_once __DIR__ . '/modules/consola/SesionCompartida.php';

if (!isset($usuario, $contrasena)) {
    error_log('[SGET-CLI] No se recibieron las credenciales.');
    ConsolaUI::mostrarError('No fue posible validar el acceso.');
    return false;
}

$usuario = trim((string) $usuario);
$contrasena = (string) $contrasena;

if ($usuario === '' || $contrasena === '') {
    ConsolaUI::mostrarError('Debes ingresar ambos campos.');
    return false;
}

try {
    $conexion = getConnection();

    $sql = 'SELECT
                id_usu,
                num_doc_usu,
                nom_usu,
                pass_usu,
                id_rol_usu,
                estado
            FROM usuario
            WHERE num_doc_usu = :documento
            LIMIT 1';

    $consulta = $conexion->prepare($sql);
    $consulta->execute(['documento' => $usuario]);

    $cuenta = $consulta->fetch(PDO::FETCH_ASSOC);

    $credencialesValidas = false;

    if (is_array($cuenta) && isset($cuenta['pass_usu'])) {
        $almacenada = (string) $cuenta['pass_usu'];

        // Reconocer hashes generados por password_hash().
        $pareceHashPHP = preg_match(
            '/^\$(2y|2a|2b|argon2i|argon2id)\$/',
            $almacenada
        ) === 1;

        if ($pareceHashPHP) {
            // Nunca comparar una contraseña directamente con un hash.
            $credencialesValidas = password_verify(
                $contrasena,
                $almacenada
            );
        } else {
            /*
             * Compatibilidad temporal con contraseñas heredadas
             * almacenadas en texto plano.
             *
             * No modifica la base de datos. Retira este fallback
             * cuando las credenciales hayan sido migradas a hashes.
             */
            $credencialesValidas = hash_equals(
                $almacenada,
                $contrasena
            );
        }
    }

    if (!$credencialesValidas) {
        usleep(500000);

        error_log(
            '[SGET-CLI] Falló la autenticación para el documento indicado.'
        );
        ConsolaUI::mostrarError(
            'El documento o la contraseña son incorrectos.'
        );
        return false;
    }

    // Comprobar que la cuenta esté activa.
    $estadoActivo = defined('USU_ACTIVO')
        ? (int) constant('USU_ACTIVO')
        : 1;

    if ((int) $cuenta['estado'] !== $estadoActivo) {
        ConsolaUI::mostrarAdvertencia(
            'Esta cuenta se encuentra inactiva.'
        );
        return false;
    }

    // Por ahora, únicamente está habilitado el rol administrador.
    if ((int) $cuenta['id_rol_usu'] !== 1) {
        ConsolaUI::mostrarAdvertencia(
            'Tus credenciales son correctas, pero los módulos de tu rol aún no están disponibles.'
        );
        return false;
    }

    $idUsuarioSesion = (int) $cuenta['id_usu'];
    $nombreUsuarioSesion = (string) $cuenta['nom_usu'];
    $_SESSION = isset($_SESSION) && is_array($_SESSION) ? $_SESSION : [];
    $_SESSION['id_usu'] = $idUsuarioSesion;
    $_SESSION['documento'] = (string) $cuenta['num_doc_usu'];
    $_SESSION['nombre_usuario'] = $nombreUsuarioSesion;
    $_SESSION['nom_rol'] = 'Administrador';
    $_SESSION['sget_cli_ultima_actividad'] = microtime(true);
    $_SERVER['HTTP_USER_AGENT'] = 'SGET-CLI';
    if (!defined('SGET_AUTHENTICATED_CLI')) {
        define('SGET_AUTHENTICATED_CLI', true);
    }

    $archivoLogger = dirname(__DIR__, 2) . DIRECTORY_SEPARATOR . 'helpers'
        . DIRECTORY_SEPARATOR . 'Logger.php';
    if (is_file($archivoLogger) && is_readable($archivoLogger)) {
        require_once $archivoLogger;
    }
    if (class_exists('Logger')) {
        Logger::registrar(
            $conexion,
            'INICIO_SESION_CLI',
            'Inicio de sesión desde SGET-CLI.',
            $idUsuarioSesion,
            $nombreUsuarioSesion,
            'Administrador'
        );
    }

    if (SesionCompartida::estaActiva($conexion, (int) $cuenta['id_usu'], 'web')) {
        ConsolaUI::mostrarInfo('Esta cuenta ya mantiene una sesion activa en el navegador.');
    }

    $sesionCompartidaToken = SesionCompartida::abrir(
        $conexion,
        (int) $cuenta['id_usu'],
        'cli'
    );
    if (is_string($sesionCompartidaToken)) {
        SesionCompartida::notificar($conexion, $idUsuarioSesion, 'inicio', $sesionCompartidaToken);
    }
    register_shutdown_function(static function () use ($conexion, $idUsuarioSesion, $nombreUsuarioSesion, $sesionCompartidaToken): void {
        if (is_string($sesionCompartidaToken)) {
            SesionCompartida::cerrar($conexion, $sesionCompartidaToken);
            SesionCompartida::notificar($conexion, $idUsuarioSesion, 'cierre', $sesionCompartidaToken);
        }
        if (class_exists('Logger')) {
            Logger::registrar(
                $conexion,
                'CIERRE_SESION_CLI',
                'Cierre de sesión de SGET-CLI.',
                $idUsuarioSesion,
                $nombreUsuarioSesion,
                'Administrador'
            );
        }
    });

    $nombre = htmlspecialchars(
        (string) $cuenta['nom_usu'],
        ENT_QUOTES,
        'UTF-8'
    );

    ConsolaUI::mostrarExito('Inicio de sesión exitoso.');
    ConsolaUI::mostrarInfo('Bienvenido, ' . $nombre . '.');

    $vistaAdmin = __DIR__ . '/views/admin.php';

    if (!is_file($vistaAdmin) || !is_readable($vistaAdmin)) {
        error_log('[SGET-CLI] No se encuentra disponible la vista administrativa.');
        ConsolaUI::mostrarError(
            'No se pudo cargar el menú administrativo.'
        );
        return false;
    }

    ConsolaUI::limpiarPantalla();

    require $vistaAdmin;

    return true;

} catch (Throwable $e) {
    // El detalle técnico queda en el registro del servidor.
    // Nunca registrar la contraseña ni el hash.
    error_log('[SGET-CLI] Error de autenticación: ' . $e->getMessage());

    ConsolaUI::mostrarError('No fue posible validar el acceso.');
    return false;
}
