<?php
/** Resumen operativo y alertas de solo lectura para el panel CLI. */
declare(strict_types=1);

require_once __DIR__ . '/ConsolaUI.php';

final class DashboardCLI
{
    public static function mostrar(PDO $conexion, int $ancho): void
    {
        try {
            $consulta = $conexion->prepare(
                'SELECT COUNT(*) AS total,
                        SUM(CASE WHEN fec_via = CURDATE() THEN 1 ELSE 0 END) AS hoy,
                        SUM(CASE WHEN fec_via >= CURDATE() THEN 1 ELSE 0 END) AS proximos,
                        SUM(CASE WHEN fec_via < CURDATE() THEN 1 ELSE 0 END) AS anteriores,
                        SUM(CASE WHEN cup_dis <= 0 AND fec_via >= CURDATE() THEN 1 ELSE 0 END) AS sin_cupos
                   FROM viaje'
            );
            $consulta->execute();
            $datos = $consulta->fetch(PDO::FETCH_ASSOC) ?: [];

            $estadosConsulta = $conexion->prepare(
                'SELECT est_via, COUNT(*) AS cantidad FROM viaje GROUP BY est_via ORDER BY cantidad DESC'
            );
            $estadosConsulta->execute();
            $estados = $estadosConsulta->fetchAll(PDO::FETCH_ASSOC);

            echo ConsolaUI::lineaContenido('OPERATIVO', $ancho, Colores::COLOR_AZUL_CLARO, 'centro') . "\n";
            echo ConsolaUI::lineaContenido(
                sprintf('Viajes: %d  |  Hoy: %d  |  Próximos: %d',
                    (int) ($datos['total'] ?? 0), (int) ($datos['hoy'] ?? 0), (int) ($datos['proximos'] ?? 0)),
                $ancho
            ) . "\n";
            echo ConsolaUI::lineaContenido('Estados: ' . self::resumenEstados($estados), $ancho, Colores::COLOR_DIM) . "\n";
            echo ConsolaUI::lineaVacia($ancho) . "\n";
            echo ConsolaUI::lineaContenido('ALERTAS', $ancho, Colores::COLOR_AZUL_INTENSO, 'centro') . "\n";

            $alertas = [];
            if ((int) ($datos['anteriores'] ?? 0) > 0) {
                $alertas[] = 'Hay ' . (int) $datos['anteriores'] . ' viaje(s) con fecha anterior a hoy; revisa su estado.';
            }
            if ((int) ($datos['sin_cupos'] ?? 0) > 0) {
                $alertas[] = (int) $datos['sin_cupos'] . ' viaje(s) próximos no tienen cupos disponibles.';
            }
            if ($alertas === []) {
                echo ConsolaUI::lineaContenido('Sin alertas operativas por ahora.', $ancho, Colores::COLOR_VERDE) . "\n";
            } else {
                foreach ($alertas as $alerta) {
                    echo ConsolaUI::lineaContenido('! ' . $alerta, $ancho, Colores::COLOR_AMARILLO) . "\n";
                }
            }
            echo ConsolaUI::lineaVacia($ancho) . "\n";
        } catch (Throwable $error) {
            error_log('[SGET-CLI] Error al cargar dashboard: ' . $error->getMessage());
            ConsolaUI::mostrarAdvertencia('No fue posible actualizar el dashboard. Las opciones siguen disponibles.');
        }
    }

    private static function resumenEstados(array $estados): string
    {
        if ($estados === []) {
            return 'Sin viajes registrados';
        }
        $partes = [];
        foreach ($estados as $estado) {
            $etiqueta = trim((string) ($estado['est_via'] ?? 'Sin estado'));
            $partes[] = ($etiqueta !== '' ? $etiqueta : 'Sin estado') . ': ' . (int) $estado['cantidad'];
        }
        return implode('  |  ', $partes);
    }
}
