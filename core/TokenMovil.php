<?php
declare(strict_types=1);

require_once __DIR__ . '/Config.php';
require_once __DIR__ . '/Database.php';

class TokenMovil
{
    public const TOKEN_ACCESO_EXPIRACION  = 3600;      // 1 hora
    public const TOKEN_REFRESH_EXPIRACION = 2592000;   // 30 dias
    public const TOKEN_LONGITUD           = 64;

    /**
     * Verifica si el usuario ya tiene una sesión activa en OTRO dispositivo.
     * Retorna el device_id del dispositivo ocupado, o null si está libre.
     */
    public function obtenerSesionActivaOtroDispositivo(int $idUsu, string $deviceId): ?array
    {
        return Database::one(
            "SELECT t.device_id, t.dispositivo, t.ip_origen
             FROM sget_tokens_movil t
             WHERE t.id_usu = :u
               AND t.device_id IS NOT NULL
               AND t.device_id <> :d
               AND t.revocado_en IS NULL
               AND t.expira_en > NOW()
             LIMIT 1",
            [':u' => $idUsu, ':d' => $deviceId]
        );
    }

    public function emitir(int $idUsu, ?string $dispositivo = null, ?string $ip = null, ?string $deviceId = null): array
    {
        $at = bin2hex(random_bytes(self::TOKEN_LONGITUD / 2));
        $rt = bin2hex(random_bytes(self::TOKEN_LONGITUD / 2));
        $ahora = new DateTimeImmutable('now', new DateTimeZone(defined('Config::ZONA_HORARIA') ? Config::ZONA_HORARIA : 'America/Bogota'));
        $expA = $ahora->modify('+' . self::TOKEN_ACCESO_EXPIRACION . ' seconds');
        $expR = $ahora->modify('+' . self::TOKEN_REFRESH_EXPIRACION . ' seconds');

        Database::query(
            "INSERT INTO sget_tokens_movil (id_usu, token_hash, refresh_hash, dispositivo, device_id, ip_origen, expira_en, refresh_expira_en)
             VALUES (:u, :th, :rh, :d, :did, :ip, :ea, :er)",
            [
                ':u'   => $idUsu,
                ':th'  => hash('sha256', $at),
                ':rh'  => hash('sha256', $rt),
                ':d'   => $dispositivo,
                ':did' => $deviceId,
                ':ip'  => $ip,
                ':ea'  => $expA->format('Y-m-d H:i:s'),
                ':er'  => $expR->format('Y-m-d H:i:s'),
            ]
        );

        return [
            'access_token'      => $at,
            'refresh_token'     => $rt,
            'expires_in'        => self::TOKEN_ACCESO_EXPIRACION,
            'expira_en'         => $expA->format('c'),
            'refresh_expira_en' => $expR->format('c'),
        ];
    }

    public function validar(string $at): ?array
    {
        return Database::one(
            "SELECT t.id_tok, t.id_usu, u.nom_usu, u.num_doc_usu, u.corre_usu, u.id_rol_usu, u.estado, r.nom_rol
             FROM sget_tokens_movil t
             INNER JOIN usuario u ON t.id_usu = u.id_usu
             INNER JOIN rol r ON u.id_rol_usu = r.id_rol
             WHERE t.token_hash = :h
               AND t.revocado_en IS NULL
               AND t.expira_en > NOW()
               AND u.estado = 1",
            [':h' => hash('sha256', $at)]
        );
    }

    public function rotar(string $rt, ?string $disp = null, ?string $ip = null): ?array
    {
        $tok = Database::one(
            "SELECT t.id_tok, t.id_usu, t.device_id
             FROM sget_tokens_movil t
             INNER JOIN usuario u ON t.id_usu = u.id_usu
             WHERE t.refresh_hash = :h
               AND t.revocado_en IS NULL
               AND t.refresh_expira_en > NOW()
               AND u.estado = 1",
            [':h' => hash('sha256', $rt)]
        );

        if (!$tok) {
            return null;
        }

        $this->revocar((int)$tok['id_tok']);
        return $this->emitir((int)$tok['id_usu'], $disp, $ip, $tok['device_id'] ?? null);
    }

    public function revocar(int $idTok): void
    {
        Database::query(
            "UPDATE sget_tokens_movil SET revocado_en = NOW() WHERE id_tok = :id AND revocado_en IS NULL",
            [':id' => $idTok]
        );
    }

    public function revocarPorUsuario(int $idUsu): void
    {
        Database::query(
            "UPDATE sget_tokens_movil SET revocado_en = NOW() WHERE id_usu = :id AND revocado_en IS NULL",
            [':id' => $idUsu]
        );
    }
}
