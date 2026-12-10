<?php
/**
 * login.php - Pantalla de inicio de sesion de SGET-CLI.
 *
 * Utiliza la lectura temporal de EntradaSegura (fgets STDIN) para capturar
 * la contraseña sin mecanismos seguros. El contenido se muestra en pantalla.
 * Mantiene el marco visual azul/blanco y los comandos inteligentes.
 */
declare(strict_types=1);

require_once __DIR__ . '/config/conexion.php';
require_once __DIR__ . '/modules/consola/Colores.php';
require_once __DIR__ . '/modules/consola/ConsolaUI.php';
require_once __DIR__ . '/modules/consola/Animaciones.php';
require_once __DIR__ . '/modules/consola/Navegacion.php';
require_once __DIR__ . '/modules/consola/Comandos.php';
require_once __DIR__ . '/modules/consola/EntradaSegura.php';
require_once __DIR__ . '/modules/consola/SesionCompartida.php';

$ancho = ConsolaUI::getAnchoMarco();

// Mantener las animaciones de entrada breves en la pantalla de inicio.
ConsolaUI::setModoPresentacion(ConsolaUI::MODO_RAPIDO);

$primeraEntrada = true;
$mensajeIntentosAgotados = false;
while (true) {

// Dejar lista la captura oculta antes de solicitar el documento.
if (PHP_OS_FAMILY === 'Windows' && !EntradaSegura::prepararCapturaContrasena()) {
    ConsolaUI::mostrarError('No se pudo preparar la captura de contraseÃ±a.');
    exit(1);
}

if (PHP_OS_FAMILY === 'Windows' && !EntradaSegura::prepararLectorInactividad()) {
    ConsolaUI::mostrarError('No se pudo preparar el control de inactividad.');
    exit(1);
}

// Transicion de entrada al modulo de inicio de sesion
Navegacion::transicionEntrada(
    'INICIAR SESIÓN',
    'Ingrese sus credenciales para acceder al sistema',
    true,
    !$primeraEntrada
);
$primeraEntrada = false;
if ($mensajeIntentosAgotados) {
    ConsolaUI::mostrarAdvertencia('Se agotaron los tres intentos. Inicia sesion nuevamente.');
    $mensajeIntentosAgotados = false;
}
echo ConsolaUI::lineaVacia($ancho) . "\n";

// ---------------------------------------------------------------------------
// Leer documento
// ---------------------------------------------------------------------------

// Leer documento con soporte para comandos
while (true) {
    $documento = EntradaSegura::leerEntrada(Colores::prompt('Documento: '));

    if ($documento === false) {
        echo "\n";
        ConsolaUI::mostrarError('No se pudo leer el documento.');
        ConsolaUI::pausarEspera();
        continue;
    }

    $documento = trim($documento);
    if ($documento === '') {
        echo "\n";
        ConsolaUI::mostrarError('Debe ingresar un documento.');
        echo "\n";
        continue;
    }

    // Procesar comandos únicamente en el campo de navegación.
    if ($documento !== '') {
        $esComando = Comandos::procesarEntrada($documento, false);

        if (($esComando['tipo'] ?? '') === 'comando') {
            $accion = Comandos::ejecutarAccion($esComando['valor'], false);
            if ($accion === 'salir_sistema') {
                if (!Navegacion::confirmarAccion('¿Deseas salir del sistema?')) {
                    continue;
                }
                Navegacion::animarSalidaSistema();
                exit(0);
            } elseif ($accion === 'limpiar_pantalla') {
                ConsolaUI::limpiarPantalla();
                Navegacion::transicionEntrada(
                    'INICIAR SESIÓN',
                    'Ingrese sus credenciales para acceder al sistema',
                    true
                );
                echo ConsolaUI::lineaVacia($ancho) . "\n";
                continue;
            } elseif ($accion === 'mostrar_comandos') {
                Comandos::mostrarAyuda(false, $ancho);
                ConsolaUI::pausarEspera();
                ConsolaUI::limpiarPantalla();
                Navegacion::transicionEntrada(
                    'INICIAR SESIÓN',
                    'Ingrese sus credenciales para acceder al sistema',
                    true
                );
                echo ConsolaUI::lineaVacia($ancho) . "\n";
                continue;
            } elseif ($accion === 'mostrar_ayuda') {
                Comandos::mostrarInstrucciones($ancho);
                ConsolaUI::pausarEspera();
                ConsolaUI::limpiarPantalla();
                Navegacion::transicionEntrada(
                    'INICIAR SESIÓN',
                    'Ingrese sus credenciales para acceder al sistema',
                    true
                );
                echo ConsolaUI::lineaVacia($ancho) . "\n";
                continue;
            } elseif ($accion === 'cancelar_operacion') {
                if (!Navegacion::confirmarAccion('¿Deseas cancelar el inicio de sesión?')) {
                    continue;
                }
                return;
            }
        }

        // Si no es comando vacío, aceptar el documento
        break;
    }
}

$usuario = $documento;

$accesoConcedido = false;
for ($intento = 1; $intento <= 3; $intento++) {
    if (PHP_OS_FAMILY === 'Windows' && !EntradaSegura::prepararCapturaContrasena()) {
        ConsolaUI::mostrarError('No se pudo preparar la captura de contraseÃ±a.');
        exit(1);
    }

    $contrasena = EntradaSegura::leerContrasena();
    echo ConsolaUI::lineaVacia($ancho) . "\n";
    echo ConsolaUI::marcoInferior($ancho) . "\n";

    if ($contrasena === false) {
        echo "\n";
        ConsolaUI::mostrarError('No se pudo leer la contraseña.');
        exit(1);
    }

    if ($contrasena === '') {
        ConsolaUI::mostrarError('Debes ingresar ambos campos.');
    } else {
        $resultado = require __DIR__ . '/validar.php';
        if ($resultado === true) {
            $accesoConcedido = true;
            break;
        }
    }

    unset($contrasena);
    if ($intento < 3) {
        ConsolaUI::mostrarInfo(sprintf('Intentos restantes: %d.', 3 - $intento));
    } else {
        unset($usuario, $documento, $resultado);
        ConsolaUI::limpiarPantalla();
        exit(1);
    }
}

if ($accesoConcedido) {
    return;
}

// El flujo sale en el tercer intento fallido.
}
