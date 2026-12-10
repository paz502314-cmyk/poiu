<?php
/**
 * services/ReservaService.php
 * -----------------------------------------------------------------------------
 * MÓDULO: RESERVAS Y RECAUDO
 * -----------------------------------------------------------------------------
 * POR QUÉ EXISTE
 *   La reserva se escribía desde tres sitios distintos con SQL propio:
 *     · Admin/asignaciones.php   (recaudo en terminal)
 *     · Pasajero/procesar_reserva.php (reserva online)
 *     · y se leía en dos módulos más.
 *
 *   Y ahí estaba el bug más grave del sistema: el recaudo del admin insertaba
 *   `estado_pago = 'Completado'`, un valor que NO existe en el ENUM
 *   ('Pendiente','Confirmada','Cancelada'). El INSERT fallaba, el código no
 *   comprobaba el resultado y aun así pintaba "¡Asignación registrada con
 *   éxito!" con el ticket de la reserva 0. Como además todo lo demás usaba
 *   'Pendiente', nunca hubo una sola reserva 'Confirmada'… y por eso el módulo
 *   de Ganancias mostraba $0 siempre.
 *
 *   Aquí vive la ÚNICA lógica de reserva: capacidad, cobro, cancelación y aviso
 *   al pasajero. Las tres pantallas llaman a este servicio.
 *
 * MODELO DE DATOS
 *   Un PUESTO reservado = una fila en `reserva`. Si un pasajero compra 3
 *   puestos se crean 3 filas. Es lo que ya asumían la ocupación de cupos y los
 *   informes (`cupos_vendidos = COUNT(reservas)`), y se mantiene a propósito:
 *   cambiarlo ahora obligaría a rehacer el histórico de reportes.
 *
 *   `valor_pagado` guarda el VALOR PACTADO (lo que el pasajero debe), no solo
 *   lo cobrado: se escribe al crear la reserva con la tarifa del viaje. Antes
 *   se guardaba NULL y el total a pagar solo se calculaba para pintar el
 *   comprobante, así que en el recaudo el botón de cobrar acababa registrando
 *   $0. Los ingresos siguen sumando SOLO las reservas Confirmadas, de modo que
 *   un valor pactado pendiente nunca infla la caja.
 *
 *   `embarco` va aparte del estado de pago a propósito: se puede haber pagado
 *   antes y no subió nunca, o pagar al abordar y sí subir. Mezclar ambos
 *   conceptos en un único ENUM obligaba a elegir entre los dos casos.
 * -----------------------------------------------------------------------------
 */
declare(strict_types=1);

final class ReservaService
{

    /* ================================================================== */
    /* Consultas                                                           */
    /* ================================================================== */

    /** Totales por viaje: los puestos pendientes bloquean capacidad, pero no son recaudo. */
    public static function resumenViaje(int $idViaje): array
    {
        return Database::one(
            "SELECT
                COALESCE(SUM(CASE WHEN estado_pago <> ? THEN cantidad_puestos ELSE 0 END), 0) AS puestos_reservados,
                COALESCE(SUM(CASE WHEN estado_pago = ? THEN cantidad_puestos ELSE 0 END), 0) AS puestos_pagados,
                COALESCE(SUM(CASE WHEN estado_pago = ? THEN valor_pagado ELSE 0 END), 0) AS dinero_cobrado,
                COALESCE(SUM(CASE WHEN estado_pago = ? THEN valor_pagado ELSE 0 END), 0) AS importe_pendiente
               FROM reserva WHERE id_via_res = ?",
            [Config::RES_CANCELADA, Config::RES_CONFIRMADA, Config::RES_CONFIRMADA, Config::RES_PENDIENTE, $idViaje]
        ) ?? ['puestos_reservados' => 0, 'puestos_pagados' => 0, 'dinero_cobrado' => 0, 'importe_pendiente' => 0];
    }

    /** Registra una sola vez el cobro efectivo asociado a una reserva. */
    private static function registrarMovimientoCobro(int $idReserva, float $valor, string $metodo, ?string $claveOrigen = null): void
    {
        if ($idReserva <= 0 || $valor <= 0) return;
        $claveOrigen = $claveOrigen ?: 'cobro-reserva-' . $idReserva;
        Database::query(
            "INSERT IGNORE INTO reserva_pago_movimiento
                (id_reserva, tipo, valor, fecha_movimiento, metodo_pago, conciliacion, clave_origen)
             VALUES (?, 'cobro', ?, NOW(), ?, 'confirmado', ?)",
            [$idReserva, $valor, $metodo, $claveOrigen]
        );
    }

    /** Cupos que quedan en un viaje (nunca negativo). */
    public static function cuposDisponibles(int $idViaje): int
    {
        $v = Database::one(
            "SELECT cup_tot, cup_dis,
                    (SELECT COALESCE(SUM(cantidad_puestos),0) FROM reserva r
                      WHERE r.id_via_res = v.id_via AND r.estado_pago <> ?
                        AND r.id_res IS NOT NULL AND (r.embarco IS NULL OR r.embarco <> 0)) AS ocupados
               FROM viaje v WHERE v.id_via = ?",
            [Config::RES_CANCELADA, $idViaje]
        );
        if (!$v) return 0;

        $totales = (int)($v['cup_tot'] ?? 0);
        // La reserva es la fuente real: los no-presentados (embarco=0) ya no
        // ocupan asiento, aunque `cup_dis` hubiera quedado atrasado.
        return max(0, $totales - (int)$v['ocupados']);
    }

    /** Datos de reserva + viaje + ruta, para mostrar y notificar. */
    public static function porId(int $idReserva): ?array
    {
        return Database::one(
            "SELECT res.*, v.fec_via, v.hor_sal_via, v.val_via, v.est_via,
                    r.nom_rut, r.ori_rut, r.des_rut,
                    u.nom_usu AS pasajero, u.num_doc_usu, u.tel_usu
               FROM reserva res
               INNER JOIN viaje v   ON v.id_via = res.id_via_res
               LEFT  JOIN rutas r   ON r.id_rut = v.id_rut_via
               INNER JOIN usuario u ON u.id_usu = res.id_usu_res
              WHERE res.id_res = ?",
            [$idReserva]
        );
    }

    /**
     * Reservas de un viaje (recaudo del día).
     *
     * Trae `val_via` y el `valor_pactado` de cada puesto porque el botón de
     * cobrar necesita saber QUÉ COBRAR: antes el navegador mandaba el
     * `valor_pagado` guardado, que venía NULL en toda reserva online y acabó
     * registrando $0.
     */
    public static function porViaje(int $idViaje): array
    {
        return Database::all(
                "SELECT res.id_res, res.fech_res, res.metodo_pago, res.valor_pagado, res.estado_pago, res.fecha_pago,
                    res.embarco, res.motivo_cancelacion, res.fec_cancelacion, res.aviso_viaje_perdido,
                    res.es_temporal, res.punto_abordaje, res.destino_abordaje, res.registrada_por,
                    u.id_usu AS id_pasajero, u.nom_usu AS pasajero, u.num_doc_usu, u.tel_usu,
                    v.val_via
               FROM reserva res
               INNER JOIN usuario u ON u.id_usu = res.id_usu_res
               INNER JOIN viaje  v ON v.id_via = res.id_via_res
              WHERE res.id_via_res = ?
              ORDER BY res.estado_pago ASC, u.nom_usu ASC, res.id_res ASC",
            [$idViaje]
        );
    }

    /**
     * Manifiesto de pasajeros de un viaje: quién tiene puesto, cuánto debe y si
     * acabó subiendo al bus. Es la lista que necesitan el admin (recaudo e
     * informes) y el conductor (a quién espera en el paradero).
     *
     * @return array<int,array> una fila por PASAJERO, con el detalle de sus
     *                          puestos. Se agrupa en PHP y no en SQL para que el
     *                          total de cada uno sume bien aunque mezcle pagos.
     */
    public static function manifiesto(int $idViaje): array
    {
        $filas = Database::all(
                "SELECT res.id_res, res.id_usu_res, res.estado_pago, res.embarco,
                    res.valor_pagado, res.cantidad_puestos, res.metodo_pago, res.fech_res, res.es_temporal,
                    res.punto_abordaje, res.destino_abordaje, res.registrada_por,
                    res.motivo_cancelacion,
                    u.nom_usu AS pasajero, u.num_doc_usu, u.tel_usu, v.val_via,
                    registro.id_rol_usu AS rol_registrador
               FROM reserva res
               INNER JOIN viaje v ON v.id_via = res.id_via_res
               INNER JOIN usuario u ON u.id_usu = res.id_usu_res
               LEFT JOIN usuario registro ON registro.id_usu = res.registrada_por
              WHERE res.id_via_res = ?
              ORDER BY u.nom_usu ASC, res.id_res ASC",
            [$idViaje]
        );

        $porPasajero = [];
        foreach ($filas as $f) {
            $id = (int)$f['id_usu_res'];
            if (!isset($porPasajero[$id])) {
                $porPasajero[$id] = [
                    'id_pasajero'  => $id,
                    'pasajero'     => (string)$f['pasajero'],
                    'num_doc_usu'  => (string)$f['num_doc_usu'],
                    'tel_usu'      => $f['tel_usu'] !== null ? (string)$f['tel_usu'] : '',
                    'puestos'      => 0,
                    'ids'          => [],
                    'ids_por_embarcar' => [],
                    'es_temporal'  => false,
                    'es_taquilla'  => false,
                    'tramos_temporales' => [],
                    'pagados'      => 0,
                    'pendientes'   => 0,
                    'pendientes_al_abordar' => 0,
                    'pendientes_embarcados' => 0,
                    'cancelados'   => 0,
                    'embarcaron'   => 0,
                    'no_embarcaron'=> 0,
                    'sin_decidir'  => 0,
                    'debe'         => 0.0,
                    'debe_embarcados' => 0.0,
                    'monto_pagado' => 0.0,
                    'motivo'       => '',
                ];
            }

            $p = &$porPasajero[$id];
            $estado = (string)$f['estado_pago'];
            $p['ids'][] = (int)$f['id_res'];
            $puestos = (int)($f['cantidad_puestos'] ?? 1);
            $valorReserva = (float)($f['valor_pagado'] ?? 0);
            $valorMaximo = max(0, $puestos * (float)($f['val_via'] ?? 0));
            $valorReserva = $valorReserva > 0 ? min($valorReserva, $valorMaximo) : $valorMaximo;
            $p['puestos'] += $puestos;
            if ((int)($f['es_temporal'] ?? 0) === 1) {
                $p['es_temporal'] = true;
                if ((int)($f['rol_registrador'] ?? 0) === Config::ROL_ADMIN) {
                    $p['es_taquilla'] = true;
                }
                $p['tramos_temporales'][] = [
                    'origen' => (string)($f['punto_abordaje'] ?? ''),
                    'destino' => (string)($f['destino_abordaje'] ?? ''),
                ];
            }

            $noPresente = $f['embarco'] !== null && (int)$f['embarco'] === 0;
            $pendienteSinAbordar = $estado === Config::RES_PENDIENTE && $noPresente;
            if ($estado === Config::RES_CANCELADA || $pendienteSinAbordar) {
                $p['cancelados'] += $puestos;
                if ((string)$f['motivo_cancelacion'] !== '') $p['motivo'] = (string)$f['motivo_cancelacion'];
            } else {
                $p['debe'] += $valorReserva;
                if ($estado === Config::RES_CONFIRMADA) {
                    $p['pagados'] += $puestos;
                    $p['monto_pagado'] += $valorReserva;
                } else {
                    $p['pendientes'] += $puestos;
                }
                if ($estado === Config::RES_PENDIENTE
                    && in_array(mb_strtolower(trim((string)$f['metodo_pago'])), ['efectivo', 'efectivo al abordar', 'pago al abordar'], true)) {
                    $p['pendientes_al_abordar'] += $puestos;
                }
                if ($estado === Config::RES_PENDIENTE && (int)($f['embarco'] ?? 0) === 1) {
                    $p['pendientes_embarcados'] += $puestos;
                    $p['debe_embarcados'] += $valorReserva;
                }
                if (($f['embarco'] === null || $f['embarco'] === '')
                    && $estado !== Config::RES_CANCELADA) {
                    $p['ids_por_embarcar'][] = (int)$f['id_res'];
                }
            }

            // `embarco` va por PUESTO: si un pasajero compró 3 y solo subió
            // con 1, cuenta como embarcó pero los otros 2 son no-presentación.
            if ($noPresente) {
                $p['no_embarcaron'] += $puestos;
            } elseif ($estado !== Config::RES_CANCELADA) {
                if ($f['embarco'] === null || $f['embarco'] === '') $p['sin_decidir'] += $puestos;
                elseif ((int)$f['embarco'] === 1) $p['embarcaron'] += $puestos;
            }
            unset($p);
        }

        return array_values($porPasajero);
    }

    /**
     * Puestos de un viaje que siguen sin decidirse (el pasajero aún no embarcó
     * ni se marcó como no presentado). Se usa al cerrar el viaje para avisar a
     * quien se quedó en casa.
     */
    public static function pendientesDeEmbarque(int $idViaje): array
    {
        return Database::all(
            "SELECT res.id_res, res.id_usu_res, res.estado_pago, res.embarco, res.valor_pagado, res.cantidad_puestos,
                    u.nom_usu AS pasajero, u.num_doc_usu
               FROM reserva res
               INNER JOIN usuario u ON u.id_usu = res.id_usu_res
              WHERE res.id_via_res = ?
                AND res.estado_pago <> ?
                AND res.embarco IS NULL
                AND COALESCE(res.es_temporal, 0) = 0",
            [$idViaje, Config::RES_CANCELADA]
        );
    }

    /** Historial de reservas de un pasajero. */
    public static function porPasajero(int $idPasajero, int $limite = 200): array
    {
        return Database::all(
            "SELECT res.id_res, res.fech_res, res.estado_pago, res.metodo_pago, res.valor_pagado,
                    v.id_via, v.fec_via, v.hor_sal_via, v.est_via,
                    r.nom_rut, r.ori_rut, r.des_rut,
                    (SELECT COUNT(*) FROM calificacion c
                      WHERE c.id_via_cal = v.id_via AND c.id_usu_rem = res.id_usu_res) AS calificado
               FROM reserva res
               INNER JOIN viaje v ON v.id_via = res.id_via_res
               LEFT  JOIN rutas r ON r.id_rut = v.id_rut_via
              WHERE res.id_usu_res = ?
              ORDER BY v.fec_via DESC, v.hor_sal_via DESC, res.id_res DESC
              LIMIT " . (int)$limite,
            [$idPasajero]
        );
    }

    /** ¿Este pasajero ya tiene puesto en este viaje? */
    public static function pasajeroYaReservo(int $idViaje, int $idPasajero): int
    {
        return (int) Database::scalar(
            "SELECT COUNT(*) FROM reserva
              WHERE id_via_res = ? AND id_usu_res = ? AND estado_pago <> ?",
            [$idViaje, $idPasajero, Config::RES_CANCELADA]
        );
    }

    /**
     * ¿Por qué NO puede este pasajero apartar en este viaje?
     *
     * Devuelve un texto listo para pintar, o null si puede. Permite reservas
     * adicionales del mismo viaje y bloquea una reserva de otro viaje que
     * salga a la misma hora.
     *
     * Se comparan fecha y hora de SALIDA exactas.
     */
    public static function conflictoReserva(int $idViaje, int $idPasajero, int $puestos = 1): ?string
    {
        if ($idPasajero <= 0) return null;

        $choque = Database::one(
            "SELECT v.id_via, v.fec_via, v.hor_sal_via, r.nom_rut, r.ori_rut, r.des_rut
               FROM reserva res
               INNER JOIN viaje v ON v.id_via = res.id_via_res
               LEFT  JOIN rutas r ON r.id_rut = v.id_rut_via
              WHERE res.id_usu_res = ?
                AND res.estado_pago <> ?
                AND res.id_via_res <> ?
                AND DATE(v.fec_via) = DATE((SELECT fec_via FROM viaje WHERE id_via = ?))
                AND v.hor_sal_via = (SELECT hor_sal_via FROM viaje WHERE id_via = ?)
              LIMIT 1",
            [$idPasajero, Config::RES_CANCELADA, $idViaje, $idViaje, $idViaje]
        );

        if ($choque) {
            $ruta = trim(($choque['nom_rut'] ?? '') . ' (' . ($choque['ori_rut'] ?? '?') . ' → ' . ($choque['des_rut'] ?? '?') . ')');
            return sprintf(
                'Ya tienes un puesto en otro viaje que sale a la MISMA fecha y hora (viaje #%d · %s). '
                . 'No puedes estar en dos viajes a la vez: reserva otra hora o cancela el anterior.',
                (int)$choque['id_via'], $ruta
            );
        }

        return null;
    }

    public static function metodosPago(): array
    {
        return ['Efectivo', 'Efectivo al Abordar', 'Transferencia', 'Tarjeta', 'Nequi', 'Daviplata', 'PSE'];
    }

    /* ================================================================== */
    /* Creación (reserva online del pasajero)                              */
    /* ================================================================== */

/**
     * Reserva uno o varios puestos para un pasajero.
     *
     * -----------------------------------------------------------------------------
     * CONCURRENCIA · LA CARRERA QUE SE CIERRA AQUÍ
     * -----------------------------------------------------------------------------
     * El fallo clásico de este módulo:
     *
     *      cupos libres = 1
     *      Usuario A consulta → ve 1 libre
     *      Usuario B consulta → ve 1 libre        (los dos leen lo mismo)
     *      A reserva → INSERT
     *      B reserva → INSERT                    → 2 puestos en un bus de 1
     *
     * Comprobar los cupos FUERA de la transacción no sirve de nada: entre la
     * comprobación y el INSERT hay una ventana en la que otra petición ve el
     * mismo número. La comprobación tiene que hacerse DENTRO de la
     * transacción y con la fila del viaje BLOQUEADA (`SELECT … FOR UPDATE`),
     * de modo que la segunda transacción espere a que la primera confirme y
     * entonces vea el estado que dejó.
     *
     * El cupo se recalcula además con un COUNT real y no a ciegas, para que un
     * dato previo desfasado nunca deje el viaje con cupos negativos.
     *
     * @param array $op  ['metodo' => string, 'valor' => float, 'confirmar' => bool]
     * @return array{ok:bool, mensaje:string, ids:array<int>, puestos:int}
     */
    public static function crear(int $idViaje, int $idPasajero, int $puestos = 1, array $op = []): array
    {
        $puestos   = max(1, $puestos);
        $confirmar = !empty($op['confirmar']);
        $unSoloViajeActivo = !empty($op['un_solo_viaje_activo']);

        $falla = static fn(string $m): array =>
            ['ok' => false, 'mensaje' => $m, 'ids' => [], 'puestos' => 0];

        /* ------------------------------------------------------------------
         * 1) Comprobaciones que NO dependen del estado del viaje.
         *    Van fuera de la transacción para no bloquearla más de lo necesario.
         * ---------------------------------------------------------------- */
        $viaje = Database::one(
            "SELECT v.*, r.nom_rut, r.ori_rut, r.des_rut
               FROM viaje v
               LEFT JOIN rutas r ON r.id_rut = v.id_rut_via
              WHERE v.id_via = ?",
            [$idViaje]
        );

        if (!$viaje) {
            return $falla('El viaje no existe.');
        }
        if ((string)$viaje['est_via'] !== Config::VIA_PROGRAMADO) {
            return $falla((string)$viaje['est_via'] === Config::VIA_EN_CURSO
                ? 'El viaje ya está en curso y no admite nuevas reservas.'
                : 'Ese viaje ya no está disponible para reservar.');
        }
        if ($idPasajero <= 0) {
            return $falla('Debes iniciar sesión para reservar un puesto.');
        }

        // Permite compras adicionales para el mismo viaje. Se conserva la
        // validación de conflictos con otros viajes que salgan a la misma hora.
        if ($conflicto = self::conflictoReserva($idViaje, $idPasajero, $puestos)) {
            return $falla($conflicto);
        }

        $metodo = (string)($op['metodo'] ?? 'Efectivo al Abordar');
        $tarifa = (float)($viaje['val_via'] ?? 0);

        // El VALOR PACTADO: lo que el pasajero debe por este puesto. Antes se
        // guardaba NULL y el total a pagar solo se pintaba en el comprobante, de
        // modo que el recaudo no tenía con qué cobrar y acababa guardando $0.
        $valor = (float)($op['valor'] ?? 0);
        if ($valor <= 0) $valor = $tarifa;

        $estado = $confirmar ? Config::RES_CONFIRMADA : Config::RES_PENDIENTE;
        $fusionada = false;
        $puestosAcumulados = $puestos;

        try {
            Database::begin();

            // Para la reserva en línea del pasajero, serializa intentos
            // simultáneos aunque sean para viajes distintos. Otros flujos de
            // reserva no reciben esta opción y conservan su comportamiento.
            if ($unSoloViajeActivo) {
                Database::one('SELECT id_usu FROM usuario WHERE id_usu = ? FOR UPDATE', [$idPasajero]);
            }

            /* ---------------------------------------------------------------
               2) BLOQUEO DEL VIAJE Y RE-COMPROBACIÓN DE CUPOS
               --------------------------------------------------------------- */
            $bloqueado = Database::one(
                'SELECT id_via, cup_tot, est_via, fec_via, hor_sal_via FROM viaje WHERE id_via = ? FOR UPDATE',
                [$idViaje]
            );

            if (!$bloqueado) {
                Database::rollback();
                return $falla('El viaje ya no está disponible.');
            }
            if ((string)$bloqueado['est_via'] !== Config::VIA_PROGRAMADO) {
                Database::rollback();
                return $falla((string)$bloqueado['est_via'] === Config::VIA_EN_CURSO
                    ? 'El viaje ya está en curso y no admite nuevas reservas.'
                    : 'Ese viaje ya no está disponible para reservar.');
            }
            if ($unSoloViajeActivo) {
                $otroViajeActivo = (int)Database::scalar(
                    'SELECT COUNT(*)
                       FROM reserva res
                       INNER JOIN viaje v ON v.id_via = res.id_via_res
                      WHERE res.id_usu_res = ?
                        AND res.estado_pago <> ?
                        AND res.id_via_res <> ?
                        AND v.est_via IN (?, ?, ?)',
                    [
                        $idPasajero,
                        Config::RES_CANCELADA,
                        $idViaje,
                        Config::VIA_PROGRAMADO,
                        Config::VIA_EN_CURSO,
                        Config::VIA_SUSPENDIDO,
                    ]
                );
                if ($otroViajeActivo > 0) {
                    Database::rollback();
                    return $falla('Ya tienes una reserva activa. Cancélala o espera a que finalice el viaje para reservar otro.');
                }
            }

            $ocupados = (int) Database::scalar(
                'SELECT COALESCE(SUM(cantidad_puestos), 0) FROM reserva WHERE id_via_res = ? AND estado_pago <> ?',
                [$idViaje, Config::RES_CANCELADA]
            );
            $libres = max(0, (int)$bloqueado['cup_tot'] - $ocupados);

            if ($puestos > $libres) {
                Database::rollback();
                return $falla($libres === 0
                    ? 'Ese viaje ya no tiene cupos disponibles.'
                    : sprintf('Solo quedan %d cupo(s) disponibles en este viaje y solicitaste %d.', $libres, $puestos));
            }

            /* ---------------------------------------------------------------
               3) Inserción agrupada: un registro por reserva (puede ser
                  1 puesto o varios). Se guarda cantidad_puestos y la lista
                  de asientos asignados.
               --------------------------------------------------------------- */
            // Asigna identificadores de puesto que no estén ya usados en este
            // viaje. La fila del viaje sigue bloqueada, así que compras
            // simultáneas no pueden reservar el mismo puesto.
            $capacidad = (int)$bloqueado['cup_tot'];
            $reservasActivas = Database::all(
                'SELECT cantidad_puestos, asientos_asignados FROM reserva
                  WHERE id_via_res = ? AND estado_pago <> ? FOR UPDATE',
                [$idViaje, Config::RES_CANCELADA]
            );
            $asientosOcupados = [];
            foreach ($reservasActivas as $reservaActiva) {
                $cantidadReserva = max(1, (int)($reservaActiva['cantidad_puestos'] ?? 1));
                $asientosGuardados = preg_split('/\s*,\s*/', trim((string)($reservaActiva['asientos_asignados'] ?? '')), -1, PREG_SPLIT_NO_EMPTY) ?: [];
                $asientosDeEstaReserva = [];
                foreach ($asientosGuardados as $asientoGuardado) {
                    if (ctype_digit($asientoGuardado)) {
                        $numeroAsiento = (int)$asientoGuardado;
                        if ($numeroAsiento >= 1 && $numeroAsiento <= $capacidad
                            && !isset($asientosOcupados[$numeroAsiento])) {
                            $asientosOcupados[$numeroAsiento] = true;
                            $asientosDeEstaReserva[$numeroAsiento] = true;
                        }
                    }
                }
                // Compatibilidad con reservas antiguas que no guardaban el
                // mapa completo, o que repetían números entre pasajeros. No se
                // cambia su historial; se apartan aquí números libres para no
                // asignárselos a la nueva compra.
                while (count($asientosDeEstaReserva) < $cantidadReserva) {
                    for ($numeroAsiento = 1; $numeroAsiento <= $capacidad; $numeroAsiento++) {
                        if (!isset($asientosOcupados[$numeroAsiento])) {
                            $asientosOcupados[$numeroAsiento] = true;
                            $asientosDeEstaReserva[$numeroAsiento] = true;
                            break;
                        }
                    }
                    if ($numeroAsiento > $capacidad) break;
                }
            }
            $asientos = [];
            for ($numeroAsiento = 1; $numeroAsiento <= $capacidad && count($asientos) < $puestos; $numeroAsiento++) {
                if (!isset($asientosOcupados[$numeroAsiento])) $asientos[] = $numeroAsiento;
            }
            if (count($asientos) < $puestos) {
                Database::rollback();
                return $falla('No hay suficientes puestos únicos disponibles para esta compra.');
            }
            $reservaExistente = null;
            if ($unSoloViajeActivo && !$confirmar) {
                $reservaExistente = Database::one(
                    'SELECT id_res, cantidad_puestos, valor_pagado, asientos_asignados
                       FROM reserva
                      WHERE id_via_res = ? AND id_usu_res = ? AND estado_pago = ? AND metodo_pago = ?
                        AND (es_temporal = 0 OR es_temporal IS NULL)
                        AND (embarco IS NULL OR embarco = 1)
                      ORDER BY id_res ASC LIMIT 1 FOR UPDATE',
                    [$idViaje, $idPasajero, Config::RES_PENDIENTE, $metodo]
                );
            }

            if ($reservaExistente) {
                $puestosAcumulados = (int)$reservaExistente['cantidad_puestos'] + $puestos;
                $valorAcumulado = (float)($reservaExistente['valor_pagado'] ?? 0) + ($valor * $puestos);
                $asientosAcumulados = array_values(array_unique(array_merge(
                    preg_split('/\s*,\s*/', trim((string)($reservaExistente['asientos_asignados'] ?? '')), -1, PREG_SPLIT_NO_EMPTY) ?: [],
                    array_map('strval', $asientos)
                )));
                $actualizada = Database::query(
                    'UPDATE reserva
                        SET cantidad_puestos = ?, valor_pagado = ?, asientos_asignados = ?
                      WHERE id_res = ? AND estado_pago = ? AND metodo_pago = ?',
                    [
                        $puestosAcumulados,
                        $valorAcumulado,
                        implode(',', $asientosAcumulados),
                        (int)$reservaExistente['id_res'],
                        Config::RES_PENDIENTE,
                        $metodo,
                    ]
                );
                if ($actualizada->rowCount() !== 1) {
                    throw new RuntimeException('No se pudo sumar la compra a la reserva existente.');
                }
                $ids = (int)$reservaExistente['id_res'];
                $fusionada = true;
            } else {
                $ids = Database::insert(
                    "INSERT INTO reserva (id_via_res, id_usu_res, fech_res, metodo_pago, valor_pagado, estado_pago, fecha_pago, cantidad_puestos, asientos_asignados)
                     VALUES (?, ?, NOW(), ?, ?, ?, ?, ?, ?)",
                    [
                        $idViaje, $idPasajero, $metodo,
                        $valor > 0 ? ($valor * $puestos) : null,
                        $estado,
                        $confirmar ? date('Y-m-d H:i:s') : null,
                        $puestos,
                        implode(',', array_map('strval', $asientos)),
                    ]
                );
            }

            Database::query('UPDATE viaje SET cup_dis = ? WHERE id_via = ?', [$libres - $puestos, $idViaje]);

            // Mantén el libro de caja alineado con el estado confirmado de la
            // reserva. Los reportes operativos leen la reserva y el módulo de
            // viajes del conductor consulta este ledger.
            if ($confirmar && !$fusionada) {
                self::registrarMovimientoCobro(
                    (int)$ids,
                    $valor * $puestos,
                    $metodo,
                    'cobro-terminal-reserva-' . (int)$ids
                );
            }

            Database::commit();
        } catch (Throwable $e) {
            Database::rollback();
            error_log('[SGET][ReservaService::crear] ' . $e->getMessage());
            return $falla('No se pudo registrar la reserva. Inténtalo de nuevo.');
        }

        $primerId = (int)$ids;
        $ids = [$ids];
        $ruta = trim(($viaje['nom_rut'] ?? '') . ' (' . ($viaje['ori_rut'] ?? '?') . ' → ' . ($viaje['des_rut'] ?? '?') . ')');

        if ($confirmar && $primerId > 0) {
            NotificacionService::notificarReservaConfirmada($idPasajero, [
                'id_res'  => $primerId,
                'id_via'  => $idViaje,
                'ruta'    => $ruta,
                'fec_via' => (string)$viaje['fec_via'],
                'hor_sal_via' => (string)$viaje['hor_sal_via'],
                'valor'   => $valor,
                'metodo'  => $metodo,
            ]);
        }

        return [
            'ok'      => true,
            'ids'     => $ids,
            'puestos' => $puestos,
            'mensaje' => $fusionada
                ? sprintf('Se agregó la compra a tu reserva existente. Ahora tienes %d puestos reservados en el viaje #%d.', $puestosAcumulados, $idViaje)
                : sprintf(
                'Reserva registrada: %d puesto(s) en el viaje #%d por $%s%s.',
                $puestos, $idViaje, number_format($valor * $puestos, 0, ',', '.'),
                $confirmar ? ' (pago confirmado)' : ' (pago pendiente en terminal)'
            ),
        ];
    }

    /* ================================================================== */
    /* Cobro / confirmación (recaudo en terminal)                            */
    /* ================================================================== */

    /** Liquida en una sola operación el recaudo pendiente de un viaje cerrado. */
    public static function confirmarRecaudoViaje(int $idViaje): array
    {
        $falla = static fn(string $mensaje): array => [
            'ok' => false, 'mensaje' => $mensaje, 'puestos' => 0, 'pasajeros' => 0, 'total' => 0.0,
        ];
        if ($idViaje <= 0) return $falla('No se pudo identificar el viaje.');

        try {
            Database::begin();
            $viaje = Database::one(
                'SELECT v.id_via, v.est_via, v.fec_via, v.hor_sal_via, v.val_via,
                        r.nom_rut, r.ori_rut, r.des_rut
                   FROM viaje v LEFT JOIN rutas r ON r.id_rut = v.id_rut_via
                  WHERE v.id_via = ? FOR UPDATE',
                [$idViaje]
            );
            if (!$viaje) {
                Database::rollback();
                return $falla('El viaje no existe.');
            }
            if ((string)$viaje['est_via'] !== Config::VIA_FINALIZADO) {
                Database::rollback();
                return $falla('El recaudo se puede liquidar cuando el viaje haya finalizado.');
            }

            $reservas = Database::all(
                'SELECT id_res, id_usu_res, cantidad_puestos,
                        CASE WHEN valor_pagado > 0
                             THEN LEAST(valor_pagado, cantidad_puestos * ?)
                             ELSE cantidad_puestos * ? END AS valor_liquidar
                   FROM reserva
                  WHERE id_via_res = ? AND estado_pago = ? AND embarco = 1
                  ORDER BY id_usu_res, id_res FOR UPDATE',
                [(float)$viaje['val_via'], (float)$viaje['val_via'], $idViaje, Config::RES_PENDIENTE]
            );
            if (!$reservas) {
                Database::rollback();
                return $falla('Este viaje no tiene recaudo pendiente de puestos abordados.');
            }

            $total = 0.0;
            $puestos = 0;
            $porPasajero = [];
            foreach ($reservas as $reserva) {
                $valor = (float)($reserva['valor_liquidar'] ?? 0);
                if ($valor <= 0) {
                    Database::rollback();
                    return $falla('Hay puestos abordados sin un valor válido; revisa el manifiesto antes de liquidar.');
                }
                $idPasajero = (int)$reserva['id_usu_res'];
                $total += $valor;
                $puestos += max(1, (int)($reserva['cantidad_puestos'] ?? 1));
                if (!isset($porPasajero[$idPasajero])) {
                    $porPasajero[$idPasajero] = ['id_res' => (int)$reserva['id_res'], 'valor' => 0.0];
                }
                $porPasajero[$idPasajero]['valor'] += $valor;
            }

            $actualizadas = Database::query(
                'UPDATE reserva
                    SET estado_pago = ?, fecha_pago = NOW(),
                        valor_pagado = CASE WHEN valor_pagado > 0
                                            THEN LEAST(valor_pagado, cantidad_puestos * ?)
                                            ELSE cantidad_puestos * ? END
                  WHERE id_via_res = ? AND estado_pago = ? AND embarco = 1',
                [Config::RES_CONFIRMADA, (float)$viaje['val_via'], (float)$viaje['val_via'], $idViaje, Config::RES_PENDIENTE]
            )->rowCount();
            if ($actualizadas !== count($reservas)) {
                Database::rollback();
                return $falla('Las reservas cambiaron durante la liquidación. Actualiza la página e inténtalo de nuevo.');
            }
            foreach ($reservas as $reserva) {
                self::registrarMovimientoCobro(
                    (int)$reserva['id_res'],
                    (float)$reserva['valor_liquidar'],
                    'Pago al abordar',
                    sprintf('liquidacion-viaje-%d-reserva-%d', $idViaje, (int)$reserva['id_res'])
                );
            }
            Database::commit();
        } catch (Throwable $e) {
            Database::rollback();
            error_log('[SGET][ReservaService::confirmarRecaudoViaje] ' . $e->getMessage());
            return $falla('No se pudo liquidar el recaudo del viaje.');
        }

        $ruta = trim(($viaje['nom_rut'] ?? '') . ' (' . ($viaje['ori_rut'] ?? '?') . ' → ' . ($viaje['des_rut'] ?? '?') . ')');
        foreach ($porPasajero as $idPasajero => $detalle) {
            try {
                NotificacionService::notificarReservaConfirmada($idPasajero, [
                    'id_res' => $detalle['id_res'],
                    'id_via' => $idViaje,
                    'ruta' => $ruta,
                    'fec_via' => (string)$viaje['fec_via'],
                    'hor_sal_via' => (string)$viaje['hor_sal_via'],
                    'valor' => $detalle['valor'],
                    'metodo' => 'Pago al abordar',
                ]);
            } catch (Throwable $e) {
                error_log('[SGET][ReservaService::confirmarRecaudoViaje][notificar] ' . $e->getMessage());
            }
        }

        Logger::registrar(Database::pdo(), 'LIQUIDAR_RECAUDO_VIAJE', sprintf(
            'Viaje #%d · %d puesto(s), %d pasajero(s), total $%s. Liquidado por %s.',
            $idViaje, $puestos, count($porPasajero), number_format($total, 0, ',', '.'), Auth::nombre()
        ));

        return [
            'ok' => true,
            'puestos' => $puestos,
            'pasajeros' => count($porPasajero),
            'total' => $total,
            'mensaje' => sprintf(
                'Recaudo del viaje #%d liquidado: %s en %d puesto(s).',
                $idViaje, '$' . number_format($total, 0, ',', '.'), $puestos
            ),
        ];
    }

    /**
     * Confirma el pago de UNA reserva (un puesto).
     *
     * @param float  $valor      importe cobrado. 0 = usar el valor pactado.
     * @param bool   $todosPuestos  cobrar también el resto de puestos PENDIENTES
     *                              del mismo pasajero en el mismo viaje, que es
     *                              lo que hace falta cuando un pasajero paga
     *                              los tres puestos de una vez en mostrador.
     * @return array{ok:bool, mensaje:string, cobradas:int}
     */
    public static function confirmarPago(int $idReserva, float $valor, string $metodo = 'Efectivo', bool $todosPuestos = false): array
    {
        $res = self::porId($idReserva);
        if (!$res) return ['ok' => false, 'mensaje' => 'La reserva no existe.', 'cobradas' => 0];

        if ($res['estado_pago'] === Config::RES_CANCELADA) {
            return ['ok' => false, 'mensaje' => 'No se puede cobrar una reserva cancelada.', 'cobradas' => 0];
        }

        if ((string)$res['est_via'] !== Config::VIA_FINALIZADO) {
            return ['ok' => false, 'mensaje' => 'El cobro de reservas se habilita cuando el viaje haya finalizado.', 'cobradas' => 0];
        }

        // Con «cobrar todos los puestos» el clic puede caer sobre una reserva ya
        // cobrada (el pasajero pagó 2 de 3 y vuelve al mostrador por el
        // tercero). Se comprueba si queda algo pendiente de verdad, en vez de
        // rechazar en seco y dejar al administrador sin poder hacer el cobro.
        if ($res['estado_pago'] === Config::RES_CONFIRMADA) {
            if (!$todosPuestos) {
                return ['ok' => false, 'mensaje' => 'Esa reserva ya estaba confirmada.', 'cobradas' => 0];
            }
            $quedan = self::puestosPendientesEmbarcadosDe(
                (int)$res['id_via_res'], (int)$res['id_usu_res']
            );
            if (empty($quedan)) {
                return ['ok' => false, 'mensaje' => 'No hay puestos pendientes con abordaje confirmado para cobrar.', 'cobradas' => 0];
            }
        }

        if (!$todosPuestos && (int)($res['embarco'] ?? 0) !== 1) {
            return ['ok' => false, 'mensaje' => 'No se puede cobrar: el conductor aún no confirma el abordaje de este pasajero.', 'cobradas' => 0];
        }

        $aCobrar = $todosPuestos
            ? self::puestosPendientesEmbarcadosDe((int)$res['id_via_res'], (int)$res['id_usu_res'])
            : [$idReserva];
        if (!$aCobrar) {
            return ['ok' => false, 'mensaje' => 'No hay puestos pendientes con abordaje confirmado para cobrar.', 'cobradas' => 0];
        }

        // Resolver el importe ANTES de escribir. Antes se hacía al revés: se
        // guardaba el 0 que mandaba el navegador y, como el valor pactado
        // tampoco estaba, la reserva quedaba confirmada en $0.
        $pactado = (float)($res['valor_pagado'] ?? 0);
        $total   = $todosPuestos ? self::totalPendienteEmbarcadoDe($res) : $pactado;

        if ($valor <= 0) $valor = $total;

        if ($valor <= 0) {
            return ['ok' => false, 'cobradas' => 0,
                    'mensaje' => 'No hay valor pactado en esta reserva: escribe el importe que se cobró.'];
        }

        // Con un único puesto el importe es tal cual; con varios se reparte a
        // partes iguales y el último cierra la cuenta para que la suma cuadre.
        //
        // `$porPuesto` y `$asignado` se inicializan SIEMPRE: antes solo se
        // definían dentro de `if (count > 1)` y el bucle hacía `$asignado +=`
        // en el caso de un solo puesto, dejando un «Undefined variable» en cada
        // cobro normal.
        $porPuesto = null;
        $asignado  = 0.0;
        if (count($aCobrar) > 1) {
            $porPuesto = round($valor / count($aCobrar), 2);
        }

        try {
            Database::begin();
            $estadoViaje = Database::one(
                'SELECT est_via FROM viaje WHERE id_via = ? FOR UPDATE',
                [(int)$res['id_via_res']]
            );
            if (!$estadoViaje || (string)$estadoViaje['est_via'] !== Config::VIA_FINALIZADO) {
                Database::rollback();
                return ['ok' => false, 'mensaje' => 'El cobro de reservas se habilita cuando el viaje haya finalizado.', 'cobradas' => 0];
            }
            $marcadores = implode(',', array_fill(0, count($aCobrar), '?'));
            $reservasBloqueadas = Database::all(
                "SELECT id_res, estado_pago, embarco FROM reserva
                  WHERE id_via_res = ? AND id_res IN ({$marcadores}) FOR UPDATE",
                array_merge([(int)$res['id_via_res']], $aCobrar)
            );
            if (count($reservasBloqueadas) !== count($aCobrar)) {
                Database::rollback();
                return ['ok' => false, 'mensaje' => 'Las reservas cambiaron. Actualiza el listado e inténtalo de nuevo.', 'cobradas' => 0];
            }
            foreach ($reservasBloqueadas as $reservaBloqueada) {
                if ((string)$reservaBloqueada['estado_pago'] !== Config::RES_PENDIENTE
                    || (int)($reservaBloqueada['embarco'] ?? 0) !== 1) {
                    Database::rollback();
                    return ['ok' => false, 'mensaje' => 'Solo se pueden cobrar puestos pendientes con abordaje confirmado.', 'cobradas' => 0];
                }
            }
            foreach ($aCobrar as $i => $id) {
                $importe = $porPuesto ?? $valor;
                if ($porPuesto !== null && $i === count($aCobrar) - 1) {
                    $importe = round($valor - $asignado, 2);   // el último cierra la cuenta
                }
                $asignado += $importe;

                $actualizada = Database::query(
                    "UPDATE reserva
                        SET estado_pago = ?, valor_pagado = ?, metodo_pago = ?, fecha_pago = NOW()
                      WHERE id_res = ? AND estado_pago = ? AND embarco = 1",
                    [Config::RES_CONFIRMADA, $importe, $metodo !== '' ? $metodo : (string)$res['metodo_pago'], $id, Config::RES_PENDIENTE]
                );
                if ($actualizada->rowCount() !== 1) {
                    throw new RuntimeException('La reserva cambió antes de confirmar el cobro.');
                }
                self::registrarMovimientoCobro(
                    $id,
                    $importe,
                    $metodo !== '' ? $metodo : (string)$res['metodo_pago'],
                    'cobro-reserva-' . $id
                );
            }
            Database::commit();
        } catch (Throwable $e) {
            Database::rollback();
            error_log('[SGET][ReservaService::confirmarPago] ' . $e->getMessage());
            return ['ok' => false, 'mensaje' => 'No se pudo registrar el cobro.', 'cobradas' => 0];
        }

        NotificacionService::notificarReservaConfirmada((int)$res['id_usu_res'], [
            'id_res'  => $idReserva,
            'id_via'  => (int)$res['id_via_res'],
            'ruta'    => trim(($res['nom_rut'] ?? '') . ' (' . ($res['ori_rut'] ?? '?') . ' → ' . ($res['des_rut'] ?? '?') . ')'),
            'fec_via' => (string)$res['fec_via'],
            'hor_sal_via' => (string)$res['hor_sal_via'],
            'valor'   => $valor,
            'metodo'  => $metodo,
        ]);

        Logger::registrar(Database::pdo(), 'CONFIRMAR_PAGO', sprintf(
            'Reserva #%d cobrada ($%s, %s) por %s%s.',
            $idReserva, number_format($valor, 0, ',', '.'), $metodo, Auth::nombre(),
            count($aCobrar) > 1 ? ' · ' . count($aCobrar) . ' puestos de golpe' : ''
        ));

        return [
            'ok'       => true,
            'cobradas' => count($aCobrar),
            'mensaje'  => count($aCobrar) > 1
                ? sprintf('Cobro de $%s registrado en %d puestos.', number_format($valor, 0, ',', '.'), count($aCobrar))
                : sprintf('Cobro de $%s registrado y pasajero notificado.', number_format($valor, 0, ',', '.')),
        ];
    }

    /** Compatibilidad con clientes anteriores: solo registra el abordaje. */
    public static function cobrarYEmbarcarPasajero(int $idViaje, int $idPasajero): array
    {
        return self::registrarAbordajePasajero($idViaje, $idPasajero);
    }

    /** El conductor registra abordaje; el recaudo queda para después del cierre. */
    public static function registrarAbordajePasajero(int $idViaje, int $idPasajero): array
    {
        $falla = static fn(string $mensaje): array => ['ok' => false, 'mensaje' => $mensaje, 'marcadas' => 0];
        if (Auth::rol() !== Config::ROL_CONDUCTOR || Auth::id() <= 0) {
            return $falla('Solo el conductor asignado puede confirmar el abordaje.');
        }
        if ($idViaje <= 0 || $idPasajero <= 0) {
            return $falla('No se pudo identificar el viaje y el pasajero.');
        }

        try {
            Database::begin();
            $viaje = Database::one(
                'SELECT v.id_via, v.id_usu_via, v.est_via, v.fec_via, v.hor_sal_via,
                        r.nom_rut, r.ori_rut, r.des_rut
                   FROM viaje v
                   LEFT JOIN rutas r ON r.id_rut = v.id_rut_via
                  WHERE v.id_via = ? FOR UPDATE',
                [$idViaje]
            );
            if (!$viaje || (int)$viaje['id_usu_via'] !== Auth::id()) {
                Database::rollback();
                return $falla('Solo puedes confirmar pasajeros de tus propios viajes.');
            }
            if (!in_array((string)$viaje['est_via'], [Config::VIA_PROGRAMADO, Config::VIA_EN_CURSO], true)) {
                Database::rollback();
                return $falla('El viaje ya no admite confirmaciones de abordaje.');
            }

            $reservas = Database::all(
                'SELECT id_res
                   FROM reserva
                  WHERE id_via_res = ? AND id_usu_res = ? AND estado_pago <> ? AND embarco IS NULL
                  ORDER BY id_res ASC FOR UPDATE',
                [$idViaje, $idPasajero, Config::RES_CANCELADA]
            );
            if (!$reservas) {
                Database::rollback();
                return $falla('No hay puestos pendientes de confirmar para este pasajero.');
            }

            foreach ($reservas as $reserva) {
                $idReserva = (int)$reserva['id_res'];
                Database::query(
                    'UPDATE reserva SET embarco = 1, embarque_por = ?, embarque_fec = NOW()
                      WHERE id_res = ? AND embarco IS NULL',
                    [Auth::id(), $idReserva]
                );
            }
            self::recalcularCupos($idViaje);
            Database::commit();
        } catch (Throwable $e) {
            Database::rollback();
            error_log('[SGET][ReservaService::registrarAbordajePasajero] ' . $e->getMessage());
            return $falla('No se pudo registrar el abordaje. Inténtalo de nuevo.');
        }

        Logger::registrar(Database::pdo(), 'EMBARCAR_PASAJERO', sprintf(
            'Pasajero #%d · viaje #%d · %d reserva(s), abordaje confirmado por %s. El pago queda pendiente de cierre.',
            $idPasajero, $idViaje, count($reservas), Auth::nombre()
        ));

        return [
            'ok' => true,
            'marcadas' => count($reservas),
            'mensaje' => sprintf('Abordaje confirmado para %d puesto(s). El cobro estará disponible al finalizar el viaje.', count($reservas)),
        ];
    }

    /** Puestos pendientes con abordaje confirmado de un pasajero en un viaje. */
    private static function puestosPendientesEmbarcadosDe(int $idViaje, int $idPasajero): array
    {
        $filas = Database::all(
            "SELECT id_res FROM reserva
              WHERE id_via_res = ? AND id_usu_res = ? AND estado_pago = ? AND embarco = 1
              ORDER BY id_res ASC",
            [$idViaje, $idPasajero, Config::RES_PENDIENTE]
        );

        return array_map(static fn(array $f): int => (int)$f['id_res'], $filas);
    }

    /** Importe pendiente de los puestos embarcados de este pasajero. */
    private static function totalPendienteEmbarcadoDe(array $res): float
    {
        return (float) Database::scalar(
            "SELECT COALESCE(SUM(valor_pagado), 0) FROM reserva
              WHERE id_via_res = ? AND id_usu_res = ? AND estado_pago = ? AND embarco = 1",
            [(int)$res['id_via_res'], (int)$res['id_usu_res'], Config::RES_PENDIENTE]
        );
    }

    /* ================================================================== */
    /* Embarque y no-presentación                                          */
    /* ================================================================== */

    /**
     * Registra si un pasajero embarcó o no se presentó.
     *
     * POR QUÉ EXISTE
     *   «Reservó y pagó» no es lo mismo que «viajó». Sin este dato los informes
     *   no podían distinguir a quien se quedó en casa de quien sí lo hizo, y
     *   el pasajero no se enteraba de que su viaje había salido sin él. El
     *   conductor es quien lo ve en el paradero: por eso puede marcarlo.
     *
     * @param bool  $embarco    true = subió; false = no se presentó
     * @param string $motivo     obligatorio si NO embarcó
     * @return array{ok:bool, mensaje:string}
     */
    public static function marcarEmbarque(int $idReserva, bool $embarco, string $motivo = '', ?int $idViaje = null): array
    {
        $res = self::porId($idReserva);
        if (!$res) return ['ok' => false, 'mensaje' => 'La reserva no existe.'];
        if ($idViaje !== null && (int)$res['id_via_res'] !== $idViaje) {
            return ['ok' => false, 'mensaje' => 'La reserva no pertenece al viaje indicado.'];
        }

        if ($res['estado_pago'] === Config::RES_CANCELADA) {
            return ['ok' => false, 'mensaje' => 'Esa reserva está cancelada: no hay embarque que registrar.'];
        }
        if ($embarco && $res['estado_pago'] === Config::RES_PENDIENTE) {
            return ['ok' => false, 'mensaje' => 'Confirma el pago antes de registrar el abordaje.'];
        }
        if (!$embarco) {
            $motivo = trim($motivo);
            if ($motivo === '') {
                return ['ok' => false,
                        'mensaje' => 'Explica por qué no se presentó. Sin motivo, el informe no puede distinguir '
                                   . 'un no-show de una reserva cancelada por el pasajero.'];
            }
        }

        try {
            Database::begin();
            Database::query(
                "UPDATE reserva
                    SET estado_pago = CASE WHEN ? = 0 AND estado_pago = ? THEN ? ELSE estado_pago END,
                        embarco = ?, embarque_por = ?, embarque_fec = NOW(),
                        motivo_cancelacion = CASE WHEN ? = 1 THEN motivo_cancelacion ELSE ? END
                  WHERE id_res = ?",
                [$embarco ? 1 : 0, Config::RES_PENDIENTE, Config::RES_CANCELADA,
                 $embarco ? 1 : 0, Auth::id() ?: null, $embarco ? 1 : 0, trim($motivo), $idReserva]
            );
            self::recalcularCupos((int)$res['id_via_res']);
            Database::commit();
        } catch (Throwable $e) {
            Database::rollback();
            error_log('[SGET][ReservaService::marcarEmbarque] ' . $e->getMessage());
            return ['ok' => false, 'mensaje' => 'No se pudo registrar el embarque.'];
        }

        Logger::registrar(Database::pdo(), $embarco ? 'EMBARCAR_PASAJERO' : 'NO_PRESENTE', sprintf(
            'Reserva #%d · %s por %s%s.',
            $idReserva, $embarco ? 'embarcó' : 'no se presentó', Auth::nombre(),
            $embarco ? '' : ' · ' . trim($motivo)
        ));

        return [
            'ok'      => true,
            'mensaje' => $embarco
                ? 'Embarque registrado.'
                : 'No-presentación registrada y el motivo queda en el informe.',
        ];
    }

    /**
     * Marca como no presentado a TODOS los puestos pendientes de un pasajero en
     * un viaje. Es el atajo del conductor: «este señor no vino» y se cierra su
     * reserva entera de una vez.
     *
     * @return array{ok:bool, mensaje:string, marcadas:int}
     */
    public static function marcarNoPresente(int $idViaje, int $idPasajero, string $motivo): array
    {
        if (trim($motivo) === '') {
            return ['ok' => false, 'marcadas' => 0, 'mensaje' => 'Escribe el motivo de la no-presentación.'];
        }

        try {
            Database::begin();
            $n = Database::query(
                "UPDATE reserva
                    SET estado_pago = CASE WHEN estado_pago = ? THEN ? ELSE estado_pago END,
                        embarco = 0, embarque_por = ?, embarque_fec = NOW(),
                        motivo_cancelacion = ?, aviso_viaje_perdido = 1
                  WHERE id_via_res = ? AND id_usu_res = ?
                    AND estado_pago <> ? AND embarco IS NULL",
                [Config::RES_PENDIENTE, Config::RES_CANCELADA, Auth::id() ?: null,
                 trim($motivo), $idViaje, $idPasajero, Config::RES_CANCELADA]
            )->rowCount();
            if ($n > 0) self::recalcularCupos($idViaje);
            Database::commit();
        } catch (Throwable $e) {
            Database::rollback();
            error_log('[SGET][ReservaService::marcarNoPresente] ' . $e->getMessage());
            return ['ok' => false, 'marcadas' => 0, 'mensaje' => 'No se pudo registrar la no-presentación.'];
        }

        if ($n === 0) {
            return ['ok' => false, 'marcadas' => 0,
                    'mensaje' => 'No había puestos pendientes de este pasajero en el viaje.'];
        }

        return [
            'ok'       => true,
            'marcadas' => $n,
            'mensaje'  => sprintf('Se registró la no-presentación de %d puesto(s).', $n),
        ];
    }

    /**
     * Cierra como no-presentación las reservas cuyo embarque seguía sin decidir
     * al iniciar el viaje y notifica al pasajero. El registro de reserva y pago
     * se conserva para historial y reportes.
     *
     * Se llama al marcar el viaje «En curso». `aviso_viaje_perdido` evita que
     * se repita en cada sincronización de estado, que ocurre cada vez que
     * alguien abre cualquier módulo.
     *
     * @return array{ok:bool, mensaje:string, avisados:int}
     */
    public static function avisarViajePerdido(int $idViaje): array
    {
        $pendientes = self::pendientesDeEmbarque($idViaje);
        if (empty($pendientes)) {
            return ['ok' => true, 'avisados' => 0, 'mensaje' => 'No quedó nadie sin embarcar en este viaje.'];
        }

        $viaje = Database::one(
            "SELECT v.fec_via, v.hor_sal_via, v.est_via, r.nom_rut, r.ori_rut, r.des_rut
               FROM viaje v LEFT JOIN rutas r ON r.id_rut = v.id_rut_via
              WHERE v.id_via = ?",
            [$idViaje]
        );
        if (!$viaje) return ['ok' => false, 'avisados' => 0, 'mensaje' => 'El viaje no existe.'];
        if ((string)$viaje['est_via'] !== Config::VIA_EN_CURSO) {
            return ['ok' => false, 'avisados' => 0, 'mensaje' => 'El abordaje se cierra cuando el viaje pasa a estar en curso.'];
        }

        $ruta  = trim(($viaje['nom_rut'] ?? '') . ' (' . ($viaje['ori_rut'] ?? '?') . ' → ' . ($viaje['des_rut'] ?? '?') . ')');
        $salida = Fecha::legible((string)$viaje['fec_via'] . ' ' . substr((string)$viaje['hor_sal_via'], 0, 5));

        // Se agrupa por pasajero: con 3 puestos son 3 filas y solo debe sonar
        // un aviso, no tres.
        $porPasajero = [];
        foreach ($pendientes as $p) {
            $porPasajero[(int)$p['id_usu_res']][] = $p;
        }

        $avisados = 0;
        foreach ($porPasajero as $idUsu => $filas) {
            $puestos = array_sum(array_map(static fn(array $f): int => (int)($f['cantidad_puestos'] ?? 1), $filas));
            $debe = 0.0;
            foreach ($filas as $f) $debe += (float)($f['valor_pagado'] ?? 0);

            $motivo = 'No se confirmó el abordaje antes de que el viaje iniciara.';
            try {
                Database::begin();
                $actualizadas = Database::query(
                    "UPDATE reserva
                        SET estado_pago = CASE WHEN estado_pago = ? THEN ? ELSE estado_pago END,
                            embarco = 0, embarque_por = NULL, embarque_fec = NOW(),
                            motivo_cancelacion = ?, aviso_viaje_perdido = 1
                      WHERE id_via_res = ? AND id_usu_res = ?
                        AND estado_pago <> ? AND embarco IS NULL
                        AND COALESCE(es_temporal, 0) = 0",
                    [Config::RES_PENDIENTE, Config::RES_CANCELADA, $motivo,
                     $idViaje, $idUsu, Config::RES_CANCELADA]
                )->rowCount();
                if ($actualizadas === 0) {
                    Database::rollback();
                    continue;
                }
                self::recalcularCupos($idViaje);
                Database::commit();
            } catch (Throwable $e) {
                Database::rollback();
                error_log('[SGET][ReservaService::avisarViajePerdido][marcar] ' . $e->getMessage());
                continue;
            }

            $titulo  = 'Abordaje no confirmado';
            $cuerpo  = sprintf(
                "El viaje #%d (%s) inició su recorrido a las %s del %s y tu abordaje no quedó confirmado antes de la salida.\n\n"
              . "Puestos que tenías: %d\n"
              . "El sistema la marcó como NO PRESENTACIÓN y retiró esos puestos del manifiesto operativo.\n\n"
              . "Si ya habías pagado, ese importe no se devuelve: el puesto se libera y "
              . "queda disponible para otro pasajero. Si sí abordaste, comunícate con la administración.\n\n— Equipo SGET",
                $idViaje, $ruta, substr((string)$viaje['hor_sal_via'], 0, 5), $salida,
                $puestos
            );

            try {
                NotificacionService::enviar(
                    $idUsu,
                    NotificacionService::TIPO_VIAJE_PERDIDO,
                    $titulo,
                    $cuerpo,
                    $idViaje,
                    'viaje_perdido:' . $idViaje . ':' . $idUsu
                );

                $avisados++;
            } catch (Throwable $e) {
                error_log('[SGET][ReservaService::avisarViajePerdido] ' . $e->getMessage());
            }
        }

        return [
            'ok'       => true,
            'avisados' => $avisados,
            'mensaje'  => $avisados > 0
                ? sprintf('Se avisó a %d pasajero(s) de que su viaje salió sin ellos.', $avisados)
                : 'No había pendientes que avisar.',
        ];
    }

    /* ================================================================== */
    /* Cancelación                                                          */
    /* ================================================================== */

    /**
     * Cancela un puesto reservado y devuelve el cupo al viaje.
     *
     * @return array{ok:bool, mensaje:string}
     */
    public static function cancelar(int $idReserva, string $motivo = ''): array
    {
        $res = self::porId($idReserva);
        if (!$res) return ['ok' => false, 'mensaje' => 'La reserva no existe.'];
        if ($res['estado_pago'] === Config::RES_CANCELADA) {
            return ['ok' => false, 'mensaje' => 'Esa reserva ya estaba cancelada.'];
        }

        try {
            Database::begin();
            Database::query(
                "UPDATE reserva
                    SET estado_pago = ?, motivo_cancelacion = ?, cancelado_por = ?, fec_cancelacion = NOW()
                  WHERE id_res = ?",
                [Config::RES_CANCELADA, trim($motivo) !== '' ? trim($motivo) : null, Auth::id() ?: null, $idReserva]
            );
            self::recalcularCupos((int)$res['id_via_res']);
            Database::commit();
        } catch (Throwable $e) {
            Database::rollback();
            error_log('[SGET][ReservaService::cancelar] ' . $e->getMessage());
            return ['ok' => false, 'mensaje' => 'No se pudo cancelar la reserva.'];
        }

        NotificacionService::notificarReservaCancelada(
            (int)$res['id_usu_res'],
            $idReserva,
            (int)$res['id_via_res'],
            trim(($res['nom_rut'] ?? '') . ' (' . ($res['ori_rut'] ?? '?') . ' → ' . ($res['des_rut'] ?? '?') . ')'),
            $motivo
        );

        Logger::registrar(Database::pdo(), 'CANCELAR_RESERVA', sprintf(
            'Reserva #%d cancelada por %s. Motivo: %s.',
            $idReserva, Auth::nombre(), $motivo !== '' ? $motivo : '—'
        ));

        return ['ok' => true, 'mensaje' => 'Reserva cancelada; el cupo volvió al viaje y el pasajero fue avisado.'];
    }

    /**
     * Cancela TODOS los puestos vivos de un pasajero en un viaje.
     *
     * Es la operación que usa el recaudo y el manifiesto, que trabajan por
     * persona. Cancelar por filas obligaba a repetir la acción por cada
     * asiento y era fácil dejar la mitad de una reserva viva.
     *
     * @return array{ok:bool, mensaje:string, canceladas:int}
     */
    public static function cancelarPuestosDe(int $idViaje, int $idPasajero, string $motivo = ''): array
    {
        $puestos = Database::all(
            "SELECT id_res FROM reserva
              WHERE id_via_res = ? AND id_usu_res = ? AND estado_pago <> ?
              ORDER BY id_res ASC",
            [$idViaje, $idPasajero, Config::RES_CANCELADA]
        );

        if (empty($puestos)) {
            return ['ok' => false, 'canceladas' => 0,
                    'mensaje' => 'Este pasajero no tiene puestos activos en ese viaje.'];
        }

        $n = 0;
        foreach ($puestos as $p) {
            $r = self::cancelar((int)$p['id_res'], $motivo);
            if ($r['ok']) $n++;
        }

        if ($n === 0) {
            return ['ok' => false, 'canceladas' => 0, 'mensaje' => 'No se pudo cancelar ningún puesto.'];
        }

        return [
            'ok'         => true,
            'canceladas' => $n,
            'mensaje'    => sprintf('Se cancelaron %d puesto(s); volvieron al bus y el pasajero fue avisado.', $n),
        ];
    }

    /* ================================================================== */
    /* Pasajero ocasional (recaudo sin cuenta registrada)                   */
    /* ================================================================== */

    /**
     * Crea (o reutiliza) un usuario pasajero para una atención en mostrador.
     * Se usa en el recaudo de personas que no se han registrado nunca.
     *
     * @return array{ok:bool, mensaje:string, id:int}
     */
    public static function pasajeroOcasional(string $nombre, string $documento = '', string $telefono = ''): array
    {
        $nombre = trim($nombre);
        if ($nombre === '') {
            return ['ok' => false, 'mensaje' => 'Escribe el nombre del pasajero.', 'id' => 0];
        }

        if ($documento !== '') {
            $existente = Database::one(
                "SELECT id_usu FROM usuario WHERE num_doc_usu = ? AND id_rol_usu = ?",
                [$documento, Config::ROL_PASAJERO]
            );
            if ($existente) return ['ok' => true, 'id' => (int)$existente['id_usu'], 'mensaje' => 'Pasajero ya registrado.'];
        }

        $doc = $documento !== '' ? $documento : 'OCAS-' . date('ymd') . '-' . random_int(1000, 9999);
        $correo = 'ocasional-' . preg_replace('/\D+/', '', $doc) . '@sget.local';

        try {
            $id = Database::insert(
                "INSERT INTO usuario
                    (num_doc_usu, tip_doc_usu, nom_usu, corre_usu, tel_usu, id_rol_usu, pass_usu, estado)
                 VALUES (?, 'CC', ?, ?, ?, ?, ?, ?)",
                [
                    $doc, $nombre, $correo,
                    $telefono !== '' ? $telefono : null,
                    Config::ROL_PASAJERO,
                    Password::hash(Password::aleatoria()),
                    Config::USU_ACTIVO,
                ]
            );
        } catch (Throwable $e) {
            error_log('[SGET][ReservaService::pasajeroOcasional] ' . $e->getMessage());
            return ['ok' => false, 'mensaje' => 'No se pudo registrar el pasajero ocasional.', 'id' => 0];
        }

        return ['ok' => true, 'id' => $id, 'mensaje' => 'Pasajero ocasional registrado.'];
    }

    /** Registra en la ruta a una persona que aborda durante un viaje en curso. */
    public static function agregarTemporalEnRuta(int $idViaje, array $datos, bool $desdeAdmin = false): array
    {
        $falla = static fn(string $mensaje): array => ['ok' => false, 'mensaje' => $mensaje, 'id_res' => 0];
        if ((!$desdeAdmin && Auth::rol() !== Config::ROL_CONDUCTOR)
            || ($desdeAdmin && Auth::rol() !== Config::ROL_ADMIN)
            || Auth::id() <= 0) {
            return $falla('Solo el conductor asignado puede agregar pasajeros en ruta.');
        }

        $nombre = trim((string)($datos['nombre'] ?? ''));
        $documento = strtoupper(trim((string)($datos['documento'] ?? '')));
        $telefono = trim((string)($datos['telefono'] ?? ''));
        $origen = trim((string)($datos['punto_abordaje'] ?? ''));
        $destino = trim((string)($datos['destino_abordaje'] ?? ''));
        $metodo = trim((string)($datos['metodo_pago'] ?? ''));
        $valor = (float)($datos['valor_pagado'] ?? 0);
        $cantidadPuestos = filter_var($datos['cantidad_puestos'] ?? null, FILTER_VALIDATE_INT);

        if (mb_strlen($nombre) < 3 || mb_strlen($nombre) > 100) {
            return $falla('Escribe el nombre del pasajero (3 a 100 caracteres).');
        }
        if (mb_strlen($documento) > 30 || mb_strlen($telefono) > 30) {
            return $falla('El documento o el teléfono excede el tamaño permitido.');
        }
        if ($desdeAdmin && $documento === '') {
            return $falla('El documento del pasajero es obligatorio para registrarlo en taquilla.');
        }
        if ($origen === '' || mb_strlen($origen) > 120 || $destino === '' || mb_strlen($destino) > 120) {
            return $falla('Indica un punto de abordaje y un destino válidos.');
        }
        if ($valor <= 0 || $valor > 99999999) {
            return $falla('El valor del pasaje debe ser mayor que cero.');
        }
        if ($cantidadPuestos === false || $cantidadPuestos < 1) {
            return $falla('Selecciona una cantidad de puestos válida.');
        }
        if ($valor * $cantidadPuestos > 99999999) {
            return $falla('El valor total de los puestos excede el máximo permitido.');
        }
        if (!in_array($metodo, ['Efectivo', 'Pago al abordar'], true)) {
            return $falla('Selecciona Efectivo o Pago al abordar.');
        }

        $conductorId = Auth::id();
        $pagadoAhora = $metodo === 'Efectivo';
        $estadoPago = $pagadoAhora ? Config::RES_CONFIRMADA : Config::RES_PENDIENTE;
        $marcaTiempo = date('Y-m-d H:i:s');

        try {
            Database::begin();
            $viaje = Database::one(
                'SELECT v.id_via, v.id_usu_via, v.est_via, v.cup_tot, v.val_via,
                        r.nom_rut, r.ori_rut, r.des_rut
                   FROM viaje v
                   LEFT JOIN rutas r ON r.id_rut = v.id_rut_via
                  WHERE v.id_via = ? FOR UPDATE',
                [$idViaje]
            );
            if (!$viaje || (!$desdeAdmin && (int)$viaje['id_usu_via'] !== $conductorId)) {
                Database::rollback();
                return $falla('Solo puedes agregar pasajeros a tus propios viajes.');
            }
            $estadoEsperado = $desdeAdmin ? Config::VIA_PROGRAMADO : Config::VIA_EN_CURSO;
            if ((string)$viaje['est_via'] !== $estadoEsperado) {
                Database::rollback();
                return $falla($desdeAdmin
                    ? 'Solo se pueden agregar pasajeros en taquilla a viajes programados.'
                    : 'Solo se pueden agregar pasajeros cuando el viaje está en curso.');
            }
            if ($desdeAdmin) $valor = (float)$viaje['val_via'];

            $ocupados = self::ocupadosEn($idViaje);
            $disponibles = max(0, (int)$viaje['cup_tot'] - $ocupados);
            if ($cantidadPuestos > $disponibles) {
                Database::rollback();
                return $falla(sprintf('Solo quedan %d puesto(s) disponibles en este viaje.', $disponibles));
            }

            $pasajero = self::pasajeroOcasional($nombre, $documento, $telefono);
            if (empty($pasajero['ok'])) {
                Database::rollback();
                return $falla((string)$pasajero['mensaje']);
            }
            $idPasajero = (int)$pasajero['id'];
            $duplicada = (int) Database::scalar(
                'SELECT COUNT(*) FROM reserva
                  WHERE id_via_res = ? AND id_usu_res = ? AND estado_pago <> ?',
                [$idViaje, $idPasajero, Config::RES_CANCELADA]
            );
            if ($duplicada > 0) {
                Database::rollback();
                return $falla('Este pasajero ya tiene una reserva activa para este viaje.');
            }

            $idReserva = Database::insert(
                'INSERT INTO reserva
                    (id_via_res, id_usu_res, fech_res, metodo_pago, valor_pagado, estado_pago,
                     cantidad_puestos, fecha_pago, embarco, embarque_por, embarque_fec, es_temporal,
                     punto_abordaje, destino_abordaje, registrada_por)
                 VALUES (?, ?, NOW(), ?, ?, ?, ?, ?, ?, ?, ?, 1, ?, ?, ?)',
                [
                    $idViaje,
                    $idPasajero,
                    $metodo,
                    $valor * $cantidadPuestos,
                    $estadoPago,
                    $cantidadPuestos,
                    $pagadoAhora ? $marcaTiempo : null,
                    $pagadoAhora && !$desdeAdmin ? 1 : null,
                    $pagadoAhora && !$desdeAdmin ? $conductorId : null,
                    $pagadoAhora && !$desdeAdmin ? $marcaTiempo : null,
                    $origen,
                    $destino,
                    Auth::id(),
                ]
            );
            if ($pagadoAhora) {
                self::registrarMovimientoCobro($idReserva, $valor * $cantidadPuestos, $metodo, 'pasajero-ruta-' . $idReserva);
            }
            Database::query('UPDATE viaje SET cup_dis = ? WHERE id_via = ?', [
                max(0, (int)$viaje['cup_tot'] - $ocupados - $cantidadPuestos), $idViaje,
            ]);
            Database::commit();
        } catch (Throwable $e) {
            Database::rollback();
            error_log('[SGET][ReservaService::agregarTemporalEnRuta] ' . $e->getMessage());
            return $falla('No se pudo registrar al pasajero temporal. Inténtalo de nuevo.');
        }

        $conductor = Auth::nombre();
        $hora = date('H:i:s');
        $ruta = trim((string)($viaje['nom_rut'] ?? '') . ' (' . (string)($viaje['ori_rut'] ?? '?') . ' → ' . (string)($viaje['des_rut'] ?? '?') . ')');
        $detalle = sprintf(
            '%s agregó un pasajero temporal (%d puesto(s), total: $%s) en el Viaje #%d a las %s. Pasajero: %s. Abordaje: %s. Destino: %s. Método: %s. Ruta: %s.',
            $desdeAdmin ? 'Administración' : 'El Conductor ' . $conductor,
            $cantidadPuestos,
            number_format($valor * $cantidadPuestos, 2, ',', '.'),
            $idViaje,
            $hora,
            $nombre,
            $origen,
            $destino,
            $pagadoAhora ? 'Efectivo pagado' : 'Pago al abordar pendiente',
            $ruta
        );

        $administradores = array_map(
            static fn(array $fila): int => (int)$fila['id_usu'],
            Database::all('SELECT id_usu FROM usuario WHERE id_rol_usu = ? AND estado = ?', [Config::ROL_ADMIN, Config::USU_ACTIVO])
        );
        NotificacionService::enviarVarios(
            $administradores,
            NotificacionService::TIPO_RECAUDO,
            'Pasajero temporal agregado en ruta',
            $detalle,
            $idViaje
        );
        Logger::registrar(Database::pdo(), 'PASAJERO_TEMPORAL_RUTA', $detalle, $conductorId, $conductor, $desdeAdmin ? 'Administrador' : 'Conductor');

        return [
            'ok' => true,
            'id_res' => $idReserva,
            'estado_pago' => $estadoPago,
            'embarco' => $pagadoAhora && !$desdeAdmin ? 1 : null,
            'mensaje' => $pagadoAhora
                ? ($desdeAdmin ? 'Pasajero registrado y pago anotado. El conductor debe confirmar el abordaje.' : 'Pasajero temporal registrado, pagado y abordado.')
                : 'Pasajero temporal registrado. El pago y el abordaje quedan pendientes de confirmación.',
        ];
    }

    /** Registra la devolución del pago completo para puestos marcados sin abordaje. */
    public static function devolverReservaNoPresente(int $idViaje, int $idPasajero, array $datos): array
    {
        if (Auth::rol() !== Config::ROL_ADMIN || Auth::id() <= 0) {
            return ['ok' => false, 'mensaje' => 'Solo administración puede registrar una devolución.'];
        }
        $nombre = trim((string)($datos['nombre'] ?? ''));
        $documento = strtoupper(trim((string)($datos['documento'] ?? '')));
        $motivoSolicitud = trim((string)($datos['motivo_devolucion'] ?? ''));
        $motivoNoAbordo = trim((string)($datos['motivo_no_abordo'] ?? ''));
        if ($nombre === '' || $documento === '' || mb_strlen($motivoSolicitud) < 5 || mb_strlen($motivoNoAbordo) < 5) {
            return ['ok' => false, 'mensaje' => 'Confirma el nombre, documento y ambos motivos (mínimo 5 caracteres).'];
        }

        try {
            Database::begin();
            $pasajero = Database::one(
                'SELECT id_usu, nom_usu, num_doc_usu FROM usuario WHERE id_usu = ? FOR UPDATE', [$idPasajero]
            );
            if (!$pasajero || mb_strtolower(trim((string)$pasajero['nom_usu'])) !== mb_strtolower($nombre)
                || strtoupper(trim((string)$pasajero['num_doc_usu'])) !== $documento) {
                Database::rollback();
                return ['ok' => false, 'mensaje' => 'El nombre y documento no coinciden con el pasajero registrado.'];
            }
            $reservas = Database::all(
                "SELECT id_res, valor_pagado, metodo_pago
                   FROM reserva
                  WHERE id_via_res = ? AND id_usu_res = ? AND estado_pago = ? AND embarco = 0
                    AND embarque_fec IS NOT NULL
                  ORDER BY id_res ASC FOR UPDATE",
                [$idViaje, $idPasajero, Config::RES_CONFIRMADA]
            );
            if (!$reservas) {
                Database::rollback();
                return ['ok' => false, 'mensaje' => 'No hay pagos confirmados de este pasajero sin abordaje para devolver.'];
            }

            $total = 0.0;
            $cantidad = 0;
            foreach ($reservas as $reserva) {
                $idReserva = (int)$reserva['id_res'];
                $valor = (float)$reserva['valor_pagado'];
                if ($valor <= 0) continue;
                Database::query(
                    "INSERT INTO reserva_devolucion
                        (id_reserva, nombre_solicitante, documento_solicitante, motivo_solicitud,
                         motivo_no_abordo, valor, estado, registrada_por, fecha_registro)
                     VALUES (?, ?, ?, ?, ?, ?, 'confirmada', ?, NOW())",
                    [$idReserva, (string)$pasajero['nom_usu'], (string)$pasajero['num_doc_usu'],
                     $motivoSolicitud, $motivoNoAbordo, $valor, Auth::id()]
                );
                Database::query(
                    "INSERT INTO reserva_pago_movimiento
                        (id_reserva, tipo, valor, fecha_movimiento, metodo_pago, conciliacion, clave_origen)
                     VALUES (?, 'reembolso', ?, NOW(), ?, 'confirmado', ?)",
                    [$idReserva, $valor, (string)$reserva['metodo_pago'], 'devolucion-no-presente-' . $idReserva]
                );
                Database::query(
                    'UPDATE reserva SET estado_pago = ?, motivo_cancelacion = ? WHERE id_res = ?',
                    [Config::RES_CANCELADA, $motivoNoAbordo, $idReserva]
                );
                $total += $valor;
                $cantidad++;
            }
            if ($cantidad === 0) {
                Database::rollback();
                return ['ok' => false, 'mensaje' => 'No se encontró un valor pagado válido para devolver.'];
            }
            Database::commit();
        } catch (Throwable $e) {
            Database::rollback();
            error_log('[SGET][ReservaService::devolverReservaNoPresente] ' . $e->getMessage());
            return ['ok' => false, 'mensaje' => 'No se pudo registrar la devolución.'];
        }

        Logger::registrar(Database::pdo(), 'DEVOLUCION_NO_PRESENTE', sprintf(
            'Viaje #%d · pasajero #%d · %d reserva(s), $%s devueltos. Motivo: %s.',
            $idViaje, $idPasajero, $cantidad, number_format($total, 0, ',', '.'), $motivoSolicitud
        ));
        return ['ok' => true, 'mensaje' => sprintf(
            'Devolución registrada: $%s para %d reserva(s).', number_format($total, 0, ',', '.'), $cantidad
        )];
    }

    /* ================================================================== */
    /* Interno                                                             */
    /* ================================================================== */

    private static function ocupadosEn(int $idViaje): int
    {
        return (int) Database::scalar(
            "SELECT COALESCE(SUM(cantidad_puestos), 0) FROM reserva
              WHERE id_via_res = ? AND estado_pago <> ?
                AND (embarco IS NULL OR embarco <> 0)",
            [$idViaje, Config::RES_CANCELADA]
        );
    }

    /** Deja `cup_dis` igual a la realidad (cupos libres = total - reservados). */
    public static function recalcularCupos(int $idViaje): int
    {
        $totales = (int) Database::scalar("SELECT cup_tot FROM viaje WHERE id_via = ?", [$idViaje]);
        $libres  = max(0, $totales - self::ocupadosEn($idViaje));
        Database::query("UPDATE viaje SET cup_dis = ? WHERE id_via = ?", [$libres, $idViaje]);
        return $libres;
    }
}
