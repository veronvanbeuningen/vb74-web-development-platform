<?php
declare(strict_types=1);

/**
 * Resolve the installation prefix and environment from the request path.
 * Legacy subdomains remain supported during the migration.
 */
$hostName = strtolower(explode(':', $_SERVER['HTTP_HOST'] ?? '')[0]);
$requestPath = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';
$environment = 'test';
$basePath = '';

if (preg_match('#^/eendracht/(test|productie)(?:/|$)#i', $requestPath, $matches)) {
    $environment = strtolower($matches[1]);
    $basePath = '/eendracht/' . $environment;
} elseif ($hostName === 'productie.vb74.nl') {
    $environment = 'productie';
} elseif ($hostName === 'test.vb74.nl') {
    $environment = 'test';
}

$configFile = __DIR__ . '/../config/' . $environment . '.php';
$privateConfig = [];

if (is_file($configFile)) {
    $loadedConfig = require $configFile;
    if (is_array($loadedConfig)) {
        $privateConfig = $loadedConfig;
    }
}

/** Return the active deployment environment: test or productie. */
function app_environment(): string {
    global $environment;
    return $environment;
}

/** Return the URL prefix for this installation, or an empty string on legacy hosts. */
function app_base_path(): string {
    global $basePath;
    return $basePath;
}

/** Build an application-local URL while preserving absolute/external URLs. */
function app_url(string $path = ''): string {
    $path = trim($path);
    if ($path === '') {
        return app_base_path() . '/';
    }
    if (preg_match('#^(?:[a-z][a-z0-9+.-]*:|//|#)#i', $path)) {
        return $path;
    }
    return app_base_path() . '/' . ltrim($path, '/');
}

function app_setting(string $key, mixed $default = null): mixed {
    global $privateConfig;
    $environmentValue = getenv($key);
    if ($environmentValue !== false && $environmentValue !== '') {
        return $environmentValue;
    }
    return $privateConfig[$key] ?? $default;
}

/**
 * Detect a direct HTTPS request. HTTPS is also enforced by .htaccess.
 */
function app_is_https(): bool {
    return isset($_SERVER['HTTPS']) && strtolower((string) $_SERVER['HTTPS']) !== 'off'
        && (string) $_SERVER['HTTPS'] !== '';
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
