<?php
/** Suspension de viajes programados desde SGET-CLI. */
declare(strict_types=1);

require_once __DIR__ . '/../modules/consola/Colores.php';
require_once __DIR__ . '/../modules/consola/ConsolaUI.php';
require_once __DIR__ . '/../modules/consola/Navegacion.php';
require_once __DIR__ . '/../modules/consola/EntradaSegura.php';
require_once __DIR__ . '/../modules/consola/GestionViajesCLI.php';

$ancho = ConsolaUI::getAnchoMarco();
while (true) {
    ConsolaUI::limpiarPantalla();
    Navegacion::transicionEntrada('SUSPENDER VIAJE', 'Cierra un viaje programado y notifica a los pasajeros', true, false);
    GestionViajesCLI::suspender(is_array($cuenta ?? null) ? $cuenta : []);
    echo "\n";
    ConsolaUI::mostrarNavegacion('[Enter]', 'Suspender otro viaje');
    ConsolaUI::mostrarNavegacion('[0]', 'Regresar al panel administrativo', $ancho);
    $entrada = EntradaSegura::leerEntrada(Colores::prompt('Presiona Enter para continuar o 0 para regresar: '));
    if ($entrada === false || $entrada === '0') {
        return;
    }
}
