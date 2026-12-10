<?php
/**
 * services/ViajeService.php
 * -----------------------------------------------------------------------------
 * MODULO: VIAJES / DESPACHO
 * -----------------------------------------------------------------------------
 * FIX #3 del "Data Default Fallback" (el mas grave):
 *   `viaje.fec_via` y `viaje.hor_sal_via` eran DATETIME y se llenaban con un
 *   <input type="date"> y un <input type="time">. MySQL rellenaba:
 *       hor_sal_via = 0000-00-00 00:00:00   (FECHA CERO)
 *       fec_via     = 2026-09-26 00:00:00
 *   Rompia TIMESTAMP(fec_via, hor_sal_via), el cierre automatico y cualquier
 *   calculo de "el viaje ya salio".
 *
 *   Ahora: fec_via = DATE, hor_sal_via = TIME, ambos NOT NULL, y toda escritura
 *   pasa por Fecha::fecha()/Fecha::hora() que rechazan entradas invalidas.
 *
 * REGLAS DE NEGOCIO centralizadas aqui (antes vivian duplicadas en 4 archivos):
 *   - Al crear/editar: el conductor y el vehiculo quedan OCUPADOS (0).
 *   - Al finalizar o cancelar: vuelven a DISPONIBLE (1).
 *   - Cancelar ANTES de la salida exige anotacion obligatoria (>= 15 chars),
 *     avisa a los pasajeros y marca sus reservas como canceladas.
 * -----------------------------------------------------------------------------
 */
declare(strict_types=1);

final class ViajeService
{
    /* ================================================================== */
    /* Consultas                                                           */
    /* ================================================================== */

    public static function listar(array $filtros = []): array
    {
        $where  = [];
        $params = [];

        $estados = $filtros['estados'] ?? Config::VIA_ESTADOS_DISPONIBLES;
        $where[] = 'v.est_via IN (' . implode(',', array_fill(0, count($estados), '?')) . ')';
        $params  = array_merge($params, $estados);

        if (!empty($filtros['ruta']))    { $where[] = 'v.id_rut_via = ?'; $params[] = (int)$filtros['ruta']; }
        if (!empty($filtros['conductor'])){ $where[] = 'v.id_usu_via = ?'; $params[] = (int)$filtros['conductor']; }

        $tieneCantidadPuestos = (int) Database::scalar(
            'SELECT COUNT(*) FROM information_schema.columns WHERE table_schema = DATABASE() AND table_name = ? AND column_name = ?',
            ['reserva', 'cantidad_puestos']
        ) > 0;
        $expresionPuestos = $tieneCantidadPuestos ? 're.cantidad_puestos' : '1';

        $sql = "SELECT v.*,
                       r.nom_rut, r.ori_rut, r.des_rut, r.dis_rut, r.img_rut, r.duracion_min,
                       u.nom_usu  AS conductor,
                       ve.pla_veh, ve.mode_veh, ve.cap_veh,
                       (SELECT COUNT(*) FROM reserva re WHERE re.id_via_res = v.id_via
                          AND re.estado_pago = 'Confirmada') AS num_reservas,
                       (SELECT COALESCE(SUM(" . $expresionPuestos . "), 0) FROM reserva re WHERE re.id_via_res = v.id_via
                          AND re.estado_pago = 'Confirmada') AS num_puestos_confirmados
                  FROM viaje v
                  LEFT JOIN rutas r    ON r.id_rut  = v.id_rut_via
                  LEFT JOIN usuario u  ON u.id_usu  = v.id_usu_via
                  LEFT JOIN vehiculo ve ON ve.id_veh = v.id_veh
                 WHERE " . implode(' AND ', $where) . "
                 ORDER BY v.fec_via ASC, v.hor_sal_via ASC, v.id_via DESC";

        return Database::all($sql, $params);
    }

    /** Firma para que los módulos refresquen al cambiar datos o vencerse un plazo. */
    public static function firmaVista(int $rol, int $idUsuario): string
    {
        if ($rol === Config::ROL_PASAJERO) {
            $tieneCantidadPuestos = (int) Database::scalar(
                'SELECT COUNT(*) FROM information_schema.columns WHERE table_schema = DATABASE() AND table_name = ? AND column_name = ?',
                ['reserva', 'cantidad_puestos']
            ) > 0;
            $expresionPuestos = $tieneCantidadPuestos ? 'res.cantidad_puestos' : '1';
            $disponibles = Database::all(
                "SELECT v.id_via, v.est_via, v.fec_via, v.hor_sal_via,
                        COALESCE(ve.cap_veh, v.cup_tot, 0) AS capacidad,
                        (SELECT COALESCE(SUM(" . $expresionPuestos . "), 0)
                           FROM reserva res
                          WHERE res.id_via_res = v.id_via AND res.estado_pago <> ?) AS ocupados
                   FROM viaje v
                   LEFT JOIN vehiculo ve ON ve.id_veh = v.id_veh
                  WHERE v.est_via IN (?, ?)
                    AND TIMESTAMP(v.fec_via, v.hor_sal_via) > ?
                  ORDER BY v.fec_via, v.hor_sal_via, v.id_via",
                [
                    Config::RES_CANCELADA,
                    Config::VIA_PROGRAMADO,
                    Config::VIA_EN_CURSO,
                    date('Y-m-d H:i:s', time() - 60),
                ]
            );
            $reservas = Database::all(
                'SELECT v.id_via, v.est_via, v.fec_via, v.hor_sal_via, r.estado_pago
                   FROM reserva r
                   INNER JOIN viaje v ON v.id_via = r.id_via_res
                  WHERE r.id_usu_res = ?
                  ORDER BY v.id_via, r.id_res',
                [$idUsuario]
            );
            $filas = ['disponibles' => $disponibles, 'reservas' => $reservas];
        } elseif ($rol === Config::ROL_CONDUCTOR) {
            $filas = Database::all(
                'SELECT id_via, id_usu_via, est_via, fec_via, hor_sal_via
                   FROM viaje WHERE id_usu_via = ?
                  ORDER BY fec_via, hor_sal_via, id_via',
                [$idUsuario]
            );
            $ahora = time();
            foreach ($filas as &$fila) {
                $salida = Fecha::instanteSalida($fila['fec_via'] ?? null, $fila['hor_sal_via'] ?? null);
                $instante = $salida !== null ? strtotime($salida) : false;
                $abierto = in_array($fila['est_via'], [Config::VIA_PROGRAMADO, Config::VIA_EN_CURSO], true);
                $fila['vista_operativa'] = $abierto && $instante !== false && $instante > ($ahora - 60) ? 1 : 0;
            }
            unset($fila);
        } elseif ($rol === Config::ROL_ADMIN) {
            $filas = Database::all(
                'SELECT id_via, id_usu_via, id_rut_via, est_via, fec_via, hor_sal_via
                   FROM viaje ORDER BY fec_via, hor_sal_via, id_via'
            );
        } else {
            $filas = [];
        }

        return hash('sha256', json_encode($filas, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?: '');
    }

    public static function porId(int $id): ?array
    {
        return Database::one(
            "SELECT v.*, r.nom_rut, r.ori_rut, r.des_rut, r.img_rut, r.duracion_min,
                    u.nom_usu AS conductor, ve.pla_veh, ve.mode_veh
               FROM viaje v
               LEFT JOIN rutas r     ON r.id_rut  = v.id_rut_via
               LEFT JOIN usuario u   ON u.id_usu  = v.id_usu_via
               LEFT JOIN vehiculo ve ON ve.id_veh = v.id_veh
              WHERE v.id_via = ?",
            [$id]
        );
    }

    /**
     * Conductores sin otro viaje abierto, de acuerdo con la regla central.
     *
     * Delega en `DisponibilidadService`, la MISMA lógica que valida al
     * guardar. El selector y el backend no pueden discrepar.
     *
     * @param string $fecha  'Y-m-d' (vacío = hoy)
     * @param string $hora   'H:i:s' (vacío = ahora)
     */
    public static function conductoresDisponibles(string $fecha = '', string $hora = '', int $exceptoIdViaje = 0): array
    {
        $ventana = self::ventanaDeConsulta($fecha, $hora);
        return DisponibilidadService::conductores(
            date('Y-m-d', $ventana['inicio']),
            date('H:i:s', $ventana['inicio']),
            $exceptoIdViaje
        );
    }

    /** Normaliza fecha/hora del formulario; vacío = ahora. */
    private static function ventanaDeConsulta(string $fecha, string $hora): array
    {
        $fecha = trim($fecha);
        $hora  = trim($hora);
        if ($fecha !== '') {
            try {
                $fecha = Fecha::fecha($fecha);
            } catch (ValueError $e) {
                $fecha = date('Y-m-d');
            }
        } else {
            $fecha = date('Y-m-d');
        }
        if ($hora !== '') {
            try {
                $hora = (string)Fecha::hora($hora, 'hora', true);
            } catch (ValueError $e) {
                $hora = date('H:i:s');
            }
        } else {
            $hora = date('H:i:s');
        }
        return ['inicio' => strtotime($fecha . ' ' . $hora)];
    }

    public static function capacidadRestante(int $idViaje, int $idVehiculo): ?int
    {
        $cap = (int) Database::scalar("SELECT cap_veh FROM vehiculo WHERE id_veh = ?", [$idVehiculo]);
        if ($cap <= 0) return null;
        $reservadas = (int) Database::scalar(
            "SELECT COALESCE(SUM(cantidad_puestos), 0) FROM reserva WHERE id_via_res = ? AND estado_pago = 'Confirmada'",
            [$idViaje]
        );
        return max(0, $cap - $reservadas);
    }

    /**
     * ¿Este usuario es el conductor de este viaje?
     *
     * Es la PUERTA que hace falta antes de dejar ver el manifiesto de pasajeros
     * a un conductor: sin ella, cualquier conductor autenticado podría pedir el
     * manifiesto de cualquier viaje por el API y ver la lista de pasajeros
     * (documentos y teléfonos) de viajes que no son suyos. El admin pasa
     * siempre.
     *
     * @param int $idUsuario 0 = el usuario de la sesión
     */
    public static function esConductorDelViaje(int $idViaje, int $idUsuario = 0): bool
    {
        $idUsuario = $idUsuario > 0 ? $idUsuario : Auth::id();
        if ($idUsuario <= 0 || $idViaje <= 0) return false;

        return (int) Database::scalar(
            "SELECT COUNT(*) FROM viaje WHERE id_via = ? AND id_usu_via = ?",
            [$idViaje, $idUsuario]
        ) > 0;
    }

    /**
     * El manifiesto de pasajeros es de uso del admin y del CONDUCTOR DEL VIAJE.
     * Cualquier otro rol recibe el mensaje de siempre, sin revelar si el viaje
     * existe o no.
     */
    public static function puedeVerManifiesto(int $idViaje): bool
    {
        if (Auth::rol() === Config::ROL_ADMIN) return true;
        return self::esConductorDelViaje($idViaje);
    }

    /* ================================================================== */
    /* Validacion                                                          */
    /* ================================================================== */

    public static function validar(array $post): Validator
    {
        $id = (int)($post['id_via'] ?? 0);

        $v = Validator::de($post)
            ->requerido('id_rut_via', 'La ruta programada')
            ->entero('id_rut_via', 'La ruta programada', 1)
            ->requerido('id_usu_via', 'El conductor')
            ->entero('id_usu_via', 'El conductor', 1)
            ->requerido('id_veh', 'El vehículo')
            ->entero('id_veh', 'El vehículo', 1)
            ->fecha('fec_via', 'La fecha de salida')
            ->hora('hor_sal_via', 'La hora de salida');

        /* La TARIFA no se pide en el formulario a propósito: la define la RUTA.
           Antes era obligatoria, así que el conductor tenía que saber el precio
           (y la herencia de la tarifa que hace guardar() era inalcanzable,
           porque validar() ya había devuelto el error). Ahora se valida
           solamente si viene escrita. */
        if (isset($post['val_via']) && (string)$post['val_via'] !== '') {
            $v->decimal('val_via', 'La tarifa', 0, 99999999);
        }

        // Coherencia fecha/hora: no se puede agendar en el pasado
        try {
            $fecha = Fecha::fecha($post['fec_via'] ?? '', 'fecha de salida');
            $hora  = Fecha::hora($post['hor_sal_via'] ?? '', 'hora de salida', true);
            $instante = $fecha . ' ' . $hora;
            if ($id === 0 && strtotime($instante) < time() - 300) {
                $v->agrega('fec_via', 'La fecha y hora de salida no pueden estar en el pasado.');
            }
        } catch (ValueError $e) {
            $v->agrega('fec_via', $e->getMessage());
        }

        /* Conductor y vehículo quedan reservados mientras tengan otro viaje
           abierto. En una EDICIÓN se excluye el propio viaje para poder guardar
           cambios sin que el mismo registro entre en conflicto consigo mismo. */
        if (!$v->falla()) {
            $ruta = Database::one('SELECT id_rut, estado FROM rutas WHERE id_rut = ?', [(int)$post['id_rut_via']]);
            if (!$ruta) {
                $v->agrega('id_rut_via', 'La ruta seleccionada ya no existe.');
            } elseif ((int)$ruta['estado'] !== 1) {
                $v->agrega('id_rut_via', 'La ruta seleccionada está deshabilitada. Actívala antes de programar el viaje.');
            }

            $vehiculo = Database::one('SELECT cap_veh FROM vehiculo WHERE id_veh = ?', [(int)$post['id_veh']]);
            if (!$vehiculo || (int)$vehiculo['cap_veh'] <= 0) {
                $v->agrega('id_veh', 'El vehículo no tiene una capacidad válida para transportar pasajeros.');
            } elseif (isset($post['cup_tot']) && (int)$post['cup_tot'] > 0 && (int)$post['cup_tot'] > (int)$vehiculo['cap_veh']) {
                $v->agrega('cup_tot', 'Los puestos del viaje no pueden superar la capacidad del vehículo.');
            }

            $ventana = self::ventanaDelPost($post);

            $rConductor = DisponibilidadService::comprobarConductor((int)$post['id_usu_via'], $ventana, $id);
            if (!$rConductor['ok']) {
                $v->agrega('id_usu_via', $rConductor['mensaje']);
            }

            $rVehiculo = DisponibilidadService::comprobarVehiculo((int)$post['id_veh'], $ventana, $id);
            if (!$rVehiculo['ok']) {
                $v->agrega('id_veh', $rVehiculo['mensaje']);
            }
        }

        return $v;
    }

    /** Duración basada en los kilómetros de la ruta; conserva su duración configurada si no hay distancia. */
    private static function duracionEstimadaRuta(int $idRuta): int
    {
        $ruta = Database::one(
            'SELECT dis_rut, duracion_min FROM rutas WHERE id_rut = ?',
            [$idRuta]
        );
        if (!$ruta) return Config::DURACION_VIAJE_MIN_POR_DEFECTO;

        return RutaService::estimarDuracion(
            isset($ruta['dis_rut']) ? (float)$ruta['dis_rut'] : null,
            isset($ruta['duracion_min']) ? (int)$ruta['duracion_min'] : null
        );
    }

    /** Calcula la hora de llegada a partir de la salida y los minutos estimados. */
    private static function horaEstimadaLlegada(string $horaSalida, int $duracionMin): string
    {
        $hora = Fecha::hora($horaSalida, 'hora de salida', true) ?? '00:00:00';
        $minutos = ((int)substr($hora, 0, 2) * 60)
            + (int)substr($hora, 3, 2)
            + max(1, $duracionMin);
        $minutos %= 24 * 60;

        return sprintf('%02d:%02d:00', intdiv($minutos, 60), $minutos % 60);
    }

    /** Ventana temporal del viaje con la llegada calculada desde la distancia de su ruta. */
    private static function ventanaDelPost(array $post): array
    {
        $duracion = self::duracionEstimadaRuta((int)($post['id_rut_via'] ?? 0));
        $horaSalida = Fecha::hora((string)($post['hor_sal_via'] ?? ''), 'hora de salida', true) ?? '00:00:00';

        return DisponibilidadService::ventana([
            'fec_via'      => (string)($post['fec_via'] ?? ''),
            'hor_sal_via'  => $horaSalida,
            'hor_lleg_via' => self::horaEstimadaLlegada($horaSalida, $duracion),
            'duracion_min' => $duracion,
        ]);
    }

    /**
     * Verifica que un recurso (conductor o vehículo) no tenga OTRO viaje abierto.
     *
     * Toda la lógica está en `DisponibilidadService`; este método se conserva
     * como atajo interno para no romper las llamadas existentes.
     *
     * @param string   $recurso  `conductor` | `vehiculo`
     * @param int      $id       conductor o vehículo
     * @param int      $exceptoIdViaje  viaje en edición (se excluye)
     * @param array    $ventana  ventana del viaje nuevo
     */
    private static function _recursoLibre(string $recurso, int $id, int $exceptoIdViaje = 0, array $ventana = []): bool
    {
        $columna = match ($recurso) {
            'conductor' => 'id_usu_via',
            'vehiculo'  => 'id_veh',
            default     => throw new InvalidArgumentException("Recurso no permitido: {$recurso}"),
        };
        unset($columna);   // la columna la resuelve el servicio, con lista blanca

        if ($ventana === []) {
            $ventana = DisponibilidadService::ventana([
                'fec_via'     => date('Y-m-d'),
                'hor_sal_via' => date('H:i:s'),
            ]);
        }

        return DisponibilidadService::conflictos($recurso, $id, $ventana, $exceptoIdViaje) === [];
    }

    private static function _vehiculoOperativo(int $id): bool
    {
        $e = Database::scalar("SELECT est_veh FROM vehiculo WHERE id_veh = ?", [$id]);
        return $e !== null && VehiculoService::operativo((string) $e);
    }

    private static function _conductorActivo(int $id): bool
    {
        $e = Database::scalar("SELECT estado FROM usuario WHERE id_usu = ?", [$id]);
        return $e !== null && (int)$e === Config::USU_ACTIVO;
    }

    /* ================================================================== */
    /* Escritura                                                           */
    /* ================================================================== */

    public static function guardar(array $post): array
    {
        /* RESTRICCIÓN ESTRICTA AL ROL CONDUCTOR: los conductores NO pueden
           crear ni programar viajes. La interfaz ya oculta el botón; este
           bloqueo en el backend impide cualquier intento por POST o API. */
        if (Auth::rol() === Config::ROL_CONDUCTOR) {
            return ['ok' => false, 'errores' => ['general' => 'Los conductores no pueden crear ni programar viajes.'],
                    'mensaje' => 'Restricción de rol: los conductores no pueden programar viajes.'];
        }

        $v = self::validar($post);
        if ($v->falla()) {
            return ['ok' => false, 'errores' => $v->errores(), 'mensaje' => $v->primerError()];
        }

        /* `$eraEdicion` se calcula ANTES de escribir.
           El fallo que corregía esto: `$id` vale el id recién insertado en un alta,
           así que la comprobación posterior `if ($id > 0)` era SIEMPRE cierta y
           TODOS los altas respondían «Viaje actualizado correctamente». */
        $id        = (int)($post['id_via'] ?? 0);
        $eraEdicion = $id > 0;

        /* Estado previo del viaje, leído ANTES del UPDATE: sin esto no se puede
           saber después qué cambió, porque la consulta devolvería los valores
           nuevos y el conductor nunca recibiría el aviso de su reasignación. */
        $previo = $eraEdicion ? self::porId($id) : null;
        if ($eraEdicion && !$previo) {
            return ['ok' => false, 'errores' => ['id_via' => 'El viaje que intentas editar ya no existe.'],
                    'mensaje' => 'El viaje que intentas editar ya no existe.'];
        }

        $idRuta  = (int)$post['id_rut_via'];
        $idUsu   = (int)$post['id_usu_via'];
        $idVeh   = (int)$post['id_veh'];
        $fec     = Fecha::fecha($post['fec_via'], 'fecha de salida');
        $hora    = Fecha::hora($post['hor_sal_via'], 'hora de salida', true);
        $val     = (float)($post['val_via'] ?? 0);
        $duracionRuta = self::duracionEstimadaRuta($idRuta);
        $llegada = self::horaEstimadaLlegada($hora, $duracionRuta);
        $cupos   = (int)($post['cup_tot'] ?? 0);
        if ($cupos <= 0) {
            $cupos = (int) (Database::scalar("SELECT cap_veh FROM vehiculo WHERE id_veh = ?", [$idVeh]) ?? 0);
        }

        /* Ventana temporal del viaje: es la que se usa para el bloqueo de
           concurrencia y para decidir si el recurso queda ocupado. */
        $ventana = DisponibilidadService::ventana([
            'fec_via'      => $fec,
            'hor_sal_via'  => $hora,
            'hor_lleg_via' => $llegada,
            'duracion_min' => $duracionRuta,
        ]);

        // Tarifa: si el administrador la deja en 0, se hereda la tarifa de la ruta
        if ($val <= 0) {
            $val = RutaService::tarifa($idRuta) ?? 0.0;
        }

        try {
            Database::begin();

            /* ------------------------------------------------------------------
               BLOQUEO CONTRA ASIGNACIONES SIMULTÁNEAS
               ------------------------------------------------------------------
               El problema real que se corrige aquí:

                   Admin A  -> comprueba que el vehículo 7 está libre  -> sí
                   Admin B  -> comprueba que el vehículo 7 está libre  -> sí
                   A        -> inserta el viaje con id_veh = 7
                   B        -> inserta el viaje con id_veh = 7

               `validar()` se ejecuta FUERA de la transacción, así que las dos
               comprobaciones ven el mismo estado y el sistema acaba con un
               vehículo en dos viajes incompatibles a la vez.

              La solución es la misma que en `ReservaService::crear()`:
               `SELECT … FOR UPDATE` sobre el recurso. InnoDB bloquea la fila
               hasta que la transacción termine, de modo que la segunda
               transacción ESPERA y, cuando se despierta, ya ve el viaje que
               escribió la primera. La validación se repite dentro del
               bloqueo: el mensaje al usuario se mantiene y, sobre todo, la
               garantía deja de depender del orden de llegada de los dos
               administradores.

               El orden de los bloqueos es SIEMPRE conductor → vehículo. Un orden
               fijo es lo que evita un interbloqueo: si cada transacción toma
               los dos en el mismo orden, ninguna puede quedar esperando
               mientras la otra tiene el recurso que necesita.
            ------------------------------------------------------------------- */
            $conductorBloqueado = Database::one(
                'SELECT id_usu FROM usuario WHERE id_usu = ? FOR UPDATE',
                [$idUsu]
            );
            if (!$conductorBloqueado) {
                Database::rollback();
                return ['ok' => false, 'errores' => ['id_usu_via' => 'El conductor seleccionado ya no existe.'],
                        'mensaje' => 'El conductor seleccionado ya no existe.'];
            }

            $vehiculoBloqueado = Database::one(
                'SELECT id_veh, est_veh, cap_veh FROM vehiculo WHERE id_veh = ? FOR UPDATE',
                [$idVeh]
            );
            if (!$vehiculoBloqueado) {
                Database::rollback();
                return ['ok' => false, 'errores' => ['id_veh' => 'El vehículo seleccionado ya no existe.'],
                        'mensaje' => 'El vehículo seleccionado ya no existe.'];
            }

            $rutaBloqueada = Database::one('SELECT id_rut, estado FROM rutas WHERE id_rut = ? FOR UPDATE', [$idRuta]);
            if (!$rutaBloqueada || (int)$rutaBloqueada['estado'] !== 1) {
                Database::rollback();
                return ['ok' => false, 'errores' => ['id_rut_via' => 'La ruta ya no está habilitada para programar viajes.'],
                        'mensaje' => 'La ruta ya no está habilitada para programar viajes.'];
            }
            if ((int)$vehiculoBloqueado['cap_veh'] <= 0) {
                Database::rollback();
                return ['ok' => false, 'errores' => ['id_veh' => 'El vehículo no tiene capacidad válida.'],
                        'mensaje' => 'El vehículo no tiene capacidad válida.'];
            }
            $cupos = (int)$vehiculoBloqueado['cap_veh'];
            $puestosOcupados = $eraEdicion ? (int) Database::scalar(
                'SELECT COALESCE(SUM(cantidad_puestos), 0) FROM reserva
                  WHERE id_via_res = ? AND estado_pago <> ?
                    AND (embarco IS NULL OR embarco <> 0)',
                [$id, Config::RES_CANCELADA]
            ) : 0;
            if ($puestosOcupados > $cupos) {
                Database::rollback();
                return ['ok' => false, 'errores' => ['id_veh' => 'El vehículo seleccionado no tiene suficientes puestos para las reservas existentes.'],
                        'mensaje' => 'El vehículo seleccionado no tiene suficientes puestos para las reservas existentes.'];
            }
            $cuposDisponibles = max(0, $cupos - $puestosOcupados);

            // Revalidación DENTRO del bloqueo: impide que dos administradores
            // asignen simultáneamente el mismo recurso a viajes abiertos.
            $rConductor = DisponibilidadService::comprobarConductor($idUsu, $ventana, $id);
            if (!$rConductor['ok']) {
                Database::rollback();
                return ['ok' => false, 'errores' => ['id_usu_via' => $rConductor['mensaje']],
                        'mensaje' => $rConductor['mensaje']];
            }

            $rVehiculo = DisponibilidadService::comprobarVehiculo($idVeh, $ventana, $id);
            if (!$rVehiculo['ok']) {
                Database::rollback();
                return ['ok' => false, 'errores' => ['id_veh' => $rVehiculo['mensaje']],
                        'mensaje' => $rVehiculo['mensaje']];
            }

            if ($eraEdicion) {
                /* Estado: un viaje que ya estaba «En curso» o «Cancelado» no
                   vuelve a «Programado» por editarlo. Antes sí: se perdía el
                   rastro de que había salido. */
                $nuevoEstado = in_array((string)($previo['est_via'] ?? ''), array_merge(Config::VIA_ESTADOS_CERRADOS, [Config::VIA_EN_CURSO, Config::VIA_SUSPENDIDO]), true)
                    ? (string)$previo['est_via']
                    : Config::VIA_PROGRAMADO;

                Database::query(
                    "UPDATE viaje
                        SET id_rut_via = ?, id_usu_via = ?, id_veh = ?, fec_via = ?, hor_sal_via = ?,
                            hor_lleg_via = ?, val_via = ?, cup_tot = ?, cup_dis = ?, est_via = ?
                      WHERE id_via = ?",
                    [$idRuta, $idUsu, $idVeh, $fec, $hora, $llegada, $val, $cupos, $cuposDisponibles, $nuevoEstado, $id]
                );
            } else {
                $id = Database::insert(
                    "INSERT INTO viaje
                        (nom_via, id_rut_via, id_usu_via, id_veh, fec_via, hor_sal_via, hor_lleg_via,
                         val_via, cup_tot, cup_dis, est_via, salio)
                     VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 0)",
                    [
                        sprintf('Viaje #%d', (int) (Database::scalar("SELECT COALESCE(MAX(id_via),0)+1 FROM viaje"))),
                        $idRuta, $idUsu, $idVeh, $fec, $hora, $llegada, $val, $cupos, $cupos, Config::VIA_PROGRAMADO,
                    ]
                );
            }

            Database::commit();
        } catch (Throwable $e) {
            Database::rollback();
            error_log('[SGET][ViajeService::guardar] ' . $e->getMessage());
            return ['ok' => false, 'errores' => ['general' => 'No se pudo guardar el viaje.'],
                    'mensaje' => 'No se pudo guardar el viaje: ' . $e->getMessage()];
        }

        /* ------------------------------------------------------------------------
           SINCRONIZACIÓN DE RECURSOS (FUERA de la transacción)
           ------------------------------------------------------------------------
           Se hace después del COMMIT y NO es transaccional a propósito: al
           liberar y ocupar son dos UPDATEs sobre filas ajenas al viaje, y si
           fallara dentro de la transacción se perderían ambas cosas a la vez.
           El peor caso razonable es que una unidad quede «Disponible» mientras
           ya tiene un viaje: se corrige en el siguiente guardado y no se
           duplican ni se pierden reservas ni datos de este viaje.
        ---------------------------------------------------------------------- */
        $cambios = [];

        /* ------------------------------------------------------------------------
           ESTADO DE LOS RECURSOS
           ------------------------------------------------------------------------
           Se recalcula a partir de viajes abiertos, no con un «ocupar/liberar»
           a ciegas. Si al editar se cambia un recurso, el anterior solo queda
           libre si ya no tiene otro viaje programado, en curso o suspendido.

           Por eso, tras guardar, se recalculan solo los dos recursos afectados
           (el anterior y el nuevo de cada cosa). El resto de la flota ya lo
           recalcula `sincronizarEstado()`.
        ---------------------------------------------------------------------- */
        $afectados = [
            'conductor' => [$idUsu],
            'vehiculo'  => [$idVeh],
        ];

        if ($eraEdicion) {
            $conductorPrevio = (int)($previo['id_usu_via'] ?? 0);
            $vehiculoPrevio  = (int)($previo['id_veh'] ?? 0);

            if ($conductorPrevio !== $idUsu) {
                $afectados['conductor'][] = $conductorPrevio;
                $cambios[] = 'conductor';
            }
            if ($vehiculoPrevio !== $idVeh) {
                $afectados['vehiculo'][] = $vehiculoPrevio;
                $cambios[] = 'vehiculo';
            }
        }

        foreach ($afectados as $recurso => $ids) {
            foreach (array_unique($ids) as $idRecurso) {
                if ($idRecurso <= 0) {
                    continue;
                }
                $ocupado = DisponibilidadService::ocupadoAhora($recurso, $idRecurso);

                if ($recurso === 'conductor') {
                    Database::query(
                        'UPDATE usuario SET est_con_usu = ? WHERE id_usu = ?',
                        [$ocupado ? Config::CON_OCUPADO : Config::CON_DISPONIBLE, $idRecurso]
                    );
                } else {
                    // Solo se toca si el administrador no laRETIRÓ del servicio.
                    Database::query(
                        'UPDATE vehiculo SET est_veh = ?
                          WHERE id_veh = ? AND est_veh IN (?, ?)',
                        [
                            $ocupado ? Config::VEH_ASIGNADO : Config::VEH_DISPONIBLE,
                            $idRecurso,
                            Config::VEH_ASIGNADO,
                            Config::VEH_DISPONIBLE,
                        ]
                    );
                }
            }
        }

        // Aviso al conductor. Se hace FUERA de la transacción: si el buzón falla,
        // el viaje ya quedó guardado y no se debe perder por un simple aviso.
        $detalle = Database::one(
            "SELECT r.nom_rut, r.ori_rut, r.des_rut, v.cup_tot, veh.pla_veh
               FROM viaje v
               INNER JOIN rutas r     ON r.id_rut = v.id_rut_via
               LEFT JOIN vehiculo veh ON veh.id_veh = v.id_veh
              WHERE v.id_via = ?",
            [$id]
        ) ?: [];

        /* En una edición solo se avisa si cambió algo que de verdad le importa al
           conductor. La comparación usa `$previo` (el estado ANTIGUO), no una
           consulta posterior al UPDATE: con esa comprobación posterior el conductor nunca se
           enteraba de que le habían cambiado el horario o la unidad. */
        $cambioRelevante = true;
        if ($eraEdicion) {
            $cambioRelevante = (int)($previo['id_usu_via'] ?? 0) !== $idUsu
                || (string)($previo['fec_via'] ?? '') !== $fec
                || (string)($previo['hor_sal_via'] ?? '') !== $hora
                || (int)($previo['id_veh'] ?? 0) !== $idVeh
                || (string)($previo['nom_rut'] ?? '') !== (string)($detalle['nom_rut'] ?? '');
        }

        if ($cambioRelevante) {
            NotificacionService::notificarAsignacionConductor($idUsu, $id, [
                'ruta'    => (string)($detalle['nom_rut'] ?? ''),
                'origen'  => (string)($detalle['ori_rut'] ?? ''),
                'destino' => (string)($detalle['des_rut'] ?? ''),
                'salida'  => Fecha::legible($fec . ' ' . $hora),
                'placa'   => (string)($detalle['pla_veh'] ?? ''),
                'cupos'   => (int)($detalle['cup_tot'] ?? $cupos),
                'cambios' => $cambios,
            ]);
        }

        Logger::registrar(
            Database::pdo(),
            $eraEdicion ? 'EDITAR_VIAJE' : 'CREAR_VIAJE',
            sprintf('Viaje #%d %s para el %s %s (conductor %d / vehiculo %d)',
                $id, $eraEdicion ? 'actualizado' : 'programado', $fec, $hora, $idUsu, $idVeh)
        );

        $mensaje = 'Viaje programado correctamente.';
        if ($eraEdicion) {
            $mensaje = $cambioRelevante
                ? 'Viaje actualizado correctamente. Se notificó al conductor del cambio.'
                : 'Viaje actualizado correctamente.';
        }

        return ['ok' => true, 'id' => $id, 'mensaje' => $mensaje];
    }

    /**
     * Elimina permanentemente un viaje programado sin reservas asociadas.
     * Los viajes con reservas deben cancelarse para conservar el historial y notificar.
     */
    public static function eliminar(int $idViaje): array
    {
        if (Auth::rol() === Config::ROL_CONDUCTOR) {
            return ['ok' => false, 'mensaje' => 'No tienes permiso para eliminar viajes.'];
        }
        if ($idViaje <= 0) {
            return ['ok' => false, 'mensaje' => 'Selecciona un viaje valido.'];
        }

        try {
            Database::begin();
            $viaje = Database::one(
                'SELECT id_via, id_usu_via, id_veh, est_via FROM viaje WHERE id_via = ? FOR UPDATE',
                [$idViaje]
            );
            if (!$viaje) {
                Database::rollback();
                return ['ok' => false, 'mensaje' => 'El viaje no existe o ya fue eliminado.'];
            }
            if ((string)$viaje['est_via'] !== Config::VIA_PROGRAMADO) {
                Database::rollback();
                return ['ok' => false, 'mensaje' => 'Solo se pueden eliminar viajes programados.'];
            }
            $reservas = (int) Database::scalar(
                'SELECT COUNT(*) FROM reserva WHERE id_via_res = ?',
                [$idViaje]
            );
            if ($reservas > 0) {
                Database::rollback();
                return ['ok' => false, 'mensaje' => 'Este viaje tiene reservas asociadas. Usa Suspender viaje para notificar a los pasajeros y conservar el historial.'];
            }

            Database::query('DELETE FROM viaje WHERE id_via = ?', [$idViaje]);
            self::_liberarConductor((int)$viaje['id_usu_via']);
            self::_liberarVehiculo((int)($viaje['id_veh'] ?? 0));
            Database::commit();
        } catch (Throwable $e) {
            Database::rollback();
            error_log('[SGET][ViajeService::eliminar] ' . $e->getMessage());
            return ['ok' => false, 'mensaje' => 'No se pudo eliminar el viaje. Intenta nuevamente.'];
        }

        Logger::registrar(Database::pdo(), 'ELIMINAR_VIAJE', sprintf(
            'Viaje #%d eliminado permanentemente por %s.',
            $idViaje,
            Auth::nombre()
        ));

        return ['ok' => true, 'mensaje' => 'Viaje eliminado correctamente. El cambio ya esta disponible en SGET web.'];
    }
    /* ================================================================== */
    /* CANCELACION (flujo nuevo)                                           */
    /* ================================================================== */

    /** Suspende el viaje sin borrar las reservas ni su historial. */
    public static function suspender(int $idViaje): array
    {
        $viaje = self::porId($idViaje);
        if (!$viaje) return ['ok' => false, 'mensaje' => 'El viaje no existe.'];
        if (!in_array((string)$viaje['est_via'], Config::VIA_ESTADOS_OPERATIVOS, true)) {
            return ['ok' => false, 'mensaje' => 'Solo se pueden suspender viajes programados o en curso.'];
        }

        try {
            Database::begin();
            Database::query('UPDATE viaje SET est_via = ? WHERE id_via = ?', [Config::VIA_SUSPENDIDO, $idViaje]);
            self::_liberarConductor((int)$viaje['id_usu_via']);
            self::_liberarVehiculo((int)($viaje['id_veh'] ?? 0));
            Database::commit();
        } catch (Throwable $e) {
            Database::rollback();
            error_log('[SGET][ViajeService::suspender] ' . $e->getMessage());
            return ['ok' => false, 'mensaje' => 'No se pudo suspender el viaje.'];
        }
        try { DisponibilidadService::refrescarEstados(); } catch (Throwable $e) {
            error_log('[SGET][ViajeService::suspender] ' . $e->getMessage());
        }
        NotificacionService::notificarEstadoViaje(
            $idViaje,
            Config::VIA_SUSPENDIDO,
            trim(($viaje['nom_rut'] ?? '') . ' (' . ($viaje['ori_rut'] ?? '?') . ' → ' . ($viaje['des_rut'] ?? '?') . ')'),
            Fecha::legible($viaje['fec_via'] . ' ' . $viaje['hor_sal_via'])
        );
        Logger::registrar(Database::pdo(), 'SUSPENDER_VIAJE', "Viaje #{$idViaje} suspendido por " . Auth::nombre() . '.');
        return ['ok' => true, 'mensaje' => "Viaje #{$idViaje} suspendido; se conservaron reservas e historial."];
    }

    /** Reactiva un viaje suspendido tras comprobar disponibilidad de recursos. */
    public static function reactivar(int $idViaje): array
    {
        $viaje = self::porId($idViaje);
        if (!$viaje) return ['ok' => false, 'mensaje' => 'El viaje no existe.'];
        if ((string)$viaje['est_via'] !== Config::VIA_SUSPENDIDO) {
            return ['ok' => false, 'mensaje' => 'El viaje no está suspendido.'];
        }

        $ventana = DisponibilidadService::ventana([
            'fec_via' => (string)$viaje['fec_via'],
            'hor_sal_via' => (string)$viaje['hor_sal_via'],
            'hor_lleg_via' => (string)($viaje['hor_lleg_via'] ?? ''),
            'duracion_min' => self::duracionMin($viaje),
        ]);
        $rConductor = DisponibilidadService::comprobarConductor((int)$viaje['id_usu_via'], $ventana, $idViaje);
        if (!$rConductor['ok']) return ['ok' => false, 'mensaje' => 'No se puede reactivar: ' . $rConductor['mensaje']];
        $rVehiculo = DisponibilidadService::comprobarVehiculo((int)($viaje['id_veh'] ?? 0), $ventana, $idViaje);
        if (!$rVehiculo['ok']) return ['ok' => false, 'mensaje' => 'No se puede reactivar: ' . $rVehiculo['mensaje']];

        [$yaSalio] = Fecha::yaSalio($viaje['fec_via'], $viaje['hor_sal_via'], Config::TOLERANCIA_SALIDA_MIN);
        $estado = $yaSalio ? Config::VIA_EN_CURSO : Config::VIA_PROGRAMADO;
        Database::query('UPDATE viaje SET est_via = ?, salio = ? WHERE id_via = ?', [$estado, $yaSalio ? 1 : 0, $idViaje]);
        try { DisponibilidadService::refrescarEstados(); } catch (Throwable $e) {
            error_log('[SGET][ViajeService::reactivar] ' . $e->getMessage());
        }
        NotificacionService::notificarEstadoViaje(
            $idViaje,
            $estado,
            trim(($viaje['nom_rut'] ?? '') . ' (' . ($viaje['ori_rut'] ?? '?') . ' → ' . ($viaje['des_rut'] ?? '?') . ')'),
            Fecha::legible($viaje['fec_via'] . ' ' . $viaje['hor_sal_via'])
        );
        Logger::registrar(Database::pdo(), 'REACTIVAR_VIAJE', "Viaje #{$idViaje} reactivado por " . Auth::nombre() . '.');
        return ['ok' => true, 'mensaje' => "Viaje #{$idViaje} reactivado como «{$estado}»."];
    }

    /**
     * Cancela un viaje.
     *
     * Reglas:
     *  - Si el viaje NO ha salido: la anotacion es OBLIGATORIA (min. 15 chars).
     *  - Si ya salió: basta el motivo, pero la anotacion sigue siendo recomendada.
     *  - Siempre: motivo obligatorio, se notifica a los pasajeros con reserva
     *    activa y sus reservas quedan en estado 'Cancelada' (sin cobro).
     *
     * @return array{ok:bool, mensaje:string, notificados?:int}
     */
    public static function cancelar(int $idViaje, string $motivo, string $anotacion): array
    {
        $viaje = self::porId($idViaje);
        if (!$viaje) {
            return ['ok' => false, 'mensaje' => 'El viaje no existe o ya fue eliminado.'];
        }
        if (in_array($viaje['est_via'], Config::VIA_ESTADOS_CERRADOS, true)) {
            return ['ok' => false, 'mensaje' => 'Este viaje ya está cerrado (' . $viaje['est_via'] . '); no se puede cancelar.'];
        }

        [$yaSalio, $instante] = Fecha::yaSalio($viaje['fec_via'], $viaje['hor_sal_via'], Config::TOLERANCIA_SALIDA_MIN);
        $vencio = self::vencio($viaje);

        // --- Validacion de la anotacion segun el momento de la salida --------
        $motivo    = trim($motivo);
        $anotacion = trim($anotacion);

        if ($motivo === '') {
            return ['ok' => false, 'mensaje' => 'Selecciona el motivo de la cancelación.'];
        }
        if (!$yaSalio && mb_strlen($anotacion) < Config::MIN_ANOTACION_CANCELACION) {
            return ['ok' => false, 'mensaje' => sprintf(
                'Este viaje aún no sale (%s). Debes escribir una anotación de al menos %d caracteres explicando la cancelación; se enviará a los pasajeros.',
                Fecha::legible($instante),
                Config::MIN_ANOTACION_CANCELACION
            )];
        }

        // Si ya venció la duración del trayecto, el viaje se cerró solo.
        if ($vencio) {
            return ['ok' => false, 'mensaje' => sprintf(
                'El viaje #%d ya cumplió su duración de trayecto (terminó el %s) y se cerró automáticamente, por lo que ya no se puede cancelar.',
                $idViaje, Fecha::legible(self::instanteVencimiento($viaje))
            )];
        }

        try {
            Database::begin();

            // 1) Se identifica a los pasajeros ANTES de cancelar sus reservas:
            //    si se hiciera después, la consulta no encontraría a nadie y el
            //    aviso nunca llegaría (el fallo que hay que evitar).
            $pasajeros = NotificacionService::pasajerosReservados($idViaje);

            Database::query(
                "UPDATE viaje
                    SET est_via = ?, motivo_cancelacion = ?, anotacion_cancelacion = ?,
                        cancelado_por = ?, fec_cancelacion = ?
                  WHERE id_via = ?",
                [Config::VIA_CANCELADO, $motivo, $anotacion, Auth::id(), date('Y-m-d H:i:s'), $idViaje]
            );

            // Reservas: se cancelan automaticamente (quedan trazables, no se borran)
            $reservas = (int) Database::query(
                "UPDATE reserva SET estado_pago = ? WHERE id_via_res = ? AND estado_pago <> ?",
                [Config::RES_CANCELADA, $idViaje, Config::RES_CANCELADA]
            )->rowCount();

            // Recursos liberados
            self::_liberarConductor((int)$viaje['id_usu_via']);
            self::_liberarVehiculo((int)($viaje['id_veh'] ?? 0));

            // Aviso a pasajeros
            $notificados = NotificacionService::notificarCancelacionViaje($idViaje, [
                'nom_ruta'  => trim(($viaje['nom_rut'] ?? '') . ' (' . ($viaje['ori_rut'] ?? '?') . ' → ' . ($viaje['des_rut'] ?? '?') . ')'),
                'conductor' => $viaje['conductor'] ?? 'pasajero',
                'salida'    => $instante,
                'motivo'    => ViajeService::etiquetaMotivo($motivo),
            ], $anotacion !== '' ? $anotacion : 'Sin anotación adicional.', $pasajeros);

            // Y al CONDUCTOR: era el destinatario que faltaba. Sin este aviso
            // el conductor se enteraba de la cancelación al llegar a la terminal.
            NotificacionService::notificarCancelacionConductor(
                (int)$viaje['id_usu_via'],
                $idViaje,
                trim(($viaje['nom_rut'] ?? '') . ' (' . ($viaje['ori_rut'] ?? '?') . ' → ' . ($viaje['des_rut'] ?? '?') . ')'),
                $instante,
                ViajeService::etiquetaMotivo($motivo),
                $anotacion !== '' ? $anotacion : 'Sin anotación adicional.'
            );

            Database::commit();
        } catch (Throwable $e) {
            Database::rollback();
            error_log('[SGET][ViajeService::cancelar] ' . $e->getMessage());
            return ['ok' => false, 'mensaje' => 'No se pudo cancelar el viaje: ' . $e->getMessage()];
        }

        Logger::registrar(Database::pdo(), 'CANCELAR_VIAJE', sprintf(
            'Viaje #%d «%s» cancelado por %s. Motivo: %s. Anotación: %s. Pasajeros notificados: %d, reservas canceladas: %d.',
            $idViaje, $viaje['nom_rut'] ?? '', Auth::nombre(), $motivo, $anotacion ?: '—', $notificados, $reservas
        ));

        return ['ok' => true, 'notificados' => $notificados, 'reservas' => $reservas, 'mensaje' => sprintf(
            'Viaje #%d cancelado. Se notificó a %d pasajero(s) y se cancelaron %d reserva(s).',
            $idViaje, $notificados, $reservas
        )];
    }

    /* ================================================================== */
    /* Finalizacion                                                        */
    /* ================================================================== */

    /**
     * ¿Se puede FINALIZAR este viaje a mano?
     *
     * Se permite al usuario finalizar explícitamente un viaje abierto,
     * programado o en curso. Los viajes cerrados o suspendidos requieren otra
     * acción antes de poder finalizarse.
     *
     * @return array{0:bool, 1:string}  [permitido, motivo del rechazo]
     */
    public static function puedeFinalizar(array $viaje, bool $soloEnCurso = false): array
    {
        if ((int)($viaje['id_via'] ?? 0) <= 0) {
            return [false, 'El viaje no existe.'];
        }
        if ($soloEnCurso && (string)($viaje['est_via'] ?? '') !== Config::VIA_EN_CURSO) {
            return [false, 'Solo puedes finalizar el viaje cuando esté en curso.'];
        }
        if (in_array((string)($viaje['est_via'] ?? ''), Config::VIA_ESTADOS_CERRADOS, true)) {
            return [false, 'Este viaje ya está cerrado; no se puede volver a finalizar.'];
        }
        if ((string)($viaje['est_via'] ?? '') === Config::VIA_SUSPENDIDO) {
            return [false, 'El viaje está suspendido; reactívalo antes de finalizarlo.'];
        }

        return [true, ''];
    }

    public static function finalizar(int $idViaje, bool $soloEnCurso = false): array
    {
        $viaje = self::porId($idViaje);
        if (!$viaje) return ['ok' => false, 'mensaje' => 'El viaje no existe.'];

        /* CONTROL POR OBJETO: se comprueba sobre ESTE viaje, no solo el rol.
           Es la misma regla que usa la interfaz para pintar el botón, así que
           no puede pasar «lo vi en la lista y el servidor me dice que no». */
        [$ok, $motivo] = self::puedeFinalizar($viaje, $soloEnCurso);
        if (!$ok) {
            return ['ok' => false, 'mensaje' => $motivo];
        }

        Database::begin();
        Database::query(
            "UPDATE viaje SET est_via = ?, salio = 1 WHERE id_via = ?",
            [Config::VIA_FINALIZADO, $idViaje]
        );
        self::_liberarConductor((int)$viaje['id_usu_via']);
        self::_liberarVehiculo((int)($viaje['id_veh'] ?? 0));
        Database::commit();

        // El estado de la flota se recalcula desde las ventanas reales: si el
        // conductor tenía OTRO viaje en marcha, no debe quedar libre.
        try {
            DisponibilidadService::refrescarEstados();
        } catch (Throwable $e) {
            error_log('[SGET][finalizar] ' . $e->getMessage());
        }

        Logger::registrar(Database::pdo(), 'FINALIZAR_VIAJE', "Viaje #{$idViaje} finalizado por " . Auth::nombre() . '.');

        // Aviso a los pasajeros: el viaje terminó y ya pueden calificarlo.
        NotificacionService::notificarFinalizacion(
            $idViaje,
            trim(($viaje['nom_rut'] ?? '') . ' (' . ($viaje['ori_rut'] ?? '?') . ' → ' . ($viaje['des_rut'] ?? '?') . ')'),
            Fecha::legible(self::instanteVencimiento($viaje, 0))
        );

        return ['ok' => true, 'mensaje' => "Viaje #{$idViaje} finalizado. Conductor y vehículo liberados."];
    }

    public static function marcarEnCurso(int $idViaje): array
    {
        $viaje = self::porId($idViaje);
        if (!$viaje) return ['ok' => false, 'mensaje' => 'El viaje no existe.'];
        if (!in_array((string)$viaje['est_via'], Config::VIA_ESTADOS_OPERATIVOS, true)) {
            return ['ok' => false, 'mensaje' => 'El viaje no está habilitado para ponerse en curso.'];
        }

        [$yaSalio] = Fecha::yaSalio($viaje['fec_via'], $viaje['hor_sal_via'], Config::TOLERANCIA_SALIDA_MIN);
        if (!$yaSalio) {
            return ['ok' => false, 'mensaje' => 'El viaje aún no sale; no puede marcarse en curso.'];
        }

        Database::query("UPDATE viaje SET est_via = ?, salio = 1 WHERE id_via = ?", [Config::VIA_EN_CURSO, $idViaje]);

        // Los pasajeros reservados se enteran de que la unidad ya salió.
        NotificacionService::notificarSalida(
            $idViaje,
            trim(($viaje['nom_rut'] ?? '') . ' (' . ($viaje['ori_rut'] ?? '?') . ' → ' . ($viaje['des_rut'] ?? '?') . ')'),
            Fecha::legible($viaje['fec_via'] . ' ' . $viaje['hor_sal_via'])
        );

        /* ---------------------------------------------------------------
           ABORDAJE SIN CONFIRMAR
           Los puestos cuyo abordaje siga sin decidir se registran como no
           presentación y se avisa al pasajero. Un fallo aquí NO puede tumbar
           el arranque del viaje.
        ---------------------------------------------------------------- */
        $perdidos = 0;
        try {
            $r = ReservaService::avisarViajePerdido($idViaje);
            $perdidos = (int)($r['avisados'] ?? 0);
        } catch (Throwable $e) {
            error_log('[SGET][ViajeService::marcarEnCurso] ' . $e->getMessage());
        }

        return [
            'ok'       => true,
            'avisados' => $perdidos,
            'mensaje'  => $perdidos > 0
                ? sprintf('Viaje #%d marcado «En curso». Se registró y notificó el abordaje no confirmado de %d pasajero(s).', $idViaje, $perdidos)
                : "Viaje #{$idViaje} marcado «En curso».",
        ];
    }

    /** Despacha antes de la hora programada y conserva el motivo en los avisos. */
    public static function despacharAnticipado(int $idViaje, string $motivo): array
    {
        $motivo = trim($motivo);
        $longitud = function_exists('mb_strlen') ? mb_strlen($motivo, 'UTF-8') : strlen($motivo);
        if ($longitud < 10 || $longitud > 500) {
            return ['ok' => false, 'mensaje' => 'Explica el motivo con al menos 10 caracteres (máximo 500).'];
        }

        $viaje = self::porId($idViaje);
        if (!$viaje) return ['ok' => false, 'mensaje' => 'El viaje no existe.'];

        try {
            Database::begin();
            $estado = Database::one('SELECT est_via FROM viaje WHERE id_via = ? FOR UPDATE', [$idViaje]);
            if (!$estado || (string)$estado['est_via'] !== Config::VIA_PROGRAMADO) {
                Database::rollback();
                return ['ok' => false, 'mensaje' => 'Solo se puede adelantar un viaje que siga programado.'];
            }
            $actualizado = Database::query(
                'UPDATE viaje SET est_via = ?, salio = 1 WHERE id_via = ? AND est_via = ?',
                [Config::VIA_EN_CURSO, $idViaje, Config::VIA_PROGRAMADO]
            )->rowCount();
            if ($actualizado !== 1) {
                Database::rollback();
                return ['ok' => false, 'mensaje' => 'El viaje cambió de estado; actualiza la pantalla e inténtalo de nuevo.'];
            }
            Database::commit();
        } catch (Throwable $e) {
            Database::rollback();
            error_log('[SGET][ViajeService::despacharAnticipado] ' . $e->getMessage());
            return ['ok' => false, 'mensaje' => 'No se pudo despachar el viaje.'];
        }

        $ruta = trim(($viaje['nom_rut'] ?? '') . ' (' . ($viaje['ori_rut'] ?? '?') . ' → ' . ($viaje['des_rut'] ?? '?') . ')');
        $salida = Fecha::legible(($viaje['fec_via'] ?? '') . ' ' . ($viaje['hor_sal_via'] ?? ''));
        $notificados = NotificacionService::notificarDespachoAnticipado($idViaje, (int)$viaje['id_usu_via'], $ruta, $salida, $motivo);
        try { ReservaService::avisarViajePerdido($idViaje); } catch (Throwable $e) {
            error_log('[SGET][ViajeService::despacharAnticipado][embarque] ' . $e->getMessage());
        }
        Logger::registrar(Database::pdo(), 'DESPACHO_ANTICIPADO', "Viaje #{$idViaje} adelantado por " . Auth::nombre() . '. Motivo: ' . $motivo);

        return [
            'ok' => true,
            'notificados' => $notificados,
            'mensaje' => "Viaje #{$idViaje} despachado; conductor y pasajeros recibieron el motivo.",
        ];
    }

    /* ================================================================== */
    /* CICLO DE VIDA TEMPORAL: salida real, llegada esperada y vencimiento */
    /* ================================================================== */

    /**
     * Duración del trayecto en minutos.
     * Prioridad: la hora de llegada del viaje → la duración de la ruta →
     * el valor por defecto del sistema. Nunca devuelve null ni 0.
     */
    public static function duracionMin(array $viaje): int
    {
        $salida  = Fecha::instanteSalida($viaje['fec_via'] ?? null, $viaje['hor_sal_via'] ?? null);
        $llegada = Fecha::soloHora($viaje['hor_lleg_via'] ?? '');

        /* `hor_lleg_via` es una HORA suelta, sin fecha. Compararla con
           `strtotime()` contra un fecha y hora completas mezclaba dos bases:
           `strtotime('09:30')` devuelve HOY a las 09:30, así que para un viaje de
           ayer la diferencia no eran 150 minutos, sino los ~10 000 que hay
           entre las dos fechas. El resultado era un trayecto absurdo que
           cerraba el viaje mucho antes de tiempo (o lo mantenía abierto
           días). Aquí se reconstruye la llegada sobre la FECHA DE SALIDA, y si
           la hora de llegada es anterior a la de salida, el trayecto cruza la
           medianoche y se cuenta como día siguiente. */
        if ($llegada !== '' && $salida !== null) {
            $dia      = substr($salida, 0, 10);
            $llegadaF = strtotime($dia . ' ' . $llegada);
            $salidaTs = strtotime($salida);

            if ($llegadaF !== false && $llegadaF <= $salidaTs) {
                $llegadaF += 86400;   // llega al día siguiente
            }

            $min = (int) round(($llegadaF - $salidaTs) / 60);
            if ($min > 0 && $min <= 2880) {   // 48 h: por encima, es un dato corrupto
                return $min;
            }
        }

        if (isset($viaje['duracion_min']) && (int)$viaje['duracion_min'] > 0) {
            return (int)$viaje['duracion_min'];
        }

        return Config::DURACION_VIAJE_MIN_POR_DEFECTO;
    }

    /**
     * Instante en el que el viaje DEBERÍA haber terminado:
     *     hora de salida + duración del trayecto (+ margen de cortesía).
     *
     * Sustituye al antiguo "24 horas después de la salida", que cerraba viajes
     * a destiempo o los dejaba abiertos días enteros.
     */
    public static function instanteVencimiento(array $viaje, ?int $margenMin = null): ?string
    {
        $salida = Fecha::instanteSalida($viaje['fec_via'] ?? null, $viaje['hor_sal_via'] ?? null);
        if ($salida === null) return null;

        $margen = $margenMin ?? Config::MARGEN_CIERRE_AUTOMATICO_MIN;
        $fin    = strtotime($salida) + (self::duracionMin($viaje) * 60) + ($margen * 60);

        return date(Fecha::FMT_MYSQL, $fin);
    }

    /** ¿Ya pasó la hora de salida? */
    public static function yaSalio(array $viaje): bool
    {
        $salida = Fecha::instanteSalida($viaje['fec_via'] ?? null, $viaje['hor_sal_via'] ?? null);
        return $salida !== null && strtotime($salida) <= time();
    }

    /** ¿Ya se cumplió salida + duración? */
    public static function vencio(array $viaje, ?int $margenMin = null): bool
    {
        $fin = self::instanteVencimiento($viaje, $margenMin);
        return $fin !== null && strtotime($fin) <= time();
    }

    /** Fase legible del viaje para la interfaz. */
    public static function fase(array $viaje): array
    {
        $estado = (string)($viaje['est_via'] ?? '');
        if ($estado === Config::VIA_FINALIZADO) {
            return ['clave' => 'finalizado', 'etiqueta' => 'Finalizado', 'clase' => 'sget-badge--neutro', 'icono' => 'fa-flag-checkered'];
        }
        if ($estado === Config::VIA_CANCELADO) {
            return ['clave' => 'cancelado', 'etiqueta' => 'Cancelado', 'clase' => 'sget-badge--error', 'icono' => 'fa-ban'];
        }
        if ($estado === Config::VIA_SUSPENDIDO) {
            return ['clave' => 'suspendido', 'etiqueta' => 'Suspendido', 'clase' => 'sget-badge--aviso', 'icono' => 'fa-pause'];
        }
        $salida = Fecha::instanteSalida($viaje['fec_via'] ?? null, $viaje['hor_sal_via'] ?? null);

        if ($salida === null) {
            return ['clave' => 'sin_fecha', 'etiqueta' => 'Sin fecha', 'clase' => 'sget-badge--neutro', 'icono' => 'fa-circle-question'];
        }
        if (!self::yaSalio($viaje)) {
            return ['clave' => 'programado', 'etiqueta' => 'Programado', 'clase' => 'sget-badge--info', 'icono' => 'fa-calendar-check'];
        }
        if (self::vencio($viaje)) {
            return ['clave' => 'vencido', 'etiqueta' => 'Vencido', 'clase' => 'sget-badge--aviso', 'icono' => 'fa-hourglass-end'];
        }
        return ['clave' => 'en_curso', 'etiqueta' => 'En curso', 'clase' => 'sget-badge--exito', 'icono' => 'fa-truck-fast'];
    }

    /* ================================================================== */
    /* Sincronizacion automatica con el reloj                              */
    /* ================================================================== */

    /**
     * Sincroniza el estado de los viajes abiertos con el reloj:
     *   1. los que ya pasaron su hora de salida quedan «En curso» (salio = 1);
     *   2. los que cumplieron salida + duración se cierran como «Finalizado»
     *      y liberan conductor y vehículo.
     *
     * Es idempotente: se puede ejecutar en cada carga sin duplicar efectos.
     *
     * @return array{marcar:int, cerrar:int, viajes:array<int,int>}
     */
    public static function sincronizarEstado(bool $cierraAutomatico = true): array
    {
        $defecto = Config::DURACION_VIAJE_MIN_POR_DEFECTO;
        $margen  = Config::MARGEN_CIERRE_AUTOMATICO_MIN;

        $abiertos = Database::all(
            "SELECT v.id_via, v.fec_via, v.hor_sal_via, v.hor_lleg_via, v.est_via, v.salio,
                    v.id_usu_via, v.id_veh, v.nom_via,
                    r.nom_rut, r.ori_rut, r.des_rut,
                    COALESCE(r.duracion_min, ?) AS duracion_min
               FROM viaje v
               LEFT JOIN rutas r ON r.id_rut = v.id_rut_via
              WHERE v.est_via IN ('Programado', 'En curso')
                AND v.fec_via IS NOT NULL
                AND v.hor_sal_via IS NOT NULL",
            [$defecto]
        );

        $marcados  = 0;
        $cerrados  = [];
        $idsMarcar = [];
        $idsCerrar = [];

        foreach ($abiertos as $v) {
            $salio = self::yaSalio($v);

            if ($salio) {
                $marcados++;
                if ((int)$v['salio'] === 0) {
                    $idsMarcar[] = (int)$v['id_via'];
                }
                if ($v['est_via'] === Config::VIA_PROGRAMADO) {
                    Database::query("UPDATE viaje SET est_via = ?, salio = 1 WHERE id_via = ?",
                        [Config::VIA_EN_CURSO, (int)$v['id_via']]);
                    try {
                        NotificacionService::notificarSalida(
                            (int)$v['id_via'],
                            trim(($v['nom_rut'] ?? '') . ' (' . ($v['ori_rut'] ?? '?') . ' → ' . ($v['des_rut'] ?? '?') . ')'),
                            Fecha::legible($v['fec_via'] . ' ' . $v['hor_sal_via'])
                        );
                    } catch (Throwable $e) {
                        error_log('[SGET][sincronizarEstado][salida] ' . $e->getMessage());
                    }
                }
                try {
                    ReservaService::avisarViajePerdido((int)$v['id_via']);
                } catch (Throwable $e) {
                    error_log('[SGET][sincronizarEstado][embarque] ' . $e->getMessage());
                }
            }

            if ($cierraAutomatico && self::vencio($v, $margen)) {
                $idsCerrar[] = (int)$v['id_via'];
            }
        }

        if ($idsMarcar) {
            Database::query(
                'UPDATE viaje SET salio = 1 WHERE id_via IN (' . implode(',', array_map('intval', $idsMarcar)) . ')'
            );
        }

        foreach ($idsCerrar as $id) {
            $v = null;
            foreach ($abiertos as $c) {
                if ((int)$c['id_via'] === $id) { $v = $c; break; }
            }
            if (!$v) continue;

            Database::query("UPDATE viaje SET est_via = ? WHERE id_via = ?", [Config::VIA_FINALIZADO, $id]);
            self::_liberarConductor((int)$v['id_usu_via']);
            self::_liberarVehiculo((int)($v['id_veh'] ?? 0));
            try {
                NotificacionService::notificarFinalizacion(
                    $id,
                    trim(($v['nom_rut'] ?? '') . ' (' . ($v['ori_rut'] ?? '?') . ' → ' . ($v['des_rut'] ?? '?') . ')'),
                    Fecha::legible(self::instanteVencimiento($v, 0))
                );
            } catch (Throwable $e) {
                error_log('[SGET][sincronizarEstado][finalizacion] ' . $e->getMessage());
            }
            $cerrados[] = $id;
        }

        /* El estado de las unidades se recalcula DESPUÉS de cerrar, para que un
           recurso con dos viajes consecutivos (07:00-09:00 y 14:00-16:00) siga
           ocupado con el segundo y solo se libere al terminar este último. */
        if ($idsCerrar || $idsMarcar) {
            try {
                DisponibilidadService::refrescarEstados();
            } catch (Throwable $e) {
                error_log('[SGET][sincronizarEstado] ' . $e->getMessage());
            }
        }

        return ['marcar' => $marcados, 'cerrar' => count($cerrados), 'viajes' => $cerrados];
    }

    /**
     * Atajo legacy: devuelve cuántos viajes se cerraron automáticamente.
     * @deprecated Usa sincronizarEstado()['cerrar'].
     */
    public static function cerrarVencidos(int $horas = 24): int
    {
        return self::sincronizarEstado(true)['cerrar'];
    }

    /* ================================================================== */
    /* Sincronizacion de estados (0 = ocupado, 1 = disponible)            */
    /* ================================================================== */

    /** @deprecated Usa `DisponibilidadService::marcarConductorOcupado()`. */
    private static function _ocuparConductor(int $id): void
    {
        DisponibilidadService::marcarConductorOcupado($id);
    }

    /** @deprecated Usa `DisponibilidadService::liberarConductor()`. */
    private static function _liberarConductor(int $id): void
    {
        DisponibilidadService::liberarConductor($id);
    }

    /**
     * Ocupa un vehículo para un viaje.
     *
     * SOLO cambia las unidades que estaban «Disponible»: si el administrador
     * la pasó a Mantenimiento o Fuera de servicio mientras había viajes abiertos,
     * ese estado manda y no se pisa. Antes se escribía siempre el estado
     * «fuera de servicio», de modo que cualquier viaje dejaba la flota llena de
     * averías y el selector de vehículos se vaciaba.
     *
     * @deprecated Usa `DisponibilidadService::marcarVehiculoAsignado()`.
     */
    private static function _ocuparVehiculo(int $id): void
    {
        DisponibilidadService::marcarVehiculoAsignado($id);
    }

    /** Libera un vehículo al cerrar el viaje, sin tocar estados ajenos. */
    private static function _liberarVehiculo(int $id): void
    {
        DisponibilidadService::liberarVehiculo($id);
    }

    /* ================================================================== */
    /* Presentacion                                                        */
    /* ================================================================== */

    public static function claseEstado(string $estado): string
    {
        return [
            Config::VIA_PROGRAMADO => 'sget-badge sget-badge--info',
            Config::VIA_EN_CURSO   => 'sget-badge sget-badge--aviso',
            Config::VIA_SUSPENDIDO => 'sget-badge sget-badge--aviso',
            Config::VIA_FINALIZADO => 'sget-badge sget-badge--neutro',
            Config::VIA_CANCELADO  => 'sget-badge sget-badge--error',
        ][$estado] ?? 'sget-badge sget-badge--neutro';
    }

    public static function iconoEstado(string $estado): string
    {
        return [
            Config::VIA_PROGRAMADO => 'fa-calendar-check',
            Config::VIA_EN_CURSO   => 'fa-truck-fast',
            Config::VIA_SUSPENDIDO => 'fa-pause',
            Config::VIA_FINALIZADO => 'fa-flag-checkered',
            Config::VIA_CANCELADO  => 'fa-ban',
        ][$estado] ?? 'fa-circle';
    }

    /** Motivos de cancelación disponibles en el modal (valor => etiqueta). */
    public static function motivosCancelacion(): array
    {
        return [
            'averia_unidad'   => 'Avería de la unidad',
            'reprogramacion'  => 'Reprogramación del servicio',
            'falta_conductor' => 'Falta de conductor disponible',
            'cond_clima'      => 'Condiciones climáticas',
            'orden_admin'     => 'Orden de la administración',
            'sin_pasajeros'   => 'Sin pasajeros reservados',
            'otro'            => 'Otro motivo',
        ];
    }

    /** Etiqueta legible de un motivo (para el mensaje al pasajero). */
    public static function etiquetaMotivo(string $clave): string
    {
        return self::motivosCancelacion()[$clave] ?? ucfirst(str_replace('_', ' ', $clave));
    }
}
