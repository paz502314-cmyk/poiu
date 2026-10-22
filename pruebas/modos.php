<?php
declare(strict_types=1);
ob_start();
require_once __DIR__ . '/_guardia.php';
require_once dirname(__DIR__) . '/core/bootstrap.php';

$ok = 0;
$fallos = 0;
$check = static function (string $nombre, bool $resultado) use (&$ok, &$fallos): void {
    if ($resultado) { ++$ok; echo "[OK] $nombre\n"; }
    else { ++$fallos; echo "[FALLA] $nombre\n"; }
};

foreach ([Config::ROL_ADMIN, Config::ROL_CONDUCTOR] as $rolLaboral) {
    $cuenta = Database::one(
        'SELECT id_usu, num_doc_usu, nom_usu, id_rol_usu FROM usuario WHERE id_rol_usu = ? AND estado = ? ORDER BY id_usu LIMIT 1',
        [$rolLaboral, Config::USU_ACTIVO]
    );
    if (!$cuenta) {
        echo "[OMITIDO] No hay cuenta activa para el rol {$rolLaboral}.\n";
        continue;
    }

    Auth::establecerSesion($cuenta);
    $nombreModo = $rolLaboral === Config::ROL_ADMIN ? 'administrador' : 'conductor';
    $check("{$nombreModo}: el login deja la elección pendiente", Auth::modoActivo() === 'elegir' && Auth::rol() === 0);
    $check("{$nombreModo}: conserva el rol real", Auth::rolReal() === $rolLaboral);

    [$cambioPasajero] = Auth::cambiarModo('pasajero');
    $check("{$nombreModo}: activa el contexto pasajero", $cambioPasajero && Auth::rol() === Config::ROL_PASAJERO);
    $check("{$nombreModo}: el contexto pasajero no concede acceso administrativo", !Auth::tieneAcceso('gestion_permisos'));
    $check("{$nombreModo}: mantiene la identidad de cuenta", Auth::id() === (int)$cuenta['id_usu']);
    $check("{$nombreModo}: recibe el permiso de reserva del contexto pasajero", Auth::tieneAcceso('hacer_reserva'));

    $ruta = Database::one('SELECT id_rut, val_rut FROM rutas ORDER BY id_rut LIMIT 1');
    $conductor = (int)Database::scalar(
        'SELECT id_usu FROM usuario WHERE id_rol_usu = ? AND estado = ? ORDER BY id_usu LIMIT 1',
        [Config::ROL_CONDUCTOR, Config::USU_ACTIVO]
    );
    $vehiculo = (int)Database::scalar('SELECT id_veh FROM vehiculo ORDER BY id_veh LIMIT 1');
    if ($ruta && $conductor > 0 && $vehiculo > 0) {
        $fecha = date('Y-m-d', strtotime('+2 days'));
        $hora = sprintf('%02d:%02d:00', random_int(0, 23), random_int(0, 59));
        $nombreViaje = 'PRUEBA MODO ' . bin2hex(random_bytes(4));
        $idViaje = Database::insert(
            'INSERT INTO viaje (nom_via, fec_via, hor_sal_via, val_via, id_rut_via, id_usu_via, est_via, id_veh, cup_tot, cup_dis, salio)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, 2, 2, 0)',
            [$nombreViaje, $fecha, $hora, (float)($ruta['val_rut'] ?: 1000), (int)$ruta['id_rut'],
             $conductor, Config::VIA_PROGRAMADO, $vehiculo]
        );
        try {
            $reserva = ReservaService::crear($idViaje, (int)$cuenta['id_usu'], 1);
            $filaReserva = !empty($reserva['ids'])
                ? Database::one('SELECT id_usu_res FROM reserva WHERE id_res = ?', [(int)$reserva['ids'][0]])
                : null;
            $check("{$nombreModo}: reserva usa la misma identidad de cuenta", !empty($reserva['ok']) && (int)($filaReserva['id_usu_res'] ?? 0) === (int)$cuenta['id_usu']);
        } finally {
            Database::query('DELETE FROM notificacion WHERE id_via = ?', [$idViaje]);
            Database::query('DELETE FROM reserva WHERE id_via_res = ?', [$idViaje]);
            Database::query('DELETE FROM viaje WHERE id_via = ?', [$idViaje]);
        }
    } else {
        echo "[OMITIDO] Falta ruta, conductor o vehículo para probar la reserva dual.\n";
    }

    [$cambioLaboral] = Auth::cambiarModo('laboral');
    $check("{$nombreModo}: recupera solo el rol laboral original", $cambioLaboral && Auth::rol() === $rolLaboral);
}

$pasajero = Database::one(
    'SELECT id_usu, num_doc_usu, nom_usu, id_rol_usu FROM usuario WHERE id_rol_usu = ? AND estado = ? ORDER BY id_usu LIMIT 1',
    [Config::ROL_PASAJERO, Config::USU_ACTIVO]
);
if ($pasajero) {
    Auth::establecerSesion($pasajero);
    $check('pasajero normal: entra directamente sin selector laboral', Auth::rol() === Config::ROL_PASAJERO && !Auth::puedeCambiarModo());
    [$cambio] = Auth::cambiarModo('laboral');
    $check('pasajero normal: no puede activar modo laboral', !$cambio);
} else {
    echo "[OMITIDO] No hay cuenta pasajero activa.\n";
}

echo "RESULTADO: {$ok} correctas, {$fallos} fallidas\n";
exit($fallos === 0 ? 0 : 1);
