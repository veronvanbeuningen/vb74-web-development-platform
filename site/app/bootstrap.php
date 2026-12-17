<?php
declare(strict_types=1);

/**
 * Load private Webreus configuration from the sibling directory:
 * /eendracht/private-config/{test|productie}.php
 *
 * The private-config directory must be outside every public document root.
 * The file returns an array and is never part of the deployment artifact.
 */
$hostName = strtolower(explode(':', $_SERVER['HTTP_HOST'] ?? '')[0]);
$environment = $hostName === 'productie.vb74.nl' ? 'productie' : 'test';
$privateConfigFile = dirname(__DIR__, 2) . '/private-config/' . $environment . '.php';
$privateConfig = [];

if (is_file($privateConfigFile)) {
    $loadedConfig = require $privateConfigFile;
    if (is_array($loadedConfig)) {
        $privateConfig = $loadedConfig;
    }
}

function app_setting(string $key, mixed $default = null): mixed {
    global $privateConfig;
    $environmentValue = getenv($key);
    if ($environmentValue !== false && $environmentValue !== '') {
        return $environmentValue;
    }
    return $privateConfig[$key] ?? $default;
}

date_default_timezone_set((string) app_setting('APP_TIMEZONE', 'Europe/Amsterdam'));

function app_db(): ?PDO {
    static $pdo = null;
    static $attempted = false;
    if ($attempted) {
        return $pdo;
    }
    $attempted = true;

    $host = app_setting('DB_HOST');
    $name = app_setting('DB_NAME');
    $user = app_setting('DB_USER');
    $pass = app_setting('DB_PASSWORD');

    if (!$host || !$name || !$user || $pass === null || $pass === '') {
        return null;
    }

    try {
        $pdo = new PDO(
            "mysql:host={$host};dbname={$name};charset=utf8mb4",
            (string) $user,
            (string) $pass,
            [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES => false,
            ]
        );
    } catch (Throwable $e) {
        error_log('Eendracht database connection failed: ' . $e->getMessage());
    }

    return $pdo;
}
