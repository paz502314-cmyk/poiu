<?php
/**
 * modules/consola/ConsolaUI.php
 * -----------------------------------------------------------------------------
 * ConsolaUI - Componentes visuales para la interfaz de consola de SGET-CLI.
 * Marcos, encabezados, tablas, pies de pantalla y formato visual.
 *
 * Usa Colores.php para la paleta azul y blanca.
 * -----------------------------------------------------------------------------
 */
declare(strict_types=1);

require_once __DIR__ . '/Colores.php';
require_once __DIR__ . '/EntradaSegura.php';

/**
 * Clase utilitaria para renderizar la interfaz de consola de SGET-CLI.
 * Todos los metodos son estaticos.
 */
class ConsolaUI
{
    // Modos de presentacion (delegados a Colores)
    const MODO_NORMAL    = Colores::MODO_NORMAL;
    const MODO_RAPIDO    = Colores::MODO_RAPIDO;
    const MODO_COMPATIBLE = Colores::MODO_COMPATIBLE;

    // Aliases de colores para compatibilidad con codigo existente
    const COLOR_RESET       = Colores::COLOR_RESET;
    const COLOR_BOLD        = Colores::COLOR_BOLD;
    const COLOR_DIM         = Colores::COLOR_DIM;
    const COLOR_GRIS        = Colores::COLOR_GRIS;
    const COLOR_ROJO        = Colores::COLOR_ROJO;
    const COLOR_VERDE       = Colores::COLOR_VERDE;
    const COLOR_AMARILLO    = Colores::COLOR_AMARILLO;
    const COLOR_AZUL        = Colores::COLOR_AZUL;
    const COLOR_CIAN        = Colores::COLOR_CIAN;
    const COLOR_BLANCO      = Colores::COLOR_BLANCO;
    const COLOR_AZUL_INTENSO    = Colores::COLOR_AZUL_INTENSO;
    const COLOR_AZUL_CLARO      = Colores::COLOR_AZUL_CLARO;
    const COLOR_BLANCO_BRILLANTE = Colores::COLOR_BLANCO_BRILLANTE;

    // =========================================================================
    // Estado
    // =========================================================================
    private static int $anchoMarco = 64;
    private static bool $consolaPreparada = false;

    // =========================================================================
    // Configuracion
    // =========================================================================

    public static function esWindows(): bool
    {
        return Colores::esWindows();
    }

    /** Configura UTF-8 y soporte ANSI antes de imprimir en Windows. */
    public static function prepararConsola(): void
    {
        if (self::$consolaPreparada) {
            return;
        }

        if (PHP_OS_FAMILY === 'Windows') {
            @system('chcp 65001 > nul');
            if (function_exists('sapi_windows_cp_set')) {
                @sapi_windows_cp_set(65001);
            }
            if (function_exists('sapi_windows_vt100_support')) {
                @sapi_windows_vt100_support(STDOUT, true);
            }
        }

        self::$consolaPreparada = true;
    }

    public static function setAnchoMarco(int $ancho): void
    {
        self::$anchoMarco = max(40, min(120, $ancho));
    }

    public static function getAnchoMarco(): int
    {
        return self::$anchoMarco;
    }

    public static function setModoPresentacion(string $modo): void
    {
        Colores::setModoPresentacion($modo);
    }

    public static function getModoPresentacion(): string
    {
        return Colores::getModoPresentacion();
    }

    public static function usarColores(): bool
    {
        return Colores::coloresHabilitados();
    }

    public static function usarAnimaciones(): bool
    {
        return Colores::animacionesHabilitadas();
    }

    public static function soportaColor(): bool
    {
        return Colores::soportaColor();
    }

    public static function deshabilitarColor(): void
    {
        Colores::deshabilitarColor();
    }

    // =========================================================================
    // Utilidades de color y longitud (delegadas a Colores)
    // =========================================================================

    public static function color(string $texto, string $codigoColor): string
    {
        return Colores::aplicar($texto, $codigoColor);
    }

    public static function limpiarCodigoColor(string $texto): string
    {
        return Colores::limpiarCodigoColor($texto);
    }

    public static function longitudReal(string $texto): int
    {
        return Colores::longitudReal($texto);
    }

    /** Recorta por columnas visibles sin partir caracteres UTF-8. */
    public static function recortarTexto(string $texto, int $ancho): string
    {
        if ($ancho <= 0) {
            return '';
        }
        if (function_exists('mb_strimwidth')) {
            return mb_strimwidth($texto, 0, $ancho, '', 'UTF-8');
        }

        $caracteres = preg_split('//u', $texto, -1, PREG_SPLIT_NO_EMPTY);
        if (!is_array($caracteres)) {
            return substr($texto, 0, $ancho);
        }

        $resultado = '';
        foreach ($caracteres as $caracter) {
            if (self::longitudReal($resultado . $caracter) > $ancho) {
                break;
            }
            $resultado .= $caracter;
        }
        return $resultado;
    }

    public static function rellenar(
        string $texto,
        int $ancho,
        string $relleno = ' ',
        string $alineacion = 'izq'
    ): string {
        $real = self::longitudReal($texto);
        if ($real >= $ancho) {
            return $texto;
        }

        $diferencia = $ancho - $real;

        switch ($alineacion) {
            case 'der':
                return str_repeat($relleno, $diferencia) . $texto;
            case 'centro':
                $izq = (int) floor($diferencia / 2);
                $der = $diferencia - $izq;
                return str_repeat($relleno, $izq) . $texto . str_repeat($relleno, $der);
            default:
                return $texto . str_repeat($relleno, $diferencia);
        }
    }

    // =========================================================================
    // Marco de consola
    // =========================================================================

    public static function marcoSuperior(int $ancho = 0): string
    {
        $ancho = $ancho ?: self::$anchoMarco;
        $linea = '┌' . str_repeat('─', $ancho - 2) . '┐';
        return Colores::aplicar($linea, Colores::COLOR_GRIS);
    }

    public static function marcoInferior(int $ancho = 0): string
    {
        $ancho = $ancho ?: self::$anchoMarco;
        $linea = '└' . str_repeat('─', $ancho - 2) . '┘';
        return Colores::aplicar($linea, Colores::COLOR_GRIS);
    }

    public static function separador(int $ancho = 0): string
    {
        $ancho = $ancho ?: self::$anchoMarco;
        $linea = '├' . str_repeat('─', $ancho - 2) . '┤';
        return Colores::aplicar($linea, Colores::COLOR_GRIS);
    }

    public static function lineaVacia(int $ancho = 0): string
    {
        $ancho = $ancho ?: self::$anchoMarco;
        return Colores::aplicar('│', Colores::COLOR_GRIS)
            . str_repeat(' ', $ancho - 2)
            . Colores::aplicar('│', Colores::COLOR_GRIS);
    }

    /**
     * Renderiza una linea de contenido dentro del marco.
     */
    public static function lineaContenido(
        string $contenido,
        int $ancho = 0,
        string $colorTexto = Colores::COLOR_BLANCO,
        string $alineacion = 'izq'
    ): string {
        $ancho = $ancho ?: self::$anchoMarco;
        $relleno = $ancho - 2 - self::longitudReal($contenido);
        if ($relleno < 0) {
            $relleno = 0;
        }

        $borde = Colores::aplicar('│', Colores::COLOR_GRIS);
        $reset = Colores::restablecer();
        switch ($alineacion) {
            case 'der':
                $texto = str_repeat(' ', $relleno) . $contenido;
                break;
            case 'centro':
                $izq = (int) floor($relleno / 2);
                $der = $relleno - $izq;
                $texto = str_repeat(' ', $izq) . $contenido . str_repeat(' ', $der);
                break;
            default:
                $texto = $contenido . str_repeat(' ', $relleno);
        }

        $textoColor = Colores::aplicar($texto, $colorTexto);
        return $borde . $reset . $textoColor . $reset . $borde . $reset;
    }

    // =========================================================================
    // Tablas (para consultas y listados)
    // =========================================================================

    /**
     * Dibuja una fila de encabezado de tabla con titulo en azul intenso.
     */
    public static function tablaEncabezado(array $columnas, int $ancho = 0): string
    {
        $ancho = $ancho ?: self::$anchoMarco;
        $numCols = count($columnas);
        $anchoCol = (int) floor(($ancho - 2 - ($numCols + 1)) / $numCols);
        if ($anchoCol < 1) {
            $anchoCol = 1;
        }

        $celdas = [];
        foreach ($columnas as $col) {
            $texto = Colores::tituloModulo(self::recortarTexto((string) $col, $anchoCol));
            $celdas[] = self::rellenar($texto, $anchoCol, ' ', 'izq');
        }

        $linea = '│ ' . implode(' │ ', $celdas) . ' │';
        $real = self::longitudReal($linea);
        if ($real < $ancho) {
            $linea .= str_repeat(' ', $ancho - $real);
        }

        return Colores::aplicar('│', Colores::COLOR_GRIS) . Colores::restablecer()
            . ' ' . $linea . ' '
            . Colores::aplicar('│', Colores::COLOR_GRIS);
    }

    /**
     * Dibuja una fila de datos de tabla en blanco normal.
     */
    public static function tablaFila(array $valores, int $ancho = 0): string
    {
        $ancho = $ancho ?: self::$anchoMarco;
        $numCols = count($valores);
        $anchoCol = (int) floor(($ancho - 2 - ($numCols + 1)) / $numCols);
        if ($anchoCol < 1) {
            $anchoCol = 1;
        }

        $celdas = [];
        foreach ($valores as $val) {
            $texto = Colores::texto(self::recortarTexto((string) $val, $anchoCol));
            $celdas[] = self::rellenar($texto, $anchoCol, ' ', 'izq');
        }

        $linea = '│ ' . implode(' │ ', $celdas) . ' │';
        $real = self::longitudReal($linea);
        if ($real < $ancho) {
            $linea .= str_repeat(' ', $ancho - $real);
        }

        return Colores::aplicar('│', Colores::COLOR_GRIS) . Colores::restablecer()
            . ' ' . $linea . ' '
            . Colores::aplicar('│', Colores::COLOR_GRIS);
    }

    /**
     * Dibuja una linea separadora de tabla.
     */
    public static function tablaSeparador(int $ancho = 0): string
    {
        return self::separador($ancho);
    }

    // =========================================================================
    // Encabezados de pantalla
    // =========================================================================

    /**
     * Muestra el encabezado principal de SGET (nombre + subtitulo).
     */
    public static function mostrarEncabezado(
        string $titulo = 'SGET',
        string $subtitulo = 'Sistema de Gestion de Transporte',
        int $ancho = 0
    ): void {
        $ancho = $ancho ?: self::$anchoMarco;

        echo self::marcoSuperior($ancho) . "\n";
        echo self::lineaVacia($ancho) . "\n";

        $letras = str_split($titulo);
        $nombreEspaciado = implode('  ', $letras);
        echo self::lineaContenido(
            $nombreEspaciado,
            $ancho,
            Colores::COLOR_CIAN,
            'centro'
        ) . "\n";

        echo self::lineaVacia($ancho) . "\n";

        echo self::lineaContenido(
            $subtitulo,
            $ancho,
            Colores::COLOR_AZUL_CLARO,
            'centro'
        ) . "\n";

        echo self::lineaVacia($ancho) . "\n";
        echo self::separador($ancho) . "\n";
        echo self::lineaVacia($ancho) . "\n";
    }

    /** Dibuja el banner principal de SGET dentro de una caja Unicode. */
    public static function mostrarBanner(
        string $titulo = 'SGET',
        string $subtitulo = 'Sistema de Gestión de Transporte',
        int $ancho = 0
    ): void {
        $ancho = $ancho ?: self::$anchoMarco;
        self::limpiarPantalla();
        echo self::marcoSuperior($ancho) . "\n";
        echo self::lineaVacia($ancho) . "\n";
        echo self::lineaContenido($titulo, $ancho, Colores::COLOR_CIAN, 'centro') . "\n";
        echo self::lineaVacia($ancho) . "\n";
        echo self::lineaContenido($subtitulo, $ancho, Colores::COLOR_DIM, 'centro') . "\n";
        echo self::lineaVacia($ancho) . "\n";
        echo self::marcoInferior($ancho) . "\n";
        flush();
    }

    /**
     * Muestra el encabezado de un modulo interno.
     */
    public static function mostrarTituloModulo(
        string $tituloModulo,
        string $descripcion = '',
        int $ancho = 0
    ): void {
        $ancho = $ancho ?: self::$anchoMarco;

        echo self::marcoSuperior($ancho) . "\n";
        echo self::lineaVacia($ancho) . "\n";

        echo self::lineaContenido(
            $tituloModulo,
            $ancho,
            Colores::COLOR_CIAN,
            'centro'
        ) . "\n";

        echo self::lineaVacia($ancho) . "\n";

        if ($descripcion !== '') {
            echo self::lineaContenido(
                $descripcion,
                $ancho,
                Colores::COLOR_AZUL_CLARO,
                'centro'
            ) . "\n";
            echo self::lineaVacia($ancho) . "\n";
        }

        echo self::separador($ancho) . "\n";
        echo self::lineaVacia($ancho) . "\n";
    }

    // =========================================================================
    // Mensajes de estado
    // =========================================================================

    public static function mostrarEstadoConexion(
        bool $conectado,
        string $mensaje = '',
        int $ancho = 0
    ): void {
        $ancho = $ancho ?: self::$anchoMarco;

        if ($conectado) {
            $indicador = Colores::exito('[OK]');
            $texto = $indicador . ' ' . Colores::texto($mensaje ?: 'Conexion con la base de datos establecida.');
        } else {
            $indicador = Colores::error('[ERROR]');
            $texto = $indicador . ' ' . Colores::texto($mensaje ?: 'No se pudo conectar con la base de datos.');
        }

        echo self::lineaContenido($texto, $ancho, Colores::COLOR_BLANCO) . "\n";
        echo self::lineaVacia($ancho) . "\n";
    }

    public static function mostrarExito(string $mensaje, int $ancho = 0): void
    {
        $ancho = $ancho ?: self::$anchoMarco;
        $texto = Colores::exito('[OK]') . ' ' . Colores::texto($mensaje);
        echo self::lineaContenido($texto, $ancho, Colores::COLOR_BLANCO) . "\n";
    }

    public static function mostrarError(string $mensaje, int $ancho = 0): void
    {
        $ancho = $ancho ?: self::$anchoMarco;
        $texto = Colores::error('[ERROR]') . ' ' . Colores::texto($mensaje);
        echo self::lineaContenido($texto, $ancho, Colores::COLOR_BLANCO) . "\n";
    }

    public static function mostrarInfo(string $mensaje, int $ancho = 0): void
    {
        $ancho = $ancho ?: self::$anchoMarco;
        $texto = Colores::informacion('[INFO]') . ' ' . Colores::texto($mensaje);
        echo self::lineaContenido($texto, $ancho, Colores::COLOR_BLANCO) . "\n";
    }

    public static function mostrarAdvertencia(string $mensaje, int $ancho = 0): void
    {
        $ancho = $ancho ?: self::$anchoMarco;
        $texto = Colores::advertencia('[AVISO]') . ' ' . Colores::texto($mensaje);
        echo self::lineaContenido($texto, $ancho, Colores::COLOR_BLANCO) . "\n";
    }

    // =========================================================================
    // Menus
    // =========================================================================

    public static function mostrarMenuPrincipal(int $ancho = 0): void
    {
        $ancho = $ancho ?: self::$anchoMarco;

        echo self::lineaContenido(
            'MENU PRINCIPAL',
            $ancho,
            Colores::COLOR_AZUL_INTENSO,
            'centro'
        ) . "\n";
        echo self::lineaVacia($ancho) . "\n";

        $opcion1 = Colores::aplicar('1.', Colores::COLOR_AZUL_INTENSO)
            . ' ' . Colores::texto('Iniciar sesion');
        echo self::lineaContenido($opcion1, $ancho, Colores::COLOR_BLANCO) . "\n";

        $opcion0 = Colores::aplicar('0.', Colores::COLOR_AZUL_INTENSO)
            . ' ' . Colores::texto('Salir del sistema');
        echo self::lineaContenido($opcion0, $ancho, Colores::COLOR_BLANCO) . "\n";

        echo self::lineaVacia($ancho) . "\n";
        echo self::marcoInferior($ancho) . "\n";
    }

    public static function mostrarMenu(array $opciones, string $tituloMenu = 'OPCIONES', int $ancho = 0): void
    {
        $ancho = $ancho ?: self::$anchoMarco;

        echo self::lineaContenido(
            $tituloMenu,
            $ancho,
            Colores::COLOR_AZUL_INTENSO,
            'centro'
        ) . "\n";
        echo self::lineaVacia($ancho) . "\n";

        foreach ($opciones as $clave => $texto) {
            $claveColor = Colores::aplicar($clave . '.', Colores::COLOR_AZUL_INTENSO);
            $textoColor = Colores::texto($texto);
            echo self::lineaContenido($claveColor . ' ' . $textoColor, $ancho, Colores::COLOR_BLANCO) . "\n";
        }

        echo self::lineaVacia($ancho) . "\n";
        echo self::marcoInferior($ancho) . "\n";
    }

    // =========================================================================
    // Pie de pantalla y navegacion
    // =========================================================================

    public static function mostrarPie(string $version = 'v1.0.0', string $entorno = 'Desarrollo', int $ancho = 0): void
    {
        $ancho = $ancho ?: self::$anchoMarco;

        $texto = Colores::texto('SGET-CLI ')
            . Colores::informacion($version)
            . '  |  Entorno: '
            . Colores::informacion($entorno)
            . '  |  PHP CLI';

        echo self::lineaContenido($texto, $ancho, Colores::COLOR_DIM) . "\n";
    }

    public static function mostrarNavegacion(string $opcion = '[0] Regresar', string $accion = 'al menu anterior', int $ancho = 0): void
    {
        $ancho = $ancho ?: self::$anchoMarco;
        $texto = Colores::aplicar($opcion, Colores::COLOR_AZUL_INTENSO)
            . ' ' . Colores::texto($accion);
        echo self::lineaContenido($texto, $ancho, Colores::COLOR_BLANCO) . "\n";
    }

    // =========================================================================
    // Utilidades de pantalla
    // =========================================================================

    public static function limpiarPantalla(): void
    {
        if (PHP_OS_FAMILY === 'Windows') {
            $soportaVT100 = function_exists('sapi_windows_vt100_support')
                && @sapi_windows_vt100_support(STDOUT, true);

            $consolaInteractiva = !function_exists('stream_isatty')
                || @stream_isatty(STDOUT);

            if ($consolaInteractiva) {
                // Limpia tambien el buffer de CMD/Windows Terminal para que
                // no queden vistas anteriores al entrar a otro modulo.
                if ($soportaVT100) {
                    echo "\033[3J\033[2J\033[H";
                }
                @system('cls');
                flush();
                return;
            }
        }

        // CSI 3 J elimina el historial visible en terminales compatibles.
        echo "\033[3J\033[2J\033[H";
        flush();
    }

    public static function mensajeTransicion(string $mensaje, string $color = Colores::COLOR_AZUL_CLARO): void
    {
        echo Colores::aplicar($mensaje, $color) . "\n";
    }

    public static function pausarEspera(string $mensaje = 'Presiona ENTER para continuar...'): void
    {
        while (true) {
            echo "\n" . Colores::informacion($mensaje) . " ";
            $entrada = EntradaSegura::leerEntrada('');
            return;
        }
    }
}
