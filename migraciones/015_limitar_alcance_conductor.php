<?php
/**
 * Retira del rol Conductor la creación administrativa de viajes.
 * El conductor conserva la operación y consulta de sus viajes asignados.
 */
declare(strict_types=1);

$ids = Database::all(
    "SELECT id_permiso FROM permisos WHERE nombre_permiso = ?",
    ['crear_viaje']
);
if ($ids !== []) {
    Database::query(
        'DELETE FROM rol_permiso WHERE id_rol = ? AND id_permiso = ?',
        [Config::ROL_CONDUCTOR, (int)$ids[0]['id_permiso']]
    );
}

echo "   permiso de creación global de viajes retirado del rol Conductor.\n";
