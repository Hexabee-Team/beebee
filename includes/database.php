<?php

/*
 * Jediné pripojenie k databáze pre celú aplikáciu.
 *
 *   db()  - vráti PDO spojenie (používaj v novom kóde)
 *   $pdo  - to isté spojenie pre starší kód (login.php, register.php, test.php)
 *
 * Údaje sú v config/config.php (necommituje sa). Ak neexistuje, použije sa
 * config/config.example.php.
 */

function db(): PDO
{
    static $pdo = null;

    if ($pdo instanceof PDO) {
        return $pdo;
    }

    $dir = __DIR__ . '/../config/';
    $file = is_file($dir . 'config.php') ? $dir . 'config.php' : $dir . 'config.example.php';
    $config = require $file;

    try {
        $pdo = new PDO(
            sprintf(
                'mysql:host=%s;port=%d;dbname=%s;charset=%s',
                $config['db_host'],
                $config['db_port'],
                $config['db_name'],
                $config['db_charset']
            ),
            $config['db_user'],
            $config['db_pass'],
            [
                PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES   => false,
            ]
        );
    } catch (PDOException $e) {
        error_log($e->getMessage());
        http_response_code(500);
        die('Database connection failed.');
    }

    return $pdo;
}

$pdo = db();
