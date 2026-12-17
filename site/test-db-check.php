<?php
declare(strict_types=1);

// Temporary token-protected TEST diagnostic. Never prints credential values.
$expectedToken = 'eendracht-test-db-check-7f4c9a2d8e6b1f305c7a9d2e4b6f8130';
if (!hash_equals($expectedToken, (string) ($_GET['token'] ?? ''))) {
    http_response_code(404);
    exit;
}
header('Content-Type: text/plain; charset=utf-8');
header('Cache-Control: no-store, no-cache, must-revalidate');

$hostName = strtolower(explode(':', $_SERVER['HTTP_HOST'] ?? '')[0]);
$environment = $hostName === 'productie.vb74.nl' ? 'productie' : 'test';
$configFile = __DIR__ . '/config/' . $environment . '.php';

echo "ENVIRONMENT: " . $environment . "\n";
echo "CONFIG_FILE_EXISTS: " . (is_file($configFile) ? "YES" : "NO") . "\n";
echo "CONFIG_FILE_READABLE: " . (is_readable($configFile) ? "YES" : "NO") . "\n";

$config = [];
if (is_file($configFile) && is_readable($configFile)) {
    try {
        $loaded = require $configFile;
        if (is_array($loaded)) $config = $loaded;
        echo "CONFIG_RETURNED_ARRAY: " . (is_array($loaded) ? "YES" : "NO") . "\n";
    } catch (Throwable $e) {
        echo "CONFIG_LOAD_ERROR: " . get_class($e) . "\n";
        exit;
    }
}

foreach (['DB_HOST','DB_NAME','DB_USER','DB_PASSWORD'] as $key) {
    $value = getenv($key);
    if ($value === false || $value === '') $value = $config[$key] ?? null;
    echo $key . "_SET: " . (($value !== null && $value !== '') ? "YES" : "NO") . "\n";
}
echo "DB_NAME_MATCHES_TEST: " . (($config['DB_NAME'] ?? '') === 'c27433_1dr8_test' ? "YES" : "NO") . "\n";

require __DIR__ . '/app/bootstrap.php';
try {
    $pdo = app_db();
    if (!$pdo) {
        echo "DB_CONNECTION: NOT_ATTEMPTED_OR_FAILED\n";
        exit;
    }
    $db = $pdo->query('SELECT DATABASE()')->fetchColumn();
    echo "DB_CONNECTION: OK\n";
    echo "CONNECTED_TO_EXPECTED_TEST_DB: " . ($db === 'c27433_1dr8_test' ? "YES" : "NO") . "\n";
} catch (Throwable $e) {
    echo "DB_CONNECTION: ERROR\n";
}
