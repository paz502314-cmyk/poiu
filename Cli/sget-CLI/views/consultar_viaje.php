<?php
/**
 * views/consultar_viaje.php - Consulta profesional de viajes registrados.
 */
declare(strict_types=1);

require_once __DIR__ . '/../config/conexion.php';
require_once __DIR__ . '/../modules/consola/Colores.php';
require_once __DIR__ . '/../modules/consola/ConsolaUI.php';
require_once __DIR__ . '/../modules/consola/Navegacion.php';
require_once __DIR__ . '/../modules/consola/Comandos.php';
require_once __DIR__ . '/../modules/consola/Buscador.php';

$ancho = ConsolaUI::getAnchoMarco();
$viajes = [];
$totalViajes = 0;
$errorConsulta = false;

$exportarViajes = static function (string $formato) use (&$viajes): ?array {
    $perfil = getenv('USERPROFILE');
    if (!is_string($perfil) || trim($perfil) === '') {
        $unidad = getenv('HOMEDRIVE');
        $rutaPerfil = getenv('HOMEPATH');
        $perfil = is_string($unidad) && is_string($rutaPerfil) ? $unidad . $rutaPerfil : '';
    }
    $directorios = [
        dirname(__DIR__) . DIRECTORY_SEPARATOR . 'archivos',
        $perfil !== '' ? $perfil . DIRECTORY_SEPARATOR . 'Downloads' . DIRECTORY_SEPARATOR . 'SGET-CLI' : '',
    ];
    foreach ($directorios as $directorio) {
        if ($directorio === '') {
            throw new RuntimeException('No se pudo determinar la carpeta Descargas.');
        }
        if (!is_dir($directorio) && !@mkdir($directorio, 0775, true) && !is_dir($directorio)) {
            throw new RuntimeException('No se pudo preparar una carpeta de destino del reporte.');
        }
        if (!is_writable($directorio)) {
            throw new RuntimeException('Una carpeta de destino no permite guardar el reporte.');
        }
    }

    $nombre = 'reporte_viajes_' . date('Ymd_His') . '_' . bin2hex(random_bytes(3)) . '.' . $formato;
    $ruta = $directorios[0] . DIRECTORY_SEPARATOR . $nombre;
    $rutaDescargas = $directorios[1] . DIRECTORY_SEPARATOR . $nombre;
    $archivo = @fopen($ruta, 'wb');
    if ($archivo === false) {
        throw new RuntimeException('No se pudo crear el archivo de reporte.');
    }

    try {
        $encabezados = ['ID', 'Viaje', 'Fecha', 'Horario', 'Estado', 'Origen', 'Destino', 'Conductor', 'Vehículo', 'Tarifa', 'Cupos libres', 'Cupos totales'];
        if ($formato === 'csv') {
            fwrite($archivo, "\xEF\xBB\xBF");
            fputcsv($archivo, $encabezados, ';', '"', '');
        } else {
            fwrite($archivo, implode("\t", $encabezados) . PHP_EOL);
        }

        foreach ($viajes as $viaje) {
            $fechaRaw = (string) ($viaje['fec_via'] ?? '');
            $fila = [
                (int) ($viaje['id_via'] ?? 0),
                (string) ($viaje['nom_via'] ?? 'Viaje sin nombre'),
                $fechaRaw !== '' ? date('d/m/Y', strtotime($fechaRaw)) : 'Sin fecha',
                substr((string) ($viaje['hor_sal_via'] ?? '--:--'), 0, 5) . '-' . substr((string) ($viaje['hor_lleg_via'] ?? '--:--'), 0, 5),
                (string) ($viaje['est_via'] ?? 'Sin estado'),
                (string) ($viaje['ori_rut'] ?? 'Sin origen'),
                (string) ($viaje['des_rut'] ?? 'Sin destino'),
                (string) ($viaje['conductor'] ?? 'Sin asignar'),
                (string) ($viaje['pla_veh'] ?? 'Sin asignar'),
                number_format((float) ($viaje['val_via'] ?? 0), 0, ',', '.'),
                (int) ($viaje['cup_dis'] ?? 0),
                (int) ($viaje['cup_tot'] ?? 0),
            ];
            if ($formato === 'csv') {
                fputcsv($archivo, $fila, ';', '"', '');
            } else {
                $filaTexto = array_map(static function ($valor): string {
                    return str_replace(["\t", "\r", "\n"], ' ', (string) $valor);
                }, $fila);
                fwrite($archivo, implode("\t", $filaTexto) . PHP_EOL);
            }
        }
        if (!fflush($archivo)) {
            throw new RuntimeException('No se pudo completar el reporte.');
        }
    } catch (Throwable $error) {
        fclose($archivo);
        @unlink($ruta);
        throw $error;
    }
    fclose($archivo);
    if (!@copy($ruta, $rutaDescargas)) {
        @unlink($ruta);
        @unlink($rutaDescargas);
        throw new RuntimeException('No se pudo copiar el reporte a Descargas.');
    }
    return [$ruta, $rutaDescargas];
};

try {
    $conexion = getConnection();
    $consultaTotal = $conexion->prepare('SELECT COUNT(*) FROM viaje');
    $consultaTotal->execute();
    $totalViajes = (int) $consultaTotal->fetchColumn();

    $sql = 'SELECT
                v.id_via,
                v.nom_via,
                v.fec_via,
                v.hor_sal_via,
                v.hor_lleg_via,
                v.val_via,
                v.est_via,
                v.cup_tot,
                v.cup_dis,
                r.ori_rut,
                r.des_rut,
                u.nom_usu AS conductor,
                ve.pla_veh
            FROM viaje AS v
            LEFT JOIN rutas AS r ON r.id_rut = v.id_rut_via
            LEFT JOIN usuario AS u ON u.id_usu = v.id_usu_via
            LEFT JOIN vehiculo AS ve ON ve.id_veh = v.id_veh
            ORDER BY v.fec_via DESC, v.hor_sal_via DESC, v.id_via DESC
            LIMIT 20';
    $consultaViajes = $conexion->prepare($sql);
    $consultaViajes->execute();
    $viajes = $consultaViajes->fetchAll(PDO::FETCH_ASSOC);
} catch (Throwable $e) {
    error_log('[SGET-CLI] Error consultando viajes: ' . $e->getMessage());
    $errorConsulta = true;
}

$anchoTexto = static function (string $texto): int {
    if (function_exists('mb_strwidth')) {
        return mb_strwidth($texto, 'UTF-8');
    }
    $caracteres = preg_split('//u', $texto, -1, PREG_SPLIT_NO_EMPTY);
    return is_array($caracteres) ? count($caracteres) : strlen($texto);
};

$envolverTexto = static function (string $texto, int $limite) use ($anchoTexto): array {
    $texto = trim(preg_replace('/\s+/u', ' ', $texto) ?? '');
    if ($texto === '') {
        return [''];
    }

    $palabras = preg_split('/\s+/u', $texto, -1, PREG_SPLIT_NO_EMPTY) ?: [];
    $lineas = [];
    $linea = '';
    foreach ($palabras as $palabra) {
        if ($anchoTexto($palabra) > $limite) {
            if ($linea !== '') {
                $lineas[] = $linea;
                $linea = '';
            }
            $caracteres = preg_split('//u', $palabra, -1, PREG_SPLIT_NO_EMPTY) ?: str_split($palabra);
            $fragmento = '';
            foreach ($caracteres as $caracter) {
                if ($fragmento !== '' && $anchoTexto($fragmento . $caracter) > $limite) {
                    $lineas[] = $fragmento;
                    $fragmento = '';
                }
                $fragmento .= $caracter;
            }
            if ($fragmento !== '') {
                $lineas[] = $fragmento;
            }
            continue;
        }

        $candidata = $linea === '' ? $palabra : $linea . ' ' . $palabra;
        if ($anchoTexto($candidata) <= $limite) {
            $linea = $candidata;
        } else {
            $lineas[] = $linea;
            $linea = $palabra;
        }
    }
    if ($linea !== '') {
        $lineas[] = $linea;
    }
    return $lineas ?: [''];
};

$filaTabla = static function (array $celdas, array $anchos, bool $encabezado = false) use ($envolverTexto, $anchoTexto): array {
    $celdasEnvueltas = [];
    $alto = 1;
    foreach ($celdas as $indice => $celda) {
        $celdasEnvueltas[$indice] = $envolverTexto((string) $celda, $anchos[$indice]);
        $alto = max($alto, count($celdasEnvueltas[$indice]));
    }

    $lineas = [];
    for ($fila = 0; $fila < $alto; $fila++) {
        $partes = [];
        foreach ($anchos as $indice => $anchoCelda) {
            $texto = $celdasEnvueltas[$indice][$fila] ?? '';
            $texto .= str_repeat(' ', max(0, $anchoCelda - $anchoTexto($texto)));
            $partes[] = $encabezado
                ? Colores::aplicar($texto, Colores::COLOR_AZUL_CLARO)
                : $texto;
        }
        $lineas[] = Colores::aplicar('│', Colores::COLOR_AZUL)
            . ' ' . implode(' │ ', $partes) . ' '
            . Colores::aplicar('│', Colores::COLOR_AZUL);
    }
    return $lineas;
};

while (true) {
    ConsolaUI::limpiarPantalla();
    ob_start();
    Navegacion::transicionEntrada(
        'CONSULTAR VIAJES',
        'Resumen operativo de viajes registrados',
        true,
        false
    );

    if ($errorConsulta) {
        ConsolaUI::mostrarError('No fue posible consultar los viajes. Intenta nuevamente.');
    } else {
        $resumen = sprintf(
            'Viajes registrados: %d | Mostrando: %d%s',
            $totalViajes,
            count($viajes),
            $totalViajes > count($viajes) ? ' (ultimos 20)' : ''
        );
        echo ConsolaUI::lineaContenido($resumen, $ancho, Colores::COLOR_AZUL_CLARO) . "\n";
        echo ConsolaUI::lineaVacia($ancho) . "\n";

        if ($viajes === []) {
            echo ConsolaUI::lineaContenido('No hay viajes registrados.', $ancho) . "\n";
        } else {
            $anchosColumnas = [4, 15, 9, 10, 10];
            foreach ($filaTabla(['ID', 'VIAJE', 'FECHA', 'HORARIO', 'ESTADO'], $anchosColumnas, true) as $lineaTabla) {
                echo $lineaTabla . "\n";
            }
            echo ConsolaUI::separador($ancho) . "\n";
        }

        foreach ($viajes as $viaje) {
            $id = (int) ($viaje['id_via'] ?? 0);
            $fechaRaw = (string) ($viaje['fec_via'] ?? '');
            $fecha = $fechaRaw !== '' ? date('d/m/Y', strtotime($fechaRaw)) : 'Sin fecha';
            $horaSalida = substr((string) ($viaje['hor_sal_via'] ?? '--:--'), 0, 5);
            $horaLlegada = substr((string) ($viaje['hor_lleg_via'] ?? '--:--'), 0, 5);

            foreach ($filaTabla([
                '#' . $id,
                (string) ($viaje['nom_via'] ?? 'Viaje sin nombre'),
                $fecha,
                $horaSalida . '-' . $horaLlegada,
                (string) ($viaje['est_via'] ?? 'Sin estado'),
            ], $anchosColumnas) as $lineaTabla) {
                echo $lineaTabla . "\n";
            }

            $tarifa = number_format((float) ($viaje['val_via'] ?? 0), 0, ',', '.');
            $cupos = sprintf('%d/%d', (int) ($viaje['cup_dis'] ?? 0), (int) ($viaje['cup_tot'] ?? 0));
            $detalle = sprintf(
                'Ruta: %s > %s | Conductor: %s | Vehiculo: %s | Tarifa: $%s | Cupos libres/total: %s',
                (string) ($viaje['ori_rut'] ?? 'Sin origen'),
                (string) ($viaje['des_rut'] ?? 'Sin destino'),
                (string) ($viaje['conductor'] ?? 'Sin asignar'),
                (string) ($viaje['pla_veh'] ?? 'Sin asignar'),
                $tarifa,
                $cupos
            );
            foreach ($envolverTexto($detalle, $ancho - 4) as $lineaDetalle) {
                echo ConsolaUI::lineaContenido($lineaDetalle, $ancho, Colores::COLOR_DIM) . "\n";
            }
            echo ConsolaUI::separador($ancho) . "\n";
        }
    }

    echo ConsolaUI::lineaVacia($ancho) . "\n";
    ConsolaUI::mostrarNavegacion('[1]', 'Buscador de datos', $ancho);
    ConsolaUI::mostrarNavegacion('[2]', 'Exportar reporte', $ancho);
    ConsolaUI::mostrarNavegacion('[0]', 'Regresar al menu administrativo');
    echo "\n";

    $pantallaConsulta = (string) ob_get_clean();
    echo $pantallaConsulta;
    $entrada = EntradaSegura::leerEntrada(Colores::prompt('Seleccione una opcion o escriba un comando: '));
    if ($entrada === false) {
        echo "\n";
        ConsolaUI::mostrarError('No se pudo leer la entrada.');
        return;
    }

    $entrada = trim($entrada);
    $procesado = Comandos::procesarEntrada($entrada, true);
    if (($procesado['tipo'] ?? '') === 'comando') {
        $accion = Comandos::ejecutarAccion($procesado['valor'], true);
        switch ($accion) {
            case 'buscar':
                Buscador::mostrar($ancho, true, $pantallaConsulta);
                continue 2;

            case 'salir_sistema':
                if (!Navegacion::confirmarAccion('¿Deseas cerrar el sistema?')) {
                    continue 2;
                }
                Navegacion::animarSalidaSistema();
                exit(0);
            case 'cancelar_operacion':
            case 'volver_vista_anterior':
            case 'ir_menu_principal':
                if (!Navegacion::confirmarAccion('¿Deseas salir de Consultar viajes?')) {
                    continue 2;
                }
                Navegacion::animarRegresoMenu();
                return;
            case 'limpiar_pantalla':
            case 'mostrar_comandos':
            case 'mostrar_ayuda':
                if ($accion === 'mostrar_comandos') {
                    Comandos::mostrarAyuda(true, $ancho);
                    ConsolaUI::pausarEspera();
                } elseif ($accion === 'mostrar_ayuda') {
                    Comandos::mostrarInstrucciones($ancho);
                    ConsolaUI::pausarEspera();
                }
                ConsolaUI::limpiarPantalla();
                continue 2;
        }
    }

    if ($entrada === '1') {
        Buscador::mostrar($ancho, true, $pantallaConsulta);
        continue;
    }

    if ($entrada === '2') {
        while (true) {
            ConsolaUI::limpiarPantalla();
            Navegacion::transicionEntrada('EXPORTAR REPORTE', 'Guarda el listado actual de viajes en Descargas', true, false);
            ConsolaUI::mostrarNavegacion('[1]', 'Exportar como CSV', $ancho);
            ConsolaUI::mostrarNavegacion('[2]', 'Exportar como TXT', $ancho);
            ConsolaUI::mostrarNavegacion('[0]', 'Regresar a Consultar viajes', $ancho);
            $formatoEntrada = trim((string) EntradaSegura::leerEntrada(Colores::prompt('Selecciona el formato: ')));
            if ($formatoEntrada === '0') {
                break;
            }
            if (!in_array($formatoEntrada, ['1', '2'], true)) {
                ConsolaUI::mostrarError('Opcion no valida. Elige CSV, TXT o regresar.');
                ConsolaUI::pausarEspera();
                continue;
            }
            try {
                $rutaExportada = $exportarViajes($formatoEntrada === '1' ? 'csv' : 'txt');
                if (!is_array($rutaExportada) || count($rutaExportada) !== 2) {
                    throw new RuntimeException('No se pudo crear el archivo de reporte.');
                }
                if (class_exists('Logger')) {
                    Logger::registrar(
                        $conexion,
                        'EXPORTAR_REPORTE_VIAJES_CLI',
                        'Reporte de viajes exportado desde SGET-CLI en formato ' . strtoupper($formatoEntrada === '1' ? 'CSV' : 'TXT') . '.',
                        (int) ($_SESSION['id_usu'] ?? 0),
                        (string) ($_SESSION['nombre_usuario'] ?? 'Administrador CLI'),
                        'Administrador'
                    );
                }
                ConsolaUI::mostrarExito('Creacion exitosa. Reporte guardado en archivos y Descargas/SGET-CLI: ' . basename($rutaExportada[0]));
            } catch (Throwable $error) {
                error_log('[SGET-CLI] Error al exportar reporte: ' . $error->getMessage());
                ConsolaUI::mostrarError('No se pudo crear el reporte. Verifica que la carpeta Descargas esté disponible.');
            }
            ConsolaUI::pausarEspera();
            break;
        }
        continue;
    }

    if ($entrada === '0') {
        if (!Navegacion::confirmarAccion('¿Deseas salir de Consultar viajes?')) {
            continue;
        }
        return;
    }

    echo "\n";
    ConsolaUI::mostrarError('Opcion no valida.');
    ConsolaUI::pausarEspera();
}
