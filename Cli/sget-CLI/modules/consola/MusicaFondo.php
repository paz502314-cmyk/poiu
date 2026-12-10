<?php
/** Reproduccion opcional de musica ambiental MP3/MIDI en Windows. */
declare(strict_types=1);

final class MusicaFondo
{
    /** @var resource|null */
    private static $proceso = null;
    private static ?string $archivoParada = null;
    private static bool $registrado = false;

    public static function iniciar(): void
    {
        if (PHP_OS_FAMILY !== 'Windows' || is_resource(self::$proceso)) {
            return;
        }

        $carpetaMusica = __DIR__ . DIRECTORY_SEPARATOR . 'musica';
        $mp3s = [];
        if (is_dir($carpetaMusica)) {
            foreach (scandir($carpetaMusica) ?: [] as $nombreArchivo) {
                $ruta = $carpetaMusica . DIRECTORY_SEPARATOR . $nombreArchivo;
                if (is_file($ruta) && (int) filesize($ruta) > 0
                    && strtolower(pathinfo($ruta, PATHINFO_EXTENSION)) === 'mp3') {
                    $mp3s[] = $ruta;
                }
            }
        }
        sort($mp3s, SORT_NATURAL | SORT_FLAG_CASE);

        // Compatibilidad con la ruta plana comunicada anteriormente.
        $mp3Plano = __DIR__ . DIRECTORY_SEPARATOR . 'musica.mp3';
        if (is_file($mp3Plano) && (int) filesize($mp3Plano) > 0) {
            array_unshift($mp3s, $mp3Plano);
        }
        $mp3 = $mp3s[0] ?? null;
        $midi = __DIR__ . DIRECTORY_SEPARATOR . 'ambiente_16bits.mid';
        $usarMp3 = $mp3 !== null;
        $archivoMusica = $usarMp3 ? $mp3 : $midi;
        if (!is_file($archivoMusica)) {
            return;
        }

        $powershell = rtrim((string) getenv('SystemRoot'), '\\')
            . '\\System32\\WindowsPowerShell\\v1.0\\powershell.exe';
        if (!is_file($powershell)) {
            $powershell = 'powershell.exe';
        }

        try {
            self::$archivoParada = sys_get_temp_dir() . DIRECTORY_SEPARATOR
                . 'sget_cli_audio_' . getmypid() . '_' . bin2hex(random_bytes(6)) . '.stop';

            $rutaMusica = base64_encode($archivoMusica);
            $rutaParada = base64_encode(self::$archivoParada);
            $tipoDispositivo = $usarMp3 ? 'mpegvideo' : 'sequencer';
            $script = <<<'POWERSHELL'
$musicPath = [System.Text.Encoding]::UTF8.GetString([Convert]::FromBase64String('__MUSIC__'))
$stopPath = [System.Text.Encoding]::UTF8.GetString([Convert]::FromBase64String('__STOP__'))
$deviceType = [System.Text.Encoding]::UTF8.GetString([Convert]::FromBase64String('__TYPE__'))
try {
    if ($deviceType -eq 'mpegvideo') {
        $player = $null
        try {
            Add-Type -AssemblyName System.Windows.Forms -ErrorAction Stop
            $player = New-Object -ComObject WMPlayer.OCX -ErrorAction Stop
            $player.settings.volume = 40
            $player.settings.setMode('loop', $true)
            $player.settings.autoStart = $true
            $player.URL = $musicPath
            $player.controls.play()
            $limiteInicio = (Get-Date).AddSeconds(6)
            while ($player.playState -ne 3 -and (Get-Date) -lt $limiteInicio -and -not (Test-Path -LiteralPath $stopPath)) {
                [System.Windows.Forms.Application]::DoEvents()
                Start-Sleep -Milliseconds 50
            }
            if ($player.playState -ne 3) { throw 'El reproductor no inicio la cancion.' }
            while (-not (Test-Path -LiteralPath $stopPath)) {
                [System.Windows.Forms.Application]::DoEvents()
                Start-Sleep -Milliseconds 100
            }
            $player.controls.stop()
            $player.close()
            [void][Runtime.InteropServices.Marshal]::ReleaseComObject($player)
            exit 0
        } catch {
            if ($null -ne $player) {
                try { $player.controls.stop(); $player.close(); [void][Runtime.InteropServices.Marshal]::ReleaseComObject($player) } catch { }
            }
        }
    }
    Add-Type -TypeDefinition @"
using System;
using System.Text;
using System.Runtime.InteropServices;
public static class SgetMciAudio {
    [DllImport("winmm.dll", CharSet = CharSet.Unicode)]
    public static extern int mciSendString(string command, StringBuilder buffer, int length, IntPtr callback);
}
"@ -ErrorAction Stop
    $buffer = New-Object System.Text.StringBuilder 256
    $abrir = ('open "{0}" type {1} alias sgetmusic' -f $musicPath, $deviceType)
    $abierto = [SgetMciAudio]::mciSendString($abrir, $buffer, $buffer.Capacity, [IntPtr]::Zero)
    if ($abierto -ne 0 -and $deviceType -eq 'mpegvideo') {
        $abierto = [SgetMciAudio]::mciSendString(('open "{0}" alias sgetmusic' -f $musicPath), $buffer, $buffer.Capacity, [IntPtr]::Zero)
    }
    if ($abierto -eq 0) {
        $resultado = [SgetMciAudio]::mciSendString('play sgetmusic repeat', $buffer, $buffer.Capacity, [IntPtr]::Zero)
        if ($resultado -eq 0) {
            while (-not (Test-Path -LiteralPath $stopPath)) {
                Start-Sleep -Milliseconds 100
            }
            [void][SgetMciAudio]::mciSendString('stop sgetmusic', $buffer, $buffer.Capacity, [IntPtr]::Zero)
            [void][SgetMciAudio]::mciSendString('close sgetmusic', $buffer, $buffer.Capacity, [IntPtr]::Zero)
            exit 0
        }
        [void][SgetMciAudio]::mciSendString('close sgetmusic', $buffer, $buffer.Capacity, [IntPtr]::Zero)
    }
    if ($deviceType -eq 'mpegvideo') {
        $player = New-Object -ComObject WMPlayer.OCX -ErrorAction Stop
        $player.settings.setMode('loop', $true)
        $player.URL = $musicPath
        $player.controls.play()
        while (-not (Test-Path -LiteralPath $stopPath)) { Start-Sleep -Milliseconds 300 }
        $player.controls.stop()
        $player.close()
        [void][Runtime.InteropServices.Marshal]::ReleaseComObject($player)
    }
} catch {
    exit 1
} finally {
    Remove-Item -LiteralPath $stopPath -Force -ErrorAction SilentlyContinue
}
POWERSHELL;
            $script = str_replace(
                ['__MUSIC__', '__STOP__', '__TYPE__'],
                [$rutaMusica, $rutaParada, base64_encode($tipoDispositivo)],
                $script
            );
            $scriptUtf16 = iconv('UTF-8', 'UTF-16LE', $script);
            if ($scriptUtf16 === false) {
                @unlink(self::$archivoParada);
                self::$archivoParada = null;
                return;
            }

            $descriptores = [
                0 => ['file', 'NUL', 'r'],
                1 => ['file', 'NUL', 'a'],
                2 => ['file', 'NUL', 'a'],
            ];
            self::$proceso = proc_open(
                [
                    $powershell,
                    '-NoProfile',
                    '-NonInteractive',
                    '-STA',
                    '-EncodedCommand',
                    base64_encode($scriptUtf16),
                ],
                $descriptores,
                $pipes,
                __DIR__
            );

            if (!is_resource(self::$proceso)) {
                self::$proceso = null;
                @unlink(self::$archivoParada);
                self::$archivoParada = null;
                return;
            }

            if (!self::$registrado) {
                register_shutdown_function([self::class, 'detener']);
                self::$registrado = true;
            }
        } catch (Throwable $error) {
            error_log('[SGET-CLI] No se pudo iniciar la musica ambiental: ' . $error->getMessage());
            self::$proceso = null;
            if (self::$archivoParada !== null) {
                @unlink(self::$archivoParada);
            }
            self::$archivoParada = null;
        }
    }

    public static function detener(): void
    {
        if (!is_resource(self::$proceso)) {
            return;
        }

        if (self::$archivoParada !== null) {
            @file_put_contents(self::$archivoParada, 'stop');
        }
        @proc_close(self::$proceso);
        self::$proceso = null;
        self::$archivoParada = null;
    }
}
