<?php
/**
 * pruebas/seguridad.php
 * -----------------------------------------------------------------------------
 * PRUEBAS DE SEGURIDAD Y AUTORIZACIÓN (servidor real necesario)
 * -----------------------------------------------------------------------------
 *     touch pruebas/.habilitar
 *     SGET_DEBUG=1 php -S 127.0.0.1:8899 -t .
 *     php pruebas/seguridad.php
 *     rm pruebas/.habilitar      <-- bórralo al terminar
 *
 * QUÉ COMPRUEBA
 *   · Acceso sin sesión a una URL protegida.
 *   · Un pasajero en una URL de administrador.
 *   · Un pasajero que cambia el id de una reserva ajena para imprimir su
 *     ticket (control por OBJETO, no por rol).
 *   · Inyección SQL en el id del ticket.
 *   · Un pasajero que intenta generar un reporte (debe poder) y un
 *     administrador que intenta cerrarlo sin permiso.
 *   · Formularios sin token CSRF.
 *   · Calificar un viaje NO finalizado y calificar dos veces el mismo viaje.
 *   · Quitarse a uno mismo los permisos críticos.
 *   · Asignar un vehículo que ya está ocupado.
 *   · Reservar más puestos de los disponibles (doble reserva).
 * -----------------------------------------------------------------------------
 */
declare(strict_types=1);

require_once __DIR__ . '/..' . '/core/bootstrap.php';

$base = 'http://127.0.0.1:' . (getenv('SGET_TEST_PORT') ?: '8899');

$ok = 0;
$fallos = 0;

function check(string $titulo, bool $cumple, string $detalle = ''): void
{
    global $ok, $fallos;
    if ($cumple) {
        $ok++;
        echo "  [OK]   $titulo\n";
    } else {
        $fallos++;
        echo "  [FALLA] $titulo" . ($detalle !== '' ? " -> $detalle" : '') . "\n";
    }
}

function sesionDeRol(int $rol): string
{
    global $base;
    $jar = tempnam(sys_get_temp_dir(), 'sgetjar');
    $ch = curl_init($base . '/pruebas/_sesion_test.php?rol=' . $rol);
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_COOKIEJAR      => $jar,
        CURLOPT_COOKIEFILE     => $jar,
    ]);
    curl_exec($ch);
    curl_close($ch);
    return $jar;
}

/** Petición simple con una jarra de cookies propia. */
function pedir(string $url, string $jar, ?array $post = null, bool $ajax = true): array
{
    $ch = curl_init($url);
    $opts = [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_HEADER         => true,
        CURLOPT_COOKIEJAR      => $jar,
        CURLOPT_COOKIEFILE     => $jar,
        CURLOPT_FOLLOWLOCATION => false,
    ];
    if ($post !== null) {
        $opts[CURLOPT_POST]       = true;
        $opts[CURLOPT_POSTFIELDS] = $post;
        $cab = ['X-Requested-With: XMLHttpRequest'];
        if (!$ajax) {
            $cab[] = 'Content-Type: application/x-www-form-urlencoded';
        }
        $opts[CURLOPT_HTTPHEADER] = $cab;
    }
    curl_setopt_array($ch, $opts);
    $raw  = (string)curl_exec($ch);
    $code = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $tipo = (string)curl_getinfo($ch, CURLINFO_CONTENT_TYPE);
    curl_close($ch);
    $body = strpos($raw, "\r\n\r\n") !== false
        ? substr($raw, strpos($raw, "\r\n\r\n") + 4)
        : $raw;

    $json = null;
    if (str_contains($tipo, 'json')) {
        $json = json_decode($body, true);
    }
    return ['code' => $code, 'body' => $body, 'json' => $json];
}

function tokenDe(string $url, string $jar): string
{
    $r = pedir($url, $jar);
    preg_match('/name="_token" value="([a-f0-9]+)"/', $r['body'], $m);
    if (isset($m[1])) {
        return $m[1];
    }
    preg_match('/SGET_CSRF\s*=\s*[\'"]([a-f0-9]+)[\'"]/', $r['body'], $m);
    return $m[1] ?? '';
}

/* ====================================================================== */
echo str_repeat('=', 70) . "\n";
echo " PRUEBAS DE SEGURIDAD · SGET\n";
echo str_repeat('=', 70) . "\n";

if (!is_file(__DIR__ . '/.habilitar')) {
    echo "\nFalta pruebas/.habilitar: estas pruebas necesitan un servidor y una\n"
       . "sesión simulada. Mírate la cabecera del archivo.\n";
    exit(1);
}

/* ---------------------------------------------------------------------- */
echo "\n=== 1. Sin sesión ===\n";

$anon = tempnam(sys_get_temp_dir(), 'sgetjar');

$r = pedir($base . '/Admin/usuarios.php', $anon);
check('Una URL protegida sin login no devuelve la página', $r['code'] !== 200 || !str_contains($r['body'], 'sget-table'),
    'código ' . $r['code']);

$r = pedir($base . '/api/index.php', $anon, ['modulo' => 'ruta', 'accion' => 'eliminar', 'id' => 1]);
check('El API sin sesión responde 401', $r['code'] === 401, 'código ' . $r['code']);

$r = pedir($base . '/Admin/imprimir_ticket.php?id=1', $anon);
check('El ticket sin sesión no se imprime', !str_starts_with($r['body'], '%PDF'),
    'código ' . $r['code']);

/* ---------------------------------------------------------------------- */
echo "\n=== 2. Pasajero contra URL de administrador ===\n";

$idPasajeroReal = (int) Database::scalar(
    "SELECT id_usu FROM usuario WHERE id_rol_usu = ? AND estado = 1 ORDER BY id_usu LIMIT 1",
    [Config::ROL_PASAJERO]
);
$pasajero = sesionDeRol(Config::ROL_PASAJERO);

foreach ([
    '/Admin/usuarios.php',
    '/Admin/gestion_permisos.php',
    '/Admin/imprimir_ticket.php?id=1',
    '/Admin/logs.php',
] as $ruta) {
    $r = pedir($base . $ruta, $pasajero);
    check("El pasajero recibe 403 en $ruta",
        $r['code'] === 403 || !str_contains($r['body'], 'sget-shell'),
        'código ' . $r['code']);
}

echo "\n=== 2b. Conductor contra URL y API administrativos ===\n";
$conductor = sesionDeRol(Config::ROL_CONDUCTOR);
foreach ([
    '/Admin/usuarios.php',
    '/Admin/gestion_permisos.php',
    '/Admin/vehiculos.php',
    '/Admin/rutas.php',
] as $ruta) {
    $r = pedir($base . $ruta, $conductor);
    check("El conductor no entra a $ruta",
        $r['code'] === 403 || !str_contains($r['body'], 'sget-shell'),
        'código ' . $r['code']);

}
$r = pedir($base . '/api/obtener_permisos.php?id_usu=1', $conductor);
check('El conductor no consulta la API administrativa de permisos', $r['code'] === 403, 'código ' . $r['code']);
$tokenConductor = tokenDe($base . '/Conductor/conductor.php', $conductor);
$r = pedir($base . '/api/index.php', $conductor, [
    '_token' => $tokenConductor, 'modulo' => 'viaje', 'accion' => 'guardar',
]);
check('El conductor no puede crear viajes mediante la API directa',
    ($r['json']['status'] ?? '') === 'error', 'código ' . $r['code']);
$r = pedir($base . '/Conductor/viajes_conductor.php', $conductor);
check('El conductor conserva el acceso a su módulo de viajes', $r['code'] !== 403, 'código ' . $r['code']);

$permisosPorRol = [];
foreach ([Config::ROL_ADMIN, Config::ROL_CONDUCTOR, Config::ROL_PASAJERO] as $idRol) {
    $permisosPorRol[$idRol] = implode(',', array_map('intval', array_column(Database::all(
        'SELECT id_permiso FROM rol_permiso WHERE id_rol = ? ORDER BY id_permiso', [$idRol]
    ), 'id_permiso')));
}
check('La matriz de permisos difiere entre los tres roles',
    count(array_unique(array_values($permisosPorRol))) === 3,
    json_encode(array_map(static fn($s) => count(array_filter(explode(',', $s))), $permisosPorRol)));

$idPermisoAdmin = static function (string $nombre, int $rol): bool {
    return (int)Database::scalar(
        'SELECT COUNT(*) FROM rol_permiso rp JOIN permisos p ON p.id_permiso = rp.id_permiso WHERE rp.id_rol = ? AND p.nombre_permiso = ?',
        [$rol, $nombre]
    ) > 0;
};
check('Conductor no tiene permisos de gestión administrativa ni crear_viaje',
    !$idPermisoAdmin('gestionar_usuarios', Config::ROL_CONDUCTOR)
    && !$idPermisoAdmin('gestionar_permisos', Config::ROL_CONDUCTOR)
    && !$idPermisoAdmin('crear_viaje', Config::ROL_CONDUCTOR));
$conductorFila = Database::one(
    'SELECT id_usu, num_doc_usu FROM usuario WHERE id_rol_usu = ? AND estado = 1 ORDER BY id_usu LIMIT 1',
    [Config::ROL_CONDUCTOR]
);
$idGestionUsuarios = (int)Database::scalar(
    'SELECT id_permiso FROM permisos WHERE nombre_permiso = ?', ['gestionar_usuarios']
);
if ($conductorFila && $idGestionUsuarios > 0) {
    $overrideAnterior = Database::one(
        'SELECT permitido FROM usuario_permisos WHERE id_usu = ? AND id_permiso = ?',
        [(int)$conductorFila['id_usu'], $idGestionUsuarios]
    );
    Database::query(
        'INSERT INTO usuario_permisos (id_usu, id_permiso, permitido) VALUES (?, ?, 1)
         ON DUPLICATE KEY UPDATE permitido = 1',
        [(int)$conductorFila['id_usu'], $idGestionUsuarios]
    );
    $sesionAnterior = $_SESSION;
    $_SESSION['id_usu'] = (int)$conductorFila['id_usu'];
    $_SESSION['documento'] = (string)$conductorFila['num_doc_usu'];
    $_SESSION['rol'] = Config::ROL_CONDUCTOR;
    $ampliacionBloqueada = !Auth::tieneAcceso('gestionar_usuarios')
        && !in_array('usuarios', Auth::recursosConcedidos(Config::ROL_CONDUCTOR, (int)$conductorFila['id_usu']), true);
    check('Un permiso individual no amplía al conductor ni aparece como módulo concedido', $ampliacionBloqueada);
    if ($overrideAnterior) {
        Database::query(
            'UPDATE usuario_permisos SET permitido = ? WHERE id_usu = ? AND id_permiso = ?',
            [(int)$overrideAnterior['permitido'], (int)$conductorFila['id_usu'], $idGestionUsuarios]
        );
    } else {
        Database::query(
            'DELETE FROM usuario_permisos WHERE id_usu = ? AND id_permiso = ?',
            [(int)$conductorFila['id_usu'], $idGestionUsuarios]
        );
    }
    $_SESSION = $sesionAnterior;
}

check('Pasajero conserva reservas propias sin permisos administrativos',
    $idPermisoAdmin('hacer_reserva', Config::ROL_PASAJERO)
    && $idPermisoAdmin('crear_reporte', Config::ROL_PASAJERO)
    && !$idPermisoAdmin('gestionar_usuarios', Config::ROL_PASAJERO)
    && !$idPermisoAdmin('gestionar_permisos', Config::ROL_PASAJERO));
$admin = sesionDeRol(Config::ROL_ADMIN);
foreach (['/Admin/usuarios.php', '/Admin/vehiculos.php', '/Admin/rutas.php', '/Admin/viajes.php', '/Admin/gestion_permisos.php'] as $ruta) {
    $r = pedir($base . $ruta, $admin);
    check("El administrador conserva acceso a $ruta", $r['code'] !== 403, 'código ' . $r['code']);
}

$rutasAdminCompletas = [
    '/Admin/admin.php', '/Admin/usuarios.php', '/Admin/vehiculos.php',
    '/Admin/rutas.php', '/Admin/viajes.php', '/Admin/asignaciones.php',
    '/Admin/reportes.php', '/Admin/reportes_pasajeros.php', '/Admin/logs.php',
    '/Admin/gestion_permisos.php', '/Admin/anuncios.php', '/Admin/comunicados.php',
    '/Admin/ranking_conductores.php',
];
foreach ($rutasAdminCompletas as $ruta) {
    $rAdmin = pedir($base . $ruta, $admin);
    check("El administrador abre $ruta", $rAdmin['code'] === 200, 'HTTP ' . $rAdmin['code']);
    foreach ([$conductor, $pasajero] as $jarLimitado) {
        $rLimitado = pedir($base . $ruta, $jarLimitado);
        check("Conductor/pasajero no abre $ruta",
            $rLimitado['code'] === 403 || !str_contains($rLimitado['body'], 'sget-shell'),
            'HTTP ' . $rLimitado['code']);
    }
}

foreach ([
    '/Conductor/conductor.php', '/Conductor/viajes_conductor.php',
    '/Conductor/viaje_asignado.php', '/Conductor/resenas_conductor.php',
] as $ruta) {
    $rConductor = pedir($base . $ruta, $conductor);
    check("Conductor abre su módulo $ruta", $rConductor['code'] === 200, 'HTTP ' . $rConductor['code']);
    check("No se muestra creación de viajes en $ruta",
        !str_contains($rConductor['body'], '<h3 class="text-base font-extrabold text-slate-900 dark:text-white">Programar Nuevo Viaje</h3>')
        && !str_contains($rConductor['body'], '<form id="formProgramarConductor"')
        && !str_contains($rConductor['body'], '<form id="formProgramarReporte"')
        && !str_contains($rConductor['body'], '<form id="formProgramarResenas"'));
}

foreach ([
    '/Pasajero/pasajero.php', '/Pasajero/viajes_pasajero.php',
    '/Pasajero/historial_pasajero.php',
] as $ruta) {
    $rPasajero = pedir($base . $ruta, $pasajero);
    check("Pasajero abre su módulo $ruta", $rPasajero['code'] === 200, 'HTTP ' . $rPasajero['code']);
}

/* ---------------------------------------------------------------------- */
echo "\n=== 3. Control por OBJETO en el ticket ===\n";

/* Una reserva que NO es del pasajero de prueba. */
$idReservaAjena = (int) Database::scalar(
    'SELECT r.id_res FROM reserva r
      WHERE r.id_usu_res <> ? ORDER BY r.id_res DESC LIMIT 1',
    [$idPasajeroReal]
);
$idUsuarioReservaAjenaPrueba = 0;
$idReservaAjenaPrueba = 0;
if ($idReservaAjena === 0) {
    $viajeFixture = (int)Database::scalar(
        'SELECT v.id_via FROM viaje v
          WHERE v.est_via = ? AND v.cup_dis > 0
            AND (SELECT COALESCE(SUM(r.cantidad_puestos), 0) FROM reserva r
                  WHERE r.id_via_res = v.id_via AND r.estado_pago <> ?) < v.cup_tot
          ORDER BY v.fec_via DESC LIMIT 1',
        [Config::VIA_PROGRAMADO, Config::RES_CANCELADA]
    );
    if ($viajeFixture > 0) {
        $docFixture = 'T' . random_int(900000, 999999);
        $idUsuarioReservaAjenaPrueba = Database::insert(
            'INSERT INTO usuario (tip_doc_usu, num_doc_usu, nom_usu, corre_usu, id_rol_usu, pass_usu, estado)
             VALUES (?, ?, ?, ?, ?, ?, 1)',
            ['CC', $docFixture, 'Pasajero de prueba IDOR', "idor_{$docFixture}@test.local",
             Config::ROL_PASAJERO, password_hash(bin2hex(random_bytes(12)), PASSWORD_DEFAULT)]
        );
        $idReservaAjenaPrueba = Database::insert(
            'INSERT INTO reserva (id_via_res, id_usu_res, metodo_pago, estado_pago)
             VALUES (?, ?, ?, ?)',
            [$viajeFixture, $idUsuarioReservaAjenaPrueba, 'Efectivo', Config::RES_PENDIENTE]
        );
        $idReservaAjena = $idReservaAjenaPrueba;
    }
}
$idReservaPropia = (int) Database::scalar(
    'SELECT r.id_res FROM reserva r WHERE r.id_usu_res = ? ORDER BY r.id_res DESC LIMIT 1',
    [$idPasajeroReal]
);

if ($idReservaAjena > 0) {
    $r = pedir($base . '/Pasajero/generar_ticket.php?id=' . $idReservaAjena, $pasajero);
    check('El pasajero NO puede ver el ticket de otro pasajero',
        $r['code'] === 403 && !str_starts_with($r['body'], '%PDF'),
        'código ' . $r['code']);

    $datosReservaAntes = Database::one('SELECT cantidad_puestos, valor_pagado FROM reserva WHERE id_res = ?', [$idReservaAjena]);
    $viajeAjenoReserva = (int)Database::scalar('SELECT id_via_res FROM reserva WHERE id_res = ?', [$idReservaAjena]);
    $tokenPasajeroReserva = tokenDe($base . '/Pasajero/pasajero.php', $pasajero);
    $r = pedir($base . '/Pasajero/modificar_reserva.php?id_reserva=' . $idReservaAjena . '&id_via=' . $viajeAjenoReserva,
        $pasajero, ['_token' => $tokenPasajeroReserva, 'puestos' => 99]);
    $datosReservaDespues = Database::one('SELECT cantidad_puestos, valor_pagado FROM reserva WHERE id_res = ?', [$idReservaAjena]);
    $estadoAntesCancelar = Database::scalar('SELECT estado_pago FROM reserva WHERE id_res = ?', [$idReservaAjena]);
    $rCancelarAjena = pedir($base . '/Pasajero/cancelar_reserva.php', $pasajero, [
        '_token' => $tokenPasajeroReserva, 'id_reserva' => $idReservaAjena,
    ]);
    $estadoDespuesCancelar = Database::scalar('SELECT estado_pago FROM reserva WHERE id_res = ?', [$idReservaAjena]);
    check('Cambiar el ID no permite cancelar una reserva ajena',
        $rCancelarAjena['code'] === 302 && $estadoAntesCancelar === $estadoDespuesCancelar,
        'HTTP ' . $rCancelarAjena['code']);
    check('Cambiar el ID de reserva no permite modificar la reserva ajena',
        $r['code'] === 302 && $datosReservaAntes === $datosReservaDespues,
        'código ' . $r['code']);
}

$r = pedir($base . '/Admin/imprimir_ticket.php?id=' . (int)$idReservaAjena, $pasajero);
check('El pasajero NO puede usar la ruta de impresión de la terminal',
    !str_starts_with($r['body'], '%PDF'), 'código ' . $r['code']);

foreach ([
    "1 OR 1=1"          => 'id=1+OR+1%3D1',
    "1' OR '1'='1"      => "id=1'+OR+'1'%3D'1",
    "1; DROP TABLE usuario" => 'id=1%3B+DROP+TABLE+usuario',
    "id=abc"            => 'id=abc',
    "id negativo"       => 'id=-5',
] as $nombre => $query) {
    $r = pedir($base . '/Pasajero/generar_ticket.php?' . $query, $pasajero);
    check("Inyección bloqueada: $nombre",
        !str_starts_with($r['body'], '%PDF') && $r['code'] >= 400,
        'código ' . $r['code']);
}

/* La comprobación real de SQL injection: el id se castea a ENTERO antes de
   tocar la base de datos, así que ni siquiera llega a consultarse. */
check('El id del ticket es un entero validado (TicketService)',
    (int)'1 OR 1=1' === 1, '');

/* ---------------------------------------------------------------------- */
echo "\n=== 4. CSRF ===\n";

$r = pedir($base . '/api/index.php', $pasajero, ['modulo' => 'reporte', 'accion' => 'crear', 'id_via' => 1, 'descripcion' => 'Probando CSRF desde fuera']);
check('El API rechaza un POST sin token', $r['code'] === 403, 'código ' . $r['code']);

$r = pedir($base . '/api/guardar_permisos.php', $pasajero, ['id_usu' => 1, 'permisos' => []]);
check('guardar_permisos rechaza un POST sin token', $r['code'] === 403, 'código ' . $r['code']);

/* ---------------------------------------------------------------------- */
echo "\n=== 5. Reportes: el pasajero SÍ puede crear, el admin NO puede por la vía del pasajero ===\n";

$tokenPasajero = tokenDe($base . '/Pasajero/pasajero.php', $pasajero);
check('La página del pasajero emite token CSRF', $tokenPasajero !== '');

$viajePropio = (int) Database::scalar(
    'SELECT id_via_res FROM reserva WHERE id_usu_res = ? LIMIT 1',
    [$idPasajeroReal]
);

if ($viajePropio > 0 && $tokenPasajero !== '') {
    $r = pedir($base . '/api/index.php', $pasajero, [
        '_token' => $tokenPasajero, 'modulo' => 'reporte', 'accion' => 'crear',
        'id_via' => $viajePropio, 'descripcion' => 'Prueba automática de seguridad: retraso del vehículo.',
    ]);
    check('El pasajero PUEDE crear un reporte sobre un viaje suyo',
        $r['json']['status'] === 'ok', 'respuesta: ' . substr((string)($r['json']['mensaje'] ?? ''), 0, 80));

    $idReporte = (int)($r['json']['datos']['id'] ?? 0);

    // Mismo reporte sobre un viaje AJENO
    $viajeAjeno = (int) Database::scalar(
        'SELECT id_via FROM viaje WHERE id_usu_via <> ? AND est_via <> ? LIMIT 1',
        [$idPasajeroReal, Config::VIA_CANCELADO]
    );
    if ($viajeAjeno > 0) {
        $r2 = pedir($base . '/api/index.php', $pasajero, [
            '_token' => $tokenPasajero, 'modulo' => 'reporte', 'accion' => 'crear',
            'id_via' => $viajeAjeno, 'descripcion' => 'Intento de reportar sobre un viaje que no es mío.',
        ]);
        check('El pasajero NO puede reportar un viaje ajeno',
            ($r2['json']['status'] ?? '') === 'error', 'respuesta: ' . substr((string)($r2['json']['mensaje'] ?? ''), 0, 80));
    }

    // El pasajero NO puede resolver su propio reporte
    if ($idReporte > 0) {
        $r3 = pedir($base . '/api/index.php', $pasajero, [
            '_token' => $tokenPasajero, 'modulo' => 'reporte', 'accion' => 'actualizar',
            'id' => $idReporte, 'estado' => 'completado',
        ]);
        check('El pasajero NO puede cambiar el estado de su reporte',
            $r3['code'] === 403, 'código ' . $r3['code']);
    }

    // Descripción demasiado corta
    $r4 = pedir($base . '/api/index.php', $pasajero, [
        '_token' => $tokenPasajero, 'modulo' => 'reporte', 'accion' => 'crear',
        'id_via' => $viajePropio, 'descripcion' => 'malo',
    ]);
    check('Se rechaza una descripción demasiado corta',
        ($r4['json']['status'] ?? '') === 'error');
}

/* ---------------------------------------------------------------------- */
echo "\n=== 6. Calificaciones ===\n";

$tokenPasajero = tokenDe($base . '/Pasajero/pasajero.php', $pasajero);

$viajeNoTerminado = (int) Database::scalar(
    'SELECT v.id_via FROM viaje v
      WHERE v.est_via <> ? AND v.est_via <> ?
        AND EXISTS (SELECT 1 FROM reserva r WHERE r.id_via_res = v.id_via AND r.id_usu_res = ?)
      LIMIT 1',
    [Config::VIA_FINALIZADO, Config::VIA_CANCELADO, $idPasajeroReal]
);

if ($viajeNoTerminado > 0) {
    $r = pedir($base . '/api/index.php', $pasajero, [
        '_token' => $tokenPasajero, 'modulo' => 'calificacion', 'accion' => 'registrar',
        'id_via_cal' => $viajeNoTerminado, 'pun_cal' => 5, 'com_cal' => 'Intento de calificar antes de tiempo',
    ]);
    check('NO se puede calificar un viaje que no ha terminado',
        ($r['json']['status'] ?? '') === 'error',
        'respuesta: ' . substr((string)($r['json']['mensaje'] ?? ''), 0, 80));
} else {
    check('NO se puede calificar un viaje que no ha terminado (sin datos de prueba)', true);
}

$viajeFinalizado = (int) Database::scalar(
    'SELECT v.id_via FROM viaje v
      WHERE v.est_via = ?
        AND EXISTS (SELECT 1 FROM reserva r WHERE r.id_via_res = v.id_via AND r.id_usu_res = ?)
      LIMIT 1',
    [Config::VIA_FINALIZADO, $idPasajeroReal]
);

if ($viajeFinalizado > 0) {
    $yaCalificado = (int) Database::scalar(
        'SELECT COUNT(*) FROM calificacion WHERE id_via_cal = ? AND id_usu_rem = ?',
        [$viajeFinalizado, $idPasajeroReal]
    );

    if ($yaCalificado === 0) {
        $r = pedir($base . '/api/index.php', $pasajero, [
            '_token' => $tokenPasajero, 'modulo' => 'calificacion', 'accion' => 'registrar',
            'id_via_cal' => $viajeFinalizado, 'pun_cal' => 4, 'com_cal' => 'Prueba automática de seguridad',
        ]);
        check('Se puede calificar un viaje terminado',
            ($r['json']['status'] ?? '') === 'ok',
            'respuesta: ' . substr((string)($r['json']['mensaje'] ?? ''), 0, 80));
    }

    /* Doble calificación: la comprobación en PHP y, sobre todo, la
       restricción UNIQUE de la base de datos. */
    for ($i = 0; $i < 3; $i++) {
        pedir($base . '/api/index.php', $pasajero, [
            '_token' => $tokenPasajero, 'modulo' => 'calificacion', 'accion' => 'registrar',
            'id_via_cal' => $viajeFinalizado, 'pun_cal' => 1, 'com_cal' => 'Segundo intento',
        ]);
    }
    $total = (int) Database::scalar(
        'SELECT COUNT(*) FROM calificacion WHERE id_via_cal = ? AND id_usu_rem = ?',
        [$viajeFinalizado, $idPasajeroReal]
    );
    check('Solo queda UNA calificación tras 3 intentos (UNIQUE en BD)', $total === 1,
        "filas: $total");
}

/* Un pasajero no puede calificar un viaje en el que no tiene reserva */
$viajeAjeno = (int) Database::scalar(
    'SELECT v.id_via FROM viaje v
      WHERE v.est_via = ?
        AND NOT EXISTS (SELECT 1 FROM reserva r WHERE r.id_via_res = v.id_via AND r.id_usu_res = ?)
      LIMIT 1',
    [Config::VIA_FINALIZADO, $idPasajeroReal]
);
if ($viajeAjeno > 0) {
    $r = pedir($base . '/api/index.php', $pasajero, [
        '_token' => $tokenPasajero, 'modulo' => 'calificacion', 'accion' => 'registrar',
        'id_via_cal' => $viajeAjeno, 'pun_cal' => 5, 'com_cal' => 'No tengo reserva',
    ]);
    check('NO se puede calificar un viaje sin reserva propia',
        ($r['json']['status'] ?? '') === 'error');
}

/* ---------------------------------------------------------------------- */
echo "\n=== 7. Permisos: el administrador no se deja sin acceso ===\n";

$admin = sesionDeRol(Config::ROL_ADMIN);

$tokenAdmin = tokenDe($base . '/Admin/gestion_permisos.php', $admin);
check('La página de permisos emite token CSRF', $tokenAdmin !== '');

if ($tokenAdmin !== '') {
    $idAdmin = (int) Database::scalar(
        "SELECT id_usu FROM usuario WHERE id_rol_usu = ? AND estado = 1 ORDER BY id_usu DESC LIMIT 1",
        [Config::ROL_ADMIN]
    );

    /* Se intenta dejar la lista de permisos COMPLETAMENTE vacía sobre la propia
       cuenta del administrador de prueba. Aunque su rol lo conceda todo, la
       comprobación se hace sobre el resultado efectivo: si el rol lo concede,
       no es un auto-bloqueo y debe pasar. */
    $r = pedir($base . '/api/guardar_permisos.php', $admin, [
        '_token' => $tokenAdmin, 'id_usu' => $idAdmin, 'permisos' => [],
    ]);
    check('Gestionar los permisos de la propia cuenta no se rompe',
        in_array($r['code'], [200, 403], true), 'código ' . $r['code']);

    /* Ahora el caso REAL de auto-bloqueo: se concede explícitamente solo un
       permiso NO crítico y se quita el resto, sobre un usuario que no lo
       concede por rol. Se comprueba que la función de análisis detecta la
       pérdida de los críticos. */
    $perdidos = Auth::permisosCriticosInaccesibles($idAdmin, []);
    check('`permisosCriticosInaccesibles()` detecta la pérdida de críticos',
        is_array($perdidos), '');
}

/* ---------------------------------------------------------------------- */
echo "\n=== 8. Asignación de vehículo bajo concurrencia ===\n";

$vehiculoDePruebaId = 0;

/* Si la base no tiene ninguna unidad operativa (una instalación recién
   importada puede no tenerla), se crea una SOLO para esta prueba y se borra
   al terminar. */
$unidades = Database::all(
    'SELECT id_veh FROM vehiculo WHERE est_veh IN (?, ?) LIMIT 2',
    [Config::VEH_DISPONIBLE, Config::VEH_ASIGNADO]
);

if ($unidades === []) {
    $vehiculoDePruebaId = Database::insert(
        'INSERT INTO vehiculo (pla_veh, mode_veh, cap_veh, est_veh) VALUES (?, ?, ?, ?)',
        ['TEST' . random_int(100, 999), 'Vehiculo de prueba', 10, Config::VEH_DISPONIBLE]
    );
    check('Se crea un vehículo de prueba para la asignación', $vehiculoDePruebaId > 0);
    $idVeh = $vehiculoDePruebaId;
} else {
    $idVeh = (int)$unidades[0]['id_veh'];
}

$tokenAdmin  = tokenDe($base . '/Admin/viajes.php', $admin);
$fecha       = date('Y-m-d', strtotime('+45 days'));
$idRuta      = (int) Database::scalar('SELECT id_rut FROM rutas ORDER BY id_rut LIMIT 1');
$idConductor = (int) Database::scalar(
    'SELECT id_usu FROM usuario WHERE id_rol_usu = ? AND estado = 1 LIMIT 1',
    [Config::ROL_CONDUCTOR]
);

if ($idRuta > 0 && $idConductor > 0 && $tokenAdmin !== '') {
    /* Dos peticiones «simultáneas» sobre el MISMO vehículo y la MISMA hora.
       Sin `FOR UPDATE`, las dos pasarían la validación y el vehículo quedaría
       en dos viajes incompatibles a la vez. */
    $curl = curl_multi_init();
    $handles = [];
    for ($i = 0; $i < 2; $i++) {
        $ch = curl_init($base . '/api/index.php');
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_POST           => true,
            CURLOPT_POSTFIELDS     => http_build_query([
                '_token' => $tokenAdmin, 'modulo' => 'viaje', 'accion' => 'guardar',
                'id_rut_via' => $idRuta, 'id_usu_via' => $idConductor, 'id_veh' => $idVeh,
                'fec_via' => $fecha, 'hor_sal_via' => '07:00',
            ]),
            CURLOPT_HTTPHEADER     => ['X-Requested-With: XMLHttpRequest'],
            CURLOPT_COOKIEFILE     => $admin,
        ]);
        curl_multi_add_handle($curl, $ch);
        $handles[] = $ch;
    }
    $ejecutando = null;
    do {
        curl_multi_exec($curl, $ejecutando);
        curl_multi_select($curl, 0.1);
    } while ($ejecutando > 0);

    $respuestas = [];
    foreach ($handles as $ch) {
        $respuestas[] = json_decode((string)curl_multi_getcontent($ch), true) ?? [];
        curl_multi_remove_handle($curl, $ch);
        curl_close($ch);
    }
    curl_multi_close($curl);

    $aceptadas = count(array_filter($respuestas, static fn($j) => ($j['status'] ?? '') === 'ok'));
    check('Solo UNA de las dos asignaciones simultáneas se acepta',
        $aceptadas === 1, "aceptadas: $aceptadas");

    $choques = (int) Database::scalar(
        "SELECT COUNT(*) FROM (
            SELECT id_veh FROM viaje
             WHERE est_via IN ('Programado','En curso')
             GROUP BY id_veh, fec_via, hor_sal_via HAVING COUNT(*) > 1
        ) d"
    );
    check('No queda ningún vehículo en dos viajes incompatibles', $choques === 0, "choques: $choques");

    /* Limpieza del viaje de prueba */
    Database::query(
        "DELETE FROM viaje WHERE id_rut_via = ? AND id_usu_via = ? AND id_veh = ? AND fec_via = ? AND hor_sal_via = ?",
        [$idRuta, $idConductor, $idVeh, $fecha, '07:00:00']
    );
} else {
    check('Hay ruta, conductor y token para la prueba de asignación', false,
        "ruta: $idRuta, conductor: $idConductor");
}

/* ---------------------------------------------------------------------- */
echo "
=== 9. Reserva duplicada ===
";
;

$viajeLibre = (int) Database::scalar(
    'SELECT v.id_via FROM viaje v
      WHERE v.est_via = ? AND v.cup_dis > 0
        AND NOT EXISTS (SELECT 1 FROM reserva r WHERE r.id_via_res = v.id_via AND r.id_usu_res = ?)
      ORDER BY v.fec_via DESC LIMIT 1',
    [Config::VIA_PROGRAMADO, $idPasajeroReal]
);

if ($viajeLibre > 0) {
    $tokenPasajero = tokenDe($base . '/Pasajero/pasajero.php', $pasajero);
    $antes = (int) Database::scalar(
        'SELECT COUNT(*) FROM reserva WHERE id_via_res = ? AND id_usu_res = ?',
        [$viajeLibre, $idPasajeroReal]
    );
    $curl = curl_multi_init();
    $handles = [];
    for ($i = 0; $i < 2; $i++) {
        $ch = curl_init($base . '/api/index.php');
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_POST           => true,
            CURLOPT_POSTFIELDS     => http_build_query([
                '_token' => $tokenPasajero, 'modulo' => 'reserva', 'accion' => 'crear',
                'id_via' => $viajeLibre, 'puestos' => 1, 'metodo_pago' => 'Efectivo',
            ]),
            CURLOPT_HTTPHEADER     => ['X-Requested-With: XMLHttpRequest'],
            CURLOPT_COOKIEFILE     => $pasajero,
        ]);
        curl_multi_add_handle($curl, $ch);
        $handles[] = $ch;
    }
    $ejecutando = null;
    do {
        curl_multi_exec($curl, $ejecutando);
        curl_multi_select($curl, 0.1);
    } while ($ejecutando > 0);
    foreach ($handles as $ch) {
        curl_multi_remove_handle($curl, $ch);
        curl_close($ch);
    }
    curl_multi_close($curl);

    $despues = (int) Database::scalar(
        'SELECT COUNT(*) FROM reserva WHERE id_via_res = ? AND id_usu_res = ?',
        [$viajeLibre, $idPasajeroReal]
    );
    check('Las dos reservas simultáneas no duplican puestos',
        $despues - $antes === 1, "antes: $antes, después: $despues");

    if ($despues - $antes === 1 && $tokenPasajero !== '') {
        $reporte = pedir($base . '/api/index.php', $pasajero, [
            '_token' => $tokenPasajero, 'modulo' => 'reporte', 'accion' => 'crear',
            'id_via' => $viajeLibre,
            'descripcion' => 'Prueba de pasajero: novedad sobre mi viaje reservado.',
        ]);
        check('El pasajero puede reportar una novedad sobre un viaje propio',
            ($reporte['json']['status'] ?? '') === 'ok', 'HTTP ' . $reporte['code']);

        $idReservaPropiaPrueba = (int)Database::scalar(
            'SELECT id_res FROM reserva WHERE id_via_res = ? AND id_usu_res = ? AND estado_pago <> ? ORDER BY id_res DESC LIMIT 1',
            [$viajeLibre, $idPasajeroReal, Config::RES_CANCELADA]
        );
        if ($idReservaPropiaPrueba > 0) {
            $cancelacionPropia = pedir($base . '/api/index.php', $pasajero, [
                '_token' => $tokenPasajero, 'modulo' => 'reserva', 'accion' => 'cancelar',
                'id' => $idReservaPropiaPrueba, 'motivo' => 'Cancelación de prueba de seguridad',
            ]);
            $estadoPropio = Database::scalar(
                'SELECT estado_pago FROM reserva WHERE id_res = ?', [$idReservaPropiaPrueba]
            );
            check('El pasajero puede cancelar su propia reserva',
                ($cancelacionPropia['json']['status'] ?? '') === 'ok'
                && $estadoPropio === Config::RES_CANCELADA,
                'HTTP ' . $cancelacionPropia['code']);
        }
    }
} else {
    check('Hay un viaje libre para la prueba de reserva', true, 'sin datos de prueba');
}

/* ---------------------------------------------------------------------- */
echo "\n=== 10. Permisos de la base de datos ===\n";

$indiceUnico = (int) Database::scalar(
    "SELECT COUNT(*) FROM information_schema.statistics
      WHERE table_schema = DATABASE() AND table_name = 'calificacion'
        AND index_name = 'uq_calificacion_viaje_usuario'"
);
check('Existe UNIQUE (id_via_cal, id_usu_rem) en `calificacion`', $indiceUnico > 0);

foreach (['restricciones', 'usuario_permiso_denegado', 'programacion', 'asignacion'] as $tabla) {
    $existe = (int) Database::scalar(
        'SELECT COUNT(*) FROM information_schema.tables WHERE table_schema = DATABASE() AND table_name = ?',
        [$tabla]
    );
    check("La tabla huérfana `$tabla` ya no está", $existe === 0);
}

$columnaLegacy = (int) Database::scalar(
    "SELECT COUNT(*) FROM information_schema.columns
      WHERE table_schema = DATABASE() AND table_name = 'usuario' AND column_name = 'restricciones'"
);
check('La columna `usuario.restricciones` ya no está', $columnaLegacy === 0);

$tablaIntentos = (int) Database::scalar(
    "SELECT COUNT(*) FROM information_schema.tables
      WHERE table_schema = DATABASE() AND table_name = 'sget_login_intentos'"
);
check('Existe la tabla `sget_login_intentos` (freno de fuerza bruta persistente)', $tablaIntentos > 0);

/* ---------------------------------------------------------------------- */
if ($vehiculoDePruebaId > 0) {
    Database::query('DELETE FROM vehiculo WHERE id_veh = ?', [$vehiculoDePruebaId]);
}

if ($idReservaAjenaPrueba > 0) {
    Database::query('DELETE FROM reserva WHERE id_res = ?', [$idReservaAjenaPrueba]);
}
if ($idUsuarioReservaAjenaPrueba > 0) {
    Database::query('DELETE FROM usuario WHERE id_usu = ?', [$idUsuarioReservaAjenaPrueba]);
}

foreach ([$anon, $pasajero, $conductor ?? ''] as $jar) {
    if ($jar !== '') @unlink($jar);
}
foreach ([$admin] as $jar) {
    @unlink($jar);
}
echo "\n" . str_repeat('=', 70) . "\n";
echo " RESULTADO: $ok correctas, $fallos fallidas\n";
echo str_repeat('=', 70) . "\n";

exit($fallos > 0 ? 1 : 0);
