<?php
declare(strict_types=1);

require_once __DIR__ . '/../core/bootstrap.php';

$idReserva = filter_var($_GET['id'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
// Actualiza la transición automática del viaje antes de leer el ticket: al
// escanearlo también deben reflejarse salida, finalización y no presentación.
if ($idReserva) {
    ViajeService::sincronizarEstado(true);
}
$ticket = $idReserva ? TicketService::verificacion((int)$idReserva) : null;
$idioma = (string)($_SESSION['sget_idioma'] ?? $_COOKIE['sget_idioma'] ?? 'es');
$en = $idioma === 'en';
$existe = is_array($ticket);
$estado = $existe ? TicketService::estadoVerificacion($ticket) : 'invalid';
$copys = [
    'valid' => $en ? 'Valid ticket' : 'Ticket válido',
    'pending' => $en ? 'Booking pending confirmation' : 'Reserva pendiente de confirmación',
    'no_show' => $en ? 'Passenger did not board' : 'El pasajero no abordó',
    'scheduled' => $en ? 'Trip scheduled' : 'Viaje programado',
    'in_progress' => $en ? 'Trip in progress' : 'Viaje en curso',
    'cancelled' => $en ? 'Cancelled ticket' : 'Ticket cancelado',
    'suspended' => $en ? 'Suspended or cancelled trip' : 'Viaje suspendido o cancelado',
    'invalid' => $en ? 'Ticket not found or invalid' : 'Ticket inexistente o no válido',
];
$colorEstado = match ($estado) {
    'valid' => '#34d399',
    'scheduled' => '#38bdf8',
    'in_progress', 'pending' => '#fbbf24',
    default => '#f87171',
};
$formato = static fn(string $valor): string => htmlspecialchars($valor, ENT_QUOTES, 'UTF-8');
$horaTicket = static function (?string $hora): string {
    if ($hora === null || trim($hora) === '') return '';
    $marca = strtotime($hora);
    return $marca === false ? $hora : date('h:i A', $marca);
};
$estadoAbordaje = !$existe || $ticket['embarco'] === null
    ? ($en ? 'Pending confirmation' : 'Pendiente de confirmar')
    : ((int)$ticket['embarco'] === 1
        ? ($en ? 'Boarded' : 'Abordó')
        : ($en ? 'Did not board' : 'No abordó'));
$noAbordo = $existe && isset($ticket['embarco']) && (int)$ticket['embarco'] === 0;
$motivoAdelanto = $existe
    ? TicketService::motivoDespachoAnticipado((string)($ticket['aviso_salida_anticipada'] ?? ''))
    : '';
$estadoPago = $existe ? (string)$ticket['estado_pago'] : '';
if ($en && $existe) {
    $estadoPago = match ($estadoPago) {
        Config::RES_CONFIRMADA => 'Confirmed',
        Config::RES_PENDIENTE => 'Pending',
        Config::RES_CANCELADA => 'Cancelled',
        default => $estadoPago,
    };
}
$estadoReservaTicket = $noAbordo
    ? ($en ? 'Did not board' : 'No abordó')
    : $estadoPago;
$metodoPago = $existe ? TicketService::metodoPago((string)$ticket['metodo_pago'], $en) : '';
$estadoViaje = $existe ? TicketService::estadoViaje((string)$ticket['est_via'], $en) : '';
$fechaImpresion = date('d/m/Y H:i');
http_response_code($existe ? 200 : 404);
?>
<!doctype html>
<html lang="<?= $en ? 'en' : 'es' ?>">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= $en ? 'Ticket verification · SGET' : 'Verificación de ticket · SGET' ?></title>
    <style>
        body{margin:0;background:#0b1020;color:#e5e7eb;font:16px system-ui,sans-serif;min-height:100vh;display:grid;place-items:center;padding:20px;box-sizing:border-box}
        main{width:min(100%,620px);padding:28px;border:1px solid #263247;border-radius:20px;background:#121a2a;box-shadow:0 24px 70px #0008;box-sizing:border-box}
        h1{margin:0 0 8px;font-size:24px} .state{font-weight:700;color:<?= $colorEstado ?>}
        dl{display:grid;grid-template-columns:minmax(130px, 1fr) minmax(0, 1.25fr);gap:12px 18px;margin:24px 0 0}dt{color:#94a3b8}dd{margin:0;overflow-wrap:anywhere;white-space:pre-line}
        .code{font-variant-numeric:tabular-nums;font-weight:800;color:#38bdf8}
        .section{grid-column:1/-1;margin-top:10px;padding-top:14px;border-top:1px solid #263247;color:#e5e7eb;font-weight:800;letter-spacing:.06em;text-transform:uppercase}
        .reason{grid-column:1/-1;padding:12px 14px;border:1px solid #f59e0b55;border-radius:12px;background:#f59e0b12;color:#fcd34d;line-height:1.5}
        .print{margin-top:22px;color:#64748b;text-align:center;font-size:12px}
        @media(max-width:480px){body{padding:14px}main{padding:22px 18px}dl{grid-template-columns:1fr;gap:5px;margin-top:20px}dd{margin-bottom:10px}.section{margin-top:8px}}
    </style>
</head>
<body>
<main>
    <h1>SGET</h1>
    <div class="state" role="status"><?= $copys[$estado] ?></div>
    <?php if ($existe): ?>
    <dl>
        <dt class="section"><?= $en ? 'Ticket' : 'Tiquete' ?></dt>
        <dt><?= $en ? 'Ticket code' : 'Código del ticket' ?></dt><dd class="code">#<?= str_pad((string)(int)$ticket['id_res'], 6, '0', STR_PAD_LEFT) ?></dd>
        <dt><?= $en ? 'Passenger' : 'Pasajero' ?></dt><dd><?= $formato((string)$ticket['pasajero']) ?></dd>
        <dt><?= $en ? 'Document' : 'Documento' ?></dt><dd><?= $formato((string)$ticket['documento']) ?></dd>
        <dt class="section"><?= $en ? 'Trip' : 'Viaje' ?></dt>
        <dt><?= $en ? 'Route' : 'Ruta' ?></dt><dd><?= $formato((string)$ticket['nom_rut']) ?></dd>
        <dt><?= $en ? 'Origin' : 'Origen' ?></dt><dd><?= $formato((string)$ticket['origen']) ?></dd>
        <dt><?= $en ? 'Destination' : 'Destino' ?></dt><dd><?= $formato((string)$ticket['destino']) ?></dd>
        <dt><?= $en ? 'Travel date' : 'Fecha del viaje' ?></dt><dd><?= $formato((string)$ticket['fec_via']) ?></dd>
        <dt><?= $en ? 'Departure' : 'Salida' ?></dt><dd><?= $formato($horaTicket((string)$ticket['hor_sal_via'])) ?></dd>
        <?php if (!empty($ticket['hor_lleg_via'])): ?>
        <dt><?= $en ? 'Estimated arrival' : 'Llegada estimada' ?></dt><dd><?= $formato($horaTicket((string)$ticket['hor_lleg_via'])) ?></dd>
        <?php endif; ?>
        <?php if (!empty($ticket['conductor'])): ?>
        <dt><?= $en ? 'Driver' : 'Conductor' ?></dt><dd><?= $formato((string)$ticket['conductor']) ?></dd>
        <?php endif; ?>
        <?php if (!empty($ticket['pla_veh'])): ?>
        <dt><?= $en ? 'Vehicle' : 'Vehículo' ?></dt><dd><?= $formato((string)$ticket['pla_veh']) ?></dd>
        <?php endif; ?>
        <dt><?= $en ? 'Trip status' : 'Estado del viaje' ?></dt><dd><?= $formato($estadoViaje) ?></dd>
        <dt><?= $en ? 'Seats' : 'Puestos' ?></dt><dd><?= max(1, (int)($ticket['cantidad_puestos'] ?? 1)) ?></dd>
        <dt><?= $en ? 'Boarding status' : 'Estado de abordaje' ?></dt><dd><?= $formato($estadoAbordaje) ?></dd>
        <dt><?= $en ? 'Booking status' : 'Estado de reserva' ?></dt><dd><?= $formato($estadoReservaTicket) ?></dd>
        <?php if ($motivoAdelanto !== ''): ?>
        <dt><?= $en ? 'Early departure reason' : 'Motivo de salida anticipada' ?></dt><dd><?= $formato($motivoAdelanto) ?></dd>
        <?php endif; ?>
        <?php if (!$noAbordo): ?>
        <dt class="section"><?= $en ? 'Payment' : 'Pago' ?></dt>
        <dt><?= $en ? 'Method' : 'Método' ?></dt><dd><?= $formato($metodoPago) ?></dd>
        <dt><?= $en ? 'Payment status' : 'Estado de pago' ?></dt><dd><?= $formato($estadoPago) ?></dd>
        <dt><?= $en ? 'Total' : 'Total' ?></dt><dd>$<?= number_format(TicketService::valor($ticket), 2, ',', '.') ?></dd>
        <?php endif; ?>
    </dl>
    <p class="print"><?= $en ? 'Printed: ' : 'Impreso: ' ?><?= $formato($fechaImpresion) ?></p>
    <?php endif; ?>
</main>
</body>
</html>
