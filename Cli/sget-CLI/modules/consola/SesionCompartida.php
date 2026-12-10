<?php
/**
 * Presencia compartida entre las aplicaciones web y CLI de SGET.
 * Requiere la tabla sget_sesiones_compartidas de la migracion propuesta.
 */
declare(strict_types=1);

final class SesionCompartida
{
    private const TIEMPO_VIGENCIA_SEGUNDOS = 180;
    private static ?bool $tablaDisponible = null;

    private static function tablaDisponible(PDO $conexion): bool
    {
        if (self::$tablaDisponible !== null) {
            return self::$tablaDisponible;
        }

        try {
            $consulta = $conexion->prepare(
                'SELECT COUNT(*) FROM information_schema.tables
                  WHERE table_schema = DATABASE() AND table_name = :tabla'
            );
            $consulta->execute(['tabla' => 'sget_sesiones_compartidas']);
            self::$tablaDisponible = (int) $consulta->fetchColumn() > 0;
        } catch (Throwable $error) {
            self::$tablaDisponible = false;
        }

        return self::$tablaDisponible;
    }

    public static function abrir(PDO $conexion, int $idUsuario, string $cliente): string|false
    {
        if ($idUsuario <= 0 || !in_array($cliente, ['web', 'cli'], true)
            || !self::tablaDisponible($conexion)) {
            return false;
        }

        try {
            $token = bin2hex(random_bytes(32));
            $consulta = $conexion->prepare(
                'INSERT INTO sget_sesiones_compartidas
                    (id_usu, cliente, token_hash, iniciada_en, ultima_actividad, cerrada_en)
                 VALUES (:id_usu, :cliente, :token_hash, NOW(), NOW(), NULL)'
            );
            $consulta->execute([
                'id_usu' => $idUsuario,
                'cliente' => $cliente,
                'token_hash' => hash('sha256', $token),
            ]);
            return $token;
        } catch (Throwable $error) {
            error_log('[SGET] No se pudo registrar la sesion compartida.');
            return false;
        }
    }

    public static function actualizar(PDO $conexion, string $token): bool
    {
        if (!self::tablaDisponible($conexion)) {
            return false;
        }

        try {
            $consulta = $conexion->prepare(
                'UPDATE sget_sesiones_compartidas
                    SET ultima_actividad = NOW()
                  WHERE token_hash = :token_hash AND cerrada_en IS NULL'
            );
            $consulta->execute(['token_hash' => hash('sha256', $token)]);
            return $consulta->rowCount() > 0;
        } catch (Throwable $error) {
            error_log('[SGET] No se pudo actualizar la sesion compartida.');
            return false;
        }
    }

    public static function cerrar(PDO $conexion, string $token): void
    {
        if (!self::tablaDisponible($conexion)) {
            return;
        }

        try {
            $consulta = $conexion->prepare(
                'UPDATE sget_sesiones_compartidas
                    SET cerrada_en = NOW(), ultima_actividad = NOW()
                  WHERE token_hash = :token_hash AND cerrada_en IS NULL'
            );
            $consulta->execute(['token_hash' => hash('sha256', $token)]);
        } catch (Throwable $error) {
            error_log('[SGET] No se pudo cerrar la sesion compartida.');
        }
    }

    /** Guarda en el buzón web los eventos de inicio y cierre de la sesión CLI. */
    public static function notificar(PDO $conexion, int $idUsuario, string $evento, string $token): void
    {
        $mensajes = [
            'inicio' => [
                'titulo' => 'Sesión CLI iniciada',
                'cuerpo' => 'Se inició una sesión en la consola SGET-CLI para tu cuenta.',
            ],
            'cierre' => [
                'titulo' => 'Sesión CLI finalizada',
                'cuerpo' => 'La sesión de la consola SGET-CLI se cerró.',
            ],
        ];
        if ($idUsuario <= 0 || $token === '' || !isset($mensajes[$evento])) {
            return;
        }

        try {
            $firma = 'cli_sesion_' . $evento . ':' . hash('sha256', $token);
            $consulta = $conexion->prepare(
                'INSERT INTO notificacion
                    (id_usu, tipo, titulo, cuerpo, id_via, firma, leida, fec_envio)
                 VALUES (:id_usu, :tipo, :titulo, :cuerpo, NULL, :firma, 0, NOW())'
            );
            $consulta->execute([
                'id_usu' => $idUsuario,
                'tipo' => 'sistema',
                'titulo' => $mensajes[$evento]['titulo'],
                'cuerpo' => $mensajes[$evento]['cuerpo'],
                'firma' => $firma,
            ]);
        } catch (Throwable $error) {
            error_log('[SGET-CLI] No se pudo guardar la notificacion de sesion.');
        }
    }

    public static function estaActiva(PDO $conexion, int $idUsuario, string $cliente): bool
    {
        if ($idUsuario <= 0 || !in_array($cliente, ['web', 'cli'], true)
            || !self::tablaDisponible($conexion)) {
            return false;
        }

        try {
            $desde = date('Y-m-d H:i:s', time() - self::TIEMPO_VIGENCIA_SEGUNDOS);
            $consulta = $conexion->prepare(
                'SELECT 1
                   FROM sget_sesiones_compartidas
                  WHERE id_usu = :id_usu AND cliente = :cliente
                    AND cerrada_en IS NULL AND ultima_actividad >= :desde
                  LIMIT 1'
            );
            $consulta->execute([
                'id_usu' => $idUsuario,
                'cliente' => $cliente,
                'desde' => $desde,
            ]);
            return $consulta->fetchColumn() !== false;
        } catch (Throwable $error) {
            error_log('[SGET] No se pudo consultar la sesion compartida.');
            return false;
        }
    }

    public static function usuarioPorDocumento(PDO $conexion, string $documento): ?int
    {
        try {
            $consulta = $conexion->prepare(
                'SELECT id_usu FROM usuario WHERE num_doc_usu = :documento LIMIT 1'
            );
            $consulta->execute(['documento' => $documento]);
            $id = $consulta->fetchColumn();
            return $id === false ? null : (int) $id;
        } catch (Throwable $error) {
            error_log('[SGET] No se pudo comprobar el documento.');
            return null;
        }
    }
}
