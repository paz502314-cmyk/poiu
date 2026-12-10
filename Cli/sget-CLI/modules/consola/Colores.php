<?php
/**
 * modules/consola/Colores.php
 * -----------------------------------------------------------------------------
 * Colores - Paleta centralizada de colores ANSI para SGET-CLI.
 *
 * Azul y blanco dominan la interfaz. Verde, rojo y amarillo se usan
 * exclusivamente como indicadores semánticos (exito, error, advertencia).
 *
 * Compatible con Windows Terminal y CMD moderno.
 * -----------------------------------------------------------------------------
 */
declare(strict_types=1);

/**
 * Clase central para la gestion de colores ANSI en consola.
 * Proporciona constantes de color y funciones de ayuda para aplicar estilo.
 */
class Colores
{
    // =========================================================================
    // Modos de presentacion
    // =========================================================================
    const MODO_NORMAL    = 'normal';    // Colores + animaciones
    const MODO_RAPIDO    = 'rapido';    // Colores, animaciones reducidas
    const MODO_COMPATIBLE = 'compatible'; // Sin colores ni animaciones

    // =========================================================================
    // Secuencias ANSI de color
    // =========================================================================
    const COLOR_RESET       = "\033[0m";
    const COLOR_BOLD        = "\033[1m";
    const COLOR_DIM         = "\033[90m";
    const COLOR_GRIS        = "\033[90m";

    // Colores base
    const COLOR_ROJO        = "\033[31m";
    const COLOR_VERDE       = "\033[32m";
    const COLOR_AMARILLO    = "\033[33m";
    const COLOR_AZUL        = "\033[34m";      // Azul oscuro: marcos, encabezados
    const COLOR_CIAN        = "\033[36m";      // Azul claro: informacion secundaria
    const COLOR_BLANCO      = "\033[37m";      // Blanco normal: contenido

    // Colores intensos / brillantes
    const COLOR_AZUL_INTENSO    = "\033[1;34m"; // Títulos destacados
    const COLOR_AZUL_CLARO      = "\033[1;36m"; // Azul claro brillante
    const COLOR_BLANCO_BRILLANTE = "\033[1;37m"; // Nombre SGET, titulos principales

    // =========================================================================
    // Estado
    // =========================================================================
    private static ?bool $soportaColor = null;
    private static string $modoPresentacion = self::MODO_NORMAL;

    // =========================================================================
    // Configuracion
    // =========================================================================

    public static function esWindows(): bool
    {
        return strtoupper(substr(PHP_OS, 0, 3)) === 'WIN';
    }

    public static function setModoPresentacion(string $modo): void
    {
        if (!in_array($modo, [self::MODO_NORMAL, self::MODO_RAPIDO, self::MODO_COMPATIBLE], true)) {
            $modo = self::MODO_NORMAL;
        }
        self::$modoPresentacion = $modo;
    }

    public static function getModoPresentacion(): string
    {
        return self::$modoPresentacion;
    }

    public static function coloresHabilitados(): bool
    {
        return self::$modoPresentacion !== self::MODO_COMPATIBLE && self::soportaColor();
    }

    public static function animacionesHabilitadas(): bool
    {
        return self::$modoPresentacion !== self::MODO_COMPATIBLE;
    }

    /**
     * Detecta si la terminal actual soporta colores ANSI.
     */
    public static function soportaColor(): bool
    {
        if (self::$soportaColor !== null) {
            return self::$soportaColor;
        }

        if (self::esWindows()) {
            self::$soportaColor = (bool) getenv('ConEmuANSI')
                || (bool) getenv('ANSICON')
                || (strpos((string) getenv('TERM'), 'xterm') !== false)
                || php_sapi_name() === 'cli';
            self::$soportaColor = true; // Asumimos soporte ANSI en Windows moderno
        } else {
            self::$soportaColor = function_exists('posix_isatty')
                && @posix_isatty(STDOUT);
        }

        return self::$soportaColor;
    }

    public static function deshabilitarColor(): void
    {
        self::$soportaColor = false;
    }

    // =========================================================================
    // Funciones de ayuda para aplicar color
    // =========================================================================

    /**
     * Aplica un codigo de color a un texto si los colores estan habilitados.
     */
    public static function aplicar(string $texto, string $codigoColor): string
    {
        if (!self::coloresHabilitados()) {
            return $texto;
        }
        return $codigoColor . $texto . self::COLOR_RESET;
    }

    /**
     * Devuelve el codigo de restablecimiento de color.
     */
    public static function restablecer(): string
    {
        return self::coloresHabilitados() ? self::COLOR_RESET : '';
    }

    // -------------------------------------------------------------------------
    // Funciones semanticas segun la paleta obligatoria
    // -------------------------------------------------------------------------

    /**
     * Títulos principales y nombre SGET (blanco brillante).
     */
    public static function titulo(string $texto): string
    {
        return self::aplicar($texto, self::COLOR_BLANCO_BRILLANTE);
    }

    /**
     * Texto normal de contenido, formularios, tablas (blanco normal).
     */
    public static function texto(string $texto): string
    {
        return self::aplicar($texto, self::COLOR_BLANCO);
    }

    /**
     * Información secundaria, subtítulos (azul claro).
     */
    public static function informacion(string $texto): string
    {
        return self::aplicar($texto, self::COLOR_AZUL_CLARO);
    }

    /** Color destinado a prompts y campos de entrada. */
    public static function prompt(string $texto): string
    {
        return self::aplicar($texto, self::COLOR_CIAN);
    }

    /**
     * Títulos de módulos, opciones activas, elementos destacados (azul intenso).
     */
    public static function tituloModulo(string $texto): string
    {
        return self::aplicar($texto, self::COLOR_AZUL_INTENSO);
    }

    /**
     * Marcos, encabezados y secciones principales (azul oscuro).
     */
    public static function marco(string $texto): string
    {
        return self::aplicar($texto, self::COLOR_AZUL);
    }

    /**
     * Confirmaciones de operaciones exitosas (verde).
     */
    public static function exito(string $texto): string
    {
        return self::aplicar($texto, self::COLOR_VERDE);
    }

    /**
     * Errores reales y operaciones fallidas (rojo).
     */
    public static function error(string $texto): string
    {
        return self::aplicar($texto, self::COLOR_ROJO);
    }

    /**
     * Advertencias y confirmaciones pendientes (amarillo).
     */
    public static function advertencia(string $texto): string
    {
        return self::aplicar($texto, self::COLOR_AMARILLO);
    }

    /**
     * Elimina secuencias ANSI de una cadena para calcular su longitud real.
     */
    public static function limpiarCodigoColor(string $texto): string
    {
        return preg_replace('/\033\[[0-9;]*m/', '', $texto);
    }

    /**
     * Devuelve la longitud real (visible) de una cadena, ignorando codigos ANSI.
     */
    public static function longitudReal(string $texto): int
    {
        $textoVisible = self::limpiarCodigoColor($texto);
        if (function_exists('mb_strwidth')) {
            return mb_strwidth($textoVisible, 'UTF-8');
        }

        $caracteres = preg_split('//u', $textoVisible, -1, PREG_SPLIT_NO_EMPTY);
        return is_array($caracteres) ? count($caracteres) : strlen($textoVisible);
    }
}
