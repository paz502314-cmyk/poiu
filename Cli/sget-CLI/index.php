<?php
/**
 * index.php - Punto de entrada de SGET-CLI.
 *
 * Pantalla de bienvenida animada con menu principal.
 * Opciones: 1 = Iniciar sesion, 0 = Salir, 9 = Comandos.
 *
 * Arquitectura: monolito modular.
 * - Colores: paleta azul y blanca centralizada.
 * - ConsolaUI: marcos, encabezados, tablas, formato visual.
 * - Animaciones: efectos de escritura, carga, transiciones.
 * - Navegacion: transiciones centralizadas entre vistas.
 * - Comandos: sistema de comandos inteligentes globales.
 * - config/conexion.php: conexion PDO a la base de datos.
 * - login.php / validar.php: autenticacion existente.
 * - views/admin.php: panel administrativo.
 */
declare(strict_types=1);

require_once __DIR__ . '/modules/consola/MusicaFondo.php';
MusicaFondo::iniciar();

require_once __DIR__ . '/config/conexion.php';
require_once __DIR__ . '/modules/consola/Colores.php';
require_once __DIR__ . '/modules/consola/ConsolaUI.php';
require_once __DIR__ . '/modules/consola/Animaciones.php';
require_once __DIR__ . '/modules/consola/Navegacion.php';
require_once __DIR__ . '/modules/consola/Comandos.php';


ConsolaUI::prepararConsola();

// ---------------------------------------------------------------------------
// Configuracion de modo de presentacion
// Argumentos aceptados:
//   --rapido    : colores, animaciones reducidas
//   --compatible: sin colores ni animaciones
// ---------------------------------------------------------------------------
$modo = ConsolaUI::MODO_NORMAL;
foreach ($argv as $arg) {
    if ($arg === '--rapido') {
        $modo = ConsolaUI::MODO_RAPIDO;
    } elseif ($arg === '--compatible') {
        $modo = ConsolaUI::MODO_COMPATIBLE;
    }
}
ConsolaUI::setModoPresentacion($modo);

// Mostrar la barra de entrada sin animación lenta en el menú principal.
if ($modo === ConsolaUI::MODO_NORMAL) {
    ConsolaUI::setModoPresentacion(ConsolaUI::MODO_RAPIDO);
}

$ancho = ConsolaUI::getAnchoMarco();

// ---------------------------------------------------------------------------
// 1. PANTALLA DE BIENVENIDA ANIMADA (se muestra una sola vez al iniciar)
// ---------------------------------------------------------------------------

ConsolaUI::mostrarBanner('SGET', 'Sistema de Gestión de Transporte', $ancho);

// Barra de progreso animada
if (ConsolaUI::usarAnimaciones()) {
    Animaciones::mostrarBarraProgreso(30, 12000);
} else {
    echo Colores::texto('Sistema de Gestion de Transporte') . "\n\n";
}

// Pequeña pausa antes de verificar la conexión
usleep(100000);

// ---------------------------------------------------------------------------
// 2. VERIFICACION DE CONEXION CON LA BASE DE DATOS
// ---------------------------------------------------------------------------

$conexionOk = false;
$mensajeConexion = '';

Navegacion::mostrarIndicadorCarga('Verificando conexion a MySQL', 3);

try {
    $conexion = getConnection();
    $conexion->query("SELECT 1");
    $conexionOk = true;
    $mensajeConexion = 'Conexion con la base de datos establecida.';
    ConsolaUI::mostrarExito($mensajeConexion);
} catch (Throwable $e) {
    $conexionOk = false;
    $mensajeConexion = 'No se pudo conectar con la base de datos.';
    error_log('[SGET-CLI] Error de conexion a MySQL: ' . $e->getMessage());
    ConsolaUI::mostrarError($mensajeConexion);
}

usleep(200000);

// ---------------------------------------------------------------------------
require __DIR__ . '/login.php';
