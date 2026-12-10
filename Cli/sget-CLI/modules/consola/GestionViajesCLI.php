<?php
/** Operaciones de viajes para la interfaz CLI, reutilizando las reglas SGET. */
declare(strict_types=1);

require_once __DIR__ . '/EntradaSegura.php';
require_once __DIR__ . '/ConsolaUI.php';

final class GestionViajesCLI
{
    private static function prepararServicios(array $usuario): bool
    {
        try {
            $raizWeb = dirname(__DIR__, 3) . DIRECTORY_SEPARATOR . 'sget';
            $archivos = [
                'core/Config.php', 'core/Database.php', 'core/Fecha.php',
                'core/Flash.php', 'core/Password.php', 'core/Auth.php',
                'services/RutaService.php', 'services/VehiculoService.php',
                'services/UsuarioService.php', 'services/NotificacionService.php',
                'services/LogService.php', 'services/InformacionService.php',
                'services/ReservaService.php', 'services/CalificacionService.php',
                'services/AnuncioService.php', 'services/ViajeService.php',
                'services/DisponibilidadService.php', 'services/TicketService.php',
                'helpers/Logger.php',
            ];
            foreach ($archivos as $archivoRelativo) {
                $archivo = $raizWeb . DIRECTORY_SEPARATOR
                    . str_replace('/', DIRECTORY_SEPARATOR, $archivoRelativo);
                if (!is_file($archivo) || !is_readable($archivo)) {
                    throw new RuntimeException('No esta disponible un servicio compartido de viajes.');
                }
                require_once $archivo;
            }

            // Auth solo consulta estos valores; no se inicia una sesion HTTP
            // dentro de la consola.
            if (!isset($_SESSION) || !is_array($_SESSION)) {
                $_SESSION = [];
            }
            $_SESSION['id_usu'] = (int) ($usuario['id_usu'] ?? 0);
            $_SESSION['documento'] = (string) ($usuario['num_doc_usu'] ?? '');
            $_SESSION['nombre_usuario'] = (string) ($usuario['nom_usu'] ?? 'Administrador CLI');
            $_SESSION['rol'] = Config::ROL_ADMIN;
            $_SESSION['rol_real'] = Config::ROL_ADMIN;
            return class_exists('ViajeService');
        } catch (Throwable $error) {
            error_log('[SGET-CLI] No se pudieron cargar las reglas compartidas de viajes: ' . $error->getMessage());
            ConsolaUI::mostrarError('No se pudieron cargar las reglas de viajes.');
            return false;
        }
    }

    private static function leer(string $etiqueta, ?string $predeterminado = null): ?string
    {
        $prompt = $etiqueta;
        if ($predeterminado !== null && $predeterminado !== '') {
            $prompt .= ' [' . $predeterminado . ']';
        }
        $entrada = EntradaSegura::leerEntrada(Colores::prompt($prompt . ': '));
        if ($entrada === false) {
            return null;
        }
        $entrada = trim($entrada);
        return $entrada === '' && $predeterminado !== null ? $predeterminado : $entrada;
    }

    private static function catalogos(): array
    {
        return [
            'rutas' => Database::all(
                'SELECT id_rut, nom_rut, ori_rut, des_rut, val_rut
                   FROM rutas WHERE estado = ? ORDER BY nom_rut',
                [1]
            ),
            'conductores' => Database::all(
                'SELECT id_usu, nom_usu, num_doc_usu
                   FROM usuario WHERE id_rol_usu = ? AND estado = ? ORDER BY nom_usu',
                [Config::ROL_CONDUCTOR, Config::USU_ACTIVO]
            ),
            'vehiculos' => Database::all(
                'SELECT id_veh, pla_veh, mode_veh, cap_veh, est_veh
                   FROM vehiculo WHERE est_veh NOT IN (?, ?) AND cap_veh > 0 ORDER BY pla_veh',
                ['Mantenimiento', 'Fuera de servicio']
            ),
        ];
    }

    private static function mostrarCatalogos(array $catalogos): void
    {
        echo "\nRUTAS ACTIVAS\n";
        foreach ($catalogos['rutas'] as $fila) {
            echo sprintf("  #%d  %s (%s > %s)  Tarifa: $%s\n",
                (int) $fila['id_rut'],
                (string) $fila['nom_rut'],
                (string) $fila['ori_rut'],
                (string) $fila['des_rut'],
                number_format((float) $fila['val_rut'], 0, ',', '.')
            );
        }
        echo "\nCONDUCTORES ACTIVOS\n";
        foreach ($catalogos['conductores'] as $fila) {
            echo sprintf("  #%d  %s  Documento: %s\n",
                (int) $fila['id_usu'], (string) $fila['nom_usu'], (string) $fila['num_doc_usu']);
        }
        echo "\nVEHICULOS\n";
        foreach ($catalogos['vehiculos'] as $fila) {
            echo sprintf("  #%d  %s  %s  Capacidad: %d  Estado: %s\n",
                (int) $fila['id_veh'], (string) $fila['pla_veh'], (string) $fila['mode_veh'],
                (int) $fila['cap_veh'], (string) $fila['est_veh']);
        }
        echo "\n";
    }

    private static function seleccionarId(string $etiqueta, array $filas, string $campoId, ?int $actual = null): ?int
    {
        if ($filas === []) {
            ConsolaUI::mostrarError('No hay opciones disponibles para ' . mb_strtolower($etiqueta) . '.');
            return null;
        }

        while (true) {
            $valor = self::leer($etiqueta . ' (numero de la lista)', $actual !== null ? (string) $actual : null);
            if ($valor === null) {
                return null;
            }
            if ($valor === '0') {
                return null;
            }
            if (filter_var($valor, FILTER_VALIDATE_INT) !== false) {
                foreach ($filas as $fila) {
                    if ((int) $fila[$campoId] === (int) $valor) {
                        return (int) $valor;
                    }
                }
            }
            ConsolaUI::mostrarError('Selecciona un numero de la lista. Escribe 0 para cancelar.');
        }
    }

    /**
     * Valida que una cadena sea una fecha real en formato AAAA-MM-DD.
     */
    private static function validarFecha(string $fecha): bool
    {
        if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $fecha)) {
            return false;
        }
        $partes = explode('-', $fecha);
        return checkdate((int) $partes[1], (int) $partes[2], (int) $partes[0]);
    }

    /**
     * Valida que una cadena sea una hora real en formato HH:MM o HH:MM:SS.
     */
    private static function validarHora(string $hora): bool
    {
        return preg_match('/^(?:[01]\d|2[0-3]):[0-5]\d(?::[0-5]\d)?$/', $hora) === 1;
    }

    private static function resultado(array $resultado, bool $detallarError = false): bool
    {
        if (!empty($resultado['ok'])) {
            ConsolaUI::mostrarExito((string) ($resultado['mensaje'] ?? 'Operacion completada.'));
            if (!empty($resultado['notificados'])) {
                echo sprintf(
                    '  Pasajeros notificados: %d | Reservas canceladas: %d\n',
                    (int) ($resultado['notificados'] ?? 0),
                    (int) ($resultado['reservas'] ?? 0)
                );
            }
            return true;
        }
        $mensaje = (string) ($resultado['mensaje'] ?? 'No se pudo completar la operacion.');
        $errores = $resultado['errores'] ?? [];

        if ($detallarError && $errores !== []) {
            echo "\n  Errores de validacion:\n";
            foreach ($errores as $campo => $msg) {
                echo sprintf("    - %s: %s\n", $campo, (string)$msg);
            }
            echo "\n";
        }

        if (stripos($mensaje, 'SQLSTATE') !== false || stripos($mensaje, 'PDOException') !== false) {
            error_log('[SGET-CLI] Error SQL/PDO original: ' . $mensaje);
            $mensaje = 'No se pudo completar la operacion. Revisa los datos e intenta nuevamente.';
        }
        ConsolaUI::mostrarError($mensaje);
        return false;
    }

    private static function capturarDatos(array $catalogos, ?array $viaje = null): ?array
    {
        self::mostrarCatalogos($catalogos);
        $rutaActual = $viaje ? (int) $viaje['id_rut_via'] : null;
        $conductorActual = $viaje ? (int) $viaje['id_usu_via'] : null;
        $vehiculoActual = $viaje ? (int) $viaje['id_veh'] : null;

        $idRuta = self::seleccionarId('Ruta', $catalogos['rutas'], 'id_rut', $rutaActual);
        if ($idRuta === null) return null;
        $idConductor = self::seleccionarId('Conductor', $catalogos['conductores'], 'id_usu', $conductorActual);
        if ($idConductor === null) return null;
        $idVehiculo = self::seleccionarId('Vehiculo', $catalogos['vehiculos'], 'id_veh', $vehiculoActual);
        if ($idVehiculo === null) return null;

        $fecha = self::leer('Fecha de salida (AAAA-MM-DD)', $viaje ? (string) $viaje['fec_via'] : null);
        if ($fecha === null) return null;
        if (!self::validarFecha($fecha)) {
            ConsolaUI::mostrarError('Fecha invalida. Usa el formato AAAA-MM-DD (ej. 2026-09-26).');
            return null;
        }

        $salida = self::leer('Hora de salida (HH:MM)', $viaje ? substr((string) $viaje['hor_sal_via'], 0, 5) : null);
        if ($salida === null) return null;
        if (!self::validarHora($salida)) {
            ConsolaUI::mostrarError('Hora de salida invalida. Usa el formato HH:MM (ej. 07:30).');
            return null;
        }

        $llegadaActual = $viaje && !empty($viaje['hor_lleg_via'])
            ? substr((string) $viaje['hor_lleg_via'], 0, 5)
            : null;
        $llegada = self::leer('Hora de llegada (HH:MM, opcional)', $llegadaActual);
        if ($llegada === null) return null;
        if ($llegada !== '' && $llegada !== null && !self::validarHora($llegada)) {
            ConsolaUI::mostrarError('Hora de llegada invalida. Usa el formato HH:MM o deja vacio.');
            return null;
        }

        // Para viajes nuevos, rechazar fechas/horas en el pasado (margen de 5 min)
        if ($viaje === null) {
            try {
                $ahora = new DateTime('now');
                $salidaUsuario = DateTime::createFromFormat('Y-m-d H:i', $fecha . ' ' . $salida);
                if ($salidaUsuario === false) {
                    ConsolaUI::mostrarError('Fecha u hora de salida invalidas.');
                    return null;
                }
                // Margen de 5 minutos respecto a la hora actual
                $ahora->modify('-5 minutes');
                if ($salidaUsuario < $ahora) {
                    ConsolaUI::mostrarError('No se puede programar un viaje en la fecha y hora pasadas.');
                    return null;
                }
            } catch (Throwable $e) {
                error_log('[SGET-CLI] Error validando fecha/hora de salida: ' . $e->getMessage());
                ConsolaUI::mostrarError('No se pudo validar la fecha y hora de salida.');
                return null;
            }
        }

        // Tarifa: si la ruta coincide con la original (edicion), se conserva el valor actual.
        // Para viajes nuevos o si se cambia de ruta, se usa 0 y ViajeService hereda la tarifa de la ruta.
        $valVia = 0;
        if ($viaje && $idRuta === (int) $viaje['id_rut_via']) {
            $valVia = (float) ($viaje['val_via'] ?? 0);
        }

        // Cupos totales: para viajes nuevos se usa 0 y ViajeService hereda la capacidad del vehiculo.
        // En edicion se conserva el valor actual para que el usuario lo ajuste si desea.
        $cupTot = 0;
        if ($viaje) {
            $cupTot = (int) ($viaje['cup_tot'] ?? 0);
        }

        $post = [
            'id_rut_via' => $idRuta,
            'id_usu_via' => $idConductor,
            'id_veh' => $idVehiculo,
            'fec_via' => $fecha,
            'hor_sal_via' => $salida,
            'hor_lleg_via' => $llegada === '' ? null : $llegada,
            'val_via' => $valVia,
            'cup_tot' => $cupTot,
        ];
        if ($viaje) {
            $post['id_via'] = (int) $viaje['id_via'];
        }
        return $post;
    }

    public static function crear(array $usuario): bool
    {
        if (!self::prepararServicios($usuario)) return false;
        try {
            $catalogos = self::catalogos();
            if ($catalogos['rutas'] === []) {
                ConsolaUI::mostrarError('No hay rutas activas. Activa una ruta antes de crear viajes.');
                return false;
            }
            if ($catalogos['conductores'] === []) {
                ConsolaUI::mostrarError('No hay conductores activos para asignar al viaje.');
                return false;
            }
            if ($catalogos['vehiculos'] === []) {
                ConsolaUI::mostrarError('No hay vehiculos utilizables. Activa o registra un vehiculo antes de crear viajes.');
                return false;
            }
            $post = self::capturarDatos($catalogos);
            if ($post === null) {
                ConsolaUI::mostrarInfo('Registro cancelado.');
                return false;
            }
            return self::resultado(ViajeService::guardar($post));
        } catch (Throwable $error) {
            error_log('[SGET-CLI] Error al crear viaje: ' . $error->getMessage());
            ConsolaUI::mostrarError('No se pudo crear el viaje. Revisa la informacion e intenta nuevamente.');
            return false;
        }
    }

    private static function viajesProgramados(): array
    {
        return Database::all(
            'SELECT v.id_via, v.nom_via, v.fec_via, v.hor_sal_via, v.id_rut_via,
                    v.id_usu_via, v.id_veh, v.hor_lleg_via, v.val_via,
                    r.nom_rut, r.ori_rut, r.des_rut
               FROM viaje v LEFT JOIN rutas r ON r.id_rut = v.id_rut_via
              WHERE v.est_via = ? ORDER BY v.fec_via, v.hor_sal_via, v.id_via',
            [Config::VIA_PROGRAMADO]
        );
    }

    private static function seleccionarViaje(array $viajes): ?int
    {
        if ($viajes === []) {
            ConsolaUI::mostrarInfo('No hay viajes programados disponibles.');
            return null;
        }
        echo "VIAJES PROGRAMADOS\n";
        foreach ($viajes as $viaje) {
            echo sprintf("  #%d  %s (%s > %s)  %s %s\n",
                (int) $viaje['id_via'], (string) $viaje['nom_rut'], (string) $viaje['ori_rut'],
                (string) $viaje['des_rut'], (string) $viaje['fec_via'], substr((string) $viaje['hor_sal_via'], 0, 5));
        }
        while (true) {
            $valor = self::leer('Id del viaje (0 para cancelar)');
            if ($valor === null || $valor === '0') return null;
            if (filter_var($valor, FILTER_VALIDATE_INT) !== false) {
                foreach ($viajes as $viaje) {
                    if ((int) $viaje['id_via'] === (int) $valor) return (int) $valor;
                }
            }
            ConsolaUI::mostrarError('Selecciona el id de un viaje programado.');
        }
    }

    public static function editar(array $usuario): bool
    {
        if (!self::prepararServicios($usuario)) return false;
        try {
            $id = self::seleccionarViaje(self::viajesProgramados());
            if ($id === null) return false;
            $viaje = ViajeService::porId($id);
            if (!$viaje || $viaje['est_via'] !== Config::VIA_PROGRAMADO) {
                ConsolaUI::mostrarError('El viaje ya no esta disponible para edicion.');
                return false;
            }

            $tieneCantidadPuestos = (int) Database::scalar(
                'SELECT COUNT(*) FROM information_schema.columns WHERE table_schema = DATABASE() AND table_name = ? AND column_name = ?',
                ['reserva', 'cantidad_puestos']
            ) > 0;
            $expresionPuestos = $tieneCantidadPuestos ? 'cantidad_puestos' : '1';
            $reservados = (int) Database::scalar(
                'SELECT COALESCE(SUM(' . $expresionPuestos . '), 0) FROM reserva
                  WHERE id_via_res = ? AND estado_pago = ?',
                [$id, Config::RES_CONFIRMADA]
            );
            $catalogos = self::catalogos();
            $post = [
                'id_via' => $id,
                'id_rut_via' => (int) $viaje['id_rut_via'],
                'id_usu_via' => (int) $viaje['id_usu_via'],
                'id_veh' => (int) $viaje['id_veh'],
                'fec_via' => (string) $viaje['fec_via'],
                'hor_sal_via' => substr((string) $viaje['hor_sal_via'], 0, 5),
                'hor_lleg_via' => empty($viaje['hor_lleg_via']) ? null : substr((string) $viaje['hor_lleg_via'], 0, 5),
                'val_via' => (float) ($viaje['val_via'] ?? 0),
                'cup_tot' => (int) ($viaje['cup_tot'] ?? 0),
            ];
            $post = self::editarCampos($post, $catalogos);
            if ($post === null) {
                ConsolaUI::mostrarInfo('Edicion cancelada.');
                return false;
            }
            $vehiculoNuevo = null;
            foreach ($catalogos['vehiculos'] as $vehiculo) {
                if ((int) $vehiculo['id_veh'] === (int) $post['id_veh']) {
                    $vehiculoNuevo = $vehiculo;
                    break;
                }
            }
            if (!$vehiculoNuevo || (int) $vehiculoNuevo['cap_veh'] < $reservados) {
                ConsolaUI::mostrarError('La capacidad del vehiculo no puede ser menor que los puestos ya reservados.');
                return false;
            }

            $resultado = ViajeService::guardar($post);
            if (!empty($resultado['ok'])) {
                try {
                    $libres = max(0, (int) $vehiculoNuevo['cap_veh'] - $reservados);
                    Database::query(
                        'UPDATE viaje SET cup_dis = ? WHERE id_via = ?',
                        [$libres, $id]
                    );
                } catch (Throwable $e) {
                    error_log('[SGET-CLI] Error al actualizar cup_dis despues de editar viaje: ' . $e->getMessage());
                    // No fallamos la operacion: el viaje ya esta guardado, cup_dis se sincronizara en el siguiente ciclo.
                }
            }
            return self::resultado($resultado);
        } catch (Throwable $error) {
            error_log('[SGET-CLI] Error al editar viaje: ' . $error->getMessage());
            ConsolaUI::mostrarError('No se pudo editar el viaje. Revisa la informacion e intenta nuevamente.');
            return false;
        }
    }

    /** Permite cambiar campos puntuales y guardar una sola vez al terminar. */
    private static function editarCampos(array $post, array $catalogos): ?array
    {
        $cambio = false;
        while (true) {
            echo "\nEDITAR VIAJE #" . (int) $post['id_via'] . "\n";
            echo "[1] Fecha: " . $post['fec_via'] . "\n";
            echo "[2] Valor: $" . number_format((float) $post['val_via'], 0, ',', '.') . "\n";
            echo "[3] Hora de salida: " . $post['hor_sal_via'] . "\n";
            echo "[4] Conductor (id " . (int) $post['id_usu_via'] . ")\n";
            echo "[5] Vehiculo (id " . (int) $post['id_veh'] . ")\n";
            echo "[6] Ruta (id " . (int) $post['id_rut_via'] . ")\n";
            echo "[7] Hora de llegada: " . ($post['hor_lleg_via'] ?: 'sin definir') . "\n";
            echo "[0] Guardar y terminar\n";
            $opcion = self::leer('Que deseas modificar');
            if ($opcion === null) return null;
            if ($opcion === '0') {
                if (!$cambio) {
                    ConsolaUI::mostrarInfo('No se realizaron cambios.');
                    return null;
                }
                return $post;
            }

            switch ($opcion) {
                case '1':
                    $valor = self::leer('Nueva fecha (AAAA-MM-DD)', (string) $post['fec_via']);
                    if ($valor === null) return null;
                    $partesFecha = explode('-', $valor);
                    if (!preg_match('/^\\d{4}-\\d{2}-\\d{2}$/', $valor)
                        || count($partesFecha) !== 3
                        || !checkdate((int) $partesFecha[1], (int) $partesFecha[2], (int) $partesFecha[0])) {
                        ConsolaUI::mostrarError('Escribe una fecha valida con formato AAAA-MM-DD.');
                        continue 2;
                    }
                    $post['fec_via'] = $valor;
                    break;
                case '2':
                    while (true) {
                        $valor = self::leer('Nuevo valor numerico (ej. 25000)');
                        if ($valor === null) return null;
                        if (preg_match('/^\\d+(?:[.,]\\d{1,2})?$/', $valor)) {
                            $post['val_via'] = (float) str_replace(',', '.', $valor);
                            break;
                        }
                        ConsolaUI::mostrarError('Ingresa solo un valor numerico.');
                    }
                    break;
                case '3':
                    $valor = self::leer('Nueva hora de salida (HH:MM)', (string) $post['hor_sal_via']);
                    if ($valor === null) return null;
                    if (!preg_match('/^(?:[01]\\d|2[0-3]):[0-5]\\d$/', $valor)) {
                        ConsolaUI::mostrarError('Escribe la hora en formato HH:MM.');
                        continue 2;
                    }
                    $post['hor_sal_via'] = $valor;
                    break;
                case '4':
                    $id = self::seleccionarId('Conductor', $catalogos['conductores'], 'id_usu', (int) $post['id_usu_via']);
                    if ($id === null) continue 2;
                    $post['id_usu_via'] = $id;
                    break;
                case '5':
                    $id = self::seleccionarId('Vehiculo', $catalogos['vehiculos'], 'id_veh', (int) $post['id_veh']);
                    if ($id === null) continue 2;
                    $post['id_veh'] = $id;
                    break;
                case '6':
                    $id = self::seleccionarId('Ruta', $catalogos['rutas'], 'id_rut', (int) $post['id_rut_via']);
                    if ($id === null) continue 2;
                    if ($id !== (int) $post['id_rut_via']) {
                        foreach ($catalogos['rutas'] as $ruta) {
                            if ((int) $ruta['id_rut'] === $id) {
                                $post['val_via'] = (float) $ruta['val_rut'];
                                break;
                            }
                        }
                    }
                    $post['id_rut_via'] = $id;
                    break;
                case '7':
                    $valor = self::leer('Nueva hora de llegada (HH:MM, vacio para borrar)', (string) ($post['hor_lleg_via'] ?? ''));
                    if ($valor === null) return null;
                    if ($valor !== '' && !preg_match('/^(?:[01]\\d|2[0-3]):[0-5]\\d$/', $valor)) {
                        ConsolaUI::mostrarError('Escribe la hora en formato HH:MM o deja vacio.');
                        continue 2;
                    }
                    $post['hor_lleg_via'] = $valor === '' ? null : $valor;
                    break;
                default:
                    ConsolaUI::mostrarError('Opcion no valida. Elige del 0 al 7.');
                    continue 2;
            }
            $cambio = true;
            ConsolaUI::mostrarInfo('Cambio registrado. Puedes modificar otro campo o elegir 0 para guardar.');
        }
    }

    public static function eliminar(array $usuario): bool
    {
        if (!self::prepararServicios($usuario)) return false;
        try {
            $id = self::seleccionarViaje(self::viajesProgramados());
            if ($id === null) return false;

            if (!Navegacion::confirmarAccion(
                'Estas seguro de eliminar permanentemente el viaje #' . $id . '?',
                false
            )) {
                ConsolaUI::mostrarInfo('Eliminacion cancelada.');
                return false;
            }

            return self::resultado(ViajeService::eliminar($id));
        } catch (Throwable $error) {
            error_log('[SGET-CLI] Error al eliminar viaje: ' . $error->getMessage());
            ConsolaUI::mostrarError('No se pudo eliminar el viaje. Intenta nuevamente.');
            return false;
        }
    }

    public static function suspender(array $usuario): bool
    {
        if (!self::prepararServicios($usuario)) return false;
        try {
            $id = self::seleccionarViaje(self::viajesProgramados());
            if ($id === null) return false;
            $viaje = ViajeService::porId($id);
            if (!$viaje || $viaje['est_via'] !== Config::VIA_PROGRAMADO) {
                ConsolaUI::mostrarError('El viaje ya no esta disponible para suspension.');
                return false;
            }

            ConsolaUI::mostrarAdvertencia(
                'La suspension cerrara el viaje como cancelado y avisara a sus pasajeros.'
            );
            $motivo = self::leer('Motivo de la suspension (maximo 60 caracteres)');
            if ($motivo === null || $motivo === '') {
                ConsolaUI::mostrarError('Debes indicar el motivo.');
                return false;
            }
            $anotacion = self::leer('Anotacion para los pasajeros');
            if ($anotacion === null) return false;
            if (!Navegacion::confirmarAccion('Deseas suspender el viaje #' . $id . '?')) {
                return false;
            }

            return self::resultado(ViajeService::cancelar($id, mb_substr($motivo, 0, 60), $anotacion));
        } catch (Throwable $error) {
            error_log('[SGET-CLI] Error al suspender viaje: ' . $error->getMessage());
            ConsolaUI::mostrarError('No se pudo suspender el viaje. Intenta nuevamente.');
            return false;
        }
    }

    /* ================================================================== */
    /* FINALIZACION DE VIAJE (TERMINAR)                                    */
    /* ================================================================== */

    /**
     * Lista tanto viajes Programados como En curso para poder seleccionar
     * cualquiera que aun no haya sido cerrado.
     */
    private static function viajesFinalizables(): array
    {
        return Database::all(
            'SELECT v.id_via, v.nom_via, v.fec_via, v.hor_sal_via, v.hor_lleg_via,
                    v.id_rut_via, v.id_usu_via, v.id_veh, v.est_via, v.salio,
                    r.nom_rut, r.ori_rut, r.des_rut
               FROM viaje v LEFT JOIN rutas r ON r.id_rut = v.id_rut_via
              WHERE v.est_via IN (?, ?)
              ORDER BY v.fec_via, v.hor_sal_via, v.id_via',
            [Config::VIA_PROGRAMADO, Config::VIA_EN_CURSO]
        );
    }

    private static function seleccionarViajeFinalizable(array $viajes): ?int
    {
        if ($viajes === []) {
            ConsolaUI::mostrarInfo('No hay viajes programados ni en curso disponibles para finalizar.');
            return null;
        }
        echo "VIAJES DISPONIBLES PARA FINALIZAR\n";
        foreach ($viajes as $viaje) {
            $estado = (string) $viaje['est_via'];
            $badge = $estado === Config::VIA_EN_CURSO ? '[EN CURSO]' : '[PROGRAMADO]';
            $salida = substr((string) $viaje['hor_sal_via'], 0, 5);
            echo sprintf(
                "  #%d  %s  %s  %s  (%s > %s)\n",
                (int) $viaje['id_via'],
                $badge,
                (string) $viaje['fec_via'],
                $salida,
                (string) $viaje['ori_rut'],
                (string) $viaje['des_rut']
            );
        }
        while (true) {
            $valor = self::leer('Id del viaje (0 para cancelar)');
            if ($valor === null || $valor === '0') return null;
            if (filter_var($valor, FILTER_VALIDATE_INT) !== false) {
                foreach ($viajes as $viaje) {
                    if ((int) $viaje['id_via'] === (int) $valor) return (int) $valor;
                }
            }
            ConsolaUI::mostrarError('Selecciona el id de un viaje de la lista.');
        }
    }

    public static function finalizar(array $usuario): bool
    {
        if (!self::prepararServicios($usuario)) return false;
        try {
            $viajes = self::viajesFinalizables();
            $id = self::seleccionarViajeFinalizable($viajes);
            if ($id === null) return false;

            $viaje = ViajeService::porId($id);
            if (!$viaje) {
                ConsolaUI::mostrarError('El viaje no existe o ya fue eliminado.');
                return false;
            }

            // Regla de negocio: solo se puede finalizar si ya salio
            [$yaSalio, $instante] = Fecha::yaSalio(
                (string) ($viaje['fec_via'] ?? ''),
                (string) ($viaje['hor_sal_via'] ?? ''),
                Config::TOLERANCIA_SALIDA_MIN
            );
            if (!$yaSalio) {
                $salidaLegible = $instante !== '' ? Fecha::legible($instante) : 'su hora programada';
                ConsolaUI::mostrarError(
                    sprintf('El viaje sale el %s: todavia no ha salido, no se puede finalizar. Cancela el viaje si no va a salir.', $salidaLegible)
                );
                return false;
            }

            if (in_array((string) $viaje['est_via'], Config::VIA_ESTADOS_CERRADOS, true)) {
                ConsolaUI::mostrarError('Este viaje ya esta cerrado (' . $viaje['est_via'] . ').');
                return false;
            }

            echo sprintf(
                "\n  Viaje #%d - %s (%s > %s)\n  Fecha: %s %s  Estado actual: %s\n\n",
                (int) $viaje['id_via'],
                (string) $viaje['nom_rut'],
                (string) $viaje['ori_rut'],
                (string) $viaje['des_rut'],
                (string) $viaje['fec_via'],
                substr((string) $viaje['hor_sal_via'], 0, 5),
                (string) $viaje['est_via']
            );

            if (!Navegacion::confirmarAccion('Deseas marcar este viaje como FINALIZADO?')) {
                ConsolaUI::mostrarInfo('Finalizacion cancelada.');
                return false;
            }

            $resultado = ViajeService::finalizar($id);
            if (!empty($resultado['ok'])) {
                try {
                    DisponibilidadService::refrescarEstados();
                } catch (Throwable $e) {
                    error_log('[SGET-CLI] Error al refrescar estados de flota despues de finalizar viaje: ' . $e->getMessage());
                }
            }
            return self::resultado($resultado, true);
        } catch (Throwable $error) {
            error_log('[SGET-CLI] Error al finalizar viaje: ' . $error->getMessage());
            ConsolaUI::mostrarError('No se pudo finalizar el viaje. Revisa los datos e intenta nuevamente.');
            return false;
        }
    }
}
