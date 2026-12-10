<?php
declare(strict_types=1);

require_once __DIR__ . '/Database.php';

final class SesionesCompartidas
{
    private const VIGENCIA_SEGUNDOS = 180;

    public static function abrir(int $idUsuario, string $cliente): ?string
    {
        if ($idUsuario <= 0 || !in_array($cliente, ['web', 'cli'], true)) return null;
        try {
            $token = bin2hex(random_bytes(32));
            Database::query(
                'INSERT INTO sget_sesiones_compartidas
                    (id_usu, cliente, token_hash, iniciada_en, ultima_actividad, cerrada_en)
                 VALUES (?, ?, ?, NOW(), NOW(), NULL)',
                [$idUsuario, $cliente, hash('sha256', $token)]
            );
            return $token;
        } catch (Throwable $error) {
            error_log('[SGET] No se pudo registrar la sesion compartida.');
            return null;
        }
    }

    public static function actualizar(string $token): void
    {
        if ($token === '') return;
        try {
            Database::query(
                'UPDATE sget_sesiones_compartidas SET ultima_actividad = NOW()
                  WHERE token_hash = ? AND cerrada_en IS NULL',
                [hash('sha256', $token)]
            );
        } catch (Throwable $error) {
            error_log('[SGET] No se pudo actualizar la sesion compartida.');
        }
    }

    public static function cerrar(string $token): void
    {
        if ($token === '') return;
        try {
            Database::query(
                'UPDATE sget_sesiones_compartidas
                    SET cerrada_en = NOW(), ultima_actividad = NOW()
                  WHERE token_hash = ? AND cerrada_en IS NULL',
                [hash('sha256', $token)]
            );
        } catch (Throwable $error) {
            error_log('[SGET] No se pudo cerrar la sesion compartida.');
        }
    }

    public static function estaActiva(int $idUsuario, string $cliente): bool
    {
        if ($idUsuario <= 0 || !in_array($cliente, ['web', 'cli'], true)) return false;
        try {
            $desde = date('Y-m-d H:i:s', time() - self::VIGENCIA_SEGUNDOS);
            return Database::scalar(
                'SELECT 1 FROM sget_sesiones_compartidas
                  WHERE id_usu = ? AND cliente = ? AND cerrada_en IS NULL
                    AND ultima_actividad >= ? LIMIT 1',
                [$idUsuario, $cliente, $desde]
            ) !== null;
        } catch (Throwable $error) {
            error_log('[SGET] No se pudo consultar la sesion compartida.');
            return false;
        }
    }
}