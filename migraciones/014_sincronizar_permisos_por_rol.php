<?php
/**
 * migraciones/014_sincronizar_permisos_por_rol.php
 * DESC: Sincroniza las asignaciones de permisos del conductor y pasajero
 *
 * Las migraciones 009 y 010 agregaban permisos a `rol_permiso`, pero nunca
 * retiraban concesiones obsoletas. En bases existentes eso podía dejar a
 * conductor y pasajero con permisos sobrantes y hacer que el panel los
 * mostrara prácticamente iguales. Esta migración sincroniza ambos roles con
 * sus catálogos oficiales; no modifica asignaciones personales ni las del
 * administrador.
 */
declare(strict_types=1);

$migrar = static function (): void {
    $catalogos = [
        Config::ROL_CONDUCTOR => [
            'crear_viaje', 'gestionar_propio_viaje',
            'operar_viaje', 'ver_manifiesto', 'ver_buzon', 'ver_notificaciones',
        ],
        Config::ROL_PASAJERO => [
            'hacer_reserva', 'cancelar_reserva', 'gestionar_reservas',
            'calificar_viaje', 'crear_reporte', 'ver_buzon', 'ver_notificaciones',
        ],
    ];

    foreach ($catalogos as $idRol => $nombres) {
        $marcadores = implode(',', array_fill(0, count($nombres), '?'));
        $ids = array_map(
            'intval',
            array_column(
                Database::all(
                    "SELECT id_permiso FROM permisos WHERE nombre_permiso IN ($marcadores)",
                    $nombres
                ),
                'id_permiso'
            )
        );

        // Si el catálogo está incompleto, conservar las asignaciones actuales
        // es más seguro que borrar permisos válidos por una instalación parcial.
        if (count($ids) !== count($nombres)) {
            error_log("[SGET][mig 014] Catálogo incompleto para el rol {$idRol}; no se sincronizó.");
            continue;
        }

        $permitidos = implode(',', $ids);
        Database::query(
            "DELETE FROM rol_permiso WHERE id_rol = ? AND id_permiso NOT IN ($permitidos)",
            [$idRol]
        );

        foreach ($ids as $idPermiso) {
            Database::query(
                'INSERT IGNORE INTO rol_permiso (id_rol, id_permiso) VALUES (?, ?)',
                [$idRol, $idPermiso]
            );
        }
    }

    echo "   permisos de conductor y pasajero sincronizados.\n";
};
