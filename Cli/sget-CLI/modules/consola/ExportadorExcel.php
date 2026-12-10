<?php
/**
 * modules/consola/ExportadorExcel.php
 * -----------------------------------------------------------------------------
 * Exportador de reportes a Excel (.xls) y CSV para SGET-CLI.
 *
 * Caracteristicas:
 *   - Extrae datos puros directamente de la base de datos (nunca de la UI/consola).
 *   - Genera archivo .xls compatible con Excel usando formato HTML tabular
 *     (sin dependencias externas; Excel lo abre nativamente).
 *   - Opcionalmente genera CSV con delimitador punto y coma.
 *   - Limpia caracteres de control, bordes de consola y entidades HTML por si
 *     acaso llegan datos con basura visual.
 * -----------------------------------------------------------------------------
 */
declare(strict_types=1);

require_once __DIR__ . '/../../config/conexion.php';

final class ExportadorExcel
{
    /** Columnas que se exportan y sus etiquetas de encabezado. */
    public const COLUMNAS = [
        'id_via'       => 'ID',
        'nom_via'      => 'Viaje',
        'fec_via'      => 'Fecha',
        'hor_sal_via'  => 'Hora Salida',
        'hor_lleg_via' => 'Hora Llegada',
        'est_via'      => 'Estado',
        'ori_rut'      => 'Origen',
        'des_rut'      => 'Destino',
        'conductor'    => 'Conductor',
        'pla_veh'      => 'Vehiculo',
        'val_via'      => 'Tarifa',
        'cup_dis'      => 'Cupos Libres',
        'cup_tot'      => 'Cupos Totales',
    ];

    /**
     * Consulta datos puros de viajes desde la base de datos.
     *
     * @param int $limite Maximo de registros (0 = todos).
     * @return array<string,array<string,mixed>> Lista de viajes con claves de columna.
     * @throws Throwable si falla la consulta.
     */
    public static function obtenerDatosViajes(int $limite = 0): array
    {
        $pdo = getConnection();

        $sql = '
            SELECT
                v.id_via,
                v.nom_via,
                v.fec_via,
                v.hor_sal_via,
                v.hor_lleg_via,
                v.val_via,
                v.est_via,
                v.cup_tot,
                v.cup_dis,
                r.ori_rut,
                r.des_rut,
                u.nom_usu AS conductor,
                ve.pla_veh
            FROM viaje AS v
            LEFT JOIN rutas AS r ON r.id_rut = v.id_rut_via
            LEFT JOIN usuario AS u ON u.id_usu = v.id_usu_via
            LEFT JOIN vehiculo AS ve ON ve.id_veh = v.id_veh
            ORDER BY v.fec_via DESC, v.hor_sal_via DESC, v.id_via DESC
        ';

        $stmt = $pdo->prepare($sql);
        if ($limite > 0) {
            $sql .= ' LIMIT :limite';
            $stmt = $pdo->prepare($sql);
            $stmt->bindValue(':limite', (int) $limite, \PDO::PARAM_INT);
        }

        $stmt->execute();
        $rows = $stmt->fetchAll(\PDO::FETCH_ASSOC);

        return $rows === false ? [] : $rows;
    }

    /**
     * Limpia un valor para evitar que caracteres de control o bordes de consola
     * (┌, ─, │, etc.) lleguen al archivo de exportacion.
     *
     * @param mixed $valor Valor de cualquier tipo.
     * @return string Valor limpio y seguro para Excel/CSV.
     */
    public static function limpiarValor($valor): string
    {
        if ($valor === null) {
            return '';
        }

        $texto = (string) $valor;

        // Eliminar caracteres de control (salvo tabulacion y saltos de linea)
        $texto = preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/u', '', $texto);

        // Eliminar caracteres de dibujo de consola / bordes de caja por si acaso
        $texto = str_replace(
            ['┌', '─', '│', '┐', '└', '┘', '├', '┤', '┬', '┴', '┼', '═', '║'],
            '',
            $texto
        );

        // Decodificar entidades HTML comunes que pudieran haberse filtrado
        $texto = html_entity_decode($texto, ENT_QUOTES, 'UTF-8');

        return trim($texto);
    }

    /**
     * Genera una tabla HTML listo para ser guardada como archivo .xls.
     * Excel abre este archivo nativamente como hoja de calculo.
     *
     * @param array $datos Array de filas asociativas.
     * @return string Contenido HTML completo.
     */
    public static function generarHtmlTabla(array $datos): string
    {
        $encabezados = array_values(self::COLUMNAS);
        $claves = array_keys(self::COLUMNAS);

        $cabecerasHtml = '';
        foreach ($encabezados as $titulo) {
            $cabecerasHtml .= sprintf(
                '    <th style="background:#1f4e79;color:#fff;padding:6px 8px;border:1px solid #9db2ce;text-align:left;">%s</th>' . "\n",
                htmlspecialchars((string) $titulo, ENT_QUOTES, 'UTF-8')
            );
        }

        $filasHtml = '';
        foreach ($datos as $fila) {
            $filasHtml .= '  <tr>' . "\n";
            foreach ($claves as $clave) {
                $valor = self::formatearCelda($fila[$clave] ?? '', $clave);
                $filasHtml .= sprintf(
                    '    <td style="padding:5px 8px;border:1px solid #b8c4d1;">%s</td>' . "\n",
                    $valor
                );
            }
            $filasHtml .= '  </tr>' . "\n";
        }

        return <<<HTML
<!DOCTYPE html>
<html lang="es">
<head>
<meta charset="utf-8">
<title>Reporte de Viajes SGET</title>
<style>
  body { font-family: "Segoe UI", Tahoma, Geneva, Verdana, sans-serif; font-size: 11pt; color: #222; }
  table { border-collapse: collapse; width: 100%; }
  caption { caption-side: top; text-align: left; font-size: 14pt; font-weight: bold; color: #1f4e79; padding: 8px 0; }
  th { background: #1f4e79; color: #fff; padding: 6px 8px; border: 1px solid #9db2ce; text-align: left; font-size: 10pt; }
  td { padding: 5px 8px; border: 1px solid #b8c4d1; font-size: 10pt; }
  tr:nth-child(even) td { background: #f2f6fa; }
  .moneda { text-align: right; }
  .entero { text-align: center; }
</style>
</head>
<body>
  <caption>Reporte de Viajes - SGET</caption>
  <table>
    <thead>
      <tr>
{$cabecerasHtml}
      </tr>
    </thead>
    <tbody>
{$filasHtml}
    </tbody>
  </table>
</body>
</html>
HTML;
    }

    /**
     * Formatea un valor de celda segun su columna para mejor presentacion en Excel.
     *
     * @param mixed $valor Valor crudo de la BD.
     * @param string $clave Nombre de la columna.
     * @return string HTML de la celda.
     */
    private static function formatearCelda($valor, string $clave): string
    {
        $texto = self::limpiarValor($valor);

        if ($texto === '') {
            return '';
        }

        switch ($clave) {
            case 'val_via':
                $numero = (float) $valor;
                return sprintf('<span class="moneda">%s</span>', number_format($numero, 0, ',', '.'));

            case 'cup_dis':
            case 'cup_tot':
            case 'id_via':
                return sprintf('<span class="entero">%s</span>', $texto);

            case 'fec_via':
                // Si ya viene formateada (d/m/Y), dejarla; si es Y-m-d, convertirla.
                if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $texto)) {
                    $ts = strtotime($texto);
                    return $ts !== false ? date('d/m/Y', $ts) : $texto;
                }
                return $texto;

            default:
                return htmlspecialchars($texto, ENT_QUOTES, 'UTF-8');
        }
    }

    /**
     * Exporta los datos a un archivo .xls (HTML tabular que Excel lee nativamente).
     *
     * @param array $datos Datos puros de viaje.
     * @param string $rutaSalida Ruta completa donde guardar el archivo.
     * @return string La ruta del archivo generado.
     * @throws Throwable si no se puede escribir el archivo.
     */
    public static function exportarXls(array $datos, string $rutaSalida): string
    {
        $contenido = self::generarHtmlTabla($datos);

        // Agregar BOM UTF-8 para que Excel reconozca caracteres especiales (tildes, eñe, etc.)
        $contenido = "\xEF\xBB\xBF" . $contenido;

        if (@file_put_contents($rutaSalida, $contenido) === false) {
            throw new \RuntimeException('No se pudo escribir el archivo: ' . $rutaSalida);
        }

        return $rutaSalida;
    }

    /**
     * Exporta los datos a un archivo CSV con delimitador punto y coma (;)
     * y codificacion UTF-8 con BOM para Excel.
     *
     * @param array $datos Datos puros de viaje.
     * @param string $rutaSalida Ruta completa donde guardar el archivo.
     * @return string La ruta del archivo generado.
     * @throws Throwable si no se puede escribir el archivo.
     */
    public static function exportarCsv(array $datos, string $rutaSalida): string
    {
        $claves = array_keys(self::COLUMNAS);
        $encabezados = array_values(self::COLUMNAS);

        $fp = @fopen($rutaSalida, 'wb');
        if ($fp === false) {
            throw new \RuntimeException('No se pudo crear el archivo CSV: ' . $rutaSalida);
        }

        try {
            // BOM UTF-8 para que Excel abra correctamente los caracteres especiales
            fwrite($fp, "\xEF\xBB\xBF");
            fputcsv($fp, $encabezados, ';', '"', '');

            foreach ($datos as $fila) {
                $filaLimpia = [];
                foreach ($claves as $clave) {
                    $filaLimpia[] = self::formatearCsv($fila[$clave] ?? '', $clave);
                }
                fputcsv($fp, $filaLimpia, ';', '"', '');
            }

            if (!fflush($fp)) {
                throw new \RuntimeException('No se pudo completar la escritura del CSV.');
            }
        } finally {
            fclose($fp);
        }

        return $rutaSalida;
    }

    /**
     * Formatea un valor para una celda CSV.
     */
    private static function formatearCsv($valor, string $clave): string
    {
        $texto = self::limpiarValor($valor);

        // Reemplazar saltos de linea para evitar que rompan la estructura de filas del CSV en Excel
        $texto = str_replace(["\r\n", "\r", "\n"], ' ', $texto);

        if ($clave === 'val_via') {
            return number_format((float) $valor, 0, ',', '.');
        }

        if ($clave === 'fec_via' && preg_match('/^\d{4}-\d{2}-\d{2}$/', $texto)) {
            $ts = strtotime($texto);
            return $ts !== false ? date('d/m/Y', $ts) : $texto;
        }

        return $texto;
    }

    /**
     * Determina la ruta de descarga del usuario en Windows (Downloads/SGET-CLI).
     *
     * @return string Ruta de la carpeta de destino.
     */
    public static function obtenerRutaDescargas(): string
    {
        $perfil = getenv('USERPROFILE');
        if (!is_string($perfil) || trim($perfil) === '') {
            $unidad = getenv('HOMEDRIVE');
            $ruta   = getenv('HOMEPATH');
            $perfil = (is_string($unidad) && is_string($ruta)) ? $unidad . $ruta : '';
        }

        $destino = $perfil !== ''
            ? $perfil . DIRECTORY_SEPARATOR . 'Downloads' . DIRECTORY_SEPARATOR . 'SGET-CLI'
            : __DIR__ . '/../../archivos';

        if (!is_dir($destino) && !@mkdir($destino, 0775, true) && !is_dir($destino)) {
            $destino = __DIR__ . '/../../archivos';
            if (!is_dir($destino) && !@mkdir($destino, 0775, true) && !is_dir($destino)) {
                throw new \RuntimeException('No se pudo determinar una carpeta de destino valida.');
            }
        }

        if (!is_writable($destino)) {
            throw new \RuntimeException('La carpeta de destino no permite escritura.');
        }

        return $destino;
    }

    /**
     * Genera un nombre de archivo con marca de tiempo.
     *
     * @param string $extension 'xls' | 'csv'.
     * @return string Nombre de archivo.
     */
    public static function nombreArchivo(string $extension): string
    {
        return 'reporte_viajes_' . date('Ymd_His') . '_' . bin2hex(random_bytes(3)) . '.' . $extension;
    }
}
