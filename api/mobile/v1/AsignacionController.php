<?php
declare(strict_types=1);

require_once __DIR__ . '/../../../core/Config.php';
require_once __DIR__ . '/../../../core/Database.php';
require_once __DIR__ . '/../../../core/Fecha.php';
require_once __DIR__ . '/../../../helpers/Logger.php';
require_once __DIR__ . '/ViajeController.php';

class AsignacionController
{
    private ViajeController $viajeController;

    public function __construct()
    {
        $this->viajeController = new ViajeController();
    }

    /**
     * GET /asignaciones  o  GET /conductor/asignaciones
     * Listar viajes asignados exclusivamente al conductor autenticado (RBAC estricto)
     */
    public function misAsignaciones(array $usuario): void
    {
        try {
            ViajeService::sincronizarEstado(true);
        } catch (Throwable $e) {
            error_log('[SGET][AsignacionController::misAsignaciones] ' . $e->getMessage());
        }

        $conductorId = (int)$usuario['id_usu'];
        $pagina      = max(1, (int)($_GET['pagina'] ?? $_GET['page'] ?? 1));
        $porPagina   = max(1, min(50, (int)($_GET['por_pagina'] ?? $_GET['per_page'] ?? 20)));
        $offset      = ($pagina - 1) * $porPagina;

        $where  = ['v.id_usu_via = :conductor'];
        $params = [':conductor' => $conductorId];

        $estado = trim((string)($_GET['estado'] ?? ''));
        if ($estado !== '' && $estado !== 'Todos') {
            $where[]  = 'v.est_via = :estado';
            $params[':estado'] = $estado;
        }

        $whereSql = 'WHERE ' . implode(' AND ', $where);

        $total = (int) Database::scalar(
            "SELECT COUNT(*) FROM viaje v {$whereSql}",
            $params
        );

        $sql = "SELECT v.*,
                       r.nom_rut, r.ori_rut, r.des_rut, r.dis_rut, r.duracion_min,
                       u.nom_usu, u.num_doc_usu, u.tel_usu,
                       ve.pla_veh, ve.mode_veh, ve.cap_veh
                FROM viaje v
                LEFT JOIN rutas r ON r.id_rut = v.id_rut_via
                LEFT JOIN usuario u ON u.id_usu = v.id_usu_via
                LEFT JOIN vehiculo ve ON ve.id_veh = v.id_veh
                {$whereSql}
                ORDER BY v.fec_via DESC, v.hor_sal_via DESC, v.id_via DESC
                LIMIT {$porPagina} OFFSET {$offset}";

        $filas = Database::all($sql, $params);

        $registros = [];
        foreach ($filas as $fila) {
            $registros[] = $this->formatearAsignacion($fila, $conductorId);
        }

        $totalPaginas = (int)ceil($total / $porPagina);

        $this->exito([
            'registros'    => $registros,
            'asignaciones' => $registros,
            'paginacion'   => [
                'pagina_actual'   => $pagina,
                'total_paginas'   => max(1, $totalPaginas),
                'total_registros' => $total,
                'por_pagina'      => $porPagina,
            ],
            'pagination'   => [
                'current_page' => $pagina,
                'total_pages'  => max(1, $totalPaginas),
                'total_items'  => $total,
                'per_page'     => $porPagina,
            ],
        ], 'Mis asignaciones de viaje');
    }

    /**
     * GET /asignaciones/{id}  o  GET /conductor/asignaciones/{id}
     * Detalle de una asignación con verificación de pertenencia (RBAC)
     */
    public function detalle(int $id, array $usuario): void
    {
        try {
            ViajeService::sincronizarEstado(true);
        } catch (Throwable $e) {
            error_log('[SGET][AsignacionController::detalle] ' . $e->getMessage());
        }

        $conductorId = (int)$usuario['id_usu'];

        $fila = Database::one(
            "SELECT v.*,
                    r.nom_rut, r.ori_rut, r.des_rut, r.dis_rut, r.duracion_min,
                    u.nom_usu, u.num_doc_usu, u.tel_usu,
                    ve.pla_veh, ve.mode_veh, ve.cap_veh
             FROM viaje v
             LEFT JOIN rutas r ON r.id_rut = v.id_rut_via
             LEFT JOIN usuario u ON u.id_usu = v.id_usu_via
             LEFT JOIN vehiculo ve ON ve.id_veh = v.id_veh
             WHERE v.id_via = :id AND v.id_usu_via = :conductor",
            [':id' => $id, ':conductor' => $conductorId]
        );

        if (!$fila) {
            $this->error('Asignación no encontrada o no pertenece a este conductor', 404);
            return;
        }

        $asignacion = $this->formatearAsignacion($fila, $conductorId);
        $this->exito($asignacion, 'Detalle de la asignación');
    }

    /**
     * POST /asignaciones/{id}/reconocer  o  PATCH /conductor/asignaciones/{id}/estado
     * El conductor confirma que recibió y aceptó la asignación
     */
    public function reconocer(int $id, array $usuario): void
    {
        $conductorId = (int)$usuario['id_usu'];

        $viaje = Database::one(
            "SELECT id_via, est_via FROM viaje WHERE id_via = ? AND id_usu_via = ?",
            [$id, $conductorId]
        );

        if (!$viaje) {
            $this->error('Asignación no encontrada o no pertenece a este conductor', 404);
            return;
        }

        // Registrar auditoría de reconocimiento
        Logger::registrar(
            Database::pdo(),
            'RECONOCER_ASIGNACION',
            "El conductor reconoció la asignación del viaje #{$id}",
            $conductorId,
            (string)$usuario['nom_usu'],
            (string)$usuario['nom_rol']
        );

        // Si existe la tabla asignación, registrar vínculo
        try {
            $existe = (int) Database::scalar(
                "SELECT COUNT(*) FROM asignacion WHERE id_usu_asig = ? AND nom_via_asig LIKE ?",
                [$conductorId, "%#{$id}%"]
            );
            if ($existe === 0) {
                Database::query(
                    "INSERT INTO asignacion (id_usu_asig, id_veh_asig, nom_via_asig, fec_asig)
                     VALUES (:usu, 0, :nom, CURDATE())",
                    [':usu' => $conductorId, ':nom' => "Viaje #{$id}"]
                );
            }
        } catch (Throwable $e) {
            // Ignorar error de tabla legado
        }

        $detalleActualizado = Database::one(
            "SELECT v.*,
                    r.nom_rut, r.ori_rut, r.des_rut, r.dis_rut, r.duracion_min,
                    u.nom_usu, u.num_doc_usu, u.tel_usu,
                    ve.pla_veh, ve.mode_veh, ve.cap_veh
             FROM viaje v
             LEFT JOIN rutas r ON r.id_rut = v.id_rut_via
             LEFT JOIN usuario u ON u.id_usu = v.id_usu_via
             LEFT JOIN vehiculo ve ON ve.id_veh = v.id_veh
             WHERE v.id_via = :id",
            [':id' => $id]
        );

        $asignacion = $this->formatearAsignacion($detalleActualizado, $conductorId);
        $this->exito($asignacion, 'Asignación reconocida exitosamente');
    }

    private function formatearAsignacion(array $fila, int $conductorId): array
    {
        $idViaje = (int)$fila['id_via'];
        $viajeFormateado = $this->viajeController->formatearViaje($fila);

        // Verificar si fue reconocida
        $logReconocimiento = Database::one(
            "SELECT fec_log FROM sget_logs_auditoria
             WHERE id_usu = :conductor
               AND accion = 'RECONOCER_ASIGNACION'
               AND descripcion LIKE :pat
             ORDER BY id_log DESC LIMIT 1",
            [':conductor' => $conductorId, ':pat' => "%#{$idViaje}%"]
        );

        $reconocida = $logReconocimiento !== null;
        $fechaReconocimiento = $logReconocimiento ? (string)$logReconocimiento['fec_log'] : null;

        return [
            'id_asignacion'        => $idViaje,
            'id'                   => $idViaje,
            'viaje'                => $viajeFormateado,
            'estado'               => (string)$fila['est_via'],
            'reconocida'           => $reconocida,
            'fecha_reconocimiento' => $fechaReconocimiento,
            'created_at'           => (string)($fila['fec_via'] . ' ' . $fila['hor_sal_via']),
        ];
    }

    private function exito($datos = null, string $mensaje = 'Operación exitosa', int $codigo = 200): void
    {
        http_response_code($codigo);
        $res = [
            'success' => true,
            'status'  => true,
            'message' => $mensaje,
            'mensaje' => $mensaje,
            'data'    => $datos,
            'datos'   => $datos,
        ];
        echo json_encode($res, JSON_UNESCAPED_UNICODE);
        exit;
    }

    private function error(string $mensaje, int $codigo = 400, $errores = null): void
    {
        http_response_code($codigo);
        $res = [
            'success' => false,
            'status'  => false,
            'message' => $mensaje,
            'mensaje' => $mensaje,
            'errors'  => $errores,
            'errores' => $errores,
        ];
        echo json_encode($res, JSON_UNESCAPED_UNICODE);
        exit;
    }
}
