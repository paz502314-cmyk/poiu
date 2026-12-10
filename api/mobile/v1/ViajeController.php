<?php
declare(strict_types=1);

require_once __DIR__ . '/../../../core/Config.php';
require_once __DIR__ . '/../../../core/Database.php';
require_once __DIR__ . '/../../../core/Fecha.php';
require_once __DIR__ . '/../../../core/Auth.php';
require_once __DIR__ . '/../../../services/ViajeService.php';
require_once __DIR__ . '/../../../services/DisponibilidadService.php';
require_once __DIR__ . '/../../../services/RutaService.php';
require_once __DIR__ . '/../../../services/VehiculoService.php';
require_once __DIR__ . '/../../../services/UsuarioService.php';
require_once __DIR__ . '/../../../services/NotificacionService.php';
require_once __DIR__ . '/../../../services/ReservaService.php';
require_once __DIR__ . '/../../../helpers/Logger.php';

class ViajeController
{
    /**
     * GET /viajes
     * Listar viajes con filtros y paginación (Admin)
     */
    public function listar(array $usuario): void
    {
        try {
            ViajeService::sincronizarEstado(true);
        } catch (Throwable $e) {
            error_log('[SGET][ViajeController::listar] ' . $e->getMessage());
        }

        $pagina    = max(1, (int)($_GET['pagina'] ?? $_GET['page'] ?? 1));
        $porPagina = max(1, min(50, (int)($_GET['por_pagina'] ?? $_GET['per_page'] ?? 20)));
        $offset    = ($pagina - 1) * $porPagina;

        $where  = [];
        $params = [];

        $estado = trim((string)($_GET['estado'] ?? ''));
        if ($estado !== '' && $estado !== 'Todos') {
            $where[]  = 'v.est_via = :estado';
            $params[':estado'] = $estado;
        }

        $ruta = (int)($_GET['ruta'] ?? 0);
        if ($ruta > 0) {
            $where[]  = 'v.id_rut_via = :ruta';
            $params[':ruta'] = $ruta;
        }

        $conductor = (int)($_GET['conductor'] ?? 0);
        if ($conductor > 0) {
            $where[]  = 'v.id_usu_via = :conductor';
            $params[':conductor'] = $conductor;
        }

        $fechaDesde = trim((string)($_GET['fecha_desde'] ?? ''));
        if ($fechaDesde !== '') {
            $where[]  = 'v.fec_via >= :fecha_desde';
            $params[':fecha_desde'] = $fechaDesde;
        }

        $fechaHasta = trim((string)($_GET['fecha_hasta'] ?? ''));
        if ($fechaHasta !== '') {
            $where[]  = 'v.fec_via <= :fecha_hasta';
            $params[':fecha_hasta'] = $fechaHasta;
        }

        $whereSql = count($where) > 0 ? 'WHERE ' . implode(' AND ', $where) : '';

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
        $registros = array_map([$this, 'formatearViaje'], $filas);

        $totalPaginas = (int)ceil($total / $porPagina);

        $this->exito([
            'registros'  => $registros,
            'viajes'     => $registros,
            'paginacion' => [
                'pagina_actual'   => $pagina,
                'total_paginas'   => max(1, $totalPaginas),
                'total_registros' => $total,
                'por_pagina'      => $porPagina,
            ],
            'pagination' => [
                'current_page' => $pagina,
                'total_pages'  => max(1, $totalPaginas),
                'total_items'  => $total,
                'per_page'     => $porPagina,
            ],
        ], 'Listado de viajes');
    }

    /**
     * GET /viajes/{id}
     * Detalle de un viaje específico
     */
    public function detalle(int $id, array $usuario): void
    {
        try {
            ViajeService::sincronizarEstado(true);
        } catch (Throwable $e) {
            error_log('[SGET][ViajeController::detalle] ' . $e->getMessage());
        }

        $viaje = $this->obtenerViajePorId($id);
        if (!$viaje) {
            $this->error('Viaje no encontrado', 404);
            return;
        }

        $this->exito($this->formatearViaje($viaje), 'Detalle del viaje');
    }

    /**
     * POST /viajes
     * Crear viaje y asignar ruta + conductor + vehículo (Admin)
     */
    public function crear(array $usuario): void
    {
        $input = json_decode(file_get_contents('php://input'), true);
        if (!is_array($input)) {
            $this->error('Datos de entrada inválidos', 400);
            return;
        }

        $idRuta      = (int)($input['id_ruta'] ?? $input['id_rut_via'] ?? 0);
        $idConductor = (int)($input['id_conductor'] ?? $input['id_usu_via'] ?? 0);
        $idVehiculo  = (int)($input['id_vehiculo'] ?? $input['id_veh'] ?? 0);
        $fecha       = trim((string)($input['fecha'] ?? $input['fec_via'] ?? ''));
        $horaSalida  = trim((string)($input['hora_salida'] ?? $input['hor_sal_via'] ?? ''));
        $horaLlegada = trim((string)($input['hora_llegada'] ?? $input['hor_lleg_via'] ?? ''));
        $precio      = (float)($input['precio'] ?? $input['val_via'] ?? 0.0);

        $errores = [];
        if ($idRuta <= 0)      $errores['id_ruta'] = 'La ruta es obligatoria';
        if ($idConductor <= 0) $errores['id_conductor'] = 'El conductor es obligatorio';
        if ($idVehiculo <= 0)  $errores['id_vehiculo'] = 'El vehículo es obligatorio';
        if ($fecha === '')     $errores['fecha'] = 'La fecha es obligatoria';
        if ($horaSalida === '') $errores['hora_salida'] = 'La hora de salida es obligatoria';
        if ($precio <= 0)      $errores['precio'] = 'El precio debe ser mayor a 0';

        if (count($errores) > 0) {
            $this->error('Errores de validación', 422, $errores);
            return;
        }

        // Verificar que la fecha/hora no sea en el pasado (zona horaria Colombia UTC-5)
        $tz = new DateTimeZone('America/Bogota');
        $ahoraBogota = new DateTimeImmutable('now', $tz);
        $salidaDT = DateTimeImmutable::createFromFormat('Y-m-d H:i:s', "{$fecha} {$horaSalida}", $tz);
        if ($salidaDT === false) {
            $salidaDT = DateTimeImmutable::createFromFormat('Y-m-d H:i', "{$fecha} " . substr($horaSalida, 0, 5), $tz);
        }
        if ($salidaDT !== false && $salidaDT->getTimestamp() < ($ahoraBogota->getTimestamp() - 300)) {
            $this->error('La fecha y hora del viaje no pueden ser en el pasado', 422);
            return;
        }

        // Verificar que la ruta exista y esté activa
        $ruta = Database::one("SELECT id_rut, nom_rut, estado, dis_rut, duracion_min FROM rutas WHERE id_rut = ?", [$idRuta]);
        if (!$ruta || (int)$ruta['estado'] !== 1) {
            $this->error('La ruta seleccionada no existe o no está habilitada', 422);
            return;
        }

        // Verificar que el conductor exista, esté activo y sea rol conductor (2)
        $conductor = Database::one("SELECT id_usu, nom_usu, id_rol_usu, estado FROM usuario WHERE id_usu = ?", [$idConductor]);
        if (!$conductor || (int)$conductor['estado'] !== Config::USU_ACTIVO) {
            $this->error('El conductor seleccionado no existe o está inactivo', 422);
            return;
        }
        if ((int)$conductor['id_rol_usu'] !== Config::ROL_CONDUCTOR) {
            $this->error('El usuario seleccionado no tiene rol de conductor', 422);
            return;
        }

        // Verificar que el vehículo exista y esté operativo
        $vehiculo = Database::one("SELECT id_veh, pla_veh, mode_veh, cap_veh, est_veh FROM vehiculo WHERE id_veh = ?", [$idVehiculo]);
        if (!$vehiculo || (int)$vehiculo['cap_veh'] <= 0) {
            $this->error('El vehículo seleccionado no existe o no tiene capacidad válida', 422);
            return;
        }
        if ($vehiculo['est_veh'] === Config::VEH_FUERA_SERVICIO || $vehiculo['est_veh'] === Config::VEH_MANTENIMIENTO) {
            $this->error("El vehículo se encuentra en estado '{$vehiculo['est_veh']}'", 422);
            return;
        }

        $capacidad = (int)$vehiculo['cap_veh'];

        // Calcular hora llegada si no fue enviada
        if ($horaLlegada === '') {
            $duracionMin = (int)($ruta['duracion_min'] ?? 60);
            $minTotales = ((int)substr($horaSalida, 0, 2) * 60) + (int)substr($horaSalida, 3, 2) + $duracionMin;
            $minTotales %= 24 * 60;
            $horaLlegada = sprintf('%02d:%02d:00', intdiv($minTotales, 60), $minTotales % 60);
        }

        // Validar disponibilidad de conductor y vehículo
        $ventana = DisponibilidadService::ventana([
            'fec_via'      => $fecha,
            'hor_sal_via'  => $horaSalida,
            'hor_lleg_via' => $horaLlegada,
        ]);

        $dispConductor = DisponibilidadService::comprobarConductor($idConductor, $ventana);
        if (!$dispConductor['ok']) {
            $this->error($dispConductor['mensaje'] ?? 'El conductor no está disponible en ese horario', 409);
            return;
        }

        $dispVehiculo = DisponibilidadService::comprobarVehiculo($idVehiculo, $ventana);
        if (!$dispVehiculo['ok']) {
            $this->error($dispVehiculo['mensaje'] ?? 'El vehículo no está disponible en ese horario', 409);
            return;
        }

        // Impedir asignar conductor o vehículo que tengan un viaje 'En curso' sin finalizar
        $condEnCurso = Database::one(
            "SELECT id_via FROM viaje WHERE id_usu_via = ? AND est_via = 'En curso' AND fec_via <= ? LIMIT 1",
            [$idConductor, $fecha]
        );
        if ($condEnCurso) {
            $this->error('El conductor seleccionado tiene un viaje en curso y está ocupado hasta finalizarlo.', 409);
            return;
        }

        $vehEnCurso = Database::one(
            "SELECT id_via FROM viaje WHERE id_veh = ? AND est_via = 'En curso' AND fec_via <= ? LIMIT 1",
            [$idVehiculo, $fecha]
        );
        if ($vehEnCurso) {
            $this->error('El vehículo seleccionado tiene un viaje en curso y está ocupado hasta finalizarlo.', 409);
            return;
        }

        // Insertar viaje
        try {
            Database::begin();

            $sql = "INSERT INTO viaje (
                        nom_via, fec_via, hor_sal_via, hor_lleg_via, val_via,
                        id_rut_via, id_usu_via, id_veh, cup_tot, cup_dis, est_via, salio
                    ) VALUES (
                        :nom, :fec, :sal, :lleg, :val,
                        :rut, :usu, :veh, :cup_t, :cup_d, 'Programado', 0
                    )";

            $idViaje = Database::insert($sql, [
                ':nom'   => $ruta['nom_rut'],
                ':fec'   => $fecha,
                ':sal'   => $horaSalida,
                ':lleg'  => $horaLlegada,
                ':val'   => $precio,
                ':rut'   => $idRuta,
                ':usu'   => $idConductor,
                ':veh'   => $idVehiculo,
                ':cup_t' => $capacidad,
                ':cup_d' => $capacidad,
            ]);

            Database::commit();

            Logger::registrar(
                Database::pdo(),
                'CREAR_VIAJE',
                "Viaje #{$idViaje} creado en ruta '{$ruta['nom_rut']}' con conductor {$conductor['nom_usu']}",
                (int)$usuario['id_usu'],
                (string)$usuario['nom_usu'],
                (string)$usuario['nom_rol']
            );

            $nuevo = $this->obtenerViajePorId($idViaje);
            $this->exito($this->formatearViaje($nuevo), 'Viaje creado exitosamente', 201);

        } catch (Throwable $e) {
            Database::rollback();
            $this->error('Error al guardar el viaje: ' . $e->getMessage(), 500);
        }
    }

    /**
     * PATCH /viajes/{id}
     * Actualizar viaje (solo en estado Programado)
     */
    public function actualizar(int $id, array $usuario): void
    {
        $viaje = $this->obtenerViajePorId($id);
        if (!$viaje) {
            $this->error('Viaje no encontrado', 404);
            return;
        }

        if ($viaje['est_via'] !== Config::VIA_PROGRAMADO) {
            $this->error("No se puede editar un viaje en estado '{$viaje['est_via']}'. Solo viajes Programados.", 422);
            return;
        }

        $input = json_decode(file_get_contents('php://input'), true);
        if (!is_array($input)) {
            $this->error('Datos de entrada inválidos', 400);
            return;
        }

        $idRuta      = (int)($input['id_ruta'] ?? $input['id_rut_via'] ?? $viaje['id_rut_via']);
        $idConductor = (int)($input['id_conductor'] ?? $input['id_usu_via'] ?? $viaje['id_usu_via']);
        $idVehiculo  = (int)($input['id_vehiculo'] ?? $input['id_veh'] ?? $viaje['id_veh']);
        $fecha       = trim((string)($input['fecha'] ?? $input['fec_via'] ?? $viaje['fec_via']));
        $horaSalida  = trim((string)($input['hora_salida'] ?? $input['hor_sal_via'] ?? $viaje['hor_sal_via']));
        $horaLlegada = trim((string)($input['hora_llegada'] ?? $input['hor_lleg_via'] ?? $viaje['hor_lleg_via']));
        $precio      = (float)($input['precio'] ?? $input['val_via'] ?? $viaje['val_via']);

        // Validar no en pasado (zona horaria Colombia UTC-5)
        $tz2 = new DateTimeZone('America/Bogota');
        $ahoraBogota2 = new DateTimeImmutable('now', $tz2);
        $salidaDT2 = DateTimeImmutable::createFromFormat('Y-m-d H:i:s', "{$fecha} {$horaSalida}", $tz2);
        if ($salidaDT2 === false) {
            $salidaDT2 = DateTimeImmutable::createFromFormat('Y-m-d H:i', "{$fecha} " . substr($horaSalida, 0, 5), $tz2);
        }
        if ($salidaDT2 !== false && $salidaDT2->getTimestamp() < ($ahoraBogota2->getTimestamp() - 300)) {
            $this->error('La fecha y hora del viaje no pueden ser en el pasado', 422);
            return;
        }

        $vehiculo = Database::one("SELECT id_veh, cap_veh FROM vehiculo WHERE id_veh = ?", [$idVehiculo]);
        $capacidad = (int)($vehiculo['cap_veh'] ?? $viaje['cup_tot']);

        // Calcular cupos disponibles respetando reservas existentes
        $reservadas = (int) Database::scalar(
            "SELECT COALESCE(SUM(cantidad_puestos), 0) FROM reserva WHERE id_via_res = ? AND estado_pago = 'Confirmada'",
            [$id]
        );
        $cuposDisponibles = max(0, $capacidad - $reservadas);

        // Verificar disponibilidad si cambió horario, conductor o vehículo
        $ventana = DisponibilidadService::ventana([
            'fec_via'      => $fecha,
            'hor_sal_via'  => $horaSalida,
            'hor_lleg_via' => $horaLlegada,
        ]);

        $dispConductor = DisponibilidadService::comprobarConductor($idConductor, $ventana, $id);
        if (!$dispConductor['ok']) {
            $this->error($dispConductor['mensaje'] ?? 'El conductor no está disponible en ese horario', 409);
            return;
        }

        $dispVehiculo = DisponibilidadService::comprobarVehiculo($idVehiculo, $ventana, $id);
        if (!$dispVehiculo['ok']) {
            $this->error($dispVehiculo['mensaje'] ?? 'El vehículo no está disponible en ese horario', 409);
            return;
        }

        try {
            Database::begin();

            Database::query(
                "UPDATE viaje SET
                    id_rut_via = :rut,
                    id_usu_via = :usu,
                    id_veh     = :veh,
                    fec_via    = :fec,
                    hor_sal_via = :sal,
                    hor_lleg_via = :lleg,
                    val_via    = :val,
                    cup_tot    = :cup_t,
                    cup_dis    = :cup_d
                 WHERE id_via = :id",
                [
                    ':rut'   => $idRuta,
                    ':usu'   => $idConductor,
                    ':veh'   => $idVehiculo,
                    ':fec'   => $fecha,
                    ':sal'   => $horaSalida,
                    ':lleg'  => $horaLlegada,
                    ':val'   => $precio,
                    ':cup_t' => $capacidad,
                    ':cup_d' => $cuposDisponibles,
                    ':id'    => $id,
                ]
            );

            Database::commit();

            Logger::registrar(
                Database::pdo(),
                'EDITAR_VIAJE',
                "Viaje #{$id} actualizado",
                (int)$usuario['id_usu'],
                (string)$usuario['nom_usu'],
                (string)$usuario['nom_rol']
            );

            $actualizado = $this->obtenerViajePorId($id);
            $this->exito($this->formatearViaje($actualizado), 'Viaje actualizado exitosamente');

        } catch (Throwable $e) {
            Database::rollback();
            $this->error('Error al actualizar el viaje: ' . $e->getMessage(), 500);
        }
    }

    /**
     * DELETE /viajes/{id}  o  POST /viajes/{id}/cancelar
     * Cancelar viaje lógicamente con motivo y anotación (Admin)
     */
    public function cancelar(int $id, array $usuario): void
    {
        $viaje = $this->obtenerViajePorId($id);
        if (!$viaje) {
            $this->error('Viaje no encontrado', 404);
            return;
        }

        if (in_array($viaje['est_via'], [Config::VIA_CANCELADO, Config::VIA_FINALIZADO], true)) {
            $this->error("El viaje ya se encuentra en estado '{$viaje['est_via']}'", 422);
            return;
        }

        $input = json_decode(file_get_contents('php://input'), true) ?? [];
        $motivo = trim((string)($input['motivo'] ?? 'Cancelado por administración'));
        $anotacion = trim((string)($input['anotacion'] ?? $input['motivo'] ?? ''));

        if (mb_strlen($anotacion) < 15) {
            $anotacion = "Cancelación administrativa: {$motivo} (registrado desde app móvil)";
        }

        try {
            Database::begin();

            Database::query(
                "UPDATE viaje SET
                    est_via = 'Cancelado',
                    motivo_cancelacion = :motivo,
                    anotacion_cancelacion = :anotacion,
                    cancelado_por = :usu,
                    fec_cancelacion = NOW()
                 WHERE id_via = :id",
                [
                    ':motivo'    => mb_substr($motivo, 0, 60),
                    ':anotacion' => $anotacion,
                    ':usu'       => (int)$usuario['id_usu'],
                    ':id'        => $id,
                ]
            );

            // Cancelar reservas activas asociadas
            Database::query(
                "UPDATE reserva SET
                    estado_pago = 'Cancelada'
                 WHERE id_via_res = :id AND estado_pago <> 'Cancelada'",
                [':id' => $id]
            );

            Database::commit();

            Logger::registrar(
                Database::pdo(),
                'CANCELAR_VIAJE',
                "Viaje #{$id} cancelado: {$motivo}",
                (int)$usuario['id_usu'],
                (string)$usuario['nom_usu'],
                (string)$usuario['nom_rol']
            );

            $actualizado = $this->obtenerViajePorId($id);
            $this->exito(
                $actualizado ? $this->formatearViaje($actualizado) : null,
                'Viaje cancelado exitosamente'
            );

        } catch (Throwable $e) {
            Database::rollback();
            $this->error('Error al cancelar el viaje: ' . $e->getMessage(), 500);
        }
    }

    /**
     * POST /viajes/{id}/suspender
     * Suspende un viaje programado o en curso conservando reservas e historial (Admin)
     */
    public function suspender(int $id, array $usuario): void
    {
        $res = ViajeService::suspender($id);
        if (!$res['ok']) {
            $this->error($res['mensaje'] ?? 'No se pudo suspender el viaje', 422);
            return;
        }

        $actualizado = $this->obtenerViajePorId($id);
        $this->exito(
            $actualizado ? $this->formatearViaje($actualizado) : null,
            $res['mensaje'] ?? 'Viaje suspendido exitosamente'
        );
    }

    /**
     * POST /viajes/{id}/finalizar
     * Marca un viaje como Finalizado con motivo obligatorio (Admin o Conductor asignado en estado En curso)
     */
    public function finalizar(int $id, array $usuario, bool $esConductor = false): void
    {
        $viaje = $this->obtenerViajePorId($id);
        if (!$viaje) {
            $this->error('Viaje no encontrado', 404);
            return;
        }

        if (in_array($viaje['est_via'], [Config::VIA_CANCELADO, Config::VIA_FINALIZADO], true)) {
            $this->error("El viaje ya se encuentra en estado '{$viaje['est_via']}'", 422);
            return;
        }

        if ((string)$viaje['est_via'] === Config::VIA_SUSPENDIDO) {
            $this->error('El viaje está suspendido; debe reactivarse antes de finalizarlo', 422);
            return;
        }

        if ($esConductor) {
            if ((string)$viaje['est_via'] !== Config::VIA_EN_CURSO) {
                $this->error('Solo puedes finalizar viajes que estén En curso', 422);
                return;
            }
            if ((int)$viaje['id_usu_via'] !== (int)$usuario['id_usu']) {
                $this->error('No tienes asignado este viaje', 403);
                return;
            }
        }

        $input = json_decode(file_get_contents('php://input'), true) ?? [];
        $motivo = trim((string)($input['motivo'] ?? ''));

        if ($motivo === '') {
            $this->error('Debes indicar el motivo de finalización del viaje', 422);
            return;
        }

        try {
            Database::begin();

            Database::query(
                "UPDATE viaje SET
                    est_via = :estado,
                    salio = 1
                 WHERE id_via = :id",
                [
                    ':estado' => Config::VIA_FINALIZADO,
                    ':id'     => $id,
                ]
            );

            Database::commit();

            try {
                DisponibilidadService::refrescarEstados();
            } catch (Throwable $e) {
                error_log('[SGET][ViajeController::finalizar][refrescar] ' . $e->getMessage());
            }

            Logger::registrar(
                Database::pdo(),
                'FINALIZAR_VIAJE',
                "Viaje #{$id} finalizado por {$usuario['nom_usu']} ({$usuario['nom_rol']}). Motivo: {$motivo}",
                (int)$usuario['id_usu'],
                (string)$usuario['nom_usu'],
                (string)$usuario['nom_rol']
            );

            try {
                $rutaDesc = trim(($viaje['nom_rut'] ?? '') . ' (' . ($viaje['ori_rut'] ?? '?') . ' → ' . ($viaje['des_rut'] ?? '?') . ')');
                NotificacionService::notificarFinalizacion(
                    $id,
                    $rutaDesc,
                    date('d/m/Y h:i A')
                );
            } catch (Throwable $e) {
                error_log('[SGET][ViajeController::finalizar][notif] ' . $e->getMessage());
            }

            $actualizado = $this->obtenerViajePorId($id);
            $this->exito(
                $actualizado ? $this->formatearViaje($actualizado) : null,
                'Viaje finalizado exitosamente. Conductor y vehículo liberados.'
            );
        } catch (Throwable $e) {
            Database::rollback();
            $this->error('Error al finalizar el viaje: ' . $e->getMessage(), 500);
        }
    }

    /**
     * POST /viajes/{id}/despachar
     * Adelanta la salida de un viaje programado exigiendo motivo obligatorio (Admin)
     */
    public function despachar(int $id, array $usuario): void
    {
        $input = json_decode(file_get_contents('php://input'), true) ?? [];
        $motivo = trim((string)($input['motivo'] ?? ''));

        $res = ViajeService::despacharAnticipado($id, $motivo);
        if (!$res['ok']) {
            $this->error($res['mensaje'] ?? 'No se pudo despachar el viaje', 422);
            return;
        }

        $actualizado = $this->obtenerViajePorId($id);
        $this->exito(
            $actualizado ? $this->formatearViaje($actualizado) : null,
            $res['mensaje'] ?? 'Viaje despachado exitosamente'
        );
    }

    /**
     * POST /viajes/{id}/reactivar
     * Reactiva un viaje suspendido devolviéndolo a Programado o En curso (Admin)
     */
    public function reactivar(int $id, array $usuario): void
    {
        $viaje = $this->obtenerViajePorId($id);
        if (!$viaje) {
            $this->error('Viaje no encontrado', 404);
            return;
        }

        if ((string)$viaje['est_via'] !== 'Suspendido') {
            $this->error('Solo se pueden reactivar viajes suspendidos.', 422);
            return;
        }

        $tz     = new DateTimeZone('America/Bogota');
        $ahora  = new DateTimeImmutable('now', $tz);
        $salida = DateTimeImmutable::createFromFormat(
            'Y-m-d H:i:s',
            $viaje['fec_via'] . ' ' . $viaje['hor_sal_via'],
            $tz
        );

        $yaSalio    = ($salida !== false) && ($salida->getTimestamp() <= $ahora->getTimestamp());
        $nuevoEstado = $yaSalio ? 'En curso' : 'Programado';
        $salio       = $yaSalio ? 1 : 0;

        Database::query(
            'UPDATE viaje SET est_via = ?, salio = ? WHERE id_via = ?',
            [$nuevoEstado, $salio, $id]
        );

        $actualizado = $this->obtenerViajePorId($id);
        $this->exito(
            $actualizado ? $this->formatearViaje($actualizado) : null,
            "Viaje #{$id} reactivado como {$nuevoEstado}."
        );
    }

    /**
     * GET /viajes/catalogos  y  GET /catalogos/viajes
     * Obtener rutas activas, conductores y vehículos para asignar
     * Parámetros opcionales: fecha (YYYY-MM-DD), hora_salida (HH:MM:SS), duracion_min (int)
     */
    public function catalogos(array $usuario): void
    {
        try {
            ViajeService::sincronizarEstado(true);
        } catch (Throwable $e) {
            error_log('[SGET][ViajeController::catalogos] ' . $e->getMessage());
        }

        $fechaParam      = trim((string)($_GET['fecha'] ?? ''));
        $horaParam       = trim((string)($_GET['hora_salida'] ?? $_GET['hora'] ?? ''));
        $duracionParam   = (int)($_GET['duracion_min'] ?? 0);

        $ventana = null;
        if ($fechaParam !== '' && $horaParam !== '') {
            $v = DisponibilidadService::ventanaDe($fechaParam, $horaParam, $duracionParam);
            if ($v['ok']) {
                $ventana = $v;
            }
        }

        $rutas = Database::all(
            "SELECT id_rut, nom_rut, ori_rut, des_rut, dis_rut, duracion_min, val_rut
             FROM rutas
             WHERE estado = 1
             ORDER BY nom_rut ASC"
        );

        $rutasFormateadas = array_map(function ($r) {
            return [
                'id_ruta'           => (int)$r['id_rut'],
                'nombre'            => (string)$r['nom_rut'],
                'origen'            => (string)$r['ori_rut'],
                'destino'           => (string)$r['des_rut'],
                'distancia_km'      => (float)($r['dis_rut'] ?? 0.0),
                'duracion_estimada' => ($r['duracion_min'] ?? 60) . ' min',
                'precio'            => (float)($r['val_rut'] ?? 0.0),
            ];
        }, $rutas);

        $conductores = Database::all(
            "SELECT id_usu, nom_usu, num_doc_usu, tel_usu, corre_usu, est_con_usu
             FROM usuario
             WHERE id_rol_usu = 2 AND estado = 1
             ORDER BY nom_usu ASC"
        );

        $conductoresFormateados = array_map(function ($c) use ($ventana, $fechaParam) {
            $idCond = (int)$c['id_usu'];
            if ($ventana !== null) {
                $chk = DisponibilidadService::comprobarConductor($idCond, $ventana);
                $disponible = $chk['ok'];
                $motivo = $chk['mensaje'];

                // Verificar también si tiene un viaje 'En curso' activo (aún no finalizado)
                if ($disponible) {
                    $enCurso = Database::one(
                        "SELECT v.id_via, v.fec_via, v.hor_sal_via, v.hor_lleg_via, r.nom_rut
                         FROM viaje v
                         LEFT JOIN rutas r ON r.id_rut = v.id_rut_via
                         WHERE v.id_usu_via = ? AND v.est_via = 'En curso' AND v.fec_via <= ?
                         ORDER BY v.fec_via DESC, v.hor_sal_via DESC
                         LIMIT 1",
                        [$idCond, $fechaParam]
                    );
                    if ($enCurso) {
                        $disponible = false;
                        $rutaNom = $enCurso['nom_rut'] ?? 'ruta asignada';
                        $lleg = $enCurso['hor_lleg_via'] ? substr((string)$enCurso['hor_lleg_via'], 0, 5) : 'finalizar';
                        $motivo = "{$c['nom_usu']} tiene un viaje en curso («{$rutaNom}», llegada est. {$lleg}).";
                    }
                }
            } else {
                $ocupadoAhora = DisponibilidadService::ocupadoAhora('conductor', $idCond);
                $enCurso = Database::one(
                    "SELECT id_via FROM viaje WHERE id_usu_via = ? AND est_via = 'En curso' LIMIT 1",
                    [$idCond]
                );
                $disponible = !$ocupadoAhora && !$enCurso && ((int)($c['est_con_usu'] ?? Config::CON_DISPONIBLE) === Config::CON_DISPONIBLE);
                $motivo = $disponible ? '' : 'Conductor asignado a un viaje activo';
            }

            return [
                'id_conductor' => $idCond,
                'nombre'       => (string)$c['nom_usu'],
                'documento'    => (string)$c['num_doc_usu'],
                'licencia'     => '',
                'telefono'     => (string)($c['tel_usu'] ?? ''),
                'correo'       => (string)$c['corre_usu'],
                'disponible'   => $disponible,
                'estado'       => $disponible ? 'Disponible' : 'OCUPADO',
                'motivo'       => $motivo,
            ];
        }, $conductores);

        $vehiculos = Database::all(
            "SELECT id_veh, pla_veh, mode_veh, cap_veh, est_veh
             FROM vehiculo
             WHERE est_veh NOT IN ('Fuera de servicio', 'Mantenimiento')
             ORDER BY pla_veh ASC"
        );

        $vehiculosFormateados = array_map(function ($v) use ($ventana, $fechaParam) {
            $idVeh = (int)$v['id_veh'];
            $estadoBase = (string)$v['est_veh'];
            $disponible = $estadoBase === Config::VEH_DISPONIBLE;
            $motivo = '';

            if ($ventana !== null) {
                $chk = DisponibilidadService::comprobarVehiculo($idVeh, $ventana);
                $disponible = $chk['ok'];
                $motivo = $chk['mensaje'];

                if ($disponible) {
                    $enCurso = Database::one(
                        "SELECT v.id_via, v.hor_lleg_via, r.nom_rut
                         FROM viaje v
                         LEFT JOIN rutas r ON r.id_rut = v.id_rut_via
                         WHERE v.id_veh = ? AND v.est_via = 'En curso' AND v.fec_via <= ?
                         ORDER BY v.fec_via DESC, v.hor_sal_via DESC
                         LIMIT 1",
                        [$idVeh, $fechaParam]
                    );
                    if ($enCurso) {
                        $disponible = false;
                        $rutaNom = $enCurso['nom_rut'] ?? 'ruta asignada';
                        $lleg = $enCurso['hor_lleg_via'] ? substr((string)$enCurso['hor_lleg_via'], 0, 5) : 'finalizar';
                        $motivo = "Vehículo {$v['pla_veh']} en viaje en curso («{$rutaNom}», llegada est. {$lleg}).";
                    }
                }
            }

            return [
                'id_vehiculo' => $idVeh,
                'placa'       => (string)$v['pla_veh'],
                'marca'       => 'Vehículo',
                'modelo'      => (string)($v['mode_veh'] ?? 'Estándar'),
                'anio'        => 2024,
                'capacidad'   => (int)$v['cap_veh'],
                'tipo'        => 'Bus / Microbús',
                'estado'      => $disponible ? 'Disponible' : 'OCUPADO',
                'disponible'  => $disponible,
                'motivo'      => $motivo,
            ];
        }, $vehiculos);

        $this->exito([
            'rutas'       => $rutasFormateadas,
            'conductores' => $conductoresFormateados,
            'vehiculos'   => $vehiculosFormateados,
        ], 'Catálogos para asignación de viajes');
    }

    /**
     * GET /viajes/disponibilidad
     */
    public function disponibilidad(array $usuario): void
    {
        $fecha       = trim((string)($_GET['fecha'] ?? date('Y-m-d')));
        $horaSalida  = trim((string)($_GET['hora_salida'] ?? $_GET['hora'] ?? '08:00:00'));
        $idConductor = (int)($_GET['id_conductor'] ?? 0);
        $idVehiculo  = (int)($_GET['id_vehiculo'] ?? 0);

        $ventana = DisponibilidadService::ventana([
            'fec_via'     => $fecha,
            'hor_sal_via' => $horaSalida,
        ]);

        $disponible = true;
        $mensaje = 'Disponible';

        if ($idConductor > 0) {
            $chkC = DisponibilidadService::comprobarConductor($idConductor, $ventana);
            if (!$chkC['ok']) {
                $disponible = false;
                $mensaje = $chkC['mensaje'] ?? 'Conductor ocupado';
            }
        }

        if ($disponible && $idVehiculo > 0) {
            $chkV = DisponibilidadService::comprobarVehiculo($idVehiculo, $ventana);
            if (!$chkV['ok']) {
                $disponible = false;
                $mensaje = $chkV['mensaje'] ?? 'Vehículo ocupado';
            }
        }

        $this->exito(['disponible' => $disponible, 'mensaje' => $mensaje]);
    }

    // ── Helpers privados ─────────────────────────────────────────

    private function obtenerViajePorId(int $id): ?array
    {
        return Database::one(
            "SELECT v.*,
                    r.nom_rut, r.ori_rut, r.des_rut, r.dis_rut, r.duracion_min,
                    u.nom_usu, u.num_doc_usu, u.tel_usu,
                    ve.pla_veh, ve.mode_veh, ve.cap_veh
             FROM viaje v
             LEFT JOIN rutas r ON r.id_rut = v.id_rut_via
             LEFT JOIN usuario u ON u.id_usu = v.id_usu_via
             LEFT JOIN vehiculo ve ON ve.id_veh = v.id_veh
             WHERE v.id_via = ?",
            [$id]
        );
    }

    public function formatearViaje(array $v): array
    {
        $capacidad = (int)($v['cap_veh'] ?? $v['cup_tot'] ?? 0);
        $disponibles = (int)($v['cup_dis'] ?? $capacidad);
        $ocupados = max(0, $capacidad - $disponibles);

        $cancelacion = null;
        if (!empty($v['motivo_cancelacion']) || !empty($v['fec_cancelacion'])) {
            $cancelacion = [
                'motivo'            => (string)($v['motivo_cancelacion'] ?? ''),
                'anotacion'         => (string)($v['anotacion_cancelacion'] ?? ''),
                'cancelado_por'     => (string)($v['cancelado_por'] ?? ''),
                'fecha_cancelacion' => (string)($v['fec_cancelacion'] ?? ''),
            ];
        }

        return [
            'id_viaje'             => (int)$v['id_via'],
            'id'                   => (int)$v['id_via'],
            'ruta'                 => [
                'id_ruta'           => (int)($v['id_rut_via'] ?? 0),
                'nombre'            => (string)($v['nom_rut'] ?? $v['nom_via'] ?? 'Ruta'),
                'origen'            => (string)($v['ori_rut'] ?? 'Terminal'),
                'destino'           => (string)($v['des_rut'] ?? 'Destino'),
                'distancia_km'      => (float)($v['dis_rut'] ?? 0.0),
                'duracion_estimada' => ($v['duracion_min'] ?? 60) . ' min',
            ],
            'conductor'            => [
                'id_conductor' => (int)($v['id_usu_via'] ?? 0),
                'nombre'       => (string)($v['nom_usu'] ?? 'Sin asignar'),
                'documento'    => (string)($v['num_doc_usu'] ?? ''),
                'licencia'     => '',
                'telefono'     => (string)($v['tel_usu'] ?? ''),
            ],
            'vehiculo'             => [
                'id_vehiculo' => (int)($v['id_veh'] ?? 0),
                'placa'       => (string)($v['pla_veh'] ?? '---'),
                'marca'       => 'Vehículo',
                'modelo'      => (string)($v['mode_veh'] ?? 'Estándar'),
                'anio'        => 2024,
                'capacidad'   => $capacidad,
                'tipo'        => 'Bus / Microbús',
            ],
            'fecha'                => (string)$v['fec_via'],
            'hora_salida'          => (string)$v['hor_sal_via'],
            'hora_llegada'         => (string)($v['hor_lleg_via'] ?? ''),
            'asientos_disponibles' => $disponibles,
            'asientos_ocupados'    => $ocupados,
            'cupos_totales'        => $capacidad,
            'cupos_disponibles'    => $disponibles,
            'precio'               => (float)($v['val_via'] ?? 0.0),
            'estado'               => (string)$v['est_via'],
            'datos_cancelacion'    => $cancelacion,
            'created_at'           => (string)($v['fec_via'] . ' ' . $v['hor_sal_via']),
            'updated_at'           => (string)($v['fec_via'] . ' ' . $v['hor_sal_via']),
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
