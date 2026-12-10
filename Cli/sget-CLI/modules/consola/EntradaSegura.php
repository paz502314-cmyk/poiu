<?php
/**
 * Lectura de entradas de consola para SGET-CLI.
 */
declare(strict_types=1);

require_once __DIR__ . '/Colores.php';

class EntradaSegura
{
    private static $procesoContrasena = null;
    private static $salidaContrasena = null;
    private static $archivoActivacion = null;
    private static $procesoEntrada = null;
    private static $salidaEntrada = null;
    private static $archivoEntradaActivacion = null;
    private static bool $lectorEntradaListo = false;

    const PROMPT_CONTRASENA = 'Contraseña: ';

    /**
     * Lee la contraseña sin mostrar sus caracteres y representa cada uno con *.
     * En Windows, la captura se realiza en PowerShell mediante ReadKey(true).
     *
     * @return string|false
     */
    public static function leerContrasena(): string|false
    {
        if (PHP_OS_FAMILY !== 'Windows') {
            echo Colores::prompt(self::PROMPT_CONTRASENA);
            flush();
            return self::leerContrasenaUnix();
        }

        if (!is_resource(self::$procesoContrasena) && !self::prepararCapturaContrasena()) {
            return false;
        }

        return self::leerContrasenaWindows();
    }

    /** Prepara PowerShell mientras el usuario ingresa el documento. */
    public static function prepararCapturaContrasena(): bool
    {
        if (PHP_OS_FAMILY !== 'Windows' || is_resource(self::$procesoContrasena)) {
            return true;
        }

        try {
            self::$archivoActivacion = rtrim(sys_get_temp_dir(), '\\/')
                . DIRECTORY_SEPARATOR . 'sget-' . bin2hex(random_bytes(16)) . '.ready';
            $script = '$ErrorActionPreference = "Stop"; '
                . '[Console]::Out.WriteLine("SGETREADY"); [Console]::Out.Flush(); '
                . 'while (-not [IO.File]::Exists($env:SGET_TRIGGER)) { Start-Sleep -Milliseconds 25 }; '
                . '[IO.File]::Delete($env:SGET_TRIGGER); $s = ""; '
                . 'while ($true) { $k = [Console]::ReadKey($true); '
                . 'if ($k.Key -eq [ConsoleKey]::Enter) { break }; '
                . 'if ($k.Key -eq [ConsoleKey]::Backspace) { '
                . 'if ($s.Length -gt 0) { $s = $s.Substring(0, $s.Length - 1); '
                . '[Console]::Error.Write("`b `b") }; continue }; '
                . 'if (-not [char]::IsControl($k.KeyChar)) { $s += $k.KeyChar; '
                . '[Console]::Error.Write("*") } }; [Console]::Error.WriteLine(); '
                . 'Write-Output ("SGETPW:" + [Convert]::ToBase64String('
                . '[Text.Encoding]::UTF8.GetBytes($s)))';
            $scriptUtf16 = iconv('UTF-8', 'UTF-16LE', $script);
            if ($scriptUtf16 === false) {
                self::limpiarPreparacionContrasena();
                return false;
            }

            $command = ['powershell.exe', '-NoLogo', '-NoProfile', '-ExecutionPolicy',
                'Bypass', '-EncodedCommand', base64_encode($scriptUtf16)];
            $descriptors = [0 => ['file', 'php://stdin', 'r'], 1 => ['pipe', 'w'],
                2 => ['file', 'php://stderr', 'w']];
            $previous = getenv('SGET_TRIGGER');
            putenv('SGET_TRIGGER=' . self::$archivoActivacion);
            try {
                $process = @proc_open($command, $descriptors, $pipes, null, null);
            } finally {
                if ($previous === false) {
                    putenv('SGET_TRIGGER');
                } else {
                    putenv('SGET_TRIGGER=' . $previous);
                }
            }
            if (!is_resource($process)) {
                self::limpiarPreparacionContrasena();
                return false;
            }

            self::$procesoContrasena = $process;
            self::$salidaContrasena = $pipes[1];
            stream_set_timeout(self::$salidaContrasena, 10);
            register_shutdown_function([self::class, 'limpiarPreparacionContrasena']);
            return true;
        } catch (Throwable $error) {
            error_log('Error al preparar la captura segura de contrasena: ' . $error->getMessage());
            self::limpiarPreparacionContrasena();
            return false;
        }
    }

    private static function leerContrasenaWindowsPreparada(): string|false
    {
        if (!is_resource(self::$salidaContrasena) || self::$archivoActivacion === null) {
            return false;
        }
        try {
            // Mostrar el prompt de inmediato; PowerShell ya se esta iniciando
            // en segundo plano mientras el usuario escribia el documento.
            echo Colores::prompt(self::PROMPT_CONTRASENA);
            flush();
            // Activar primero para que PowerShell empiece a leer en cuanto
            // termine de iniciar, mientras PHP espera su señal de preparado.
            if (file_put_contents(self::$archivoActivacion, '') === false) {
                self::limpiarPreparacionContrasena();
                return false;
            }
            if (trim((string) fgets(self::$salidaContrasena)) !== 'SGETREADY') {
                error_log('PowerShell no confirmo la preparacion de la captura.');
                self::limpiarPreparacionContrasena();
                return false;
            }
            $salida = stream_get_contents(self::$salidaContrasena);
            $proceso = self::$procesoContrasena;
            fclose(self::$salidaContrasena);
            self::$procesoContrasena = null;
            self::$salidaContrasena = null;
            $estado = proc_close($proceso);
            self::eliminarArchivoActivacion();
            if ($estado !== 0 || !preg_match('/^SGETPW:([A-Za-z0-9+\/=]*)\s*$/m', $salida, $coincidencia)) {
                error_log('Fallo la captura segura de contrasena en PowerShell.');
                return false;
            }
            $contrasena = base64_decode($coincidencia[1], true);
            return $contrasena === false ? false : $contrasena;
        } catch (Throwable $error) {
            error_log('Error durante la captura segura de contrasena: ' . $error->getMessage());
            self::limpiarPreparacionContrasena();
            return false;
        }
    }

    public static function limpiarPreparacionContrasena(): void
    {
        if (is_resource(self::$salidaContrasena)) {
            @fclose(self::$salidaContrasena);
        }
        if (is_resource(self::$procesoContrasena)) {
            @proc_terminate(self::$procesoContrasena);
            @proc_close(self::$procesoContrasena);
        }
        self::$salidaContrasena = null;
        self::$procesoContrasena = null;
        self::eliminarArchivoActivacion();
    }

    private static function eliminarArchivoActivacion(): void
    {
        if (self::$archivoActivacion !== null && is_file(self::$archivoActivacion)) {
            @unlink(self::$archivoActivacion);
        }
        self::$archivoActivacion = null;
    }

    private static function leerContrasenaWindows(): string|false
    {
        if (is_resource(self::$procesoContrasena)) {
            return self::leerContrasenaWindowsPreparada();
        }

        $script = '$ErrorActionPreference = "Stop"; '
            . '$s = ""; '
            . 'while ($true) { $k = [Console]::ReadKey($true); '
            . 'if ($k.Key -eq [ConsoleKey]::Enter) { break }; '
            . 'if ($k.Key -eq [ConsoleKey]::Backspace) { '
            . 'if ($s.Length -gt 0) { $s = $s.Substring(0, $s.Length - 1); '
            . '[Console]::Error.Write("`b `b") }; continue }; '
            . 'if (-not [char]::IsControl($k.KeyChar)) { '
            . '$s += $k.KeyChar; [Console]::Error.Write("*") } }; '
            . '[Console]::Error.WriteLine(); '
            . 'Write-Output ("SGETPW:" + [Convert]::ToBase64String('
            . '[Text.Encoding]::UTF8.GetBytes($s)))';

        $previousPrompt = getenv('SGET_PROMPT');
        $hadPrompt = $previousPrompt !== false;
        try {
            putenv('SGET_PROMPT=' . Colores::prompt(self::PROMPT_CONTRASENA));
            // Mostrar el prompt antes de iniciar PowerShell: su arranque puede
            // tardar y no debe parecer que la consola dejó de responder.
            echo Colores::prompt(self::PROMPT_CONTRASENA);
            flush();
            // -EncodedCommand evita errores de comillas y caracteres especiales
            // al pasar el script de PowerShell desde PHP en Windows.
            $scriptUtf16 = iconv('UTF-8', 'UTF-16LE', $script);
            if ($scriptUtf16 === false) {
                return false;
            }
            $encodedScript = base64_encode($scriptUtf16);
            // El formato array inicia PowerShell directamente sin crear un
            // cmd.exe intermedio, reduciendo la espera antes del prompt.
            $command = [
                'powershell.exe',
                '-NoLogo',
                '-NoProfile',
                '-ExecutionPolicy',
                'Bypass',
                '-EncodedCommand',
                $encodedScript,
            ];
            $descriptors = [
                0 => ['file', 'php://stdin', 'r'],
                1 => ['pipe', 'w'],
                2 => ['file', 'php://stderr', 'w'],
            ];
            $process = @proc_open($command, $descriptors, $pipes, null, null);
            if (!is_resource($process)) {
                return false;
            }

            $stdout = stream_get_contents($pipes[1]);
            fclose($pipes[1]);
            $status = proc_close($process);
            if ($status !== 0) {
                error_log('Falló la captura segura de contraseña en PowerShell.');
                return false;
            }

            if (!preg_match('/^SGETPW:([A-Za-z0-9+\/=]*)\s*$/m', (string) $stdout, $match)) {
                error_log('PowerShell no devolvió el valor capturado de contraseña.');
                return false;
            }

            $decoded = base64_decode($match[1], true);
            return $decoded === false ? false : $decoded;
        } catch (Throwable $error) {
            error_log('Error durante la captura segura de contraseña: ' . $error->getMessage());
            return false;
        } finally {
            if ($hadPrompt) {
                putenv('SGET_PROMPT=' . $previousPrompt);
            } else {
                putenv('SGET_PROMPT');
            }
        }
    }

    /** @return string|false */
    private static function leerContrasenaUnix(): string|false
    {
        $entrada = @fopen('php://stdin', 'r');
        if ($entrada === false) {
            return false;
        }

        $echoDesactivado = false;
        try {
            if (function_exists('shell_exec')) {
                @shell_exec('stty -echo 2>/dev/null');
                $echoDesactivado = true;
            }
            $contrasena = fgets($entrada);
            return $contrasena === false ? false : rtrim($contrasena, "\r\n");
        } catch (Throwable $error) {
            error_log('Error durante la captura segura de contraseña: ' . $error->getMessage());
            return false;
        } finally {
            if ($echoDesactivado && function_exists('shell_exec')) {
                @shell_exec('stty echo 2>/dev/null');
                echo "\n";
            }
            fclose($entrada);
        }
    }

    /** Lee una entrada de texto normal del usuario. */
    public static function leerEntrada(string $prompt = '>: '): string|false
    {
        if (defined('SGET_AUTHENTICATED_CLI') && SGET_AUTHENTICATED_CLI === true) {
            return self::leerEntradaConTiempoInactividad($prompt);
        }

        while (true) {
            echo $prompt;
            $entrada = @fgets(STDIN);
            if ($entrada === false || $entrada === '') {
                return false;
            }
            $entrada = trim($entrada);
            return $entrada;
        }
    }

    /** Inicia una sola vez el lector de teclado temporizado de Windows. */
    public static function prepararLectorInactividad(): bool
    {
        if (PHP_OS_FAMILY !== 'Windows' || is_resource(self::$procesoEntrada)) {
            return true;
        }

        try {
            self::$archivoEntradaActivacion = rtrim(sys_get_temp_dir(), '\\/')
                . DIRECTORY_SEPARATOR . 'sget-input-' . bin2hex(random_bytes(16)) . '.ready';
            $script = '$ErrorActionPreference = "Stop"; '
                . '[Console]::Out.WriteLine("SGET_READY"); [Console]::Out.Flush(); '
                . 'while ($true) { '
                . 'while (-not [IO.File]::Exists($env:SGET_INPUT_TRIGGER)) { Start-Sleep -Milliseconds 25 }; '
                . '[IO.File]::Delete($env:SGET_INPUT_TRIGGER); '
                . '$reloj = [Diagnostics.Stopwatch]::StartNew(); $texto = New-Object System.Text.StringBuilder; '
                . 'while ($true) { if (-not [Console]::KeyAvailable) { '
                . 'if ($reloj.Elapsed.TotalSeconds -ge 60) { [Console]::Error.WriteLine(); '
                . '[Console]::Out.WriteLine("SGET_TIMEOUT"); [Console]::Out.Flush(); exit 0 }; '
                . 'Start-Sleep -Milliseconds 5; continue }; '
                . '$tecla = [Console]::ReadKey($true); $reloj.Restart(); '
                . 'if ($tecla.Key -eq [ConsoleKey]::Enter) { [Console]::Error.WriteLine(); '
                . '[Console]::Out.WriteLine("SGET_LINE:" + [Convert]::ToBase64String('
                . '[Text.Encoding]::UTF8.GetBytes($texto.ToString()))); [Console]::Out.Flush(); break }; '
                . 'if ($tecla.Key -eq [ConsoleKey]::Backspace) { if ($texto.Length -gt 0) { '
                . '$texto.Remove($texto.Length - 1, 1) | Out-Null; [Console]::Error.Write("`b `b"); [Console]::Error.Flush() }; continue }; '
                . 'if (-not [char]::IsControl($tecla.KeyChar)) { '
                . '$texto.Append($tecla.KeyChar) | Out-Null; [Console]::Error.Write($tecla.KeyChar); [Console]::Error.Flush() } } }';
            $scriptUtf16 = iconv('UTF-8', 'UTF-16LE', $script);
            if ($scriptUtf16 === false) {
                self::limpiarLectorInactividad();
                return false;
            }

            $command = [
                'powershell.exe', '-NoLogo', '-NoProfile', '-ExecutionPolicy', 'Bypass',
                '-EncodedCommand', base64_encode($scriptUtf16),
            ];
            $descriptores = [
                0 => ['file', 'php://stdin', 'r'],
                1 => ['pipe', 'w'],
                2 => ['file', 'php://stderr', 'w'],
            ];
            $anterior = getenv('SGET_INPUT_TRIGGER');
            putenv('SGET_INPUT_TRIGGER=' . self::$archivoEntradaActivacion);
            try {
                $proceso = @proc_open($command, $descriptores, $tuberias);
            } finally {
                if ($anterior === false) {
                    putenv('SGET_INPUT_TRIGGER');
                } else {
                    putenv('SGET_INPUT_TRIGGER=' . $anterior);
                }
            }

            if (!is_resource($proceso)) {
                self::limpiarLectorInactividad();
                return false;
            }
            self::$procesoEntrada = $proceso;
            self::$salidaEntrada = $tuberias[1];
            register_shutdown_function([self::class, 'limpiarLectorInactividad']);
            return true;
        } catch (Throwable $error) {
            error_log('[SGET-CLI] No se pudo preparar el lector de inactividad: ' . $error->getMessage());
            self::limpiarLectorInactividad();
            return false;
        }
    }

    public static function limpiarLectorInactividad(): void
    {
        if (is_resource(self::$salidaEntrada)) {
            @fclose(self::$salidaEntrada);
        }
        if (is_resource(self::$procesoEntrada)) {
            @proc_terminate(self::$procesoEntrada);
            @proc_close(self::$procesoEntrada);
        }
        self::$salidaEntrada = null;
        self::$procesoEntrada = null;
        self::$lectorEntradaListo = false;
        if (self::$archivoEntradaActivacion !== null && is_file(self::$archivoEntradaActivacion)) {
            @unlink(self::$archivoEntradaActivacion);
        }
        self::$archivoEntradaActivacion = null;
    }

    private static function leerEntradaConTiempoInactividad(string $prompt): string|false
    {
        $ahora = microtime(true);
        $ultimaActividad = (float) ($_SESSION['sget_cli_ultima_actividad'] ?? $ahora);
        if ($ahora - $ultimaActividad >= 60) {
            self::cerrarPorInactividad();
        }

        echo $prompt;
        flush();
        if (PHP_OS_FAMILY === 'Windows') {
            $entrada = self::leerEntradaWindowsConTiempo();
            if ($entrada === null) {
                self::cerrarPorInactividad();
            }
            if ($entrada === false) {
                return false;
            }
        } else {
            $entrada = readline();
            if ($entrada === false) {
                return false;
            }
        }

        $_SESSION['sget_cli_ultima_actividad'] = microtime(true);
        return trim($entrada);
    }

    /** @return string|false|null null significa que venció el minuto de inactividad. */
    private static function leerEntradaWindowsConTiempo(): string|false|null
    {
        try {
            if (!is_resource(self::$procesoEntrada) || !is_resource(self::$salidaEntrada)
                || self::$archivoEntradaActivacion === null) {
                if (!self::prepararLectorInactividad()) {
                    return false;
                }
            }
            if (!self::$lectorEntradaListo) {
                stream_set_timeout(self::$salidaEntrada, 10);
                if (trim((string) fgets(self::$salidaEntrada)) !== 'SGET_READY') {
                    self::limpiarLectorInactividad();
                    return false;
                }
                self::$lectorEntradaListo = true;
            }
            if (file_put_contents(self::$archivoEntradaActivacion, '') === false) {
                return false;
            }
            stream_set_timeout(self::$salidaEntrada, 65);
            $salida = fgets(self::$salidaEntrada);
            $meta = stream_get_meta_data(self::$salidaEntrada);
            if (!empty($meta['timed_out'])) {
                error_log('[SGET-CLI] Tiempo de espera agotado al leer la consola.');
                return false;
            }
            if (trim((string) $salida) === 'SGET_TIMEOUT') {
                self::limpiarLectorInactividad();
                return null;
            }
            if (!preg_match('/^SGET_LINE:([A-Za-z0-9+\/=]*)\s*$/', (string) $salida, $coincidencia)) {
                return false;
            }
            $decodificada = base64_decode($coincidencia[1], true);
            return $decodificada === false ? false : $decodificada;
        } catch (Throwable $error) {
            error_log('[SGET-CLI] Error en lectura con tiempo de inactividad: ' . $error->getMessage());
            return false;
        }
    }

    private static function cerrarPorInactividad(): void
    {
        if (class_exists('ConsolaUI')) {
            ConsolaUI::limpiarPantalla();
        } else {
            echo "\033[3J\033[2J\033[H";
            flush();
        }
        echo "\n" . Colores::aplicar(
            'Sesión cerrada por inactividad.',
            Colores::COLOR_AMARILLO
        ) . "\n";
        exit(0);
    }
}
