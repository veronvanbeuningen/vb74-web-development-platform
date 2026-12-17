<?php
declare(strict_types=1);
$expectedToken = 'eendracht-test-db-check-7f4c9a2d8e6b1f305c7a9d2e4b6f8130';
if (!hash_equals($expectedToken, (string) ($_GET['token'] ?? ''))) { http_response_code(404); exit; }
header('Content-Type: text/plain; charset=utf-8');
header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
header('Pragma: no-cache');
$hostName = strtolower(explode(':', $_SERVER['HTTP_HOST'] ?? '')[0]);
$environment = $hostName === 'productie.vb74.nl' ? 'productie' : 'test';
$configFile = __DIR__ . '/config/' . $environment . '.php';
echo "DIAGNOSTIC_VERSION: V2\n";
echo "ENVIRONMENT: {$environment}\n";
echo "CONFIG_FILE_EXISTS: " . (is_file($configFile) ? "YES" : "NO") . "\n";
echo "CONFIG_FILE_READABLE: " . (is_readable($configFile) ? "YES" : "NO") . "\n";
$config = [];
if (is_file($configFile) && is_readable($configFile)) {
    try {
        $loaded = require $configFile;
        if (is_array($loaded)) $config = $loaded;
        echo "CONFIG_RETURNED_ARRAY: " . (is_array($loaded) ? "YES" : "NO") . "\n";
    } catch (Throwable $e) { echo "CONFIG_LOAD_ERROR: " . get_class($e) . "\n"; exit; }
}
foreach (['DB_HOST','DB_NAME','DB_USER','DB_PASSWORD'] as $key) {
    $envValue = getenv($key);
    $value = ($envValue !== false && $envValue !== '') ? $envValue : ($config[$key] ?? null);
    echo $key . "_SET: " . (($value !== null && $value !== '') ? "YES" : "NO") . "\n";
    echo $key . "_ENV_OVERRIDE: " . (($envValue !== false && $envValue !== '') ? "YES" : "NO") . "\n";
}
echo "DB_NAME_MATCHES_TEST: " . (($config['DB_NAME'] ?? '') === ($environment === 'productie' ? 'c27433_eendracht_prod' : 'c27433_eendracht_test') ? "YES" : "NO") . "\n";
require __DIR__ . '/app/bootstrap.php';
try {
    $host = app_setting('DB_HOST'); $name = app_setting('DB_NAME');
    $user = app_setting('DB_USER'); $pass = app_setting('DB_PASSWORD');
    if (!$host || !$name || !$user || $pass === null || $pass === '') {
        echo "DB_CONNECTION: NOT_ATTEMPTED_MISSING_SETTING\n"; exit;
    }
    $pdo = new PDO("mysql:host={$host};dbname={$name};charset=utf8mb4", (string)$user, (string)$pass,
        [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
    $db = $pdo->query('SELECT DATABASE()')->fetchColumn();
    echo "DB_CONNECTION: OK\n";
    echo "CONNECTED_TO_EXPECTED_TEST_DB: " . ($db === ($environment === 'productie' ? 'c27433_eendracht_prod' : 'c27433_eendracht_test') ? "YES" : "NO") . "\n";
} catch (PDOException $e) {
    $sqlState = (string)$e->getCode();
    $driverCode = isset($e->errorInfo[1]) ? (string)$e->errorInfo[1] : 'UNAVAILABLE';
    echo "DB_CONNECTION: FAILED\n";
    echo "DB_SQLSTATE: " . preg_replace('/[^A-Z0-9]/', '', $sqlState) . "\n";
    echo "DB_DRIVER_CODE: " . preg_replace('/[^0-9]/', '', $driverCode) . "\n";
} catch (Throwable $e) {
    echo "DB_CONNECTION: DIAGNOSTIC_ERROR\n";
    echo "DB_ERROR_TYPE: " . preg_replace('/[^A-Za-z0-9_]/', '', get_class($e)) . "\n";
}
