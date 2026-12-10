<?php
/**
 * Admin/asignaciones.php
 * -----------------------------------------------------------------------------
 * MÓDULO: RECAUDO Y ABORDAJE  (Admin)
 * -----------------------------------------------------------------------------
 */
declare(strict_types=1);

require_once __DIR__ . '/../core/bootstrap.php';

Auth::requerirAdmin();
Auth::requerirAcceso('asignaciones');

if (!empty($_GET['ok']))       Flash::exito((string)$_GET['ok']);
elseif (!empty($_GET['error'])) Flash::error((string)$_GET['error']);

// Cierre automático de viajes vencidos (mantenimiento transversal)
ViajeService::cerrarVencidos();

/* -------------------------------------------------------------------------- */
/* Datos                                                                      */
/* -------------------------------------------------------------------------- */
$hoy = date('Y-m-d');
$fechasViaje = Database::all(
    "SELECT DISTINCT v.fec_via
       FROM viaje v
      WHERE EXISTS (
                SELECT 1 FROM reserva rp
                 WHERE rp.id_via_res = v.id_via AND rp.estado_pago = ?
            )
         OR (v.est_via = ? AND EXISTS (
                SELECT 1 FROM reserva rp
                 WHERE rp.id_via_res = v.id_via AND rp.estado_pago = ? AND rp.embarco = 1
            ))
      ORDER BY v.fec_via DESC",
    [Config::RES_CONFIRMADA, Config::VIA_FINALIZADO, Config::RES_PENDIENTE]
);
$fechasConResultados = array_map(static fn(array $fila): string => (string)$fila['fec_via'], $fechasViaje);
$fechaViaje = (string)($_GET['fecha_viaje'] ?? ($fechasConResultados[0] ?? $hoy));
$fechaValidada = DateTimeImmutable::createFromFormat('!Y-m-d', $fechaViaje);
if (!$fechaValidada || $fechaValidada->format('Y-m-d') !== $fechaViaje || !in_array($fechaViaje, $fechasConResultados, true)) {
    $fechaViaje = $fechasConResultados[0] ?? $hoy;
}

// El tablero de información reutiliza exactamente la misma regla monetaria.
$sqlValorReserva = InformacionService::sqlValorRecaudo();

$viajes = Database::all(
    "SELECT v.id_via, v.fec_via, v.hor_sal_via, v.val_via, v.cup_tot, v.cup_dis, v.est_via,
            r.nom_rut, r.ori_rut, r.des_rut, r.img_rut, r.val_rut,
            u.nom_usu AS conductor, veh.pla_veh,
            (SELECT COALESCE(SUM(res.cantidad_puestos), 0) FROM reserva res
              WHERE res.id_via_res = v.id_via AND res.estado_pago <> ?) AS vendidos,
            (SELECT COALESCE(SUM({$sqlValorReserva}), 0)
               FROM reserva res
              WHERE res.id_via_res = v.id_via AND res.estado_pago = ?) AS recaudo,
            (SELECT COALESCE(SUM({$sqlValorReserva}), 0) 
               FROM reserva res
              WHERE res.id_via_res = v.id_via AND res.estado_pago = ? AND res.embarco = 1) AS por_cobrar
       FROM viaje v
       LEFT JOIN rutas r     ON r.id_rut   = v.id_rut_via
       LEFT JOIN usuario u  ON u.id_usu   = v.id_usu_via
       LEFT JOIN vehiculo veh ON veh.id_veh = v.id_veh
      WHERE (v.est_via IN (?, ?)
         OR (v.est_via = ? AND EXISTS (
                SELECT 1 FROM reserva rp
                 WHERE rp.id_via_res = v.id_via AND rp.estado_pago = ? AND rp.embarco = 1
            )))
        AND (v.est_via <> ? OR v.fec_via = ?)
      ORDER BY CASE WHEN v.est_via = ? AND EXISTS (
                    SELECT 1 FROM reserva rp
                     WHERE rp.id_via_res = v.id_via AND rp.estado_pago = ? AND rp.embarco = 1
                ) THEN 0 ELSE 1 END,
               v.fec_via ASC, v.hor_sal_via ASC",
    [Config::RES_CANCELADA, Config::RES_CONFIRMADA, Config::RES_PENDIENTE,
     Config::VIA_PROGRAMADO, Config::VIA_EN_CURSO, Config::VIA_FINALIZADO, Config::RES_PENDIENTE,
     Config::VIA_FINALIZADO, $fechaViaje, Config::VIA_FINALIZADO, Config::RES_PENDIENTE]
);

// El recaudo consolidado solo se presenta cuando el viaje terminó.
$resumen = [
    'cupos_vendidos' => (int) Database::scalar(
        "SELECT COALESCE(SUM(res.cantidad_puestos), 0) FROM reserva res INNER JOIN viaje v ON v.id_via = res.id_via_res
          WHERE res.estado_pago = ? AND v.fec_via = ?",
        [Config::RES_CONFIRMADA, $fechaViaje]),
    'recaudo' => (float) Database::scalar(
        "SELECT COALESCE(SUM({$sqlValorReserva}), 0)
           FROM reserva res INNER JOIN viaje v ON v.id_via = res.id_via_res
          WHERE res.estado_pago = ? AND v.fec_via = ?",
        [Config::RES_CONFIRMADA, $fechaViaje]),
    'viajes_por_cobrar' => (int) Database::scalar(
        "SELECT COUNT(DISTINCT v.id_via) FROM viaje v
          INNER JOIN reserva res ON res.id_via_res = v.id_via
          WHERE v.est_via = ? AND v.fec_via = ? AND res.estado_pago = ? AND res.embarco = 1",
        [Config::VIA_FINALIZADO, $fechaViaje, Config::RES_PENDIENTE]),
    'importe_por_cobrar' => (float) Database::scalar(
        "SELECT COALESCE(SUM({$sqlValorReserva}), 0) 
           FROM reserva res INNER JOIN viaje v ON v.id_via = res.id_via_res
          WHERE res.estado_pago = ? AND res.embarco = 1 AND v.est_via = ? AND v.fec_via = ?",
        [Config::RES_PENDIENTE, Config::VIA_FINALIZADO, $fechaViaje]),
];

$pasajeros = Database::all(
    "SELECT id_usu, nom_usu, num_doc_usu, corre_usu
       FROM usuario WHERE id_rol_usu = ? AND estado = ?
      ORDER BY nom_usu ASC",
    [Config::ROL_PASAJERO, Config::USU_ACTIVO]
);

$tituloPagina = 'Recaudo y abordaje';
include __DIR__ . '/../views/partials/head.php';
?>
<?php include __DIR__ . '/../includes/sidebar.php'; ?>

<div class="sget-shell">
    <?php include __DIR__ . '/../includes/header.php'; ?>

    <main class="sget-main">
        <header class="sget-page-head">
            <div>
                <h1 class="sget-page-title">
                    <i class="fas fa-cash-register text-emerald-500"></i> Recaudo y abordaje
                </h1>
                <p class="sget-page-sub">
                    Consulta el recaudo de los viajes finalizados y liquida en conjunto los puestos abordados pendientes.
                </p>
            </div>
        </header>

        <?= Flash::render() ?>

        <!-- ============================== CAJA ============================== -->
        <section class="sget-grid sget-grid--kpi">
            <?php
            $kpis = [
                ['fa-sack-dollar', 'var(--sget-emerald)', 'Recaudado · ' . Fecha::legible($fechaViaje, false), InformacionService::money($resumen['recaudo']), 'recaudo'],
                ['fa-ticket', 'var(--sget-azul)', 'Puestos cobrados', InformacionService::numero($resumen['cupos_vendidos']), '*'],
                ['fa-route', 'var(--sget-ambars)', 'Viajes por cobrar', InformacionService::numero($resumen['viajes_por_cobrar']), 'por-cobrar'],
                ['fa-money-bill-wave', 'var(--sget-rojo)', 'Importe por cobrar', InformacionService::money($resumen['importe_por_cobrar']), 'por-cobrar'],
            ];
            foreach ($kpis as [$icono, $color, $titulo, $valor, $filtro]):
                $abrirFechas = $filtro === 'recaudo'; ?>
                <button type="button" class="sget-card sget-kpi" style="text-align:left;width:100%;cursor:pointer"
                        <?php if ($abrirFechas): ?>data-sget-abrir-fechas aria-pressed="false"
                        <?php else: ?>data-sget-filtro="<?= htmlspecialchars($filtro, ENT_QUOTES, 'UTF-8') ?>"
                        data-sget-filtro-de="data-caja" aria-pressed="<?= $filtro === '*' ? 'true' : 'false' ?>"<?php endif; ?>>
                    <span class="sget-kpi__icono"
                          style="background:color-mix(in srgb,<?= $color ?> 14%,transparent);color:<?= $color ?>">
                        <i class="fas <?= $icono ?>"></i></span>
                    <div style="min-width:0">
                        <p class="sget-label"><?= $titulo ?></p>
                        <p class="sget-kpi__valor" style="font-size:1.25rem"><?= $valor ?></p>
                    </div>
                </button>
            <?php endforeach; ?>
        </section>

        <form method="get" id="selectorFechaViaje" class="sget-card" style="display:<?= isset($_GET['fecha_viaje']) ? 'flex' : 'none' ?>;align-items:end;gap:1rem;flex-wrap:wrap;margin:1rem 0">
            <div class="sget-field" style="margin:0;min-width:13rem">
                <label class="sget-label" for="fecha_viaje">Fecha del viaje para consultar recaudo y cobros pendientes</label>
                <select class="sget-select" id="fecha_viaje" name="fecha_viaje">
                    <?php foreach ($fechasViaje as $filaFecha):
                        $opcionFecha = (string)$filaFecha['fec_via']; ?>
                        <option value="<?= htmlspecialchars($opcionFecha, ENT_QUOTES, 'UTF-8') ?>"
                            <?= $opcionFecha === $fechaViaje ? 'selected' : '' ?>>
                            <?= htmlspecialchars(Fecha::legible($opcionFecha, false), ENT_QUOTES, 'UTF-8') ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <button class="sget-btn sget-btn--primario" type="submit"><i class="fas fa-calendar-day"></i> Consultar fecha</button>
        </form>

        <p class="sget-help">
            <i class="fas fa-circle-info"></i>
            La fecha seleccionada corresponde a la fecha programada del viaje. El recaudo muestra lo cobrado en los viajes de ese día, y la lista de pendientes incluye solo viajes finalizados con abordaje confirmado.
        </p>

        <!-- ============================= VIAJES ============================= -->
        <?php if (empty($viajes)): ?>
            <div class="sget-vacio">
                <span class="sget-vacio__icono"><i class="fas fa-bus"></i></span>
                <h2 class="sget-label" style="font-size:.875rem">No hay viajes activos</h2>
                <p class="sget-page-sub" style="margin:0">Programa un viaje para poder registrar el recaudo.</p>
                <a class="sget-btn sget-btn--primario" style="margin-top:1rem" href="viajes.php">
                    <i class="fas fa-plus"></i> Ir a Programación de Viajes
                </a>
            </div>
        <?php else: ?>

            <section class="sget-grid sget-grid--ancho">
                <?php foreach ($viajes as $v):
                    $id          = (int)$v['id_via'];
                    $libres      = max(0, min((int)($v['cup_dis'] ?? $v['cup_tot']), (int)$v['cup_tot'] - (int)$v['vendidos']));
                    $totales     = (int)($v['cup_tot'] ?? 0);
                    $vendidos    = (int)$v['vendidos'];
                    $ocup        = $totales > 0 ? min(100, (int)round(($vendidos / $totales) * 100)) : 0;
                    $img         = trim((string)($v['img_rut'] ?? ''));
                    $viajeFinalizado = (string)$v['est_via'] === Config::VIA_FINALIZADO;
                    $recaudoReal = (float)$v['recaudo'];
                    $porCobrar   = (float)$v['por_cobrar'];
                ?>
                    <article class="sget-card sget-fila" data-sget-fila
                             data-viaje="<?= $id ?>"
                             data-caja="<?= $viajeFinalizado && $porCobrar > 0 ? 'por-cobrar' : 'otros' ?>"
                             style="display:flex;gap:1.25rem;flex-wrap:wrap">

                        <!-- Imagen de la ruta -->
                        <div style="flex:0 0 12rem;min-height:8rem;border-radius:var(--sget-radio);
                                    overflow:hidden;position:relative;background:var(--sget-superficie-2)">
                            <?php if ($img !== '' && file_exists(Config::raiz('img/rutas/' . $img))): ?>
                                <img src="../img/rutas/<?= htmlspecialchars($img, ENT_QUOTES, 'UTF-8') ?>"
                                     alt="<?= htmlspecialchars((string)$v['nom_rut'], ENT_QUOTES, 'UTF-8') ?>"
                                     loading="lazy" style="width:100%;height:100%;object-fit:cover">
                            <?php else: ?>
                                <span style="display:grid;place-items:center;height:100%;font-size:1.75rem;color:var(--sget-texto-tenue)">
                                    <i class="fas fa-route"></i>
                                </span>
                            <?php endif; ?>
                        </div>

                        <!-- Datos del viaje -->
                        <div style="flex:1 1 16rem;min-width:0">
                            <div style="display:flex;align-items:center;gap:.5rem;flex-wrap:wrap">
                                <span class="sget-badge sget-badge--neutro">#<?= $id ?></span>
                                <span class="sget-badge <?= ViajeService::claseEstado((string)$v['est_via']) ?>">
                                    <?= htmlspecialchars((string)$v['est_via'], ENT_QUOTES, 'UTF-8') ?>
                                </span>
                                <?php if ($libres === 0): ?>
                                    <span class="sget-badge sget-badge--error">Agotado</span>
                                <?php elseif ($ocup >= 80): ?>
                                    <span class="sget-badge sget-badge--aviso">Casi lleno</span>
                                <?php endif; ?>
                            </div>

                            <h3 style="margin:.5rem 0 .125rem;font-weight:800;font-size:1rem">
                                <?= htmlspecialchars((string)$v['nom_rut'], ENT_QUOTES, 'UTF-8') ?>
                            </h3>
                            <p class="sget-help" style="margin:0">
                                <?= htmlspecialchars(trim(($v['ori_rut'] ?? '') . ' → ' . ($v['des_rut'] ?? '')), ENT_QUOTES, 'UTF-8') ?>
                            </p>

                            <div class="sget-form-3col" style="margin-top:.875rem;gap:.5rem">
                                <div>
                                    <p class="sget-label">Salida</p>
                                    <p class="sget-mono" style="font-size:.8125rem">
                                        <?= Fecha::legible($v['fec_via'], false) ?><br>
                                        <span class="sget-suave"><?= Fecha::soloHora($v['hor_sal_via']) ?></span>
                                    </p>
                                </div>
                                <div>
                                    <p class="sget-label">Conductor</p>
                                    <p class="sget-truncar" style="font-size:.8125rem">
                                        <?= htmlspecialchars((string)($v['conductor'] ?: 'Sin asignar'), ENT_QUOTES, 'UTF-8') ?>
                                        <br><span class="sget-help sget-mono"><?= htmlspecialchars((string)($v['pla_veh'] ?: '—'), ENT_QUOTES, 'UTF-8') ?></span>
                                    </p>
                                </div>
                                <div>
                                    <p class="sget-label">Ocupación</p>
                                    <p class="sget-mono" style="font-size:.8125rem;font-weight:800">
                                        <?= $vendidos ?>/<?= $totales ?>
                                        <span class="sget-badge <?= $ocup >= 80 ? 'sget-badge--exito' : ($ocup >= 40 ? 'sget-badge--aviso' : 'sget-badge--neutro') ?>">
                                            <?= $ocup ?>%
                                        </span>
                                    </p>
                                </div>
                            </div>
                        </div>

                        <!-- Caja del viaje + acciones -->
                        <div style="flex:0 1 15rem;display:flex;flex-direction:column;gap:.625rem;min-width:0">
                            <div>
                                <p class="sget-label">Recaudado</p>
                                <p class="sget-mono" style="font-size:1.125rem;font-weight:800;color:var(--sget-emerald)">
                                    <?= InformacionService::money($recaudoReal) ?>
                                </p>
                                <p class="sget-help">
                                    Tarifa <?= InformacionService::money((float)$v['val_via']) ?> por puesto
                                </p>
                                <p class="sget-help">Pendiente por cobrar: <?= InformacionService::money($porCobrar) ?></p>
                            </div>

                            <div style="display:flex;gap:.5rem;margin-top:auto">
                                <?php if ((string)$v['est_via'] === Config::VIA_FINALIZADO && $porCobrar > 0): ?>
                                    <button type="button" class="sget-btn sget-btn--primario sget-btn--sm" style="flex:1"
                                            data-sget-accion="liquidarViaje" data-sget-viaje="<?= $id ?>"
                                            data-sget-total="<?= htmlspecialchars(InformacionService::money($porCobrar), ENT_QUOTES, 'UTF-8') ?>">
                                        <i class="fas fa-cash-register"></i> Liquidar recaudo del viaje
                                    </button>
                                <?php elseif ((string)$v['est_via'] === Config::VIA_PROGRAMADO && $libres > 0): ?>
                                    <button type="button" class="sget-btn sget-btn--primario sget-btn--sm" style="flex:1"
                                            data-sget-accion="agregarPasajeroRuta" data-sget-viaje="<?= $id ?>">
                                        <i class="fas fa-user-plus"></i> Pasajero en taquilla
                                    </button>
                                <?php elseif ((string)$v['est_via'] !== Config::VIA_FINALIZADO): ?>
                                    <span class="sget-help" style="align-self:center">El recaudo se liquida al finalizar el viaje.</span>
                                <?php endif; ?>
                                <button type="button" class="sget-btn sget-btn--neutro sget-btn--sm"
                                        data-sget-accion="verReservas" data-sget-viaje="<?= $id ?>"
                                        title="Ver y gestionar las reservas de este viaje">
                                    <i class="fas fa-list-check"></i>
                                    <?= InformacionService::numero($vendidos) ?>
                                </button>
                            </div>
                        </div>
                    </article>
                <?php endforeach; ?>
            </section>
        <?php endif; ?>
    </main>
</div>

<script>
document.addEventListener('DOMContentLoaded', function () {
    var botonRecaudo = document.querySelector('[data-sget-abrir-fechas]');
    var selectorFecha = document.getElementById('selectorFechaViaje');
    var campoFecha = document.getElementById('fecha_viaje');
    if (!botonRecaudo || !selectorFecha || !campoFecha) return;
    botonRecaudo.addEventListener('click', function () {
        selectorFecha.style.display = 'flex';
        botonRecaudo.setAttribute('aria-pressed', 'true');
        campoFecha.focus();
        selectorFecha.scrollIntoView({ behavior: 'smooth', block: 'center' });
    });
});
</script>

<!-- ============================ MODAL DE RECAUDO ============================ -->
<div class="sget-modal-wrap" id="modalRecaudo" data-sget-capa data-titulo="Registrar recaudo">
    <div class="sget-overlay"></div>

    <form class="sget-modal" data-sget-panel data-sget-confirm="payment" novalidate id="formRecaudo"
          role="dialog" aria-modal="true" aria-labelledby="tituloModalRecaudo">

        <header class="sget-modal__head">
            <div>
                <h2 class="sget-modal__titulo" id="tituloModalRecaudo">
                    <span class="sget-modal__icono"
                          style="background:color-mix(in srgb,var(--sget-emerald) 14%,transparent);color:var(--sget-emerald)">
                        <i class="fas fa-cash-register"></i>
                    </span>
                    <span>Registrar cobro</span>
                </h2>
                <p class="sget-modal__sub" data-sget-texto="viaje">Viaje</p>
            </div>
            <button type="button" class="sget-modal__cerrar" data-sget-cerrar aria-label="Cerrar">
                <i class="fas fa-times"></i>
            </button>
        </header>

        <div class="sget-modal__body sget-scroll">
            <?= Auth::campoToken() ?>
            <input type="hidden" name="modulo" value="reserva">
            <input type="hidden" name="accion" value="crear">
            <input type="hidden" name="id_via" data-sget-campo="id_via" value="0">
            <input type="hidden" name="id_usu" data-sget-campo="id_usu" value="0">

            <!-- TIPO DE PASAJERO -->
            <div class="sget-field">
                <label class="sget-label">Pasajero</label>
                <div style="display:grid;gap:.375rem;margin-top:.25rem">
                    <label class="sget-check" for="tipoRegistrado">
                        <input type="radio" id="tipoRegistrado" name="tipo_pasajero" value="registrado" checked>
                        <span>Pasajero registrado</span>
                    </label>
                    <label class="sget-check" for="tipoOcasional">
                        <input type="radio" id="tipoOcasional" name="tipo_pasajero" value="ocasional">
                        <span>Sin registro (ocasional)</span>
                    </label>
                </div>
            </div>

            <!-- PASAJERO REGISTRADO -->
            <div data-sget-bloque="registrado" style="margin-top:1rem">
                <div class="sget-field" data-campo="pasajero">
                    <label class="sget-label" for="selPasajero">
                        Buscar pasajero <span class="sget-label__req">*</span>
                    </label>
                    <select id="selPasajero" name="pasajero_registrado" class="sget-select">
                        <option value="">Selecciona un pasajero…</option>
                        <?php foreach ($pasajeros as $p): ?>
                            <option value="<?= (int)$p['id_usu'] ?>"
                                    data-nombre="<?= htmlspecialchars((string)$p['nom_usu'], ENT_QUOTES, 'UTF-8') ?>"
                                    data-tarifa="<?= (float)0 ?>">
                                <?= htmlspecialchars(trim($p['nom_usu'] . ' · ' . $p['num_doc_usu']), ENT_QUOTES, 'UTF-8') ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                    <span class="sget-error"><i class="fas fa-circle-exclamation"></i><span></span></span>
                </div>
            </div>

            <!-- PASAJERO OCASIONAL -->
            <div data-sget-bloque="ocasional" style="margin-top:1rem;display:none">
                <div class="sget-field" data-campo="nombre_ocasional">
                    <label class="sget-label" for="nombreOcasional">
                        Nombre completo <span class="sget-label__req">*</span>
                    </label>
                    <input type="text" id="nombreOcasional" name="nombre_ocasional" class="sget-input" maxlength="100"
                           placeholder="Nombre de quien viaja">
                    <span class="sget-error"><i class="fas fa-circle-exclamation"></i><span></span></span>
                </div>

                <div class="sget-form-2col" style="margin-top:1rem">
                    <div class="sget-field" data-campo="doc_ocasional">
                        <label class="sget-label" for="docOcasional">Documento (opcional)</label>
                        <input type="text" id="docOcasional" name="doc_ocasional" class="sget-input" maxlength="20"
                               inputmode="numeric" placeholder="Si lo tiene, se registra la cuenta">
                    </div>
                    <div class="sget-field" data-campo="tel_ocasional">
                        <label class="sget-label" for="telOcasional">Teléfono (opcional)</label>
                        <input type="text" id="telOcasional" name="tel_ocasional" class="sget-input" maxlength="20"
                               placeholder="Número de contacto (opcional)">
                    </div>
                </div>
            </div>

            <!-- PUESTOS Y VALOR -->
            <div class="sget-form-2col" style="margin-top:1rem">
                <div class="sget-field" data-campo="puestos">
                    <label class="sget-label" for="inputPuestos">
                        Puestos <span class="sget-label__req">*</span>
                    </label>
                    <input type="number" id="inputPuestos" name="puestos" class="sget-input" min="1" max="60" value="1"
                           data-sget-autofocus>
                    <span class="sget-error"><i class="fas fa-circle-exclamation"></i><span></span></span>
                    <span class="sget-help" data-sget-texto="cupos">Cupos libres: —</span>
                </div>

                <div class="sget-field" data-campo="metodo_pago">
                    <label class="sget-label" for="selectMetodo">Método de pago</label>
                    <select id="selectMetodo" name="metodo_pago" class="sget-select">
                        <?php foreach (ReservaService::metodosPago() as $m): ?>
                            <option value="<?= htmlspecialchars($m, ENT_QUOTES, 'UTF-8') ?>"><?= htmlspecialchars($m, ENT_QUOTES, 'UTF-8') ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>

            <div class="sget-field" style="margin-top:1rem" data-campo="valor_pagado">
                <label class="sget-label" for="inputValor">
                    Valor a cobrar <span class="sget-label__req">*</span>
                </label>
                <input type="number" id="inputValor" name="valor_pagado" class="sget-input sget-input--mono"
                       min="0" step="50" value="0">
                <span class="sget-error"><i class="fas fa-circle-exclamation"></i><span></span></span>
                <p class="sget-help">
                    Se calcula con la tarifa del viaje × puestos. Puedes ajustarlo si hubo descuento.
                </p>
            </div>

            <label class="sget-check" for="inputConfirmar" style="margin-top:1rem">
                <input type="checkbox" id="inputConfirmar" name="confirmar" value="1" checked>
                <span>
                    <strong>El pago se recibe ahora</strong><br>
                    <span class="sget-help">Desmárcalo si se cobra al embarcar: la reserva queda pendiente
                    y el cupo queda apartado igual.</span>
                </span>
            </label>
        </div>

        <footer class="sget-modal__foot">
            <button type="button" class="sget-btn sget-btn--neutro" data-sget-cerrar>Cancelar</button>
            <button type="submit" class="sget-btn sget-btn--primario">
                <i class="fas fa-receipt"></i> Registrar cobro
            </button>
        </footer>
    </form>
</div>

<!-- ===================== MODAL PASAJERO EN TAQUILLA ===================== -->
<div class="sget-modal-wrap" id="modalPasajeroRutaAdmin" data-sget-capa data-sget-titulo="Pasajero en taquilla">
    <div class="sget-overlay"></div>
    <form class="sget-modal sget-modal--sm" id="formPasajeroRutaAdmin" data-sget-panel novalidate role="dialog" aria-modal="true">
        <header class="sget-modal__head">
            <div>
                <h2 class="sget-modal__titulo"><span class="sget-modal__icono"><i class="fas fa-user-plus"></i></span> Agregar pasajero en taquilla</h2>
                <p class="sget-modal__sub" data-ruta-admin-etiqueta></p>
            </div>
            <button type="button" class="sget-modal__cerrar" data-sget-cerrar aria-label="Cerrar"><i class="fas fa-times"></i></button>
        </header>
        <div class="sget-modal__body sget-scroll">
            <?= Auth::campoToken() ?>
            <input type="hidden" name="id_via" value="0">
            <div class="sget-field"><label class="sget-label" for="rutaAdminNombre">Nombre completo *</label>
                <input class="sget-input" id="rutaAdminNombre" name="nombre" maxlength="100" required></div>
            <div class="sget-form-2col" style="margin-top:1rem">
                <div class="sget-field"><label class="sget-label" for="rutaAdminDocumento">Documento *</label>
                    <input class="sget-input" id="rutaAdminDocumento" name="documento" maxlength="30" required></div>
                <div class="sget-field"><label class="sget-label" for="rutaAdminTelefono">Teléfono</label>
                    <input class="sget-input" id="rutaAdminTelefono" name="telefono" maxlength="30"></div>
            </div>
            <div class="sget-form-2col" style="margin-top:1rem">
                <div class="sget-field"><label class="sget-label" for="rutaAdminOrigen">Origen *</label>
                    <input class="sget-input" id="rutaAdminOrigen" name="punto_abordaje" maxlength="120" required readonly></div>
                <div class="sget-field"><label class="sget-label" for="rutaAdminDestino">Destino *</label>
                    <input class="sget-input" id="rutaAdminDestino" name="destino_abordaje" maxlength="120" required readonly></div>
            </div>
            <div class="sget-form-2col" style="margin-top:1rem">
                <div class="sget-field"><label class="sget-label" for="rutaAdminPuestos">Puestos *</label>
                    <input class="sget-input" id="rutaAdminPuestos" name="cantidad_puestos" type="number" min="1" max="60" value="1" required></div>
                <div class="sget-field"><label class="sget-label" for="rutaAdminPago">Pago recibido *</label>
                    <select class="sget-select" id="rutaAdminPago" name="metodo_pago" required>
                        <option value="Efectivo">Pagó el pasaje ahora · efectivo</option>
                        <option value="Pago al abordar">Pago pendiente</option>
                    </select></div>
            </div>
            <p class="sget-help" style="margin-top:.75rem">Este pasajero quedará vinculado al viaje programado y aparecerá al conductor como pendiente de abordaje.</p>
        </div>
        <footer class="sget-modal__foot">
            <button type="button" class="sget-btn sget-btn--neutro" data-sget-cerrar>Cancelar</button>
            <button type="submit" class="sget-btn sget-btn--primario"><i class="fas fa-ticket"></i> Registrar pasajero</button>
        </footer>
    </form>
</div>

<!-- ========================= MODAL DE RESERVAS ========================= -->
<div class="sget-modal-wrap" id="modalReservasViaje" data-sget-capa data-titulo="Reservas del viaje">
    <div class="sget-overlay"></div>
    <div class="sget-modal sget-modal--lg" data-sget-panel role="dialog" aria-modal="true" aria-labelledby="tituloModalReservas">
        <header class="sget-modal__head">
            <div>
                <h2 class="sget-modal__titulo" id="tituloModalReservas">
                    <span class="sget-modal__icono"><i class="fas fa-ticket"></i></span>
                    <span>Reservas del viaje</span>
                </h2>
                <p class="sget-modal__sub" data-sget-texto="viaje">Viaje</p>
            </div>
            <button type="button" class="sget-modal__cerrar" data-sget-cerrar aria-label="Cerrar">
                <i class="fas fa-times"></i>
            </button>
        </header>

        <div class="sget-modal__body sget-scroll" data-sget-lista-reservas>
            <p class="sget-help">Cargando…</p>
        </div>

        <footer class="sget-modal__foot">
            <button type="button" class="sget-btn sget-btn--neutro" data-sget-cerrar>Cerrar</button>
        </footer>
    </div>
</div>

<script>
(function () {
    'use strict';

    var VIAJES = <?= json_encode(array_map(static function (array $v): array {
        return [
            'id'       => (int)$v['id_via'],
            'estado'   => (string)$v['est_via'],
            'etiqueta' => (string)$v['nom_rut'] . ' · ' . Fecha::legible($v['fec_via'], false) . ' ' . Fecha::soloHora($v['hor_sal_via']),
            'origen'   => (string)($v['ori_rut'] ?? ''),
            'destino'  => (string)($v['des_rut'] ?? ''),
            'tarifa'   => (float)$v['val_via'],
            'cupos'    => (int)$v['cup_dis'],
        ];
    }, $viajes), JSON_UNESCAPED_UNICODE) ?>;

    var form = document.getElementById('formRecaudo');
    if (!form) return;

    var viajeEnPantalla = 0;

    var selPasajero = form.querySelector('#selPasajero');
    var inputPuestos = form.querySelector('#inputPuestos');
    var inputValor   = form.querySelector('#inputValor');
    var bloqueReg    = form.querySelector('[data-sget-bloque="registrado"]');
    var bloqueOcas   = form.querySelector('[data-sget-bloque="ocasional"]');
    var selectMetodo = form.querySelector('#selectMetodo');
    var confirmarPago = form.querySelector('#inputConfirmar');
    var valorTocado  = false;

    function sincronizarMetodoPago() {
        var pagoAlAbordar = selectMetodo.value.toLowerCase() === 'efectivo al abordar';
        confirmarPago.disabled = pagoAlAbordar;
        confirmarPago.checked = !pagoAlAbordar;
    }

    function viajeActual() {
        return VIAJES.find(function (v) { return v.id === parseInt(form.id_via.value, 10); }) || null;
    }

    function recalcular() {
        var v = viajeActual();
        if (!v) return;

        var max = Math.max(1, v.cupos);
        if (parseInt(inputPuestos.value, 10) > max) inputPuestos.value = max;
        if (parseInt(inputPuestos.value, 10) < 1) inputPuestos.value = 1;

        form.querySelector('[data-sget-texto="cupos"]').textContent =
            v.cupos > 0 ? ('Cupos libres: ' + v.cupos) : 'Este viaje no tiene cupos libres';

        if (!valorTocado) {
            inputValor.value = Math.round(v.tarifa * parseInt(inputPuestos.value, 10));
        }
    }

    /* --- Tipo de pasajero --- */
    form.querySelectorAll('input[name="tipo_pasajero"]').forEach(function (r) {
        r.addEventListener('change', function () {
            var ocasional = r.value === 'ocasional' && r.checked;
            bloqueReg.style.display = ocasional ? 'none' : '';
            bloqueOcas.style.display = ocasional ? '' : 'none';
            form.id_usu.value = ocasional ? 0 : (selPasajero.value || 0);
        });
    });

    selPasajero.addEventListener('change', function () { form.id_usu.value = selPasajero.value || 0; });
    selectMetodo.addEventListener('change', sincronizarMetodoPago);
    inputPuestos.addEventListener('input', recalcular);
    inputValor.addEventListener('input', function () { valorTocado = true; });

    /* --- Apertura --- */
    window.SGETRecaudo = {
        abrir: function (idViaje) {
            var v = viajeActual.call(null) || VIAJES.find(function (x) { return x.id === idViaje; });
            if (!v) return;

            form.reset();
            sincronizarMetodoPago();
            SGETModal.limpiarErrores(form);
            valorTocado = false;

            form.id_via.value = v.id;
            form.id_usu.value = 0;
            bloqueReg.style.display = '';
            bloqueOcas.style.display = 'none';

            modal.querySelector('[data-sget-texto="viaje"]').textContent = 'Viaje #' + v.id + ' · ' + v.etiqueta;

            SGETModal.abrir('modalRecaudo');
            recalcular();
        },

        verReservas: function (idViaje) {
            viajeEnPantalla = idViaje;
            var v = VIAJES.find(function (x) { return x.id === idViaje; });
            var cont = document.querySelector('[data-sget-lista-reservas]');
            document.querySelector('#modalReservasViaje [data-sget-texto="viaje"]').textContent =
                v ? ('Viaje #' + v.id + ' · ' + v.etiqueta) : ('Viaje #' + idViaje);

            SGETModal.abrir('modalReservasViaje');
            cont.innerHTML = '<p class="sget-help">Cargando…</p>';
            cargarReservas(idViaje, cont);
        }
    };

    /* --- Listado de reservas del viaje --- */
    function cargarReservas(idViaje, cont) {
        var cuerpo = new FormData();
        cuerpo.append('_token', SGETModal.__token);
        cuerpo.append('modulo', 'reserva');
        cuerpo.append('accion', 'porViaje');
        cuerpo.append('id', idViaje);

        fetch('../api/index.php', {
            method: 'POST', body: cuerpo,
            headers: { 'X-Requested-With': 'XMLHttpRequest' },
            credentials: 'same-origin'
        })
            .then(function (r) { return r.json(); })
            .then(function (j) {
                var manifiesto = (j.datos && j.datos.manifiesto) || [];
                var viajeSeleccionado = VIAJES.find(function (viaje) { return viaje.id === idViaje; });
                var viajeFinalizado = viajeSeleccionado && viajeSeleccionado.estado === 'Finalizado';
                if (!manifiesto.length) {
                    cont.innerHTML = '<div class="sget-vacio" style="border:none;background:transparent">' +
                        '<span class="sget-vacio__icono"><i class="fas fa-ticket"></i></span>' +
                        '<p class="sget-help">Este viaje todavía no tiene reservas.</p></div>';
                    return;
                }

                cont.innerHTML = '<div class="sget-table-wrap"><table class="sget-table sget-table--compacta">' +
                    '<thead><tr><th>Pasajero</th><th>Documento</th><th class="sget-centro">Puestos</th>' +
                    '<th>Estado</th><th class="sget-centro">Embarque</th><th class="acciones">Debe</th><th></th></tr></thead><tbody>' +
                    manifiesto.map(function (m) {
                        var cancelado = m.cancelados > 0 && m.pagados === 0 && m.pendientes === 0;
                        var todoPagado = m.pendientes === 0 && !cancelado;
                        var puestosEmbarcadosPendientes = Number(m.pendientes_embarcados || 0);
                        var total = Number(m.debe_embarcados || 0);
                        var tramoTemporal = Number(m.es_temporal) === 1
                            ? '<br><span class="sget-badge sget-badge--info">Temporal · ' +
                                esc((m.tramos_temporales || []).map(function (tramo) {
                                    return tramo.origen + ' → ' + tramo.destino;
                                }).join(', ')) + '</span>'
                            : '';

                        var noSePresento = m.no_embarcaron > 0 && m.embarcaron === 0;
                        var estadoPago = cancelado
                            ? '<span class="sget-badge sget-badge--error">Cancelada</span>'
                            : (noSePresento
                                ? '<span class="sget-badge sget-badge--error">No abordó</span>'
                                : (todoPagado
                                ? '<span class="sget-badge sget-badge--exito">Pagada</span>'
                                : '<span class="sget-badge sget-badge--aviso">' + m.pendientes + ' pendiente(s)</span>'));

                        var embarque = m.no_embarcaron > 0 && m.embarcaron === 0
                            ? '<span class="sget-badge sget-badge--error" title="' + esc(m.motivo || 'No se presentó') + '">No se presentó</span>'
                            : (m.embarcaron > 0
                                ? '<span class="sget-badge sget-badge--exito">Embarcó</span>'
                                : '<span class="sget-badge sget-badge--neutro">Sin definir</span>');

                var botones = noSePresento && m.pagados > 0
                    ? '<button type="button" class="sget-btn sget-btn--neutro sget-btn--sm" ' +
                      'data-sget-accion="devolverNoPresente" data-sget-viaje="' + idViaje + '" ' +
                      'data-sget-pasajero="' + m.id_pasajero + '" data-sget-nombre="' + esc(m.pasajero).replace(/\"/g, '&quot;') + '" ' +
                      'data-sget-documento="' + esc(m.num_doc_usu).replace(/\"/g, '&quot;') + '" ' +
                      'data-sget-motivo="' + esc(m.motivo || '').replace(/\"/g, '&quot;') + '" ' +
                      'data-sget-valor="' + Number(m.monto_pagado || 0) + '">' +
                      '<i class="fas fa-rotate-left"></i> Registrar devolución</button>'
                    : ((cancelado || noSePresento) ? '' :
                            (todoPagado
                                ? (!viajeFinalizado
                                ? '<button type="button" class="sget-icon-btn sget-icon-btn--peligro" ' +
                                  'title="Cancelar la reserva" data-sget-cancelar-pasajero="' + m.id_pasajero + '" ' +
                                  'data-sget-viaje="' + idViaje + '"><i class="fas fa-ban"></i></button>' : '')
                                : '<span class="sget-help" title="El recaudo se liquida como un total del viaje, no por pasajero">' +
                                  (puestosEmbarcadosPendientes > 0
                                    ? (viajeFinalizado ? 'Incluido en la liquidación del viaje' : 'Se liquida al finalizar el viaje')
                                    : 'Sin abordaje confirmado') + '</span>'));

                        return '<tr' + (cancelado ? ' style="opacity:.55"' : '') + '>' +
                            '<td data-label="Pasajero" class="sget-truncar">' + esc(m.pasajero) + tramoTemporal +
                                (m.tel_usu ? '<br><span class="sget-help sget-mono">' + esc(m.tel_usu) + '</span>' : '') + '</td>' +
                            '<td data-label="Documento" class="sget-mono sget-suave">' + esc(m.num_doc_usu) + '</td>' +
                            '<td data-label="Puestos" class="sget-centro sget-mono" style="font-weight:800">' + m.puestos + '</td>' +
                            '<td data-label="Estado">' + estadoPago + '</td>' +
                            '<td data-label="Embarque" class="sget-centro">' + embarque + '</td>' +
                            '<td class="acciones" data-label="Debe"><span class="sget-mono" style="font-weight:800">' +
                                (total > 0 ? '$' + total.toLocaleString('es-CO') : '—') + '</span></td>' +
                            '<td class="acciones">' + botones + '</td>' +
                        '</tr>';
                    }).join('') +
                    '</tbody></table>' +
                    '<p class="sget-help" style="margin-top:.75rem">' +
                    '<i class="fas fa-circle-info"></i> Los pagos recibidos en ruta se cuentan de inmediato. Los pagos pendientes se liquidan al finalizar el viaje y solo para pasajeros con abordaje confirmado.</p>' +
                    '</div>';
            })
            .catch(function () { cont.innerHTML = '<p class="sget-help">No se pudo cargar el listado.</p>'; });
    }

    function esc(texto) {
        var d = document.createElement('div');
        d.textContent = texto == null ? '' : String(texto);
        return d.innerHTML;
    }

    /* Cierre directo del detalle: el modal de reservas se conserva abierto
       mientras llegan sus datos; estos manejadores garantizan que su X y su
       botón Cerrar respondan aunque se abra una confirmación anidada. */
    var modalReservas = document.getElementById('modalReservasViaje');
    if (modalReservas) {
        modalReservas.querySelectorAll('[data-sget-cerrar]').forEach(function (boton) {
            boton.addEventListener('click', function (evento) {
                evento.preventDefault();
                evento.stopPropagation();
                SGETModal.cerrar('modalReservasViaje');
            });
        });
        var fondoReservas = modalReservas.querySelector('.sget-overlay');
        if (fondoReservas) fondoReservas.addEventListener('click', function (evento) {
            evento.stopPropagation();
            SGETModal.cerrar('modalReservasViaje');
        });
    }

    /* --- Acciones de liquidación del viaje y cancelación --- */
    document.addEventListener('click', function (e) {
        var agregarRuta = e.target.closest('[data-sget-accion="agregarPasajeroRuta"]');
        if (agregarRuta) {
            e.preventDefault();
            var viajeRuta = VIAJES.find(function (v) { return v.id === parseInt(agregarRuta.dataset.sgetViaje, 10); });
            var formRuta = document.getElementById('formPasajeroRutaAdmin');
            if (!viajeRuta || !formRuta) return;
            formRuta.reset();
            SGETModal.limpiarErrores(formRuta);
            formRuta.querySelector('[name="id_via"]').value = viajeRuta.id;
            formRuta.querySelector('[data-ruta-admin-etiqueta]').textContent = 'Viaje #' + viajeRuta.id + ' · ' + viajeRuta.etiqueta;
            formRuta.querySelector('#rutaAdminOrigen').value = viajeRuta.origen;
            formRuta.querySelector('#rutaAdminDestino').value = viajeRuta.destino;
            formRuta.querySelector('#rutaAdminPuestos').max = Math.max(1, viajeRuta.cupos);
            formRuta.querySelector('#rutaAdminPuestos').value = 1;
            formRuta.dataset.tarifa = viajeRuta.tarifa;
            SGETModal.abrir('modalPasajeroRutaAdmin');
            return;
        }

        var devolver = e.target.closest('[data-sget-accion="devolverNoPresente"]');
        if (devolver) {
            e.preventDefault();
            var nombreDevolucion = prompt('Confirma el nombre completo del pasajero:', devolver.dataset.sgetNombre || '');
            if (nombreDevolucion === null) return;
            var documentoDevolucion = prompt('Confirma el número de documento:', devolver.dataset.sgetDocumento || '');
            if (documentoDevolucion === null) return;
            var motivoNoAbordo = prompt('Motivo por el que no abordó (mínimo 5 caracteres):', devolver.dataset.sgetMotivo || '');
            if (motivoNoAbordo === null) return;
            var motivoDevolucion = prompt('Motivo de la solicitud de devolución (mínimo 5 caracteres):', '');
            if (motivoDevolucion === null) return;
            if (motivoNoAbordo.trim().length < 5 || motivoDevolucion.trim().length < 5) {
                SGETModal.toast('Escribe ambos motivos con al menos 5 caracteres.', 'error');
                return;
            }
            SGETModal.confirmar({
                titulo: 'Registrar devolución realizada',
                cuerpo: 'Se registrará la devolución de $' + Number(devolver.dataset.sgetValor || 0).toLocaleString('es-CO') + ' y se cancelará la reserva. Continúa solo si el dinero ya fue entregado al pasajero.',
                textoOk: 'Registrar devolución',
                peligro: true,
                icono: 'fa-rotate-left'
            }).then(function (confirmado) {
                if (!confirmado) return;
                var datosDevolucion = new FormData();
                datosDevolucion.append('_token', SGETModal.__token);
                datosDevolucion.append('modulo', 'reserva');
                datosDevolucion.append('accion', 'devolverNoPresente');
                datosDevolucion.append('id_via', devolver.dataset.sgetViaje);
                datosDevolucion.append('id_usu', devolver.dataset.sgetPasajero);
                datosDevolucion.append('nombre', nombreDevolucion.trim());
                datosDevolucion.append('documento', documentoDevolucion.trim());
                datosDevolucion.append('motivo_no_abordo', motivoNoAbordo.trim());
                datosDevolucion.append('motivo_devolucion', motivoDevolucion.trim());
                devolver.disabled = true;
                fetch('../api/index.php', { method: 'POST', body: datosDevolucion,
                    headers: { 'X-Requested-With': 'XMLHttpRequest' }, credentials: 'same-origin' })
                    .then(function (r) { return r.json(); })
                    .then(function (j) {
                        SGETModal.toast(j.mensaje || 'No se pudo registrar la devolución.', j.status === 'ok' ? 'exito' : 'error');
                        if (j.status === 'ok') cargarReservas(viajeEnPantalla, document.querySelector('[data-sget-lista-reservas]'));
                        else devolver.disabled = false;
                    }).catch(function () { devolver.disabled = false; SGETModal.toast('No se pudo registrar la devolución.', 'error'); });
            });
            return;
        }

        var liquidar = e.target.closest('[data-sget-accion="liquidarViaje"]');
        if (liquidar) {
            e.preventDefault();
            var idViaje = parseInt(liquidar.dataset.sgetViaje, 10);
            var total = liquidar.dataset.sgetTotal || '';
            if (!window.confirm('¿Confirmas la liquidación del recaudo total (' + total + ') del viaje #' + idViaje + '? Solo se incluirán puestos abordados y pendientes de cobro.')) return;
            var cuerpo = new FormData();
            cuerpo.append('_token', SGETModal.__token);
            cuerpo.append('modulo', 'reserva');
            cuerpo.append('accion', 'cobrarViaje');
            cuerpo.append('id_viaje', String(idViaje));
            liquidar.disabled = true;

            fetch('../api/index.php', {
                method: 'POST', body: cuerpo,
                headers: { 'X-Requested-With': 'XMLHttpRequest' },
                credentials: 'same-origin'
            })
                .then(function (r) { return r.json(); })
                .then(function (j) {
                    SGETModal.toast(j.mensaje, j.status === 'ok' ? 'exito' : 'error');
                    if (j.status === 'ok') setTimeout(function () { location.reload(); }, 900);
                    else liquidar.disabled = false;
                })
                .catch(function () {
                    SGETModal.toast('No se pudo liquidar el recaudo. Inténtalo de nuevo.', 'error');
                    liquidar.disabled = false;
                });
            return;
        }

        var cancelar = e.target.closest('[data-sget-cancelar-pasajero]');
        if (cancelar) {
            e.preventDefault();
            SGETModal.confirmarMotivo({
                icono: 'fa-ban',
                titulo: 'Cancelar la reserva',
                cuerpo: 'Se cancelarán TODOS los puestos de este pasajero en el viaje. Indica el motivo para guardarlo en la reserva y notificárselo al pasajero.',
                textoOk: 'Sí, cancelar',
                etiquetaAnotacion: 'Motivo de cancelación',
                anotacionObligatoria: true,
                minimo: 5,
                placeholderAnotacion: 'Escribe por qué se cancela esta reserva...',
                textoAyuda: 'El motivo quedará registrado en la reserva y se enviará al pasajero.',
                textoError: 'Escribe el motivo de cancelación (mínimo 5 caracteres).'
            }).then(function (decision) {
                var cuerpo = new FormData();
                cuerpo.append('_token', SGETModal.__token);
                cuerpo.append('modulo', 'reserva');
                cuerpo.append('accion', 'cancelar');
                cuerpo.append('id_pasajero', cancelar.dataset.sgetCancelarPasajero);
                cuerpo.append('id_via', cancelar.dataset.sgetViaje);
                cuerpo.append('motivo', decision.anotacion);

                fetch('../api/index.php', {
                    method: 'POST', body: cuerpo,
                    headers: { 'X-Requested-With': 'XMLHttpRequest' },
                    credentials: 'same-origin'
                })
                    .then(function (r) { return r.json(); })
                    .then(function (j) {
                        SGETModal.toast(j.mensaje, j.status === 'ok' ? 'exito' : 'error');
                        if (j.status === 'ok') {
                            cargarReservas(viajeEnPantalla, document.querySelector('[data-sget-lista-reservas]'));
                        }
                    });
            });
        }
    });

    /* --- Abrir el detalle de reservas desde las tarjetas de viaje --- */
    document.addEventListener('click', function (e) {
        var boton = e.target.closest('[data-sget-accion="verReservas"]');
        if (!boton) return;
        e.preventDefault();

        var id = parseInt(boton.dataset.sgetViaje, 10);
        window.SGETRecaudo.verReservas(id);
    });

    var modal = document.getElementById('modalRecaudo');

    var formRutaAdmin = document.getElementById('formPasajeroRutaAdmin');
    if (formRutaAdmin) formRutaAdmin.addEventListener('submit', function (e) {
        e.preventDefault();
        var datosRuta = new FormData(formRutaAdmin);
        var puestosRuta = parseInt(datosRuta.get('cantidad_puestos'), 10);
        var tarifaRuta = Number(formRutaAdmin.dataset.tarifa || 0);
        var maxRuta = parseInt(formRutaAdmin.querySelector('#rutaAdminPuestos').max, 10) || 1;
        var erroresRuta = {};
        ['nombre', 'documento', 'punto_abordaje', 'destino_abordaje'].forEach(function (campo) {
            if (!String(datosRuta.get(campo) || '').trim()) erroresRuta[campo] = 'Este campo es obligatorio.';
        });
        if (!Number.isInteger(puestosRuta) || puestosRuta < 1 || puestosRuta > maxRuta) erroresRuta.cantidad_puestos = 'La cantidad supera los puestos disponibles.';
        if (Object.keys(erroresRuta).length) { SGETModal.errores(erroresRuta, formRutaAdmin); return; }
        datosRuta.append('modulo', 'reserva');
        datosRuta.append('accion', 'pasajeroEnRutaAdmin');
        datosRuta.append('valor_pagado', String(tarifaRuta));
        var enviarRuta = formRutaAdmin.querySelector('button[type="submit"]');
        enviarRuta.disabled = true;
        fetch('../api/index.php', { method: 'POST', body: datosRuta,
            headers: { 'X-Requested-With': 'XMLHttpRequest' }, credentials: 'same-origin' })
            .then(function (r) { return r.json(); })
            .then(function (j) {
                SGETModal.toast(j.mensaje || 'No se pudo registrar el pasajero.', j.status === 'ok' ? 'exito' : 'error');
                if (j.status === 'ok') { SGETModal.cerrar('modalPasajeroRutaAdmin'); window.location.reload(); }
                else enviarRuta.disabled = false;
            }).catch(function () { enviarRuta.disabled = false; SGETModal.toast('No se pudo registrar el pasajero.', 'error'); });
    });

    /* --- Envío --- */
    form.addEventListener('submit', function (e) {
        e.preventDefault();

        var datos = new FormData(form);
        var v = viajeActual();
        var ocasional = form.querySelector('input[name="tipo_pasajero"]:checked').value === 'ocasional';

        var errores = {};
        if (!ocasional && !datos.get('id_usu')) {
            errores.pasajero = 'Selecciona el pasajero que va a viajar.';
        }
        if (ocasional && !String(datos.get('nombre_ocasional') || '').trim()) {
            errores.nombre_ocasional = 'Escribe el nombre del pasajero.';
        }
        if (parseInt(datos.get('puestos'), 10) < 1) errores.puestos = 'Debe ser al menos un puesto.';
        if (v && parseInt(datos.get('puestos'), 10) > v.cupos) {
            errores.puestos = 'Solo quedan ' + v.cupos + ' cupos libres en este viaje.';
        }
        if (parseFloat(datos.get('valor_pagado')) < 0) errores.valor_pagado = 'El valor no puede ser negativo.';

        if (Object.keys(errores).length) {
            SGETModal.errores(errores, form);
            return;
        }

        if (ocasional) {
            datos.set('accion', 'ocasional');
        }

        var btn = form.querySelector('button[type="submit"]');
        btn.disabled = true;
        btn.innerHTML = '<i class="fas fa-circle-notch fa-spin"></i> Registrando…';

        fetch('../api/index.php', {
            method: 'POST', body: datos,
            headers: { 'X-Requested-With': 'XMLHttpRequest' },
            credentials: 'same-origin'
        })
            .then(function (r) { return r.json(); })
            .then(function (j) {
                if (j.status === 'ok') {
                    SGETModal.toast(j.mensaje, 'exito');
                    SGETModal.cerrar('modalRecaudo');
                    setTimeout(function () { location.reload(); }, 900);
                } else {
                    SGETModal.toast(j.mensaje || 'No se pudo registrar el cobro.', 'error');
                    if (j.errores) SGETModal.errores(j.errores, form);
                }
            })
            .catch(function () { SGETModal.toast('Error de comunicación con el servidor.', 'error'); })
            .finally(function () {
                btn.disabled = false;
                btn.innerHTML = '<i class="fas fa-receipt"></i> Registrar cobro';
            });
    });
})();
</script>

<?php
$jsExtra = ['sget-page.js'];
include __DIR__ . '/../views/partials/foot.php';
