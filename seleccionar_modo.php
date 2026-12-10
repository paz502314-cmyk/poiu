<?php
declare(strict_types=1);
require_once __DIR__ . '/core/bootstrap.php';

if (!Auth::estaLogueado()) Auth::redirigirLogin();
if (!Auth::puedeCambiarModo()) sget_redirigir(Auth::inicioPorRol(Config::ROL_PASAJERO));

$errorModo = '';
if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
    if (!Auth::validarToken((string)($_POST['_token'] ?? ''))) {
        http_response_code(403);
        $errorModo = 'El formulario caducó. Recarga la página e inténtalo de nuevo.';
    } else {
        $modoSolicitado = (string)($_POST['modo'] ?? '');
        [$ok, $mensaje] = Auth::cambiarModo($modoSolicitado);
        if ($ok) {
            Logger::registrar(Database::pdo(), 'CAMBIAR_MODO', 'Contexto activo: ' . $modoSolicitado . '.');
            sget_redirigir($modoSolicitado === 'pasajero'
                ? Config::basePath() . '/Pasajero/viajes_pasajero.php'
                : Auth::inicioPorRol(Auth::rolReal()));
        }
        $errorModo = $mensaje;
    }
}

$rolTrabajo = Auth::rolReal();
$esAdmin = $rolTrabajo === Config::ROL_ADMIN;
$nombreRol = $esAdmin ? 'Administrador' : 'Conductor';
$base = Config::basePath();
?>
<!DOCTYPE html>
<html lang="<?= htmlspecialchars($_SESSION['sget_idioma'] ?? 'es', ENT_QUOTES, 'UTF-8') ?>">
<head>
    <meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1">
    <meta name="color-scheme" content="light dark">
    <title>Elegir modo · SGET</title>
    <script src="<?= $base ?>/assets/js/theme-init.js?v=<?= (int)(@filemtime(__DIR__ . '/assets/js/theme-init.js') ?: 1) ?>"></script>
    <?php require_once __DIR__ . '/includes/i18n.php'; ?>
    <link rel="stylesheet" href="<?= $base ?>/assets/css/01-base.css">
    <link rel="stylesheet" href="<?= $base ?>/assets/css/03-componentes.css">
    <link rel="stylesheet" href="<?= $base ?>/assets/css/04-modales.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        .modo-pagina{min-height:100vh;padding:clamp(1rem,3vw,2.75rem);display:flex;flex-direction:column;background:radial-gradient(ellipse at 15% 0%,color-mix(in srgb,var(--sget-azul) 11%,transparent),transparent 42%),var(--sget-superficie-2)}
        .modo-topbar,.modo-footer{width:min(70rem,100%);margin-inline:auto;display:flex;align-items:center;justify-content:space-between;gap:1rem}
        .modo-marca{display:flex;align-items:center;gap:.85rem;color:var(--sget-texto);font-weight:800;letter-spacing:.02em}
        .modo-marca img{display:block;width:clamp(8rem,18vw,11rem);height:auto;max-height:3.25rem;object-fit:contain}
        .modo-plataforma{border-left:1px solid var(--sget-borde);padding-left:.85rem;font-size:.72rem;line-height:1.35;color:var(--sget-texto-suave,var(--sget-texto));font-weight:600}
        .modo-contenido{width:min(70rem,100%);margin:auto;padding-block:clamp(2rem,6vh,4rem)}
        .modo-saludo{margin:0 0 .55rem;color:var(--sget-azul);font-weight:750;font-size:.9rem}
        .modo-titulo{margin:0;font-size:clamp(1.8rem,4vw,2.7rem);line-height:1.12;letter-spacing:-.035em;color:var(--sget-texto)}
        .modo-intro{max-width:45rem;margin:.8rem 0 0;color:var(--sget-texto-suave,var(--sget-texto));font-size:1rem;line-height:1.65}
        .modo-nota{display:flex;align-items:center;gap:.55rem;margin:.95rem 0 0;color:var(--sget-texto-suave,var(--sget-texto));font-size:.8rem}
        .modo-opciones{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:1.15rem;margin-top:clamp(1.5rem,4vw,2.25rem)}
        .modo-opcion{position:relative;display:flex;flex-direction:column;align-items:flex-start;width:100%;min-height:18rem;text-align:left;padding:clamp(1.25rem,3vw,1.8rem);border:1px solid var(--sget-borde);border-radius:1.15rem;background:var(--sget-superficie);color:var(--sget-texto);box-shadow:0 12px 34px color-mix(in srgb,#0f172a 7%,transparent);cursor:pointer;transition:transform .2s ease,border-color .2s ease,box-shadow .2s ease}
        .modo-opcion:hover,.modo-opcion:focus-visible{transform:translateY(-4px);border-color:color-mix(in srgb,var(--modo-acento) 58%,var(--sget-borde));box-shadow:0 18px 42px color-mix(in srgb,var(--modo-acento) 14%,transparent);outline:3px solid color-mix(in srgb,var(--modo-acento) 23%,transparent);outline-offset:2px}
        .modo-opcion:active{transform:translateY(-1px) scale(.995)}.modo-opcion--laboral{--modo-acento:var(--sget-azul)}.modo-opcion--pasajero{--modo-acento:var(--sget-emerald,var(--sget-azul))}
        .modo-icono{display:grid;place-items:center;width:3.15rem;height:3.15rem;border-radius:.95rem;background:color-mix(in srgb,var(--modo-acento) 12%,transparent);color:var(--modo-acento);font-size:1.28rem}
        .modo-opcion h2{margin:1.25rem 0 .45rem;font-size:1.22rem;letter-spacing:-.02em}.modo-opcion p{margin:0;color:var(--sget-texto-suave,var(--sget-texto));font-size:.9rem;line-height:1.6}
        .modo-accion{display:flex;align-items:center;gap:.6rem;margin-top:auto;padding-top:1.3rem;color:var(--modo-acento);font-size:.9rem;font-weight:800}.modo-accion i{transition:transform .18s}.modo-opcion:hover .modo-accion i{transform:translateX(4px)}
        .modo-footer{padding-top:1.2rem;border-top:1px solid var(--sget-borde);color:var(--sget-texto-suave,var(--sget-texto));font-size:.78rem}.modo-footer form{margin:0}
        .modo-salir{display:inline-flex;align-items:center;gap:.5rem;padding:.5rem .65rem;border:0;background:transparent;color:inherit;font:inherit;font-weight:700;cursor:pointer;border-radius:.6rem}.modo-salir:hover{background:var(--sget-superficie);color:var(--sget-texto)}
        @media(max-width:650px){.modo-pagina{padding:1rem}.modo-opciones{grid-template-columns:1fr;gap:.85rem}.modo-opcion{min-height:15rem}.modo-contenido{padding-block:2.5rem}.modo-footer{align-items:flex-start;flex-direction:column}.modo-marca{gap:.55rem}.modo-plataforma{font-size:.65rem}}
        @media(prefers-reduced-motion:reduce){.modo-opcion,.modo-accion i{transition:none}}
    </style>
</head>
<body>
<main class="modo-pagina">
    <header class="modo-topbar">
        <div class="modo-marca"><img src="<?= $base ?>/img/logo-sget-2.png" alt="SGET" onerror="this.hidden=true"><span class="modo-plataforma">SISTEMA DE GESTIÓN<br>EMPRESARIAL DE TRANSPORTE</span></div>
        <button type="button" class="sget-btn sget-btn--neutro" id="modoTema" aria-label="Cambiar tema"><i class="fas fa-moon" aria-hidden="true"></i><span class="sr-only">Cambiar tema</span></button>
    </header>
    <section class="modo-contenido" aria-labelledby="modoTitulo">
        <p class="modo-saludo">Hola, <?= htmlspecialchars(Auth::nombre(), ENT_QUOTES, 'UTF-8') ?></p>
        <h1 id="modoTitulo" class="modo-titulo">¿Cómo quieres usar SGET hoy?</h1>
        <p class="modo-intro">Accede a tus funciones laborales o viaja como pasajero usando tu misma cuenta.</p>
        <p class="modo-nota"><i class="fas fa-shield-halved" aria-hidden="true"></i> Tu cuenta conserva su rol de <?= htmlspecialchars($nombreRol, ENT_QUOTES, 'UTF-8') ?>; el modo solo determina las funciones disponibles en esta sesión.</p>
        <?php if ($errorModo !== ''): ?><p class="sget-nota sget-nota--error" role="alert"><?= htmlspecialchars($errorModo, ENT_QUOTES, 'UTF-8') ?></p><?php endif; ?>
        <div class="modo-opciones">
            <form method="post" action="<?= $base ?>/seleccionar_modo.php"><?= Auth::campoToken() ?><input type="hidden" name="modo" value="laboral">
                <button class="modo-opcion modo-opcion--laboral" type="submit"><span class="modo-icono"><i class="fas <?= $esAdmin ? 'fa-shield-halved' : 'fa-id-card' ?>" aria-hidden="true"></i></span><h2><?= $esAdmin ? 'Administración' : 'Panel del conductor' ?></h2><p><?= $esAdmin ? 'Gestiona usuarios, conductores, vehículos, rutas, viajes, reservas y las funciones administrativas autorizadas.' : 'Consulta tus viajes asignados y accede a las funciones operativas que tienes autorizadas.' ?></p><span class="modo-accion"><?= $esAdmin ? 'Entrar al panel administrativo' : 'Entrar al panel del conductor' ?><i class="fas fa-arrow-right" aria-hidden="true"></i></span></button>
            </form>
            <form method="post" action="<?= $base ?>/seleccionar_modo.php"><?= Auth::campoToken() ?><input type="hidden" name="modo" value="pasajero">
                <button class="modo-opcion modo-opcion--pasajero" type="submit"><span class="modo-icono"><i class="fas fa-ticket" aria-hidden="true"></i></span><h2>Viajar como pasajero</h2><p>Consulta los viajes disponibles, elige tu destino y reserva tu puesto con tu misma cuenta.</p><span class="modo-accion">Buscar viajes<i class="fas fa-arrow-right" aria-hidden="true"></i></span></button>
            </form>
        </div>
    </section>
    <footer class="modo-footer"><span>SGET · Plataforma de gestión de transporte</span><form method="post" action="<?= $base ?>/assets/cerrar.php"><?= Auth::campoToken() ?><button type="submit" class="modo-salir"><i class="fas fa-arrow-right-from-bracket" aria-hidden="true"></i> Cerrar sesión</button></form></footer>
</main>
<?php include __DIR__ . '/views/modals/ayuda.php'; ?>
<script src="<?= $base ?>/assets/js/sget-modal.js"></script>
<script>
(function(){var b=document.getElementById('modoTema');if(!b)return;var i=b.querySelector('i');function sync(){var oscuro=window.SGETTheme?window.SGETTheme.get()==='dark':document.documentElement.classList.contains('dark');i.className='fas '+(oscuro?'fa-sun':'fa-moon');b.setAttribute('aria-label',oscuro?'Cambiar a tema claro':'Cambiar a tema oscuro');}b.addEventListener('click',function(){if(window.SGETTheme)window.SGETTheme.toggle();});document.addEventListener('sget:tema',sync);sync();})();
</script>
</body>
</html>
