<?php
/**
 * config/conexion.php
 * -----------------------------------------------------------------------------
 * Conexion PDO centralizada a la base de datos original de SGET.
 *
 * Usa la MISMA base de datos (`sget`) que el proyecto SGET original.
 * No crea tablas nuevas, no modifica la estructura ni los datos existentes.
 * -----------------------------------------------------------------------------
 */
declare(strict_types=1);

// Asegura zona horaria local para que DateTime/strtotime coincidan con la hora real.
date_default_timezone_set('America/Bogota');

/**
 * Obtiene una instancia de PDO conectada a la base de datos de SGET.
 *
 * @return PDO
 * @throws PDOException si no se puede conectar
 */
function getConnection(): PDO
{
    static $pdo = null;

    if ($pdo === null) {
        $config = [
            'host'     => '127.0.0.1',
            'dbname'   => 'sget',
            'username' => 'root',
            'password' => '',
            'charset'  => 'utf8mb4',
            'options'  => [
                PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES   => false,
                PDO::ATTR_STRINGIFY_FETCHES  => false,
            ],
        ];

        $dsn = sprintf(
            'mysql:host=%s;dbname=%s;charset=%s',
            $config['host'],
            $config['dbname'],
            $config['charset']
        );

        $pdo = new PDO($dsn, $config['username'], $config['password'], $config['options']);
        $pdo->exec("SET time_zone = '-05:00'");
    }

    return $pdo;
}
