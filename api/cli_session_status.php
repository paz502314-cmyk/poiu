<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/core/bootstrap.php';

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store, no-cache, must-revalidate');

if (!Auth::estaLogueado()) Auth::json(['cli_activa' => false], 401);
if (Auth::rol() !== Config::ROL_ADMIN) Auth::json(['cli_activa' => false], 403);

Auth::json(['cli_activa' => SesionesCompartidas::estaActiva(Auth::id(), 'cli')]);