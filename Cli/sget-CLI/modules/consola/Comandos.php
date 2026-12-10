<?php
/**
 * modules/consola/Comandos.php
 * -----------------------------------------------------------------------------
 * Comandos - Sistema de comandos inteligentes globales para SGET-CLI.
 *
 * Procesa entradas de texto del usuario y las traduce en acciones del sistema.
 * Los comandos funcionan en todas las vistas y respetan el estado de
 * autenticación.
 * -----------------------------------------------------------------------------
 */
declare(strict_types=1);


/**
 * Clase central para el reconocimiento y procesamiento de comandos.
 * Todos los métodos son estáticos y no mantienen estado persistente
 * entre ejecuciones del script (CLI).
 */
class Comandos
{
    // =========================================================================
    // Constantes de acción (valor de retorno al procesar un comando)
    // =========================================================================
    const ACCION_NORMAL      = 'normal';     // Entrada normal (número o dato)
    const ACCION_SALIR       = 'salir';      // Salir del sistema
    const ACCION_CANCELAR    = 'cancelar';   // Cancelar operación actual
    const ACCION_VOLVER      = 'volver';     // Regresar a vista anterior
    const ACCION_MENU        = 'menu';       // Regresar al menú principal
    const ACCION_LIMPIAR     = 'limpiar';    // Limpiar pantalla
    const ACCION_COMANDOS    = 'comandos';   # Mostrar lista de comandos
    const ACCION_AYUDA       = 'ayuda';      # Mostrar instrucciones de uso
    const ACCION_INICIO      = 'inicio';     # Regresar a pantalla de bienvenida
    const ACCION_BUSCAR      = 'buscar';     # Buscar viajes (solo vistas autenticadas)

    // =========================================================================
    // Definición de comandos disponibles
    // =========================================================================

    /**
     * Retorna la lista completa de comandos con su descripción y ejemplo.
     *
     * @param bool $autenticado Si el usuario está autenticado
     * @return array Estructura [comando => ['desc' => '', 'ejemplo' => '', 'vistas' => []]]
     */
    public static function obtenerListaComandos(bool $autenticado = false): array
    {
        $comandos = [
            'salir' => [
                'desc' => 'Cerrar la sesión y salir del sistema de forma controlada.',
                'ejemplo' => 'salir',
                'vistas' => ['todas'],
            ],
            'cancelar' => [
                'desc' => 'Cancelar la operación actual y regresar al menú correspondiente.',
                'ejemplo' => 'cancelar',
                'vistas' => ['todas'],
            ],
            'volver' => [
                'desc' => 'Regresar a la vista anterior.',
                'ejemplo' => 'volver',
                'vistas' => ['modulos secundarios'],
            ],
            'menu' => [
                'desc' => 'Regresar al menú principal del usuario autenticado.',
                'ejemplo' => 'menu',
                'vistas' => ['modulos secundarios'],
            ],
            'limpiar' => [
                'desc' => 'Limpiar la pantalla de la terminal.',
                'ejemplo' => 'limpiar',
                'vistas' => ['todas'],
            ],
            'comandos' => [
                'desc' => 'Mostrar la lista de comandos disponibles.',
                'ejemplo' => 'comandos',
                'vistas' => ['todas'],
            ],
            'ayuda' => [
                'desc' => 'Mostrar instrucciones de uso del sistema.',
                'ejemplo' => 'ayuda',
                'vistas' => ['todas'],
            ],
        ];

        if ($autenticado) {
            $comandos['buscar'] = [
                'desc' => 'Buscar viajes por nombre, ruta, conductor, placa o estado.',
                'ejemplo' => 'buscar',
                'vistas' => ['autenticado'],
            ];
            $comandos['inicio'] = [
                'desc' => 'Regresar a la pantalla de bienvenida.',
                'ejemplo' => 'inicio',
                'vistas' => ['autenticado'],
            ];
        }

        return $comandos;
    }

    // =========================================================================
    // Procesamiento de entrada
    // =========================================================================

    /**
     * Procesa una entrada de usuario y determina si es un comando o una entrada normal.
     *
     * @param string $entrada Texto escrito por el usuario
     * @param bool   $autenticado Si el usuario está autenticado
     * @return array ['tipo' => 'comando'|'normal', 'valor' => string|null]
     */
    public static function procesarEntrada(string $entrada, bool $autenticado = false): array
    {
        $normalizada = strtolower(trim($entrada));

        if ($normalizada === '') {
            return ['tipo' => 'normal', 'valor' => null];
        }

        $comandos = self::obtenerListaComandos($autenticado);

        if (array_key_exists($normalizada, $comandos)) {
            return ['tipo' => 'comando', 'valor' => $normalizada];
        }

        return ['tipo' => 'normal', 'valor' => $entrada];
    }

    /**
     * Determina si una entrada es un comando reconocido.
     *
     * @param string $entrada
     * @param bool   $autenticado
     * @return bool
     */
    public static function esComando(string $entrada, bool $autenticado = false): bool
    {
        $resultado = self::procesarEntrada($entrada, $autenticado);
        return $resultado['tipo'] === 'comando';
    }

    // =========================================================================
    // Visualización de ayuda
    // =========================================================================

    /**
     * Muestra la lista de comandos disponibles de forma organizada.
     *
     * @param bool $autenticado Si el usuario está autenticado
     * @param int  $ancho       Ancho de consola para formato
     */
    public static function mostrarAyuda(bool $autenticado = false, int $ancho = 64): void
    {
        $comandos = self::obtenerListaComandos($autenticado);

        echo "\n";
        echo str_repeat('─', $ancho) . "\n";
        echo '  COMANDOS DISPONIBLES — SGET-CLI' . "\n";
        echo str_repeat('─', $ancho) . "\n";
        echo "\n";

        foreach ($comandos as $comando => $info) {
            echo '  ' . str_pad('`' . $comando . '`', 18) . ': ' . $info['desc'] . "\n";
            echo '         Ejemplo: ' . $info['ejemplo'] . "\n";
        }

        echo "\n";
        echo str_repeat('─', $ancho) . "\n";
        echo "\n";
    }

    /**
     * Muestra instrucciones generales de uso.
     *
     * @param int $ancho
     */
    public static function mostrarInstrucciones(int $ancho = 64): void
    {
        echo "\n";
        echo str_repeat('─', $ancho) . "\n";
        echo '  AYUDA — SGET-CLI' . "\n";
        echo str_repeat('─', $ancho) . "\n";
        echo "\n";
        echo '  Instrucciones de uso:' . "\n";
        echo '  1. Use los números del menú o escriba comandos de texto.' . "\n";
        echo '  2. Escriba `comandos` para ver la lista completa de comandos.' . "\n";
        echo '  3. Escriba `ayuda` para ver estas instrucciones.' . "\n";
        echo '  4. Escriba `salir` en cualquier momento para cerrar el sistema.' . "\n";
        echo '  5. Escriba `limpiar` para limpiar la pantalla.' . "\n";
        echo "\n";
        echo '  Los comandos no distinguen mayúsculas ni minúsculas.' . "\n";
        echo '  Ignora espacios al inicio o al final de la entrada.' . "\n";
        echo "\n";
        echo str_repeat('─', $ancho) . "\n";
        echo "\n";
    }

    // =========================================================================
    // Ejecución de acciones de comando
    // =========================================================================

    /**
     * Ejecuta la acción asociada a un comando.
     *
     * @param string $accion Constante de acción (ACCION_*)
     * @param bool   $autenticado Si el usuario está autenticado
     * @return string|null Nueva acción de navegación o null para continuar
     */
    public static function ejecutarAccion(string $accion, bool $autenticado = false): ?string
    {
        switch ($accion) {
            case self::ACCION_SALIR:
                return 'salir_sistema';

            case self::ACCION_CANCELAR:
                return 'cancelar_operacion';

            case self::ACCION_VOLVER:
                return 'volver_vista_anterior';

            case self::ACCION_MENU:
                return 'ir_menu_principal';

            case self::ACCION_LIMPIAR:
                return 'limpiar_pantalla';

            case self::ACCION_COMANDOS:
                return 'mostrar_comandos';

            case self::ACCION_AYUDA:
                return 'mostrar_ayuda';

            case self::ACCION_INICIO:
                if ($autenticado) {
                    return 'ir_inicio';
                }
                // Si no está autenticado, `inicio` no tiene efecto especial
                return null;

            case self::ACCION_BUSCAR:
                return 'buscar';

            default:
                return null;
        }
    }
}
