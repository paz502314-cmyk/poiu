<?php
/** Buscador global de viajes para las vistas autenticadas. */
declare(strict_types=1);

require_once __DIR__ . '/Colores.php';
require_once __DIR__ . '/ConsolaUI.php';
require_once __DIR__ . '/Navegacion.php';
require_once __DIR__ . '/Comandos.php';
require_once __DIR__ . '/../../config/conexion.php';

class Buscador
{
    /**
     * Muestra filtros disponibles. $mantenerPantalla conserva la vista que
     * abrió el buscador, como la tabla del módulo Consultar viajes.
     */
    public static function mostrar(int $ancho = 64, bool $mantenerPantalla = false, string $vistaBase = ''): void
    {
        $primeraPantalla = true;
        $filtroPendiente = null;
        $filtros = [
            '1' => 'ID del viaje',
            '2' => 'Nombre del viaje',
            '3' => 'Origen o destino',
            '4' => 'Conductor',
            '5' => 'Placa del vehículo',
            '6' => 'Estado',
            '7' => 'Escribir búsqueda libre',
        ];

        while (true) {
            if ($mantenerPantalla) {
                // Repinta la consulta completa para retirar filtros/resultados
                // anteriores y conservar la tabla de viajes.
                if (!$primeraPantalla) {
                    ConsolaUI::limpiarPantalla();
                    echo $vistaBase;
                }
            } elseif (!$primeraPantalla) {
                ConsolaUI::limpiarPantalla();
            }
            if ($primeraPantalla) {
                Navegacion::transicionEntrada(
                    'BUSCADOR DE DATOS',
                    'Selecciona el campo que deseas consultar',
                    true,
                    false
                );
                $primeraPantalla = false;
            } else {
                self::mostrarEncabezadoRapido($ancho);
            }

            foreach ($filtros as $numero => $etiqueta) {
                ConsolaUI::mostrarNavegacion('[' . $numero . ']', $etiqueta, $ancho);
            }
            ConsolaUI::mostrarNavegacion('[0]', 'Regresar', $ancho);
            echo "\n";

            $opcion = $filtroPendiente ?? EntradaSegura::leerEntrada(Colores::prompt('Seleccione un filtro: '));
            $filtroPendiente = null;
            if ($opcion === false) {
                return;
            }
            $opcion = trim($opcion);

            if ($opcion === '0') {
                return;
            }

            if (!isset($filtros[$opcion])) {
                $procesado = Comandos::procesarEntrada($opcion, true);
                if (($procesado['tipo'] ?? '') === 'comando') {
                    $accion = Comandos::ejecutarAccion($procesado['valor'], true);
                    if ($accion === 'salir_sistema') {
                        if (Navegacion::confirmarAccion('Deseas cerrar el sistema?')) {
                            Navegacion::animarSalidaSistema();
                            exit(0);
                        }
                        continue;
                    }
                    if ($accion === 'mostrar_comandos') {
                        Comandos::mostrarAyuda(true, $ancho);
                        ConsolaUI::pausarEspera();
                        continue;
                    }
                    if ($accion === 'mostrar_ayuda') {
                        Comandos::mostrarInstrucciones($ancho);
                        ConsolaUI::pausarEspera();
                        continue;
                    }
                    if ($accion === 'limpiar_pantalla') {
                        ConsolaUI::limpiarPantalla();
                        $mantenerPantalla = false;
                        continue;
                    }
                    if (in_array($accion, ['cancelar_operacion', 'volver_vista_anterior', 'ir_menu_principal', 'ir_inicio'], true)) {
                        if (Navegacion::confirmarAccion('Deseas regresar a la vista anterior?')) {
                            return;
                        }
                        continue;
                    }
                }
                ConsolaUI::mostrarError('Opcion no valida. Selecciona del 1 al 7 o 0.');
                ConsolaUI::pausarEspera();
                continue;
            }

            if ($opcion === '7') {
                $criterio = EntradaSegura::leerEntrada(Colores::prompt('Escribe el criterio de búsqueda: '));
                if ($criterio === false || trim($criterio) === '') {
                    ConsolaUI::mostrarError('Escribe un criterio para realizar la búsqueda.');
                    ConsolaUI::pausarEspera();
                    continue;
                }
                $seleccion = ['criterio' => trim($criterio)];
            } else {
                $seleccion = self::seleccionarValorDisponible($opcion, $ancho);
                if ($seleccion === null) {
                    continue;
                }
            }

            if (!$mantenerPantalla) {
                ConsolaUI::limpiarPantalla();
            }
            Navegacion::transicionEntrada('RESULTADOS DE BÚSQUEDA', '', true, false);
            self::mostrarResultados($seleccion, $opcion, $ancho);
            if ($mantenerPantalla) {
                $siguiente = trim((string) EntradaSegura::leerEntrada(Colores::prompt('Seleccione otro filtro (1-7) o 0 para ver los filtros: ')));
                if ($siguiente === '0' || $siguiente === '') {
                    continue;
                }
                if (isset($filtros[$siguiente])) {
                    $filtroPendiente = $siguiente;
                } else {
                    ConsolaUI::mostrarError('Opción no válida. Selecciona del 1 al 7 o 0.');
                    ConsolaUI::pausarEspera();
                }
            }
        }
    }

    /** Redibuja el encabezado del buscador sin repetir su animacion de entrada. */
    private static function mostrarEncabezadoRapido(int $ancho): void
    {
        echo "\n" . ConsolaUI::color(
            str_repeat("\u{2500}", $ancho - 2),
            ConsolaUI::COLOR_AZUL_INTENSO
        ) . "\n\n";
        echo ConsolaUI::color('BUSCADOR DE DATOS', ConsolaUI::COLOR_CIAN) . "\n\n";
        echo ConsolaUI::color(
            'Selecciona el campo que deseas consultar',
            ConsolaUI::COLOR_AZUL_CLARO
        ) . "\n\n";
        echo ConsolaUI::marcoSuperior($ancho) . "\n";
        echo ConsolaUI::lineaVacia($ancho) . "\n";
        flush();
    }

    private static function seleccionarValorDisponible(string $filtro, int $ancho): ?array
    {
        $consultas = [
            '1' => 'SELECT DISTINCT CAST(v.id_via AS CHAR) AS valor
                   FROM viaje AS v ORDER BY v.id_via DESC LIMIT 50',
            '2' => 'SELECT DISTINCT v.nom_via AS valor
                   FROM viaje AS v WHERE v.nom_via IS NOT NULL AND v.nom_via <> \'\'
                   ORDER BY v.nom_via LIMIT 50',
            '3' => 'SELECT DISTINCT r.ori_rut AS origen, r.des_rut AS destino
                   FROM viaje AS v JOIN rutas AS r ON r.id_rut = v.id_rut_via
                   WHERE r.ori_rut IS NOT NULL AND r.des_rut IS NOT NULL
                   ORDER BY r.ori_rut, r.des_rut LIMIT 50',
            '4' => 'SELECT DISTINCT u.nom_usu AS valor
                   FROM viaje AS v JOIN usuario AS u ON u.id_usu = v.id_usu_via
                   WHERE u.nom_usu IS NOT NULL AND u.nom_usu <> \'\'
                   ORDER BY u.nom_usu LIMIT 50',
            '5' => 'SELECT DISTINCT ve.pla_veh AS valor
                   FROM viaje AS v JOIN vehiculo AS ve ON ve.id_veh = v.id_veh
                   WHERE ve.pla_veh IS NOT NULL AND ve.pla_veh <> \'\'
                   ORDER BY ve.pla_veh LIMIT 50',
            '6' => 'SELECT DISTINCT v.est_via AS valor
                   FROM viaje AS v WHERE v.est_via IS NOT NULL
                   ORDER BY v.est_via LIMIT 50',
        ];

        try {
            $consulta = getConnection()->prepare($consultas[$filtro]);
            $consulta->execute();
            $valores = $consulta->fetchAll(PDO::FETCH_ASSOC);
        } catch (Throwable $e) {
            error_log('[SGET-CLI] Error cargando filtros del buscador: ' . $e->getMessage());
            ConsolaUI::mostrarError('No fue posible cargar las opciones disponibles.');
            ConsolaUI::pausarEspera();
            return null;
        }

        if ($valores === []) {
            ConsolaUI::mostrarInfo('No hay valores disponibles para este filtro.');
            ConsolaUI::pausarEspera();
            return null;
        }

        echo ConsolaUI::lineaContenido('Valores disponibles (máximo 50):', $ancho, Colores::COLOR_AZUL_CLARO) . "\n";
        foreach ($valores as $fila) {
            if ($filtro === '3') {
                $texto = (string) ($fila['origen'] ?? '') . ' > ' . (string) ($fila['destino'] ?? '');
            } else {
                $texto = (string) ($fila['valor'] ?? '');
            }
            ConsolaUI::mostrarNavegacion('-', ConsolaUI::recortarTexto($texto, $ancho - 8), $ancho);
        }
        ConsolaUI::mostrarNavegacion('[0]', 'Volver a los filtros', $ancho);

        while (true) {
            $eleccion = EntradaSegura::leerEntrada(Colores::prompt('Escribe el valor que deseas consultar (0 para volver): '));
            if ($eleccion === false || trim($eleccion) === '0') {
                return null;
            }
            $criterio = trim($eleccion);
            $encontrado = false;
            foreach ($valores as $fila) {
                $valorDisponible = $filtro === '3'
                    ? (string) ($fila['origen'] ?? '') . ' > ' . (string) ($fila['destino'] ?? '')
                    : (string) ($fila['valor'] ?? '');
                $criterioComparable = function_exists('mb_strtolower')
                    ? mb_strtolower($criterio, 'UTF-8')
                    : strtolower($criterio);
                $valorComparable = function_exists('mb_strtolower')
                    ? mb_strtolower($valorDisponible, 'UTF-8')
                    : strtolower($valorDisponible);
                if ($criterioComparable === $valorComparable) {
                    if ($filtro === '3') {
                        return [
                            'origen' => (string) $fila['origen'],
                            'destino' => (string) $fila['destino'],
                        ];
                    }
                    return ['criterio' => $valorDisponible];
                }
            }
            ConsolaUI::mostrarError('Escribe exactamente uno de los valores mostrados o 0 para volver.');
        }
    }

    private static function mostrarResultados(array $seleccion, string $filtro, int $ancho): void
    {
        try {
            $criterio = (string) ($seleccion['criterio'] ?? '');
            $busquedaManual = (bool) ($seleccion['manual'] ?? false);
            $condiciones = [
                '1' => $busquedaManual
                    ? ['CAST(v.id_via AS CHAR) LIKE :criterio', ['criterio' => '%' . $criterio . '%']]
                    : ['CAST(v.id_via AS CHAR) = :criterio', ['criterio' => $criterio]],
                '2' => $busquedaManual
                    ? ['v.nom_via LIKE :criterio', ['criterio' => '%' . $criterio . '%']]
                    : ['v.nom_via = :criterio', ['criterio' => $criterio]],
                '3' => $busquedaManual
                    ? [
                        '(r.ori_rut LIKE :origen OR r.des_rut LIKE :destino)',
                        ['origen' => '%' . $criterio . '%', 'destino' => '%' . $criterio . '%'],
                    ]
                    : [
                        '(r.ori_rut = :origen AND r.des_rut = :destino)',
                        ['origen' => (string) ($seleccion['origen'] ?? ''), 'destino' => (string) ($seleccion['destino'] ?? '')],
                    ],
                '4' => $busquedaManual
                    ? ['u.nom_usu LIKE :criterio', ['criterio' => '%' . $criterio . '%']]
                    : ['u.nom_usu = :criterio', ['criterio' => $criterio]],
                '5' => $busquedaManual
                    ? ['ve.pla_veh LIKE :criterio', ['criterio' => '%' . $criterio . '%']]
                    : ['ve.pla_veh = :criterio', ['criterio' => $criterio]],
                '6' => $busquedaManual
                    ? ['v.est_via LIKE :criterio', ['criterio' => '%' . $criterio . '%']]
                    : ['v.est_via = :criterio', ['criterio' => $criterio]],
                '7' => [
                    '(CAST(v.id_via AS CHAR) LIKE :id OR v.nom_via LIKE :nombre
                      OR r.ori_rut LIKE :origen OR r.des_rut LIKE :destino
                      OR u.nom_usu LIKE :conductor OR ve.pla_veh LIKE :placa
                      OR v.est_via LIKE :estado)',
                    array_fill_keys(
                        ['id', 'nombre', 'origen', 'destino', 'conductor', 'placa', 'estado'],
                        '%' . $criterio . '%'
                    ),
                ],
            ];
            [$condicion, $parametros] = $condiciones[$filtro];

            $sql = 'SELECT
                        v.id_via,
                        v.nom_via,
                        v.fec_via,
                        v.hor_sal_via,
                        v.est_via,
                        r.ori_rut,
                        r.des_rut,
                        u.nom_usu AS conductor,
                        ve.pla_veh
                    FROM viaje AS v
                    LEFT JOIN rutas AS r ON r.id_rut = v.id_rut_via
                    LEFT JOIN usuario AS u ON u.id_usu = v.id_usu_via
                    LEFT JOIN vehiculo AS ve ON ve.id_veh = v.id_veh
                    WHERE ' . $condicion . '
                    ORDER BY v.fec_via DESC, v.hor_sal_via DESC, v.id_via DESC
                    LIMIT 50';
            $consulta = getConnection()->prepare($sql);
            $consulta->execute($parametros);
            $resultados = $consulta->fetchAll(PDO::FETCH_ASSOC);

            echo ConsolaUI::lineaContenido(
                sprintf('Coincidencias: %d (máximo 50)', count($resultados)),
                $ancho,
                Colores::COLOR_AZUL_CLARO
            ) . "\n";
            echo ConsolaUI::lineaVacia($ancho) . "\n";

            if ($resultados === []) {
                echo ConsolaUI::lineaContenido('No se encontraron viajes con ese criterio.', $ancho) . "\n";
                return;
            }

            foreach ($resultados as $viaje) {
                $limpio = static function ($valor): string {
                    return trim(preg_replace('/[\x00-\x1F\x7F]/u', ' ', (string) ($valor ?? '')) ?? '');
                };
                $fecha = !empty($viaje['fec_via'])
                    ? date('d/m/Y', strtotime((string) $viaje['fec_via']))
                    : 'Sin fecha';
                $detalles = [
                    sprintf('#%d  %s', (int) $viaje['id_via'], $limpio($viaje['nom_via'] ?? 'Viaje sin nombre')),
                    sprintf(
                        '%s > %s | %s %s | %s',
                        $limpio($viaje['ori_rut'] ?? 'Sin origen'),
                        $limpio($viaje['des_rut'] ?? 'Sin destino'),
                        $fecha,
                        substr((string) ($viaje['hor_sal_via'] ?? '--:--'), 0, 5),
                        $limpio($viaje['est_via'] ?? 'Sin estado')
                    ),
                    sprintf(
                        'Conductor: %s | Vehículo: %s',
                        $limpio($viaje['conductor'] ?? 'Sin asignar'),
                        $limpio($viaje['pla_veh'] ?? 'Sin asignar')
                    ),
                ];
                foreach ($detalles as $detalle) {
                    echo ConsolaUI::lineaContenido(
                        ConsolaUI::recortarTexto($detalle, $ancho - 4),
                        $ancho
                    ) . "\n";
                }
                echo ConsolaUI::separador($ancho) . "\n";
            }
        } catch (Throwable $e) {
            error_log('[SGET-CLI] Error en el buscador: ' . $e->getMessage());
            ConsolaUI::mostrarError('No fue posible completar la búsqueda.');
        }
    }
}
