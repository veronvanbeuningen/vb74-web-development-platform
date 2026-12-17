<?php
declare(strict_types=1);
if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}
require_once dirname(__DIR__) . '/app/bootstrap.php';
require_once dirname(__DIR__) . '/app/facebook-news.php';
$db = app_db();
if (!$db) {
    fwrite(STDERR, "Databaseverbinding niet beschikbaar.\n");
    exit(1);
}
$organization = $db->query("SELECT id FROM organizations WHERE code='eendracht' AND is_active=1")->fetch(PDO::FETCH_ASSOC);
if (!$organization) {
    fwrite(STDERR, "Organisatie Eendracht niet gevonden.\n");
    exit(1);
}
try {
    $result = facebook_news_sync($db, (int) $organization['id']);
    printf("Facebook-sync gereed: %d nieuw, %d bijgewerkt.\n", $result['inserted'], $result['updated']);
} catch (Throwable $e) {
    fwrite(STDERR, $e->getMessage() . "\n");
    exit(1);
}
