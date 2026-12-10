<?php
/**
 * Pasajero/pasajero.php
 * -----------------------------------------------------------------------------
 * PANEL DEL PASAJERO
 * -----------------------------------------------------------------------------
 * QUÉ CAMBIA EN ESTA SEGUNDA RONDA
 *   · Las consultas iban por `mysqli` con `$documento` e `$id_pasajero`
 *     concatenados dentro del SQL. El valor venía de la sesión, así que no era
 *     inyección desde fuera, pero sí era SQL construido a mano con un patrón
 *     que, copiado una vez más, sí lo sería. Ahora la identidad se toma de
 *     `Auth::id()` (que es `int`) y todo va por PDO con sentencias preparadas.
 *   · Se añade el flujo que faltaba: REPORTAR. Antes la acción `reporte.crear`
 *     existía en la API pero quedaba detrás de `requerirAdmin()`, así que el
 *     pasajero no tenía ninguna forma de crear un reporte.
 *   · El enlace al comprobante PDF se retiró de la tabla (ya no se imprime ticket aquí).
 * -----------------------------------------------------------------------------
 */
declare(strict_types=1);

require_once __DIR__ . '/../core/bootstrap.php';

Auth::requerirSesion();
Auth::requerirRol(Config::ROL_PASAJERO);
ViajeService::sincronizarEstado(true);

$nombreReal   = Auth::nombre();
$idPasajero   = Auth::id();

/* 1. Viajes REALIZADOS por el pasajero (contados por reserva, no por viaje).
      Solo cuentan los viajes finalizados cuya reserva no fue cancelada y en
      los que el pasajero no figura como "No abordó". Antes se contaban todas
      las reservas, incluidas las canceladas y las no abordadas. */
$totalViajes = (int) Database::scalar(
    'SELECT COUNT(*)
       FROM reserva res
       INNER JOIN viaje v ON res.id_via_res = v.id_via
      WHERE res.id_usu_res = ?
        AND v.est_via = ?
        AND res.estado_pago <> ?
        AND (res.embarco IS NULL OR res.embarco = 1)',
    [$idPasajero, Config::VIA_FINALIZADO, Config::RES_CANCELADA]
);

/* 2. Últimos 5 viajes del pasajero para el panel. */
$historial = Database::all(
        'SELECT v.*, rt.nom_rut, res.fech_res, res.id_res, res.estado_pago, res.metodo_pago, res.valor_pagado, res.embarco,
            res.es_temporal, res.punto_abordaje, res.destino_abordaje, res.cantidad_puestos, res.asientos_asignados,
            v.id_usu_via, u.nom_usu AS nombre_conductor
       FROM reserva res
       INNER JOIN viaje v      ON res.id_via_res = v.id_via
       LEFT  JOIN rutas rt     ON v.id_rut_via  = rt.id_rut
       LEFT  JOIN usuario u    ON v.id_usu_via   = u.id_usu
      WHERE res.id_usu_res = ?
      ORDER BY CASE WHEN v.est_via = ? THEN 0 ELSE 1 END,
               res.fech_res DESC, res.id_res DESC
      LIMIT 5',
    [$idPasajero, Config::VIA_EN_CURSO]
);

/* 3. Rutas disponibles para el buscador de reserva. */
$rutasDisponibles = Database::all('SELECT id_rut, nom_rut FROM rutas ORDER BY nom_rut ASC');

/* 4. Viajes sobre los que este pasajero puede abrir un reporte. */
$viajesReportables = ReporteService::viajesReportables($idPasajero);
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>SGET - Panel Pasajero</title>
    <!-- Tailwind CSS -->
    <script src="https://cdn.tailwindcss.com"></script>
    <!-- SISTEMA VISUAL SGET (CSS modular): tema, componentes, modales y responsive -->
    <link rel="stylesheet" href="../assets/css/01-base.css?v=<?= @filemtime('../assets/css/01-base.css') ?: '1' ?>">
    <link rel="stylesheet" href="../assets/css/02-layout.css?v=<?= @filemtime('../assets/css/02-layout.css') ?: '1' ?>">
    <link rel="stylesheet" href="../assets/css/03-componentes.css?v=<?= @filemtime('../assets/css/03-componentes.css') ?: '1' ?>">
    <link rel="stylesheet" href="../assets/css/04-modales.css?v=<?= @filemtime('../assets/css/04-modales.css') ?: '1' ?>">
    <link rel="stylesheet" href="../assets/css/05-tablas.css?v=<?= @filemtime('../assets/css/05-tablas.css') ?: '1' ?>">
    <link rel="stylesheet" href="../assets/css/06-responsive.css?v=<?= @filemtime('../assets/css/06-responsive.css') ?: '1' ?>">
    <link rel="stylesheet" href="../assets/css/07-transiciones.css?v=<?= @filemtime('../assets/css/07-transiciones.css') ?: '1' ?>">
    <script src="../assets/js/theme-init.js?v=<?= @filemtime('../assets/js/theme-init.js') ?: '1' ?>"></script>
    <script>
        tailwind.config = {
            darkMode: 'class',
            theme: {
                extend: {
                    colors: {
                        'neon-azul': '#38bdf8',
                        'neon-morado': '#a855f7'
                    }
                }
            }
        }
    </script>
    <!-- FontAwesome para Iconos -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <!-- Vinculación al CSS personalizado -->
    <link rel="stylesheet" href="../css/style.css?v=<?= @filemtime(__DIR__ . '/../css/style.css') ?: '1' ?>">
    <style>
        .custom-scrollbar::-webkit-scrollbar {
            height: 6px;
        }
        .custom-scrollbar::-webkit-scrollbar-track {
            background: rgba(255, 255, 255, 0.05);
            border-radius: 8px;
        }
        .custom-scrollbar::-webkit-scrollbar-thumb {
            background: rgba(148, 163, 184, 0.3);
            border-radius: 8px;
        }
        .custom-scrollbar::-webkit-scrollbar-thumb:hover {
            background: rgba(56, 189, 248, 0.5);
        }
    </style>
</head>
<body class="bg-slate-50 dark:bg-[#0b0f19] text-slate-800 dark:text-slate-100 min-h-screen antialiased">

    <!-- INCLUSIÓN DIRECTA DEL SIDEBAR FIJO -->
    <?php include '../includes/sidebar.php'; ?>

    <!-- MAIN CON MARGEN IZQUIERDO (ml-64) PARA ALINEARSE AL SIDEBAR -->
    <main class="flex-1 ml-64 flex flex-col min-h-screen min-w-0" data-sget-viajes-live data-firma-viajes="<?= htmlspecialchars(ViajeService::firmaVista(Auth::rol(), Auth::id()), ENT_QUOTES, 'UTF-8') ?>">

        <!-- HEADER MODULAR -->
        <?php include '../includes/header.php'; ?>

        <!-- CONTENIDO DEL DASHBOARD -->
        <div class="p-8 space-y-8 flex-1 min-w-0">
            
            <!-- Alerta de Calificación Exitosa -->
            <?php if (isset($_GET['res']) && $_GET['res'] == 'ok'): ?>
                <div class="p-4 bg-emerald-500/10 border border-emerald-500/20 text-emerald-400 rounded-2xl flex items-center justify-between shadow-lg shadow-emerald-950/20 animate-pulse max-w-6xl">
                    <div class="flex items-center gap-3">
                        <i class="fas fa-check-circle text-lg"></i>
                        <span class="font-bold text-xs uppercase tracking-wider">¡Gracias! Tu calificación se guardó correctamente.</span>
                    </div>
                    <button onclick="this.parentElement.remove()" class="text-emerald-400 opacity-60 hover:opacity-100 transition-opacity">
                        <i class="fas fa-times"></i>
                    </button>
                </div>
            <?php endif; ?>

            <!-- Bienvenida con Título, Botón de Ayuda (?) y Botón Reserva (+) -->
            <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4 bg-white dark:bg-[#1e293b]/50 p-4 rounded-2xl border border-slate-200 dark:border-white/5 shadow-sm max-w-6xl">
                <div>
                    <div class="flex items-center gap-2.5">
                        <h1 class="text-3xl font-extrabold text-slate-900 dark:text-white tracking-tight">¡Hola, <?php echo explode(' ', $nombreReal)[0]; ?>!</h1>
                        
                        <!--
                             BOTÓN DE AYUDA DEL MÓDULO · RETIRADO
                             Este «?» por pantalla se sustituyó por UNO SOLO global en la
                             esquina inferior derecha (views/modals/ayuda.php), que además
                             cambia de contenido según el rol y el módulo. Con estos botones
                             repartidos, cada módulo llevaba su propia copia de la guía y se
                             desincronizaban entre sí.
                        -->

                    </div>
                    <p class="text-xs text-slate-500 dark:text-slate-400 mt-1">Gestiona tus reservas de transporte y califica tus trayectos.</p>
                </div>

                <!-- ACCIONES PRINCIPALES DEL PANEL -->
                <div class="flex flex-wrap items-center gap-2 self-start sm:self-auto">
                    <a href="viajes_pasajero.php" class="inline-flex items-center justify-center gap-2 px-5 py-2.5 bg-gradient-to-r from-blue-500 to-indigo-600 dark:from-neon-azul dark:to-blue-600 hover:opacity-95 text-white font-bold text-xs uppercase tracking-wider rounded-xl shadow-lg shadow-blue-500/20 transition-all cursor-pointer whitespace-nowrap">
                        <i class="fas fa-plus-circle text-sm"></i> Reservar Viaje
                    </a>
                </div>
            </div>

            <!-- Grid de Tarjetas de Métricas -->
            <div class="grid grid-cols-1 md:grid-cols-3 gap-6 max-w-6xl">
                <!-- Tarjeta: Viajes Realizados -->
                <div class="bg-white dark:bg-[#1e293b] border border-slate-200 dark:border-white/5 p-6 rounded-2xl relative overflow-hidden flex items-center justify-between group hover:border-slate-300 dark:hover:border-white/10 transition-all duration-300 shadow-sm hover:shadow-md">
                    <div>
                        <p class="text-[11px] font-bold uppercase tracking-wider text-slate-500 dark:text-slate-400 mb-1">Viajes Realizados</p>
                        <h4 class="text-4xl font-black text-slate-900 dark:text-white"><?php echo (int)$totalViajes; ?></h4>
                    </div>
                    <div class="h-12 w-12 rounded-xl bg-emerald-500/10 text-emerald-600 dark:text-emerald-400 flex items-center justify-center border border-emerald-500/20">
                        <i class="fas fa-route text-lg"></i>
                    </div>
                </div>
            </div>

            <!-- Tabla de Historial de Viajes con scrollbar horizontal -->
            <div class="bg-white dark:bg-[#1e293b] border border-slate-200 dark:border-white/5 p-6 rounded-2xl shadow-xl max-w-6xl transition-colors duration-300">
                <h3 class="font-bold text-slate-900 dark:text-white text-base mb-4 tracking-tight flex items-center gap-2">
                    <i class="fas fa-history text-slate-400 dark:text-slate-500 text-sm"></i> Mis últimos viajes
                </h3>
                <div class="overflow-x-auto custom-scrollbar rounded-xl border border-slate-200 dark:border-white/5 w-full">
                    <table class="w-full text-sm text-left border-collapse min-w-[650px]">
                        <thead class="text-slate-500 dark:text-slate-400 uppercase text-[10px] font-black tracking-widest bg-slate-100/70 dark:bg-[#0b0f19]/50 border-b border-slate-200 dark:border-white/5">
                            <tr>
                                <th class="px-6 py-3.5">Ruta</th>
                                <th class="px-6 py-3.5">Fecha</th>
                                <th class="px-6 py-3.5">Hora</th>
                                <th class="px-6 py-3.5">Estado del viaje</th>
                                <th class="px-6 py-3.5 text-center">Acción</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-200 dark:divide-white/5 text-slate-700 dark:text-slate-200">
                            <?php if (!empty($historial)): ?>
                                <?php foreach ($historial as $v): ?>
                                    <?php
                                        $estadoViaje      = (string)$v['est_via'];
                                        $noAbordo         = (int)($v['embarco'] ?? -1) === 0;
                                        $motivoViaje      = trim((string)($v['motivo_cancelacion'] ?? ''));
                                        $anotacionViaje   = trim((string)($v['anotacion_cancelacion'] ?? ''));
                                    ?>
                                    <tr class="hover:bg-slate-50 dark:hover:bg-white/[0.02] transition-colors">
                                        <td class="px-6 py-4">
                                            <div class="flex items-center gap-3">
                                                <div class="w-8 h-8 bg-blue-500/10 text-blue-600 dark:text-blue-400 border border-blue-500/20 rounded-lg flex items-center justify-center text-xs">
                                                    <i class="fas fa-map-marker-alt"></i>
                                                </div>
                                                <div>
                                                    <span class="font-bold text-slate-900 dark:text-white capitalize text-xs"><?php echo htmlspecialchars($v['nom_rut']); ?></span>
                                                    <?php if (!empty($v['es_temporal'])): ?>
                                                        <span class="sget-badge sget-badge--info" style="margin-top:.25rem">Abordaje en ruta</span>
                                                        <span class="sget-help block"><?= htmlspecialchars((string)$v['punto_abordaje'] . ' → ' . (string)$v['destino_abordaje'], ENT_QUOTES, 'UTF-8') ?></span>
                                                    <?php endif; ?>
                                                </div>
                                            </div>
                                        </td>
                                        <td class="px-6 py-4 text-slate-500 dark:text-slate-400 text-xs font-mono"><?php echo date('d/m/Y', strtotime((string)$v['fech_res'])); ?></td>
                                        <td class="px-6 py-4 text-slate-500 dark:text-slate-400 text-xs font-mono uppercase"><?php echo date('h:i A', strtotime((string)$v['hor_sal_via'])); ?></td>
                                        <td class="px-6 py-4 text-xs">
                                            <?php if ($noAbordo): ?>
                                                <span class="sget-badge sget-badge--error">
                                                    <i class="fas fa-user-slash"></i> No abordó
                                                </span>
                                            <?php else: ?>
                                                <span class="<?= ViajeService::claseEstado($estadoViaje) ?>">
                                                    <i class="fas <?= ViajeService::iconoEstado($estadoViaje) ?>"></i>
                                                    <?= htmlspecialchars($estadoViaje, ENT_QUOTES, 'UTF-8') ?>
                                                </span>
                                            <?php endif; ?>
                                            <?php if ($estadoViaje === Config::VIA_CANCELADO): ?>
                                                <span class="sget-help block" style="margin-top:.35rem">
                                                    Motivo: <?= htmlspecialchars($motivoViaje !== '' ? ViajeService::etiquetaMotivo($motivoViaje) : 'No registrado', ENT_QUOTES, 'UTF-8') ?>
                                                </span>
                                                <?php if ($anotacionViaje !== ''): ?>
                                                    <span class="sget-help block" style="margin-top:.2rem">
                                                        <?= htmlspecialchars($anotacionViaje, ENT_QUOTES, 'UTF-8') ?>
                                                    </span>
                                                <?php endif; ?>
                                            <?php elseif ($estadoViaje === Config::VIA_SUSPENDIDO): ?>
                                                <span class="sget-help block" style="margin-top:.35rem">El viaje está suspendido temporalmente.</span>
                                            <?php endif; ?>
                                        </td>
                                        <td class="px-6 py-4 text-center">
                                            <div class="flex items-center justify-center gap-2">

                                                <button type="button"
                                                        class="inline-flex items-center justify-center w-9 h-9 rounded-xl bg-blue-500/10 text-blue-600 dark:text-neon-azul hover:bg-blue-600 hover:text-white transition-all cursor-pointer"
                                                        title="Ver información del viaje"
                                                        aria-label="Ver información del viaje"
                                                        data-detalle-viaje='<?= htmlspecialchars(json_encode([
                                                            'ruta' => (string)($v['nom_rut'] ?? 'Ruta no disponible'),
                                                            'conductor' => (string)($v['nombre_conductor'] ?? 'Sin asignar'),
                                                            'fecha' => Fecha::legible((string)($v['fec_via'] ?? ''), false),
                                                            'hora' => Fecha::horaAmPm((string)($v['hor_sal_via'] ?? '')),
                                                            'estado' => $estadoViaje,
                                                            'reserva' => (int)$v['id_res'],
                                                            'puestos' => (int)($v['cantidad_puestos'] ?? 1),
                                                            'abordaje' => (int)($v['embarco'] ?? -1) === 1 ? 'Abordó' : ((int)($v['embarco'] ?? -1) === 0 ? 'No abordó' : 'Pendiente'),
                                                            'valor' => (float)($v['valor_pagado'] ?? 0),
                                                            'pago' => (string)($v['estado_pago'] ?? 'Pendiente'),
                                                            'metodo' => (string)($v['metodo_pago'] ?? '—'),
                                                        ], JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP), ENT_QUOTES, 'UTF-8') ?>'
                                                        onclick="verDetalleViajePasajero(this)">
                                                    <i class="fas fa-eye text-xs"></i>
                                                </button>
                                            </div>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <tr>
                                    <td colspan="5" class="px-6 py-12 text-center text-slate-400 dark:text-slate-500 italic">
                                        <i class="fas fa-ghost text-slate-300 dark:text-slate-700 text-3xl mb-3 block"></i>
                                        <span class="font-bold uppercase text-[10px] tracking-widest text-slate-400 dark:text-slate-500">No tienes registros de viajes aún.</span>
                                    </td>
                                </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>

        </div>
    </main>

    <div id="modalDetalleViajePasajero" class="fixed inset-0 z-[80] hidden items-center justify-center bg-slate-950/70 backdrop-blur-sm p-4" role="dialog" aria-modal="true" aria-labelledby="detalleRutaPasajero" onclick="if(event.target===this) cerrarDetalleViajePasajero()">
        <div class="w-full max-w-md rounded-3xl border border-slate-200 dark:border-white/10 bg-white dark:bg-[#1e293b] p-6 shadow-2xl">
            <div class="mb-5 flex items-center justify-between border-b border-slate-200 dark:border-white/10 pb-4">
                <div>
                    <p class="text-[10px] font-black uppercase tracking-widest text-sky-500">Detalle del viaje</p>
                    <h3 id="detalleRutaPasajero" class="mt-1 text-lg font-extrabold text-slate-900 dark:text-white"></h3>
                </div>
                <button type="button" onclick="cerrarDetalleViajePasajero()" class="rounded-xl p-2 text-slate-500 hover:bg-slate-100 dark:hover:bg-white/10" aria-label="Cerrar"><i class="fas fa-times"></i></button>
            </div>
            <dl class="grid grid-cols-2 gap-3 text-sm">
                <div class="rounded-xl bg-slate-50 dark:bg-black/20 p-3"><dt class="text-[10px] uppercase text-slate-500">Conductor</dt><dd id="detalleConductorPasajero" class="mt-1 font-semibold text-slate-800 dark:text-white"></dd></div>
                <div class="rounded-xl bg-slate-50 dark:bg-black/20 p-3"><dt class="text-[10px] uppercase text-slate-500">Fecha y hora</dt><dd id="detalleFechaPasajero" class="mt-1 font-semibold text-slate-800 dark:text-white"></dd></div>
                <div class="rounded-xl bg-slate-50 dark:bg-black/20 p-3"><dt class="text-[10px] uppercase text-slate-500">Estado del viaje</dt><dd id="detalleEstadoPasajero" class="mt-1 font-semibold text-slate-800 dark:text-white"></dd></div>
                <div class="rounded-xl bg-slate-50 dark:bg-black/20 p-3"><dt class="text-[10px] uppercase text-slate-500">Abordaje</dt><dd id="detalleAbordajePasajero" class="mt-1 font-semibold text-slate-800 dark:text-white"></dd></div>
                <div class="rounded-xl bg-slate-50 dark:bg-black/20 p-3"><dt class="text-[10px] uppercase text-slate-500">Reserva / puestos</dt><dd id="detalleReservaPasajero" class="mt-1 font-semibold text-slate-800 dark:text-white"></dd></div>
                <div class="rounded-xl bg-slate-50 dark:bg-black/20 p-3"><dt class="text-[10px] uppercase text-slate-500">Pago</dt><dd id="detallePagoPasajero" class="mt-1 font-semibold text-emerald-600 dark:text-emerald-400"></dd></div>
            </dl>
            <button type="button" onclick="cerrarDetalleViajePasajero()" class="mt-5 w-full rounded-xl bg-slate-100 dark:bg-white/10 px-4 py-3 text-xs font-bold uppercase text-slate-700 dark:text-white">Cerrar</button>
        </div>
    </div>

    <script>
        function verDetalleViajePasajero(boton) {
            const datos = JSON.parse(boton.dataset.detalleViaje || '{}');
            const poner = (id, valor) => { document.getElementById(id).textContent = valor || '—'; };
            poner('detalleRutaPasajero', datos.ruta);
            poner('detalleConductorPasajero', datos.conductor);
            poner('detalleFechaPasajero', [datos.fecha, datos.hora].filter(Boolean).join(' · '));
            poner('detalleEstadoPasajero', datos.estado);
            poner('detalleAbordajePasajero', datos.abordaje);
            poner('detalleReservaPasajero', `#${datos.reserva} · ${datos.puestos} puesto(s)`);
            poner('detallePagoPasajero', `$${Number(datos.valor || 0).toLocaleString('es-CO')} COP · ${datos.pago} · ${datos.metodo}`);
            const modal = document.getElementById('modalDetalleViajePasajero');
            modal.classList.remove('hidden');
            modal.classList.add('flex');
        }
        function cerrarDetalleViajePasajero() {
            const modal = document.getElementById('modalDetalleViajePasajero');
            modal.classList.add('hidden');
            modal.classList.remove('flex');
        }
        document.addEventListener('keydown', event => { if (event.key === 'Escape') cerrarDetalleViajePasajero(); });
    </script>
    <!-- Motor común de modales + puente de compatibilidad con el JS heredado -->
    <script src="../assets/js/sget-modal.js?v=<?= @filemtime('../assets/js/sget-modal.js') ?: '1' ?>"></script>
    <script src="../assets/js/sget-puente.js?v=<?= @filemtime('../assets/js/sget-puente.js') ?: '1' ?>"></script>
    <script src="../assets/js/sget-viajes-live.js?v=<?= @filemtime('../assets/js/sget-viajes-live.js') ?: '1' ?>"></script>

    <?php /* Flujo de reporte del pasajero. La API valida, en el servidor, que el
             viaje sea suyo y que la descripción tenga sentido: ocultar el botón
             no es una medida de seguridad. */ ?>
    <?php
    $viajesParaReporte = [];
    foreach ($viajesReportables as $v) {
        $viajesParaReporte[] = [
            'id'       => (int)$v['id_via'],
            'etiqueta' => sprintf('%s · %s %s', (string)$v['nom_rut'],
                Fecha::legible((string)$v['fec_via'], false),
                Fecha::horaAmPm((string)$v['hor_sal_via'])),
            'estado'   => (string)$v['est_via'],
            'ya'       => (int)$v['ya_reportado'] > 0,
        ];
    }
    ?>
    <?php include __DIR__ . '/../views/modals/reporte.php'; ?>
</body>
</html>
