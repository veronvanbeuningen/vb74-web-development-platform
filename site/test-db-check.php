<?php
declare(strict_types=1);

// Temporary, token-protected TEST database diagnostic. Remove after verification.
$expectedToken = 'eendracht-test-db-check-7f4c9a2d8e6b1f305c7a9d2e4b6f8130';
$providedToken = (string) ($_GET['token'] ?? '');
if (!hash_equals($expectedToken, $providedToken)) {
    http_response_code(404);
    exit;
}

require __DIR__ . '/app/bootstrap.php';
header('Content-Type: text/plain; charset=utf-8');
header('Cache-Control: no-store, no-cache, must-revalidate');

try {
    $pdo = app_db();
    if (!$pdo) {
        http_response_code(503);
        echo "DB_CONNECTION_FAILED\n";
        exit;
    }
    $row = $pdo->query('SELECT DATABASE() AS db_name')->fetch();
    if (($row['db_name'] ?? '') !== 'c27433_1dr8_test') {
        http_response_code(503);
        echo "DB_CONNECTED_BUT_WRONG_DATABASE\n";
        exit;
    }
    echo "DB_CONNECTION_OK\n";
    echo "DATABASE_NAME_OK\n";
} catch (Throwable $e) {
    http_response_code(503);
    error_log('Temporary Eendracht DB check failed: ' . $e->getMessage());
    echo "DB_CHECK_ERROR\n";
}
