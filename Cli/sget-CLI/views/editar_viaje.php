<?php
/** Edicion y eliminacion de viajes programados desde SGET-CLI. */
declare(strict_types=1);

require_once __DIR__ . '/../modules/consola/Colores.php';
require_once __DIR__ . '/../modules/consola/ConsolaUI.php';
require_once __DIR__ . '/../modules/consola/Navegacion.php';
require_once __DIR__ . '/../modules/consola/EntradaSegura.php';
require_once __DIR__ . '/../modules/consola/GestionViajesCLI.php';

$ancho = ConsolaUI::getAnchoMarco();
while (true) {
    ConsolaUI::limpiarPantalla();
    Navegacion::transicionEntrada('GESTIONAR VIAJES', 'Edita o elimina un viaje programado', true, false);
    echo ConsolaUI::lineaContenido('[1] Editar', $ancho) . "\n";
    echo ConsolaUI::lineaContenido('[2] Eliminar', $ancho) . "\n";
    echo ConsolaUI::lineaContenido('[0] Regresar', $ancho) . "\n";
    $opcion = EntradaSegura::leerEntrada(Colores::prompt('Selecciona una opcion: '));
    if ($opcion === false || trim($opcion) === '0') {
        return;
    }
    $opcion = trim($opcion);
    $usuario = is_array($cuenta ?? null) ? $cuenta : [];
    if ($opcion === '1') {
        GestionViajesCLI::editar($usuario);
    } elseif ($opcion === '2') {
        GestionViajesCLI::eliminar($usuario);
    } else {
        ConsolaUI::mostrarError('Opcion no valida. Elige 1, 2 o 0.');
        ConsolaUI::pausarEspera();
        continue;
    }
    echo "\n";
    ConsolaUI::mostrarNavegacion('[Enter]', 'Gestionar otro viaje');
    ConsolaUI::mostrarNavegacion('[0]', 'Regresar al panel administrativo', $ancho);
    $entrada = EntradaSegura::leerEntrada(Colores::prompt('Presiona Enter para continuar o 0 para regresar: '));
    if ($entrada === false || trim($entrada) === '0') {
        return;
    }
}
