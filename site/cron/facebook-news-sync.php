<?php
declare(strict_types=1);

/**
 * Facebook Page sync for Eendracht.
 *
 * Gebruik:
 * - CLI: php site/cron/facebook-news-sync.php
 * - HTTP (bijv. via WebReus-cron): GET
 *   https://<domein>/eendracht/<omgeving>/cron/facebook-news-sync.php?key=<GEHEIME_SLEUTEL>
 *
 * Voor HTTP-aanroepen gelden de volgende voorwaarden:
 * - De geheime sleutel staat in de omgevingsconfiguratie als
 *   FACEBOOK_NEWS_CRON_SECRET en moet minimaal 32 tekens lang zijn.
 * - De sleutel wordt als queryparameter 'key' meegestuurd.
 * - HTTPS is verplicht; HTTP-aanroepen zonder HTTPS worden geweigerd.
 * - Een IP-allowlist is niet nodig.
 *
 * Bewaar de geheime sleutel uitsluitend in de private configuratie of
 * beveiligde cronconfiguratie. Neem de sleutel niet op in documentatie,
 * broncode of publiek toegankelijke logs.
 */
$isCli = PHP_SAPI === 'cli';

if (!$isCli) {
    if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'GET') {
        http_response_code(405);
        header('Allow: GET');
        exit("Methode niet toegestaan.\\n");
    }

    header('Content-Type: text/plain; charset=utf-8');
    header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
    header('X-Content-Type-Options: nosniff');

    require_once dirname(__DIR__) . '/app/bootstrap.php';

    $expectedKey = trim((string) app_setting('FACEBOOK_NEWS_CRON_SECRET', ''));
    $providedKey = (string) ($_GET['key'] ?? '');
    if (strlen($expectedKey) < 32 || $providedKey === '' || !hash_equals($expectedKey, $providedKey)) {
        http_response_code(403);
        exit("Toegang geweigerd.\\n");
    }

    // HTTPS is verplicht voor de HTTP-trigger; een IP-allowlist is niet nodig.
    $isHttps = (!empty($_SERVER['HTTPS']) && strtolower((string) $_SERVER['HTTPS']) !== 'off')
        || (int) ($_SERVER['SERVER_PORT'] ?? 0) === 443;
    if (!$isHttps) {
        http_response_code(403);
        exit("HTTPS is verplicht voor deze cron-aanroep.\\n");
    }
} else {
    require_once dirname(__DIR__) . '/app/bootstrap.php';
}

require_once dirname(__DIR__) . '/app/facebook-news.php';

try {
    $db = app_db();
    if (!$db) {
        throw new RuntimeException('Databaseverbinding niet beschikbaar.');
    }

    $organization = $db->query("SELECT id FROM organizations WHERE code='eendracht' AND is_active=1")->fetch(PDO::FETCH_ASSOC);
    if (!$organization) {
        throw new RuntimeException('Organisatie Eendracht niet gevonden.');
    }

    $result = facebook_news_sync($db, (int) $organization['id']);
    echo sprintf("Facebook-sync gereed: %d nieuw, %d bijgewerkt.\\n", $result['inserted'], $result['updated']);
} catch (Throwable $e) {
    error_log('Facebook news cron failed: ' . $e->getMessage());
    if ($isCli) {
        fwrite(STDERR, $e->getMessage() . "\\n");
    } else {
        http_response_code(500);
        echo "Facebook-synchronisatie mislukt. Controleer de serverlog.\\n";
    }
    exit(1);
}
