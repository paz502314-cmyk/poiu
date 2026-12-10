<?php
/**
 * views/crear_viaje.php - Creacion y gestion de viajes de SGET-CLI.
 *
 * Pantalla con marco visual uniforme y transiciones centralizadas.
 * La validacion y persistencia se delegan a las reglas compartidas de SGET.
 * Integra el sistema de comandos inteligentes (Comandos).
 */
declare(strict_types=1);

require_once __DIR__ . '/../modules/consola/Colores.php';
require_once __DIR__ . '/../modules/consola/ConsolaUI.php';
require_once __DIR__ . '/../modules/consola/Animaciones.php';
require_once __DIR__ . '/../modules/consola/Navegacion.php';
require_once __DIR__ . '/../modules/consola/Comandos.php';
require_once __DIR__ . '/../modules/consola/Buscador.php';
require_once __DIR__ . '/../modules/consola/GestionViajesCLI.php';

$ancho = ConsolaUI::getAnchoMarco();
while (true) {
    // Transicion de entrada al modulo de creacion
    ConsolaUI::limpiarPantalla();
    Navegacion::transicionEntrada(
        'GESTIONAR VIAJES',
        'Crea, edita o elimina viajes del sistema',
        true,
        false
    );

    // El sistema calcula la tarifa desde la ruta y los cupos desde el vehiculo.
    echo ConsolaUI::lineaContenido(
        Colores::informacion('[INFO]') . ' ' . Colores::texto('La tarifa se toma de la ruta y los cupos de la capacidad del vehiculo.'),
        $ancho
    ) . "\n";

    echo ConsolaUI::lineaVacia($ancho) . "\n";
    echo ConsolaUI::separador($ancho) . "\n";
    echo ConsolaUI::lineaVacia($ancho) . "\n";

    // Opcion de navegacion
    ConsolaUI::mostrarNavegacion('[1]', 'Crear viaje', $ancho);
    ConsolaUI::mostrarNavegacion('[2]', 'Editar viaje', $ancho);
    ConsolaUI::mostrarNavegacion('[3]', 'Eliminar viaje', $ancho);
    ConsolaUI::mostrarNavegacion('[4]', 'Buscador de datos', $ancho);
    ConsolaUI::mostrarNavegacion('[0]', 'Regresar al menu administrativo');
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
            case 'volver_vista_anterior':
                Navegacion::animarRegresoMenu();
                return;

            case 'ir_menu_principal':
                if (!Navegacion::confirmarAccion('¿Deseas salir de Crear viaje?')) {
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

            default:
                echo "\n";
                ConsolaUI::mostrarInfo('Comando reconocido pero sin acción en esta vista.');
                echo "\n";
                ConsolaUI::pausarEspera();
                continue 2;
        }
    }

    if ($entrada === '1') {
        GestionViajesCLI::crear(is_array($cuenta ?? null) ? $cuenta : []);
        ConsolaUI::pausarEspera();
        continue;
    }

    if ($entrada === '2') {
        GestionViajesCLI::editar(is_array($cuenta ?? null) ? $cuenta : []);
        ConsolaUI::pausarEspera();
        continue;
    }

    if ($entrada === '3') {
        GestionViajesCLI::eliminar(is_array($cuenta ?? null) ? $cuenta : []);
        ConsolaUI::pausarEspera();
        continue;
    }

    if ($entrada === '4') {
        Buscador::mostrar($ancho);
        continue;
    }

    if ($entrada === '0') {
        if (!Navegacion::confirmarAccion('¿Deseas salir de Crear viaje?')) {
            continue;
        }
        return;
    }

    echo "\n";
    ConsolaUI::mostrarError('Opcion no valida. Elige 1, 2, 3, 4 o 0.');
    echo "\n";
    ConsolaUI::pausarEspera();
}
