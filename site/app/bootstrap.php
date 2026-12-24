<?php
declare(strict_types=1);

$hostName = strtolower(explode(':', $_SERVER['HTTP_HOST'] ?? '')[0]);
$requestPath = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';
$environment = 'test';
$basePath = '';

if (preg_match('~^/eendracht/(test|productie)(?:/|$)~i', $requestPath, $matches)) {
    $environment = strtolower($matches[1]);
    $basePath = '/eendracht/' . $environment;
} elseif ($hostName === 'productie.vb74.nl') {
    $environment = 'productie';
} elseif ($hostName === 'test.vb74.nl') {
    $environment = 'test';
}

$configFile = dirname(__DIR__) . '/config/' . $environment . '.php';
$privateConfig = [];

if (is_file($configFile)) {
    $loadedConfig = require $configFile;
    if (is_array($loadedConfig)) {
        $privateConfig = $loadedConfig;
    }
}

function app_environment(): string {
    global $environment;
    return $environment;
}

function app_base_path(): string {
    global $basePath;
    return $basePath;
}

function app_url(string $path = ''): string {
    $path = trim($path);
    if ($path === '') {
        return app_base_path() . '/';
    }
    if (preg_match('~^(?:[a-z][a-z0-9+.-]*:|//|#)~i', $path)) {
        return $path;
    }
    $basePath = app_base_path();
    if ($basePath !== '' && ($path === $basePath || str_starts_with($path, $basePath . '/'))) {
        return $path;
    }
    return $basePath . '/' . ltrim($path, '/');
}

/**
 * Rewrite root-relative URLs in rendered HTML so the same application works
 * below /eendracht/test and /eendracht/productie. Binary and non-HTML output
 * is passed through unchanged.
 */
function app_rewrite_html_urls(string $buffer): string {
    if (app_base_path() === '' || stripos($buffer, '<html') === false) {
        return $buffer;
    }
    return preg_replace_callback(
        '~\\b(href|src|action|formaction|poster|data-src)=("|\\x27)/(?!/)([^"\\x27]*)\\2~i',
        static function (array $match): string {
            $url = '/' . $match[3];
            if (str_starts_with($url, app_base_path() . '/') || $url === app_base_path()) {
                return $match[0];
            }
            return $match[1] . '=' . $match[2] . app_url($url) . $match[2];
        },
        $buffer
    ) ?? $buffer;
}

if (app_base_path() !== '') {
    ob_start('app_rewrite_html_urls');
}

function app_setting(string $key, mixed $default = null): mixed {
    global $privateConfig;
    $environmentValue = getenv($key);
    if ($environmentValue !== false && $environmentValue !== '') {
        return $environmentValue;
    }
    return $privateConfig[$key] ?? $default;
}

function app_is_https(): bool {
    return isset($_SERVER['HTTPS']) && strtolower((string) $_SERVER['HTTPS']) !== 'off'
        && (string) $_SERVER['HTTPS'] !== '';
}

/**
 * Return the canonical origin for absolute links in emails and other
 * non-browser contexts. APP_ORIGIN may override the detected request host
 * (origin only, without an application subdirectory).
 */
function app_origin(): string {
    $configured = rtrim(trim((string) app_setting('APP_ORIGIN', '')), '/');
    if ($configured !== '' && preg_match('~^https?://[a-z0-9.-]+(?::[0-9]{1,5})?$~i', $configured)) {
        return $configured;
    }
    $host = trim((string) ($_SERVER['HTTP_HOST'] ?? ''));
    if ($host === '' || !preg_match('~^[a-z0-9.-]+(?::[0-9]{1,5})?$~i', $host)) {
        return '';
    }
    return (app_is_https() ? 'https' : 'http') . '://' . $host;
}

/** Build a full URL that preserves the current installation's subdirectory. */
function app_absolute_url(string $path = ''): string {
    $url = app_url($path);
    if (preg_match('~^(?:[a-z][a-z0-9+.-]*:|//|#)~i', $url)) return $url;
    $origin = app_origin();
    return $origin === '' ? $url : $origin . (str_starts_with($url, '/') ? $url : '/' . $url);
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
