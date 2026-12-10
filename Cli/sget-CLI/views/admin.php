<?php
/**
 * views/admin.php - Panel administrativo de SGET-CLI.
 *
 * Marco visual uniforme con identidad azul y blanco.
 * Transiciones centralizadas mediante Navegacion.
 * Integra el sistema de comandos inteligentes (Comandos).
 * Opciones: 1-4 (modulos pendientes), 0 = Salir del sistema.
 */
declare(strict_types=1);

require_once __DIR__ . '/../modules/consola/Colores.php';
require_once __DIR__ . '/../modules/consola/ConsolaUI.php';
require_once __DIR__ . '/../modules/consola/Animaciones.php';
require_once __DIR__ . '/../modules/consola/Navegacion.php';
require_once __DIR__ . '/../modules/consola/Comandos.php';
require_once __DIR__ . '/../modules/consola/Buscador.php';
require_once __DIR__ . '/../modules/consola/SesionCompartida.php';
require_once __DIR__ . '/../modules/consola/DashboardCLI.php';

$ancho = ConsolaUI::getAnchoMarco();

$mostrarModuloPendiente = static function (string $titulo, string $descripcion) use ($ancho): void {
    while (true) {
        ConsolaUI::limpiarPantalla();
        Navegacion::transicionEntrada($titulo, $descripcion, true, false);
        ConsolaUI::mostrarAdvertencia('Esta funcionalidad aun no esta implementada.');
        echo ConsolaUI::lineaVacia($ancho) . "\n";
        ConsolaUI::mostrarNavegacion('[0]', 'Regresar al panel administrativo');
        echo "\n";

        $entradaModulo = EntradaSegura::leerEntrada(Colores::prompt('Escriba buscar para localizar un viaje o 0 para regresar: '));
        if ($entradaModulo === false) {
            return;
        }
        $entradaModulo = trim($entradaModulo);
        if ($entradaModulo === '0') {
            if (!Navegacion::confirmarAccion('¿Deseas regresar al panel administrativo?')) {
                continue;
            }
            return;
        }

        $procesadoModulo = Comandos::procesarEntrada($entradaModulo, true);
        if (($procesadoModulo['tipo'] ?? '') !== 'comando') {
            ConsolaUI::mostrarInfo('Escriba buscar o 0 para regresar.');
            ConsolaUI::pausarEspera();
            continue;
        }

        $accionModulo = Comandos::ejecutarAccion($procesadoModulo['valor'], true);
        if ($accionModulo === 'buscar') {
            Buscador::mostrar($ancho);
        } elseif ($accionModulo === 'salir_sistema') {
            if (!Navegacion::confirmarAccion('¿Deseas cerrar el sistema?')) {
                continue;
            }
            Navegacion::animarSalidaSistema();
            exit(0);
        } elseif ($accionModulo === 'limpiar_pantalla') {
            ConsolaUI::limpiarPantalla();
        } elseif (in_array($accionModulo, ['cancelar_operacion', 'volver_vista_anterior', 'ir_menu_principal', 'ir_inicio'], true)) {
            if (Navegacion::confirmarAccion('¿Deseas abandonar este módulo?')) {
                return;
            }
        } elseif ($accionModulo === 'mostrar_comandos') {
            Comandos::mostrarAyuda(true, $ancho);
            ConsolaUI::pausarEspera();
        } elseif ($accionModulo === 'mostrar_ayuda') {
            Comandos::mostrarInstrucciones($ancho);
            ConsolaUI::pausarEspera();
        }
    }
};

while (true) {
    if (isset($sesionCompartidaToken) && is_string($sesionCompartidaToken)) {
        SesionCompartida::actualizar($conexion, $sesionCompartidaToken);
    }

    // Transicion de entrada al panel administrativo
    ConsolaUI::limpiarPantalla();
    Navegacion::transicionEntrada(
        'PANEL ADMINISTRATIVO',
        'Gestion de viajes y modulos del sistema',
        true,
        false
    );

    DashboardCLI::mostrar($conexion, $ancho);

    // Menu de opciones
    echo ConsolaUI::lineaContenido(
        'MENU ADMINISTRATIVO',
        $ancho,
        Colores::COLOR_AZUL_INTENSO,
        'centro'
    ) . "\n";
    echo ConsolaUI::lineaVacia($ancho) . "\n";

    $menu = [
        '1' => 'Consultar viajes',
        '2' => 'Crear viaje',
        '3' => 'Finalizar viaje',
        '4' => 'Suspender viaje',
        '0' => 'Salir del sistema',
    ];

    foreach ($menu as $clave => $texto) {
        $claveColor = Colores::aplicar($clave . '.', Colores::COLOR_AZUL_INTENSO);
        $textoColor = Colores::texto($texto);
        echo ConsolaUI::lineaContenido($claveColor . ' ' . $textoColor, $ancho, Colores::COLOR_BLANCO) . "\n";
    }

    echo ConsolaUI::lineaVacia($ancho) . "\n";
    echo ConsolaUI::marcoInferior($ancho) . "\n";

    echo ConsolaUI::lineaContenido(
        Colores::texto('SGET-CLI ') . Colores::informacion('v1.0.0')
        . '  |  Entorno: ' . Colores::informacion('Desarrollo')
        . '  |  PHP CLI',
        $ancho,
        Colores::COLOR_DIM
    ) . "\n";
    echo "\n";

    $entrada = EntradaSegura::leerEntrada(Colores::prompt('Seleccione una opcion o escriba un comando: '));

    if ($entrada === false) {
        echo "\n[ERROR] No se pudo leer la entrada.\n";
        exit(1);
    }

    $entrada = trim($entrada);

    // Procesar entrada a través del sistema de comandos
    $procesado = Comandos::procesarEntrada($entrada, true);

    if ($procesado['tipo'] === 'comando') {
        $accion = Comandos::ejecutarAccion($procesado['valor'], true);

        switch ($accion) {
            case 'buscar':
                Buscador::mostrar($ancho);
                continue 2;

            case 'salir_sistema':
                if (!Navegacion::confirmarAccion('¿Deseas cerrar el sistema?')) {
                    continue 2;
                }
                Navegacion::animarSalidaSistema();
                exit(0);

            case 'cancelar_operacion':
                if (!Navegacion::confirmarAccion('¿Deseas salir del panel administrativo?')) {
                    continue 2;
                }
                Navegacion::animarRegresoMenu();
                return;

            case 'volver_vista_anterior':
                if (!Navegacion::confirmarAccion('¿Deseas salir del panel administrativo?')) {
                    continue 2;
                }
                Navegacion::animarRegresoMenu();
                return;

            case 'ir_menu_principal':
                if (!Navegacion::confirmarAccion('¿Deseas salir del panel administrativo?')) {
                    continue 2;
                }
                Navegacion::animarRegresoMenu();
                return;

            case 'limpiar_pantalla':
                ConsolaUI::limpiarPantalla();
                continue 2;

            case 'mostrar_comandos':
                Comandos::mostrarAyuda(true, $ancho);
                ConsolaUI::pausarEspera();
                ConsolaUI::limpiarPantalla();
                continue 2;

            case 'mostrar_ayuda':
                Comandos::mostrarInstrucciones($ancho);
                ConsolaUI::pausarEspera();
                ConsolaUI::limpiarPantalla();
                continue 2;

            case 'ir_inicio':
                if (!Navegacion::confirmarAccion('¿Deseas cerrar el acceso actual?')) {
                    continue 2;
                }
                Navegacion::animarRegresoMenu();
                return;

            default:
                echo "\n";
                ConsolaUI::mostrarInfo('Comando reconocido pero sin acción en esta vista.');
                echo "\n";
                ConsolaUI::pausarEspera();
                continue 2;
        }
    }

    // Entrada numérica normal
    $opcion = $entrada;

    switch ($opcion) {
        case '1':
            ConsolaUI::limpiarPantalla();
            Navegacion::indicadorOpcion('Modulo de consulta de viajes');
            require __DIR__ . '/consultar_viaje.php';
            ConsolaUI::limpiarPantalla();
            Navegacion::animarRegresoMenu();
            break;

        case '2':
            ConsolaUI::limpiarPantalla();
            Navegacion::indicadorOpcion('Modulo de gestion de viajes');
            require __DIR__ . '/crear_viaje.php';
            ConsolaUI::limpiarPantalla();
            Navegacion::animarRegresoMenu();
            break;

        case '3':
            ConsolaUI::limpiarPantalla();
            Navegacion::indicadorOpcion('Modulo de finalizacion de viajes');
            require __DIR__ . '/../modules/consola/GestionViajesCLI.php';
            $usuario = is_array($cuenta ?? null) ? $cuenta : [];
            GestionViajesCLI::finalizar($usuario);
            ConsolaUI::limpiarPantalla();
            Navegacion::animarRegresoMenu();
            break;

        case '4':
            ConsolaUI::limpiarPantalla();
            Navegacion::indicadorOpcion('Modulo de suspension de viajes');
            require __DIR__ . '/suspender_viaje.php';
            ConsolaUI::limpiarPantalla();
            Navegacion::animarRegresoMenu();
            break;

        case '0':
            if (!Navegacion::confirmarAccion('¿Deseas cerrar el sistema?')) {
                continue 2;
            }
            Navegacion::animarSalidaSistema();
            exit(0);

        default:
            echo "\n";
            ConsolaUI::mostrarError('Opcion no valida.');
            echo "\n";
            ConsolaUI::pausarEspera();
            break;
    }
}
