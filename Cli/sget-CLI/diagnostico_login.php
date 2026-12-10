<?php
declare(strict_types=1);

/**
 * diagnostico_login.php  (TEMPORAL - borrar después de usarlo)
 *
 * Solo ejecuta un SELECT. No modifica la base de datos.
 * No imprime la contraseña ni el hash; solo datos de diagnóstico
 * (longitudes, tipo de hash y resultado de las comparaciones).
 *
 * Colócalo en la raíz de sget-CLI y ejecuta:  php diagnostico_login.php
 */

require_once __DIR__ . '/config/conexion.php';
require_once __DIR__ . '/modules/consola/EntradaSegura.php';

echo PHP_EOL . 'PHP ' . PHP_VERSION . ' / ' . PHP_OS . PHP_EOL;

echo 'Documento: ';
$doc = trim((string) fgets(STDIN));

echo PHP_EOL;
$pass = EntradaSegura::leerContrasena();
echo PHP_EOL;

if ($pass === false) {
    echo "[X] EntradaSegura::leerContrasena() devolvió false (falló PowerShell).\n";
    exit(1);
}

echo "Longitud de la contraseña capturada: " . strlen($pass) . " bytes\n";
echo "Empieza con 'Contraseña' (prompt colado): "
    . (strpos($pass, 'Contrase') === 0 ? 'SI  <-- problema' : 'no') . "\n\n";

try {
    $pdo = getConnection();

    $st = $pdo->prepare(
        'SELECT id_usu, num_doc_usu, pass_usu, id_rol_usu, estado
         FROM usuario WHERE num_doc_usu = :d LIMIT 1'
    );
    $st->execute(['d' => $doc]);
    $u = $st->fetch(PDO::FETCH_ASSOC);

    if (!is_array($u)) {
        echo "[X] No existe ningún usuario con num_doc_usu = '$doc'.\n";

        $c = $pdo->query('SELECT COUNT(*) FROM usuario')->fetchColumn();
        echo "    Total de usuarios en la tabla: $c\n";
        exit(0);
    }

    $alm = (string) $u['pass_usu'];
    echo "Usuario encontrado. rol=" . $u['id_rol_usu'] . " estado=" . $u['estado'] . "\n";
    echo "Longitud de pass_usu guardada: " . strlen($alm) . "\n";
    echo "Prefijo (4 car.): " . substr($alm, 0, 4) . "\n";
    echo "Espacios/saltos al inicio o final: "
        . ($alm !== trim($alm) ? 'SI  <-- problema' : 'no') . "\n";

    $info = password_get_info($alm);
    echo "Tipo de hash detectado: " . ($info['algoName'] ?? 'desconocido') . "\n";

    if (strlen($alm) < 60 && strpos($alm, '$2y$') === 0) {
        echo "[!] Parece un bcrypt TRUNCADO (debe medir 60). Revisa el tamaño de la columna.\n";
    }

    echo "\nResultados:\n";
    echo "  password_verify(pass, guardada):        "
        . (password_verify($pass, $alm) ? 'OK' : 'FALLA') . "\n";
    echo "  password_verify(pass, trim(guardada)):  "
        . (password_verify($pass, trim($alm)) ? 'OK' : 'FALLA') . "\n";
    echo "  hash_equals (texto plano):              "
        . (hash_equals($alm, $pass) ? 'OK' : 'FALLA') . "\n";
} catch (Throwable $e) {
    echo "[X] Error: " . $e->getMessage() . "\n";
}