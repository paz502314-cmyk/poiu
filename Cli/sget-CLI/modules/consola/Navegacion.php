<?php
/**
 * modules/consola/Navegacion.php
 * -----------------------------------------------------------------------------
 * Navegacion - Transiciones centralizadas entre vistas de SGET-CLI.
 *
 * Todas las transiciones entre pantallas usan este componente para garantizar
 * un lenguaje visual coherente: animaciones de entrada, salida, carga y
 * confirmacion en azul y blanco.
 * -----------------------------------------------------------------------------
 */
declare(strict_types=1);

require_once __DIR__ . '/Colores.php';
require_once __DIR__ . '/ConsolaUI.php';
require_once __DIR__ . '/Animaciones.php';

/**
 * Clase con las transiciones entre vistas del sistema.
 * Todos los metodos son estaticos.
 */
class Navegacion
{
    const ANCHO = 64;

    /** Solicita confirmacion para una accion de navegacion o salida. */
    public static function confirmarAccion(string $mensaje, bool $predeterminado = false): bool
    {
        while (true) {
            echo "\n" . Colores::informacion($mensaje) . "\n";
            echo ConsolaUI::lineaContenido(
                Colores::aplicar('1.', Colores::COLOR_AZUL_INTENSO) . ' Si',
                self::ANCHO
            ) . "\n";
            echo ConsolaUI::lineaContenido(
                Colores::aplicar('2.', Colores::COLOR_AZUL_INTENSO) . ' No',
                self::ANCHO
            ) . "\n";

            $respuesta = EntradaSegura::leerEntrada(Colores::prompt('Seleccione una opcion: '));
            if ($respuesta === false) {
                return $predeterminado;
            }

            $respuesta = trim($respuesta);
            if ($respuesta === '1') {
                return true;
            }
            if ($respuesta === '2') {
                return false;
            }

            ConsolaUI::mostrarInfo('Seleccion invalida. Elige 1 para Si o 2 para No.');
        }
    }

    // -------------------------------------------------------------------------
    // Transicion de entrada a una vista
    // -------------------------------------------------------------------------

    /**
     * Muestra la animacion de entrada a un modulo.
     * Secuencia:
     *  1. Limpiar pantalla
     *  2. Linea separadora animada en azul
     *  3. Titulo del modulo progresivo en blanco/azul
     *  4. Dibujar marco de la vista
     */
    public static function transicionEntrada(
        string $tituloModulo,
        string $descripcion = '',
        bool $dibujarMarco = true,
        bool $limpiarPantalla = true
    ): void {
        $ancho = self::ANCHO;
        if ($limpiarPantalla) {
            ConsolaUI::limpiarPantalla();
        }

        echo "\n";

        // Linea animada en azul intenso (solo en modo normal, no en rapido)
        if (ConsolaUI::usarAnimaciones() && ConsolaUI::getModoPresentacion() === ConsolaUI::MODO_NORMAL) {
            for ($i = 1; $i <= $ancho - 2; $i++) {
                echo "\r" . Colores::aplicar(str_repeat("\u{2500}", $i), ConsolaUI::COLOR_AZUL_INTENSO);
                flush();
                usleep(1000);
            }
            echo "\n";
        } else {
            echo ConsolaUI::color(str_repeat("\u{2500}", $ancho - 2), ConsolaUI::COLOR_AZUL_INTENSO) . "\n";
        }

        // Titulo progresivo
        echo "\n";
        Animaciones::mostrarTextoAnimado(
            $tituloModulo,
            25000,
            ConsolaUI::COLOR_CIAN,
            false
        );
        echo "\n\n";

        if ($descripcion !== '') {
            Animaciones::mostrarTextoAnimado(
                $descripcion,
                15000,
                ConsolaUI::COLOR_AZUL_CLARO,
                false
            );
            echo "\n\n";
        }

        if ($dibujarMarco) {
            echo ConsolaUI::marcoSuperior($ancho) . "\n";
            echo ConsolaUI::lineaVacia($ancho) . "\n";
        }
        flush();
    }

    /**
     * Finaliza el dibujo de una vista tras la transicion de entrada.
     * Dibuja el separador y deja lista el area de contenido.
     */
    public static function finalizarEntrada(string $contenidoAdicional = '', int $ancho = 0): void
    {
        $ancho = $ancho ?: self::ANCHO;
        echo ConsolaUI::separador($ancho) . "\n";
        echo ConsolaUI::lineaVacia($ancho) . "\n";

        if ($contenidoAdicional !== '') {
            echo $contenidoAdicional;
        }
        flush();
    }

    // -------------------------------------------------------------------------
    // Transicion de salida (regreso al menu anterior)
    // -------------------------------------------------------------------------

    /**
     * Muestra la animacion de regreso al menu anterior.
     */
    public static function animarRegresoMenu(string $mensaje = 'Regresando al menu anterior...'): void
    {
        echo "\n";
        Animaciones::mostrarTextoAnimado(
            $mensaje,
            20000,
            ConsolaUI::COLOR_AZUL_CLARO
        );

        if (ConsolaUI::usarAnimaciones()) {
            for ($i = 0; $i < 3; $i++) {
                echo ConsolaUI::color('.', ConsolaUI::COLOR_AZUL_INTENSO);
                flush();
                usleep(80000);
            }
            echo "\n";
        }
        usleep(100000);
    }

    // -------------------------------------------------------------------------
    // Indicador de carga
    // -------------------------------------------------------------------------

    /**
     * Muestra un indicador animado de espera para operaciones lentas.
     */
    public static function mostrarIndicadorCarga(string $mensaje, int $puntos = 3): void
    {
        echo ConsolaUI::color('  ', '') . Colores::advertencia($mensaje);
        flush();

        if (ConsolaUI::usarAnimaciones()) {
            for ($i = 0; $i < $puntos; $i++) {
                echo ConsolaUI::color('.', ConsolaUI::COLOR_AMARILLO);
                flush();
                usleep(100000);
            }
        } else {
            echo str_repeat('.', $puntos);
        }
        echo "\n";
        flush();
    }

    // -------------------------------------------------------------------------
    // Confirmacion de operacion
    // -------------------------------------------------------------------------

    /**
     * Muestra una confirmacion visual breve tras una operacion exitosa.
     */
    public static function animarConfirmacion(string $mensaje): void
    {
        echo "\n";
        ConsolaUI::mostrarExito($mensaje);
        echo "\n";
        ConsolaUI::pausarEspera();
    }

    /**
     * Muestra un mensaje de error y espera confirmacion del usuario.
     */
    public static function animarError(string $mensaje): void
    {
        echo "\n";
        ConsolaUI::mostrarError($mensaje);
        echo "\n";
        ConsolaUI::pausarEspera();
    }

    // -------------------------------------------------------------------------
    // Transicion de salida del sistema
    // -------------------------------------------------------------------------

    /**
     * Muestra la animacion de cierre al salir del sistema.
     * Restablece los colores de la terminal al finalizar.
     */
    public static function animarSalidaSistema(): void
    {
        ConsolaUI::limpiarPantalla();
        echo "\n";
        Animaciones::mostrarTextoAnimado(
            'Cerrando SGET-CLI. Hasta pronto.',
            20000,
            ConsolaUI::COLOR_AZUL_CLARO
        );
        echo "\n";

        if (ConsolaUI::usarAnimaciones()) {
            usleep(400000);
        }

        // Restablecer colores de la terminal
        echo ConsolaUI::COLOR_RESET;
        echo "\nGracias por utilizar SGET-CLI.\n";
        flush();
    }

    /**
     * Muestra indicador animado al abrir una opcion del menu.
     */
    public static function indicadorOpcion(string $nombreOperacion): void
    {
        echo "\n";
        $texto = '[ SGET ] ' . $nombreOperacion . '...';
        Animaciones::mostrarTextoAnimado(
            $texto,
            15000,
            ConsolaUI::COLOR_AZUL_CLARO
        );
        usleep(300000);
    }
}
