<?php

/**
 * pruebas/render.php
 * -----------------------------------------------------------------------------
 * PRUEBAS DE RENDERIZADO
 * -----------------------------------------------------------------------------
 *     touch pruebas/.habilitar
 *     php -S 127.0.0.1:8899 -t .
 *     php pruebas/render.php
 *     rm pruebas/.habilitar
 *
 * Comprueba que todas las páginas responden 200 con la sesión del rol
 * correspondiente, que el HTML contiene los elementos clave del refactor
 * (modales, campos salida/destino, CSS modular) y que NO emiten errores PHP.
 */
declare(strict_types=1);


require_once __DIR__ . '/_guardia.php';
require_once dirname(__DIR__) . '/core/Config.php';

$base = rtrim($argv[1] ?? 'http://127.0.0.1:8899', '/');
$jar  = sys_get_temp_dir() . '/sget_cookies.txt';
@unlink($jar);

$ok = 0; $fallos = 0;
function check(string $t, bool $c, string $d = ''): void
{
    global $ok, $fallos;
    if ($c) { $ok++;  echo "  [OK]   {$t}\n"; }
    else    { $fallos++; echo "  [FALLA] {$t}" . ($d ? " -> {$d}" : '') . "\n"; }
}

function pedir(string $url): string
{
    global $jar;
    $ch = curl_init($url);
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_COOKIEJAR      => $jar,
        CURLOPT_COOKIEFILE     => $jar,
    ]);
    $html = (string)curl_exec($ch);
    curl_close($ch);
    return $html;
}

function pedirConCodigo(string $url): array
{
    global $jar;
    $ch = curl_init($url);
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_HEADER         => true,
        CURLOPT_COOKIEJAR      => $jar,
        CURLOPT_COOKIEFILE     => $jar,
    ]);
    $raw  = (string)curl_exec($ch);
    $code = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);
    return [$code, substr($raw, strpos($raw, "\r\n\r\n") + 4)];
}

function pedirPostJson(string $url, array $datos): array
{
    global $jar;
    $ch = curl_init($url);
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_HEADER         => true,
        CURLOPT_POST           => true,
        CURLOPT_POSTFIELDS     => http_build_query($datos),
        CURLOPT_HTTPHEADER     => ['X-Requested-With: XMLHttpRequest'],
        CURLOPT_COOKIEJAR      => $jar,
        CURLOPT_COOKIEFILE     => $jar,
    ]);
    $raw = (string)curl_exec($ch);
    $code = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);
    $body = substr($raw, strpos($raw, "\r\n\r\n") + 4);
    return [$code, json_decode($body, true), $body];
}

function iniciarSesion(string $base, int $rol = 1): void
{
    pedir($base . '/pruebas/_sesion_test.php?rol=' . $rol);
}

function sinErroresPhp(string $html): bool
{
    return !preg_match('/(Fatal error|Parse error|Uncaught|Warning:|Deprecated:|Notice:)/i', $html);
}

function detalleError(string $html): string
{
    if (preg_match('/((Fatal error|Parse error|Uncaught|Warning:|Deprecated:|Notice:).*?)(<\/p>|<\/b>|<\/h1>|$)/si', $html, $m)) {
        return substr(trim(preg_replace('/\s+/', ' ', strip_tags($m[0]))), 0, 220);
    }
    return '';
}

/* ========================================================================== */
echo "\n=== Sitio público ===\n";
[$c, $html] = pedirConCodigo($base . '/index.php');
check('index.php responde 200', $c === 200, "código {$c}");
check('index.php carga el CSS modular de la landing', str_contains($html, 'assets/css/index.css'));
check('index.php sin errores PHP', sinErroresPhp($html), detalleError($html));

/* ---------------------------------------------------------------------- */
echo "\n=== Landing: estructura, navegación y coherencia ===\n";

/* 1. Todas las secciones que promete el menú existen de verdad.
   Antes el menú declaraba cinco secciones y el documento solo tenía tres:
   «Nosotros» y «Contacto» eran enlaces muertos. */
$seccionesMenu = ['inicio', 'viajes-disponibles', 'servicios', 'nosotros', 'contacto'];

foreach ($seccionesMenu as $seccion) {
    check("La sección #{$seccion} existe en la landing",
        str_contains($html, 'id="' . $seccion . '"'));
}

preg_match_all('/<section[^>]*id="([^"]+)"/', $html, $mSecciones);
$idsDuplicados = array_diff_assoc(
    $mSecciones[1],
    array_unique($mSecciones[1])
);
check('No hay ids de sección duplicados (HTML válido)', $idsDuplicados === [],
    implode(', ', $idsDuplicados));

/* 2. Los enlaces del menú apuntan a anclas, no a rutas que recargan la página. */
check('El menú usa anclas internas (no `index.php#...`, que recarga la portada)',
    !str_contains($html, 'index.php#'));

check('Cada entrada del menú declara su sección para el resaltado',
    substr_count($html, 'data-sget-seccion=') >= count($seccionesMenu),
    'encontradas: ' . substr_count($html, 'data-sget-seccion='));

check('El desplazamiento respeta `prefers-reduced-motion`',
    str_contains($html, "prefers-reduced-motion: reduce")
    && str_contains($html, "behavior: suave ? 'smooth' : 'auto'"));

/* El ancla del menú fallaba porque se encadenaban DOS desplazamientos
   (scrollIntoView + scrollBy): el segundo cancelaba al primero y la página no se
   movía. Ahora hay una sola llamada y el hueco de la cabecera fija lo declara
   el CSS, en un único sitio. */
/* Se leen los COMENTARIOS fuera: el patrón antiguo aparece justamente en el
   comentario que documenta el fallo, y buscarlo en el HTML entero daría un
   falso positivo. */
$scriptLanding = preg_replace(['#/\*.*?\*/#s', '#^\s*//.*$#m'], '', $html);
check('El ancla del menú hace UN solo desplazamiento',
    str_contains((string)$scriptLanding, 'seccion.scrollIntoView(')
    && !str_contains((string)$scriptLanding, 'window.scrollBy('));

check('El foco viaja a la sección (teclado)',
    str_contains($html, 'seccion.focus({ preventScroll: true })'));

check('El CSS deja margen de scroll para que la cabecera fija no tape los títulos',
    str_contains((string)file_get_contents(Config::raiz('assets/css/index.css')),
        'scroll-margin-top:'));

/* Acceso flotante a SGET */
check('La landing tiene un acceso flotante al sistema',
    str_contains($html, 'id="accesoFlotante"'));
check('El acceso flotante se oculta mientras el aviso de cookies está abierto',
    str_contains($html, 'MutationObserver')
    && str_contains($html, 'sget:cookies-cerradas'));

/* 3. El hero tiene llamadas a la acción: es el punto de entrada de la página. */
check('El hero ofrece «Iniciar sesión»',
    str_contains($html, 'Iniciar sesión') && str_contains($html, 'data-sget-ir-a="panelLogin"'));
check('El hero ofrece «Ver viajes disponibles»',
    str_contains($html, 'Ver viajes disponibles'));

/* 4. El botón del anuncio lleva SIEMPRE al acceso, no a un destino arbitrario. */
check('El botón del anuncio abre el acceso al sistema',
    str_contains($html, 'data-sget-ir-a="panelLogin"'));

/* 5. Los destinos del anuncio solo pueden ser internos: sin redirecciones abiertas.
   El filtrado ocurre en PHP, así que se comprueba el CÓDIGO FUENTE, no el HTML
   servido (en el servido ya no queda rastro de la expresión regular). */
$fuenteLanding = (string)file_get_contents(Config::raiz('index.php'));
check('Los destinos de anuncios se filtran a rutas internas',
    str_contains($fuenteLanding, '(?:https?:)?//'));

/* 6. El panel de cookies refleja la realidad (ver pruebas/cookies.php). */
check('La landing no promete cookies analíticas',
    !str_contains($html, 'Nos ayudan a recopilar información anónima'));
check('La landing declara que no usa analítica',
    str_contains($html, 'No utilizamos cookies analíticas'));
check('El enlace «Configuración de Cookies» sigue disponible',
    str_contains($html, 'abrirConfiguracionCookies()'));

/* ========================================================================== */
echo "\n=== Módulos refactorizados (rol Admin) ===\n";
iniciarSesion($base, Config::ROL_ADMIN);

$modulos = [
    '/Admin/rutas.php'     => ['Gestión de Rutas', 'modalRuta', 'ori_rut', 'des_rut', 'dis_rut', 'val_rut', '01-base.css', '04-modales.css'],
    '/Admin/vehiculos.php' => ['Control de Flota',   'modalVehiculo', 'pla_veh', 'est_veh', '05-tablas.css'],
    '/Admin/usuarios.php'  => ['Administración de Usuarios', 'modalUsuario', 'id_rol_usu', 'sget-tab'],
    '/Admin/viajes.php'    => ['Despacho de Viajes', 'modalViaje', 'fec_via', 'hor_sal_via', 'sget-page.js', '07-transiciones.css'],
];

foreach ($modulos as $ruta => $esperados) {
    [$code, $html] = pedirConCodigo($base . $ruta);
    check("{$ruta} responde 200", $code === 200, "código {$code}");
    if ($code !== 200) continue;

    foreach ($esperados as $aguja) {
        check("{$ruta} contiene «{$aguja}»", str_contains($html, $aguja));
    }
    if ($ruta === '/Admin/viajes.php') {
        $camposViaje = ['id_rut_via', 'id_usu_via', 'id_veh', 'fec_via', 'hor_sal_via', 'hor_lleg_via', 'val_via'];
        $precargaCompleta = true;
        foreach ($camposViaje as $campoViaje) {
            $precargaCompleta = $precargaCompleta
                && str_contains($html, 'data-sget-campo="' . $campoViaje . '"');
        }
        check('El modal de viaje declara todos los campos para precarga', $precargaCompleta);
        check('El modal actualiza disponibilidad al abrirse',
            str_contains($html, "document.addEventListener('sget:modal-abierto'")
            && str_contains($html, "e.detail.id !== 'modalViaje'"));
    }
    if ($ruta === '/Admin/rutas.php') {
        check('El formulario de rutas no solicita hora de salida', !str_contains($html, 'name="hora_salida"'));
    }
    check("{$ruta} incluye el modal de ayuda",    str_contains($html, 'id="modalAyuda"'));
    check("{$ruta} incluye el buzón de avisos",   str_contains($html, 'id="modalNotificaciones"'));
    check("{$ruta} incluye el token CSRF",         str_contains($html, 'name="_token"'));
    check("{$ruta} sin errores PHP",               sinErroresPhp($html), detalleError($html));
}

/* ========================================================================== */
echo "\n=== Módulo de auditoría (rol Admin) ===\n";
iniciarSesion($base, Config::ROL_ADMIN);
[$lcode, $lhtml] = pedirConCodigo($base . '/Admin/logs.php');
check('/Admin/logs.php responde 200', $lcode === 200, "código {$lcode}");

if ($lcode === 200) {
    foreach (['Exportar CSV', 'modalDetalleLog', 'data-sget-fila',
              'sget-transicion.js', '07-transiciones.css', 'sget-barra-progreso',
              'Actividad de los últimos 14 días'] as $aguja) {
        check("/Admin/logs.php contiene «{$aguja}»", str_contains($lhtml, $aguja));
    }
    check('/Admin/logs.php no tiene SQL (usa LogService)', !str_contains($lhtml, 'SELECT ')
                                                     && !str_contains($lhtml, 'FROM sget_logs_auditoria'));
    check('/Admin/logs.php sin errores PHP', sinErroresPhp($lhtml), detalleError($lhtml));

    // Los filtros deben funcionar por URL
    foreach (['accion=LOGIN', 'q=LOGIN', 'desde=' . date('Y-m-d', strtotime('-30 days'))] as $qs) {
        [$c2, $h2] = pedirConCodigo($base . '/Admin/logs.php?' . $qs);
        check("/Admin/logs.php?{$qs} responde 200", $c2 === 200, "código {$c2}");
        check("/Admin/logs.php?{$qs} sin errores PHP", $c2 === 200 && sinErroresPhp($h2), detalleError($h2));
    }

    // La exportación CSV debe devolver un archivo, no HTML.
    // El token viaja en la URL del botón de exportar.
    preg_match('/exportar=csv&amp;_token=([a-f0-9]+)/', $lhtml, $tm);
    $tokenLog = $tm[1] ?? '';
    check('El botón de exportar lleva token CSRF', $tokenLog !== '');
    check('La página expone SGET_CSRF a los scripts', str_contains($lhtml, 'window.SGET_CSRF'));
    if ($tokenLog !== '') {
        $ch = curl_init($base . '/Admin/logs.php?exportar=csv&_token=' . $tokenLog);
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_HEADER         => true,
            CURLOPT_COOKIEJAR      => $jar,
            CURLOPT_COOKIEFILE     => $jar,
        ]);
        $raw = (string)curl_exec($ch);
        curl_close($ch);
        check('La exportación CSV responde con un archivo', str_contains($raw, 'text/csv'), substr($raw, 0, 120));
        check('El CSV trae cabecera y filas', str_contains($raw, 'Fecha y hora') && str_contains($raw, 'Descripci'));
    }
}

echo "\n=== Filtros de estado: controles y páginas servidas ===\n";
/* En la interfaz actual los filtros de estado usan botones declarativos;
   este control verifica los widgets que realmente existen, no inputs de
   búsqueda que ya no forman parte de estos módulos. */
$archivosPantalla = array_merge(
    glob(Config::raiz('Admin/*.php')) ?: [],
    glob(Config::raiz('Conductor/*.php')) ?: [],
    glob(Config::raiz('Pasajero/*.php')) ?: [],
    glob(Config::raiz('views/modals/*.php')) ?: []
);
$patronFiltro = '/<button\b[^>]*data-sget-filtro(?:-de)?[^>]*>/s';
$totalFiltros = 0;
$filtrosIncorrectos = [];
foreach ($archivosPantalla as $archivo) {
    $contenido = preg_replace('/<\?(?:php|=).*?\?>/s', '', (string)file_get_contents($archivo));
    if (!preg_match_all($patronFiltro, (string)$contenido, $m)) continue;
    foreach ($m[0] as $tag) {
        ++$totalFiltros;
        if (!str_contains($tag, 'type="button"')) {
            $filtrosIncorrectos[] = basename($archivo) . ': filtro sin type="button"';
        }
    }
}
check('Se detectan controles de filtro en el código de los módulos', $totalFiltros > 0, "encontrados: $totalFiltros");
check('Los filtros no envían formularios accidentalmente', $filtrosIncorrectos === [], implode(', ', $filtrosIncorrectos));

$paginasConFiltros = ['/Admin/anuncios.php', '/Admin/rutas.php'];
$revisados = 0;
iniciarSesion($base, Config::ROL_ADMIN);
foreach ($paginasConFiltros as $ruta) {
    [$code, $html] = pedirConCodigo($base . $ruta);
    if ($code !== 200) {
        check("{$ruta} responde 200 para revisar sus filtros", false, "código $code");
        continue;
    }
    if (!preg_match_all($patronFiltro, $html, $m)) {
        $vacioEsperado = str_contains($html, 'Todavía no hay anuncios')
            || str_contains($html, 'No hay reportes registrados');
        check("{$ruta} muestra filtros o el estado vacío previsto", $vacioEsperado,
            'sin controles ni mensaje de lista vacía');
        continue;
    }
    ++$revisados;
    foreach ($m[0] as $tag) {
        if (!str_contains($tag, 'type="button"')) {
            check("{$ruta}: filtro sin type=button", false);
        }
    }
}
check('Se revisaron controles de filtro en módulos con datos disponibles', $revisados >= 1, "revisadas: $revisados");

/* El vaciado en BFCache solo puede garantizarse desde el motor de modales,
   que es el único script que cargan TODAS las pantallas. */
$jsModal = (string)file_get_contents(Config::raiz('assets/js/sget-modal.js'));
check('El motor común limpia los buscadores al cargar', str_contains($jsModal, 'pageshow'));
check('El motor común neutraliza el autocompletado del navegador',
    str_contains($jsModal, "setAttribute('name', 'sget_q')"));
check('El motor común respeta los filtros de servidor',
    str_contains($jsModal, 'data-sget-valor-inicial'));
check('El motor común NO renombra los `name` de los formularios GET',
    str_contains($jsModal, "method.toLowerCase() === 'get'"));

$jsCru = (string)file_get_contents(Config::raiz('assets/js/sget-cru.js'));
check('El CRUD delega en el motor común (no hay dos implementaciones)',
    str_contains($jsCru, 'SGETModal.limpiarBuscadores')
    && !str_contains($jsCru, "setAttribute('name', 'sget_q')"));

echo "\n=== Páginas heredadas contra el esquema nuevo (por rol) ===\n";

$porRol = [
    Config::ROL_ADMIN => [
        '/Admin/admin.php', '/Admin/asignaciones.php', '/Admin/gestion_permisos.php',
        '/Admin/reportes.php', '/Admin/ranking_conductores.php',
    ],
    Config::ROL_CONDUCTOR => [
        '/Conductor/conductor.php', '/Conductor/viajes_conductor.php',
        '/Conductor/viaje_asignado.php',
    ],
    Config::ROL_PASAJERO => [
        '/Pasajero/pasajero.php', '/Pasajero/viajes_pasajero.php', '/Pasajero/historial_pasajero.php',
    ],
];

echo "\n=== API de recaudo: despacho de reserva ===\n";
iniciarSesion($base, Config::ROL_ADMIN);
$htmlRecaudo = pedir($base . '/Admin/asignaciones.php');
$tokenRecaudo = preg_match('/name="_token"\s+value="([^"]+)"/', $htmlRecaudo, $mToken)
    ? html_entity_decode($mToken[1], ENT_QUOTES, 'UTF-8') : '';
check('El modal de recaudo emite token CSRF para AJAX', $tokenRecaudo !== '');

if ($tokenRecaudo !== '') {
    [$codigoCrear, $jsonCrear, $cuerpoCrear] = pedirPostJson($base . '/api/index.php', [
        '_token' => $tokenRecaudo, 'modulo' => 'reserva', 'accion' => 'crear',
        'id_via' => 0, 'puestos' => 1, 'metodo_pago' => 'Efectivo', 'valor_pagado' => 0,
    ]);
    check('API reserva.crear responde JSON y llega a la lógica de reservas',
        is_array($jsonCrear) && $codigoCrear === 409
        && str_contains((string)($jsonCrear['mensaje'] ?? ''), 'viaje no existe')
        && !str_contains($cuerpoCrear, 'no reconocida'));

    [$codigoOcasional, $jsonOcasional, $cuerpoOcasional] = pedirPostJson($base . '/api/index.php', [
        '_token' => $tokenRecaudo, 'modulo' => 'reserva', 'accion' => 'ocasional',
        'nombre_ocasional' => '', 'id_via' => 0, 'puestos' => 1,
    ]);
    check('API reserva.ocasional valida nombre y responde JSON',
        is_array($jsonOcasional) && $codigoOcasional === 422
        && str_contains((string)($jsonOcasional['mensaje'] ?? ''), 'nombre del pasajero')
        && !str_contains($cuerpoOcasional, 'no reconocida'));
}

foreach (['pasajeros', 'rutas'] as $pestana) {
    [$codigoInforme, $htmlInforme] = pedirConCodigo($base . '/Admin/reportes.php?tab=' . $pestana);
    check("Informe {$pestana}: SUM de cantidad_puestos se renderiza sin error", $codigoInforme === 200
        && sinErroresPhp($htmlInforme), detalleError($htmlInforme));
}

foreach ($porRol as $rol => $rutas) {
    iniciarSesion($base, $rol);
    foreach ($rutas as $ruta) {
        [$code, $html] = pedirConCodigo($base . $ruta);
        check("{$ruta} (rol {$rol}) responde 200", $code === 200, "código {$code}");
        if ($code !== 200) continue;
        check("{$ruta} (rol {$rol}) sin errores PHP", sinErroresPhp($html), detalleError($html));

        if ($rol === Config::ROL_PASAJERO && $ruta === '/Pasajero/pasajero.php') {
            check('Panel pasajero: se retiró el banner inferior de búsqueda',
                !str_contains($html, '¿A dónde quieres ir hoy?')
                && !str_contains($html, 'Buscar Rutas'));
            check('Panel pasajero: Reservar Viaje enlaza al buscador real',
                (bool)preg_match('/<a\b(?=[^>]*href="viajes_pasajero\.php")[^>]*>.*?Reservar Viaje.*?<\/a>/si', $html)
                && !str_contains($html, 'abrirModalReserva()'));
            check('Panel pasajero: Reportar tiene su modal asociado',
                str_contains($html, 'data-sget-modal="modalReporte"')
                && str_contains($html, 'id="modalReporte"'));
            check('Panel pasajero: cabecera conserva idioma, tema y notificaciones',
                str_contains($html, 'id="headerLanguageSelector"')
                && str_contains($html, 'id="themeToggle"')
                && str_contains($html, 'data-sget-modal="modalNotificaciones"'));
            check('Panel pasajero: sidebar conserva sus módulos activos y oculta Calificaciones',
                str_contains($html, 'href="pasajero.php"')
                && str_contains($html, 'href="viajes_pasajero.php"')
                && str_contains($html, 'href="historial_pasajero.php"')
                && !str_contains($html, 'href="calificar.php"'));
            check('Dashboard pasajero: muestra solo la acción de ver el detalle del viaje',
                str_contains($html, 'data-detalle-viaje=')
                && !str_contains($html, 'modalCalificar')
                && !str_contains($html, '>Calificar</button>'));
        }
        if ($rol === Config::ROL_PASAJERO && $ruta === '/Pasajero/historial_pasajero.php') {
            check('Historial pasajero: deja descargar ticket y quita ficha y calificación',
                str_contains($html, 'generar_ticket.php')
                && !str_contains($html, 'modalCalificar')
                && !str_contains($html, 'Ver Ficha')
                && !str_contains($html, '>Calificar</button>'));
        }
        if ($rol === Config::ROL_ADMIN && $ruta === '/Admin/admin.php') {
            check('Panel administrador: ya no enlaza a Reportes de Pasajeros',
                !str_contains($html, 'href="reportes_pasajeros.php"')
                && !str_contains($html, '>Reportes de Pasajeros</span>'));
        }
        if ($rol === Config::ROL_CONDUCTOR && $ruta === '/Conductor/conductor.php') {
            check('Panel conductor: ya no enlaza a Mis Reseñas',
                !str_contains($html, 'href="resenas_conductor.php"')
                && !str_contains($html, '>Mis Reseñas</span>'));
        }
    }
}

/* ========================================================================== */
echo "\n" . str_repeat('=', 60) . "\n";
echo " RESULTADO: {$ok} correctas, {$fallos} fallidas\n";
echo str_repeat('=', 60) . "\n\n";
exit($fallos === 0 ? 0 : 1);
