<?php
/**
 * modules/consola/Animaciones.php
 * -----------------------------------------------------------------------------
 * Animaciones - Efectos de terminal para la pantalla de bienvenida de SGET-CLI.
 * Escritura progresiva, barra de carga, indicador de conexión y transiciones.
 * -----------------------------------------------------------------------------
 */
declare(strict_types=1);

/**
 * Clase con animaciones de consola reutilizables.
 * Todos los metodos son estaticos y usan usleep() + flush() para efectos fluidos.
 */
class Animaciones
{
    // Retardos por defecto (microsegundos)
    const RETARDO_ESCRITURA = 25000;  // 25 ms por caracte
    const RETARDO_CARGA     = 15000;  // 15 ms por paso de la barra
    const RETARDO_CONEXION  = 60000;  // 60 ms por punto del indicador

    /**
     * Efecto de escritura: revela un texto caracter por caracter.
     *
     * @param string  $texto   Texto a mostrar
     * @param int     $retardo Retardo entre caracteres en microsegundos
     * @param string  $color   Codigo ANSI de color
     * @param bool    $salto   Agregar salto de linea al final
     */
    public static function mostrarTextoAnimado(
        string $texto,
        int $retardo = self::RETARDO_ESCRITURA,
        string $color = '',
        bool $salto = true
    ): void {
        if (!ConsolaUI::usarAnimaciones()) {
            echo ConsolaUI::color($texto, $color);
            if ($salto) {
                echo "\n";
            }
            return;
        }

        // En modo rapido se acelera el retardo
        if (ConsolaUI::getModoPresentacion() === ConsolaUI::MODO_RAPIDO) {
            $retardo = (int) ($retardo / 4);
        }

        $caracteres = preg_split('//u', $texto, -1, PREG_SPLIT_NO_EMPTY);
        if (!is_array($caracteres)) {
            $caracteres = str_split($texto);
        }
        foreach ($caracteres as $caracter) {
            echo ConsolaUI::color($caracter, $color);
            flush();
            usleep($retardo);
        }
        if ($salto) {
            echo "\n";
        }
        flush();
    }

    /**
     * Barra de progreso animada del 0% al 100%.
     *
     * @param int $pasos    Numero de pasos de la barra
     * @param int $retardo  Retardo entre pasos en microsegundos
     */
    public static function mostrarBarraProgreso(int $pasos = 28, int $retardo = self::RETARDO_CARGA): void
    {
        $pasos = max(1, min(60, $pasos));
        if (ConsolaUI::getModoPresentacion() === ConsolaUI::MODO_RAPIDO) {
            $retardo = (int) ($retardo / 4);
        }

        $prefijo = 'Cargando SGET-CLI';
        $animar = ConsolaUI::usarAnimaciones();
        $primerPaso = $animar ? 0 : $pasos;
        $pausaSetentaRealizada = false;
        for ($paso = $primerPaso; $paso <= $pasos; $paso++) {
            $porcentaje = (int) round(($paso / $pasos) * 100);
            $completados = (int) round(($porcentaje / 100) * $pasos);
            $barra = Colores::aplicar(str_repeat("\u{2588}", $completados), ConsolaUI::COLOR_AZUL_INTENSO)
                . Colores::aplicar(str_repeat("\u{2591}", $pasos - $completados), ConsolaUI::COLOR_GRIS);
            $linea = sprintf(
                '  %s [%s] %s',
                Colores::aplicar($prefijo, ConsolaUI::COLOR_AMARILLO),
                $barra,
                Colores::aplicar(sprintf('%3d%%', $porcentaje), ConsolaUI::COLOR_AMARILLO)
            );
            echo "\r" . $linea;
            flush();

            if ($animar && !$pausaSetentaRealizada && $porcentaje >= 70 && $porcentaje < 100) {
                usleep(500000);
                $pausaSetentaRealizada = true;
            }

            if ($animar && $paso < $pasos) {
                usleep(max(0, $retardo));
            }
        }

        // Borra la fila de progreso al completar el 100% y deja el cursor
        // al inicio de esa misma fila para el siguiente mensaje del flujo.
        $anchoLimpieza = max(ConsolaUI::getAnchoMarco(), ConsolaUI::longitudReal($linea));
        echo "\r" . str_repeat(' ', $anchoLimpieza) . "\r";
        flush();
    }
    /**
     * Indicador animado de conexion: muestra puntos progresivos mientras se verifica.
     *
     * @param string $mensaje Mensaje base (ej. "Conectando a la base de datos")
     * @param int    $puntos  Numero de puntos a mostrar
     * @param int    $retardo Retardo entre puntos
     * @return string La cadena final con los puntos
     */
    public static function indicadorConexion(
        string $mensaje = 'Conectando a la base de datos',
        int $puntos = 3,
        int $retardo = self::RETARDO_CONEXION
    ): string {
        if (!ConsolaUI::usarAnimaciones()) {
            echo $mensaje . str_repeat('.', $puntos) . "\n";
            return $mensaje . str_repeat('.', $puntos);
        }

        if (ConsolaUI::getModoPresentacion() === ConsolaUI::MODO_RAPIDO) {
            $retardo = (int) ($retardo / 4);
        }

        echo $mensaje;
        flush();

        for ($i = 0; $i < $puntos; $i++) {
            echo ConsolaUI::color('.', ConsolaUI::COLOR_AZUL_INTENSO);
            flush();
            usleep($retardo);
        }

        echo "\n";
        flush();

        return $mensaje . str_repeat('.', $puntos);
    }

    /**
     * Muestra un indicador de resultado de conexion (exito o fallo).
     *
     * @param bool   $exitoso  Si la conexion fue exitosa
     * @param string $mensaje  Mensaje a mostrar
     */
    public static function mostrarResultadoConexion(bool $exitoso, string $mensaje = ''): void
    {
        if ($exitoso) {
            $icono = ConsolaUI::color('[OK]', ConsolaUI::COLOR_VERDE);
            $texto = $mensaje ?: 'Conexion con la base de datos establecida.';
            echo ConsolaUI::color('  ', '') . $icono . ' ' . ConsolaUI::color($texto, ConsolaUI::COLOR_BLANCO) . "\n";
        } else {
            $icono = ConsolaUI::color('[ERROR]', ConsolaUI::COLOR_ROJO);
            $texto = $mensaje ?: 'No se pudo conectar con la base de datos.';
            echo ConsolaUI::color('  ', '') . $icono . ' ' . ConsolaUI::color($texto, ConsolaUI::COLOR_BLANCO) . "\n";
        }
        flush();
    }

    /**
     * Animacion progresiva del nombre SGET (letra por letra con retardo).
     */
    public static function animarNombreSget(int $retardo = 120000): void
    {
        if (!ConsolaUI::usarAnimaciones()) {
            echo ConsolaUI::color('S G E T', ConsolaUI::COLOR_BLANCO_BRILLANTE) . "\n";
            return;
        }

        if (ConsolaUI::getModoPresentacion() === ConsolaUI::MODO_RAPIDO) {
            $retardo = (int) ($retardo / 4);
        }

        $nombre = 'SGET';
        $letras = str_split($nombre);
        $espacio = '  ';

        foreach ($letras as $letra) {
            echo ConsolaUI::color($letra . $espacio, ConsolaUI::COLOR_BLANCO_BRILLANTE);
            flush();
            usleep($retardo);
        }

        echo "\n";
        flush();
    }

    /**
     * Transicion breve al entrar en un modulo.
     */
    public static function transicionModulo(string $nombreModulo): void
    {
        if (!ConsolaUI::usarAnimaciones()) {
            echo ConsolaUI::color('Accediendo a ' . $nombreModulo . '...', ConsolaUI::COLOR_AZUL_CLARO) . "\n";
            return;
        }

        $retardo = ConsolaUI::getModoPresentacion() === ConsolaUI::MODO_RAPIDO ? 5000 : 10000;
        $texto = 'Accediendo a ' . $nombreModulo;
        echo $texto;
        flush();

        for ($i = 0; $i < 3; $i++) {
            echo ConsolaUI::color('.', ConsolaUI::COLOR_AZUL_INTENSO);
            flush();
            usleep($retardo);
        }

        echo "\n";
        flush();
    }

    /**
     * Ajusta una cadena al ancho del marco para evitar desbordamientos
     * al sobrescribir lineas con \r.
     */
    private static function ajustarAncho(string $linea, int $ancho): string
    {
        $real = ConsolaUI::longitudReal($linea);
        if ($real >= $ancho) {
            return substr($linea, 0, $ancho);
        }
        return $linea . str_repeat(' ', $ancho - $real);
    }
}
