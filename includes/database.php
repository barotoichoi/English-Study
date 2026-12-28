<?php
declare(strict_types=1);
session_start();

function db(): PDO {
    static $pdo;
    if ($pdo) return $pdo;

    // Local overrides are kept out of Git. On hosting, upload this file once
    // with the database credentials supplied by the hosting control panel.
    $localConfig = __DIR__ . '/config.local.php';
    if (is_file($localConfig)) {
        $config = require $localConfig;
        if (is_array($config)) {
            foreach ($config as $key => $value) {
                if (is_string($key) && is_scalar($value)) {
                    putenv($key . '=' . (string)$value);
                }
            }
        }
    }

    $host = getenv('DB_HOST') ?: '127.0.0.1';
    $port = getenv('DB_PORT') ?: '3307';
    $name = getenv('DB_NAME') ?: 'lingua_young';
    $user = getenv('DB_USER') ?: 'root';
    $pass = getenv('DB_PASS') ?: '';
    $createDatabaseSetting = getenv('DB_CREATE_DATABASE');
    $createDatabase = filter_var($createDatabaseSetting === false ? '1' : $createDatabaseSetting, FILTER_VALIDATE_BOOLEAN);

    $dsn = "mysql:host=$host;port=$port;charset=utf8mb4";
    if (!$createDatabase) $dsn .= ';dbname=' . $name;

    $pdo = new PDO($dsn, $user, $pass, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    ]);
    if ($createDatabase) {
        $safeName = '`' . str_replace('`', '``', $name) . '`';
        $pdo->exec("CREATE DATABASE IF NOT EXISTS $safeName CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
        $pdo->exec("USE $safeName");
    }

    require __DIR__ . '/../database/schema.php';
    require __DIR__ . '/../database/seed.php';
    return $pdo;
}
