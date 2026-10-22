<?php
/**
 * DESC: Ajusta permisos operativos propios de pasajero y conductor
 *
 * La sincronización 014 omitió `crear_reporte` del pasajero aunque el API
 * admite registrar novedades sobre viajes propios. También dejó
 * `cancelar_viaje` al conductor, sin una acción operativa que lo utilice.
 * Esta migración restaura el permiso de reporte personal y retira el permiso
 * de cancelación no utilizado; no toca las asignaciones del administrador.
 */
declare(strict_types=1);

$idReporte = (int) Database::scalar(
    'SELECT id_permiso FROM permisos WHERE nombre_permiso = ?',
    ['crear_reporte']
);

if ($idReporte > 0) {
    Database::query(
        'INSERT IGNORE INTO rol_permiso (id_rol, id_permiso) VALUES (?, ?)',
        [Config::ROL_PASAJERO, $idReporte]
    );
}

$idCancelarViaje = (int) Database::scalar(
    'SELECT id_permiso FROM permisos WHERE nombre_permiso = ?',
    ['cancelar_viaje']
);

if ($idCancelarViaje > 0) {
    Database::query(
        'DELETE FROM rol_permiso WHERE id_rol = ? AND id_permiso = ?',
        [Config::ROL_CONDUCTOR, $idCancelarViaje]
    );
}

echo "   reporte personal habilitado al pasajero; cancelación global retirada del conductor.\n";
