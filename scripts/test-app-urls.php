<?php
declare(strict_types=1);

$scenarios = [
    'test-subdirectory' => [
        'host' => 'vb74.nl',
        'uri' => '/eendracht/test/account-activeren?token=abc',
        'https' => 'on',
        'environment' => 'test',
        'base_path' => '/eendracht/test',
        'expected_url' => 'https://vb74.nl/eendracht/test/account-activeren?token=abc',
    ],
    'production-subdirectory' => [
        'host' => 'vb74.nl',
        'uri' => '/eendracht/productie/wachtwoord-resetten',
        'https' => 'on',
        'environment' => 'productie',
        'base_path' => '/eendracht/productie',
        'expected_url' => 'https://vb74.nl/eendracht/productie/account-activeren?token=abc',
    ],
    'legacy-test-host' => [
        'host' => 'test.vb74.nl',
        'uri' => '/account-activeren',
        'https' => 'on',
        'environment' => 'test',
        'base_path' => '',
        'expected_url' => 'https://test.vb74.nl/account-activeren?token=abc',
    ],
];

$scenarioName = $argv[1] ?? '';
if (!isset($scenarios[$scenarioName])) {
    fwrite(STDERR, "Usage: php scripts/test-app-urls.php <" . implode('|', array_keys($scenarios)) . ">\n");
    exit(2);
}
$scenario = $scenarios[$scenarioName];
$_SERVER['HTTP_HOST'] = $scenario['host'];
$_SERVER['REQUEST_URI'] = $scenario['uri'];
$_SERVER['HTTPS'] = $scenario['https'];

require_once __DIR__ . '/../site/app/bootstrap.php';

$checks = [
    'environment' => app_environment() === $scenario['environment'],
    'base path' => app_base_path() === $scenario['base_path'],
    'absolute activation URL' => app_absolute_url('/account-activeren?token=abc') === $scenario['expected_url'],
    'internal admin URL' => app_url('/beheer') === $scenario['base_path'] . '/beheer',
];
$html = app_rewrite_html_urls('<html><a href="/beheer">Beheer</a><form action="/contact"><button formaction="/wachtwoord-resetten">Verzenden</button><img src="/assets/logo.png"></form></html>');
$prefix = $scenario['base_path'];
$checks['HTML links and form actions'] =
    str_contains($html, 'href="' . $prefix . '/beheer"')
    && str_contains($html, 'action="' . $prefix . '/contact"')
    && str_contains($html, 'formaction="' . $prefix . '/wachtwoord-resetten"')
    && str_contains($html, 'src="' . $prefix . '/assets/logo.png"');

$failed = [];
foreach ($checks as $name => $passed) {
    if (!$passed) $failed[] = $name;
}
if ($failed) {
    fwrite(STDERR, $scenarioName . " failed: " . implode(', ', $failed) . "\n");
    exit(1);
}
echo $scenarioName . " passed\n";
