<?php
/**
 * Prueba funcional con fixtures efímeros para usuarios y despacho de viajes.
 * Ejecutar desde la raíz: php pruebas/integral_usuarios_viajes.php
 * Requiere una base SGET ya instalada. Solo elimina los registros creados aquí.
 */
declare(strict_types=1);
ob_start();
$sesiones = __DIR__ . '/.sesiones-pruebas';
if (is_dir($sesiones)) session_save_path($sesiones);
require_once __DIR__ . '/../core/bootstrap.php';

$ok = 0; $fallos = 0; $ids = ['usuarios'=>[], 'viajes'=>[], 'vehiculos'=>[], 'rutas'=>[]]; $docMarca = 'PRB' . strtoupper(bin2hex(random_bytes(4)));
function prueba(string $nombre, bool $pasa, string $detalle = ''): void {
    global $ok, $fallos;
    echo ($pasa ? '[OK]   ' : '[FALLA] ') . $nombre . ($detalle !== '' ? ' — ' . $detalle : '') . PHP_EOL;
    $pasa ? $ok++ : $fallos++;
}
function payloadUsuario(string $doc, string $correo, string $nombre, int $rol, int $id = 0): array {
    return ['id_usu'=>$id,'tip_doc_usu'=>'CC','num_doc_usu'=>$doc,'nom_usu'=>$nombre,'corre_usu'=>$correo,
        'tel_usu'=>'3001234567','id_rol_usu'=>$rol,'contra_usu'=>'ClaveTemporal#29','estado'=>Config::USU_ACTIVO];
}
function limpiarPrueba(): void {
    global $ids, $docMarca;
    foreach ($ids['viajes'] as $id) {
        Database::query('DELETE FROM notificacion WHERE id_via = ?', [$id]);
        Database::query('DELETE FROM reserva WHERE id_via_res = ?', [$id]);
        Database::query('DELETE FROM viaje WHERE id_via = ?', [$id]);
    }
    foreach ($ids['vehiculos'] as $id) Database::query('DELETE FROM vehiculo WHERE id_veh = ?', [$id]);
    foreach ($ids['rutas'] as $id) Database::query('DELETE FROM rutas WHERE id_rut = ?', [$id]);
    foreach ($ids['usuarios'] as $id) Database::query('DELETE FROM usuario WHERE id_usu = ?', [$id]);
    Database::query("DELETE FROM sget_logs_auditoria WHERE descripcion LIKE ?", ['%' . $docMarca . '%']);
    foreach ($ids['viajes'] as $id) Database::query('DELETE FROM sget_logs_auditoria WHERE descripcion LIKE ?', ['Viaje #' . $id . ' %']);
    Database::query('DELETE FROM sget_logs_auditoria WHERE descripcion LIKE ?', ['%' . $docMarca . ' Ruta funcional%']);
}

echo "SGET · Usuarios y programación integral\n";
try {
    $admin = Database::one('SELECT * FROM usuario WHERE id_rol_usu = ? AND estado = ? ORDER BY id_usu LIMIT 1', [Config::ROL_ADMIN, Config::USU_ACTIVO]);
    if (!$admin) throw new RuntimeException('La base no tiene un administrador activo para el contexto de prueba.');
    Auth::establecerSesion($admin);
    [$modoOk] = Auth::cambiarModo('laboral');
    prueba('Sesión de prueba en rol administrativo', $modoOk && Auth::rol() === Config::ROL_ADMIN);

    $pasajero = payloadUsuario($docMarca.'01', strtolower($docMarca).'01@test.local', 'Usuario prueba SGET', Config::ROL_PASAJERO);
    $creado = UsuarioService::guardar($pasajero);
    if ($creado['ok']) $ids['usuarios'][] = (int)$creado['id'];
    prueba('Crear usuario pasajero válido mediante UsuarioService', $creado['ok'], $creado['mensaje'] ?? '');
    if (!$creado['ok']) throw new RuntimeException('No se pudo crear fixture pasajero.');
    $idPasajero = (int)$creado['id'];
    prueba('Asignar rol pasajero y estado activo', (int)Database::scalar('SELECT id_rol_usu FROM usuario WHERE id_usu=?',[$idPasajero])===Config::ROL_PASAJERO && (int)Database::scalar('SELECT estado FROM usuario WHERE id_usu=?',[$idPasajero])===Config::USU_ACTIVO);

    $invalido = UsuarioService::guardar(['tip_doc_usu'=>'CC','num_doc_usu'=>'','nom_usu'=>'','corre_usu'=>'no-es-correo','id_rol_usu'=>3]);
    prueba('Rechazar campos obligatorios y correo inválido', !$invalido['ok']);
    $duplicado = UsuarioService::validar(payloadUsuario($docMarca.'02', strtolower($docMarca).'01@test.local', 'Otro usuario', 3));
    prueba('Rechazar correo duplicado', $duplicado->falla());

    $edicion = payloadUsuario($docMarca.'01', strtolower($docMarca).'01@test.local', 'Usuario de prueba editado', Config::ROL_PASAJERO, $idPasajero);
    $actualizado = UsuarioService::guardar($edicion);
    prueba('Editar datos del usuario temporal', $actualizado['ok'] && UsuarioService::porId($idPasajero)['nom_usu'] === 'Usuario de prueba editado');
    $suspendido = UsuarioService::cambiarEstado($idPasajero, Config::USU_INACTIVO, 'Prueba funcional temporal');
    prueba('Suspender usuario y reflejar estado inactivo', $suspendido['ok'] && (int)UsuarioService::porId($idPasajero)['estado'] === Config::USU_INACTIVO);
    $reactivado = UsuarioService::cambiarEstado($idPasajero, Config::USU_ACTIVO);
    prueba('Reactivar usuario de prueba', $reactivado['ok'] && (int)UsuarioService::porId($idPasajero)['estado'] === Config::USU_ACTIVO);
    prueba('Permisos administrativos de gestión de usuarios', Auth::tieneAcceso('usuarios'));

    $driverPost = payloadUsuario($docMarca.'02', strtolower($docMarca).'02@test.local', 'Conductor temporal SGET', Config::ROL_CONDUCTOR);
    $driverResult = UsuarioService::guardar($driverPost);
    if ($driverResult['ok']) $ids['usuarios'][] = (int)$driverResult['id'];
    prueba('Registrar conductor asociado a un usuario activo', $driverResult['ok'] && (int)Database::scalar('SELECT id_rol_usu FROM usuario WHERE id_usu=?',[(int)($driverResult['id']??0)])===Config::ROL_CONDUCTOR);
    if (!$driverResult['ok']) throw new RuntimeException('No se pudo crear conductor de prueba.');
    $idDriver = (int)$driverResult['id'];

    $rutaResult = RutaService::guardar(['id_rut'=>0,'nom_rut'=>$docMarca.' Ruta funcional','ori_rut'=>'Terminal prueba',
        'des_rut'=>'Destino prueba','dis_rut'=>'18','val_rut'=>'4200','hora_salida'=>'09:00','duracion_min'=>'50','estado'=>1]);
    if ($rutaResult['ok']) $ids['rutas'][] = (int)$rutaResult['id'];
    prueba('Crear ruta mediante RutaService con origen, destino y tarifa válidos', $rutaResult['ok'], $rutaResult['mensaje'] ?? '');
    if (!$rutaResult['ok']) throw new RuntimeException('No se pudo crear ruta de prueba.');
    $idRuta = (int)$rutaResult['id'];
    $idVeh = Database::insert('INSERT INTO vehiculo (pla_veh,mode_veh,cap_veh,est_veh) VALUES (?,?,?,?)',
        [substr($docMarca,0,10),'Unidad temporal prueba',8,Config::VEH_DISPONIBLE]);
    $ids['vehiculos'][] = $idVeh;
    prueba('Dependencias: conductor activo, ruta habilitada y vehículo operativo con capacidad',
        (int)Database::scalar('SELECT estado FROM usuario WHERE id_usu=?',[$idDriver])===1
        && (int)Database::scalar('SELECT estado FROM rutas WHERE id_rut=?',[$idRuta])===1
        && (int)Database::scalar('SELECT cap_veh FROM vehiculo WHERE id_veh=?',[$idVeh])>0
        && VehiculoService::operativo((string)Database::scalar('SELECT est_veh FROM vehiculo WHERE id_veh=?',[$idVeh])));

    $fecha = date('Y-m-d', strtotime('+14 days'));
    $viajePost = ['id_via'=>0,'id_rut_via'=>$idRuta,'id_usu_via'=>$idDriver,'id_veh'=>$idVeh,'fec_via'=>$fecha,
        'hor_sal_via'=>'09:00','hor_lleg_via'=>'09:50','val_via'=>'0'];
    $viaje = ViajeService::guardar($viajePost);
    if ($viaje['ok']) $ids['viajes'][] = (int)$viaje['id'];
    prueba('Crear viaje con conductor, ruta, vehículo y horario correctos', $viaje['ok'], $viaje['mensaje'] ?? '');
    if (!$viaje['ok']) throw new RuntimeException('El servicio real rechazó el viaje válido.');
    $idViaje = (int)$viaje['id'];
    $filaViaje = ViajeService::porId($idViaje);
    prueba('Persistir relaciones, tarifa heredada, cupos y estado inicial',
        (int)$filaViaje['id_usu_via']===$idDriver && (int)$filaViaje['id_rut_via']===$idRuta
        && (int)$filaViaje['id_veh']===$idVeh && (int)$filaViaje['cup_tot']===8
        && (int)$filaViaje['cup_dis']===8 && $filaViaje['est_via']===Config::VIA_PROGRAMADO
        && (float)$filaViaje['val_via']===4200.0);
    prueba('Viaje publicado en listado administrativo y elegible para consulta de pasajeros',
        count(array_filter(ViajeService::listar(['estados'=>[Config::VIA_PROGRAMADO]]),fn($x)=>(int)$x['id_via']===$idViaje))===1
        && (int)Database::scalar("SELECT COUNT(*) FROM viaje WHERE id_via=? AND est_via IN ('Programado','En curso') AND cup_dis>0",[$idViaje])===1);
    prueba('Capacidad restante inicial igual a la capacidad del vehículo', ViajeService::capacidadRestante($idViaje,$idVeh)===8);

    foreach ([
        'sin conductor'=>array_replace($viajePost,['id_usu_via'=>'']),
        'sin ruta'=>array_replace($viajePost,['id_rut_via'=>'']),
        'sin vehículo'=>array_replace($viajePost,['id_veh'=>'']),
        'conductor inexistente'=>array_replace($viajePost,['id_usu_via'=>99999999]),
        'ruta inexistente'=>array_replace($viajePost,['id_rut_via'=>99999999]),
        'vehículo inexistente'=>array_replace($viajePost,['id_veh'=>99999999]),
        'fecha inválida'=>array_replace($viajePost,['fec_via'=>'2026-02-30']),
    ] as $caso=>$post) {
        $rechazo = ViajeService::guardar($post);
        prueba('Rechazar viaje: '.$caso, !$rechazo['ok']);
    }
    Database::query('UPDATE usuario SET estado=0 WHERE id_usu=?',[$idDriver]);
    prueba('Rechazar conductor inactivo en validación de programación', !ViajeService::guardar(array_replace($viajePost,['hor_sal_via'=>'12:00']))['ok']);
    Database::query('UPDATE usuario SET estado=1 WHERE id_usu=?',[$idDriver]);
    Database::query('UPDATE vehiculo SET est_veh=? WHERE id_veh=?',[Config::VEH_MANTENIMIENTO,$idVeh]);
    prueba('Rechazar vehículo en mantenimiento', !ViajeService::guardar(array_replace($viajePost,['hor_sal_via'=>'12:00']))['ok']);
    Database::query('UPDATE vehiculo SET est_veh=? WHERE id_veh=?',[Config::VEH_ASIGNADO,$idVeh]);
    prueba('Rechazar el mismo conductor y vehículo en horario superpuesto', !ViajeService::guardar($viajePost)['ok']);
    Database::query('UPDATE vehiculo SET est_veh=? WHERE id_veh=?',[Config::VEH_DISPONIBLE,$idVeh]);
    prueba('Rechazar fecha pasada', !ViajeService::guardar(array_replace($viajePost,['fec_via'=>date('Y-m-d',strtotime('-1 day'))]))['ok']);
    prueba('Rechazar una cuenta que no tenga rol de conductor', !ViajeService::guardar(array_replace($viajePost,['id_usu_via'=>$idPasajero,'hor_sal_via'=>'12:00']))['ok']);
    prueba('Rechazar cupos solicitados por encima de la capacidad vehicular', !ViajeService::guardar(array_replace($viajePost,['cup_tot'=>9,'hor_sal_via'=>'12:00']))['ok']);
    Database::query('UPDATE rutas SET estado=0 WHERE id_rut=?',[$idRuta]);
    prueba('Rechazar una ruta deshabilitada', !ViajeService::guardar(array_replace($viajePost,['hor_sal_via'=>'12:00']))['ok']);
    Database::query('UPDATE rutas SET estado=1 WHERE id_rut=?',[$idRuta]);
    Database::query('UPDATE vehiculo SET cap_veh=0 WHERE id_veh=?',[$idVeh]);
    prueba('Rechazar vehículo sin capacidad de pasajeros', !ViajeService::guardar(array_replace($viajePost,['hor_sal_via'=>'12:00']))['ok']);
    Database::query('UPDATE vehiculo SET cap_veh=8 WHERE id_veh=?',[$idVeh]);

    $driverRow = UsuarioService::porId($idDriver);
    Auth::establecerSesion($driverRow);
    [$modoPasajero] = Auth::cambiarModo('pasajero');
    prueba('Cambio seguro a modo pasajero sin mutar el rol de cuenta', $modoPasajero && Auth::rol()===Config::ROL_PASAJERO && Auth::rolReal()===Config::ROL_CONDUCTOR && (int)Database::scalar('SELECT id_rol_usu FROM usuario WHERE id_usu=?',[$idDriver])===Config::ROL_CONDUCTOR);
    [$modoLaboral] = Auth::cambiarModo('laboral');
    prueba('Restaurar modo laboral al rol real del conductor', $modoLaboral && Auth::rol()===Config::ROL_CONDUCTOR);
    prueba('Permiso de gestión administrativa denegado al conductor', !Auth::tieneAcceso('usuarios'));
} catch (Throwable $e) {
    prueba('Ejecución integral sin excepción no controlada', false, $e->getMessage());
} finally {
    try { limpiarPrueba(); } catch (Throwable $limpieza) { echo '[FALLA] Limpieza de fixtures: '.$limpieza->getMessage().PHP_EOL; $fallos++; }
}
echo "RESULTADO: {$ok} correctas, {$fallos} fallidas\n";
exit($fallos === 0 ? 0 : 1);
