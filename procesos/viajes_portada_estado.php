<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/core/bootstrap.php';

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');

try {
    // Mantiene los estados de salida/finalización al día mientras la portada
    // está abierta, sin exigir autenticación para consultar datos públicos.
    ViajeService::sincronizarEstado(true);
    $viajes = ViajeService::listar([
        'estados' => [Config::VIA_PROGRAMADO, Config::VIA_EN_CURSO],
    ]);
    $viajes = array_values(array_filter(
        $viajes,
        static fn(array $viaje): bool => !ViajeService::vencio($viaje)
    ));

    $firma = hash('sha256', json_encode(array_map(
        static fn(array $viaje): array => [
            $viaje['id_via'] ?? null,
            $viaje['est_via'] ?? null,
            $viaje['fec_via'] ?? null,
            $viaje['hor_sal_via'] ?? null,
            $viaje['hor_lleg_via'] ?? null,
            $viaje['id_veh'] ?? null,
            $viaje['val_via'] ?? null,
            $viaje['nom_rut'] ?? null,
        ],
        $viajes
    ), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?: '');

    echo json_encode(['firma' => $firma], JSON_UNESCAPED_UNICODE);
} catch (Throwable $e) {
    error_log('[SGET][landing][estado-viajes] ' . $e->getMessage());
    http_response_code(503);
    echo json_encode(['error' => 'No se pudo actualizar el listado.']);
}
