<?php
declare(strict_types=1);
session_start();

function db(): PDO {
    static $pdo;
    if ($pdo) return $pdo;

    // Local overrides are kept out of Git. Hosting config is uploaded by the
    // deployment workflow. Read the returned array directly because some
    // shared hosts (including InfinityFree) disable putenv().
    $config = [];
    $localConfig = __DIR__ . '/config.local.php';
    if (is_file($localConfig)) {
        $loadedConfig = require $localConfig;
        if (is_array($loadedConfig)) $config = $loadedConfig;
    }

    $readSetting = static function (string $key, string $default) use ($config): string {
        if (isset($config[$key]) && is_scalar($config[$key]) && (string)$config[$key] !== '') {
            return (string)$config[$key];
        }
        $environmentValue = getenv($key);
        return $environmentValue !== false && $environmentValue !== '' ? $environmentValue : $default;
    };

    $host = $readSetting('DB_HOST', '127.0.0.1');
    $port = $readSetting('DB_PORT', '3307');
    $name = $readSetting('DB_NAME', 'lingua_young');
    $user = $readSetting('DB_USER', 'root');
    $pass = $readSetting('DB_PASS', '');
    $createDatabaseSetting = $readSetting('DB_CREATE_DATABASE', '1');
    $createDatabase = filter_var($createDatabaseSetting, FILTER_VALIDATE_BOOLEAN);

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
