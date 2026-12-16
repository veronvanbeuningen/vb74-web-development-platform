<?php
declare(strict_types=1);

$host = strtolower(explode(':', $_SERVER['HTTP_HOST'] ?? 'localhost')[0]);
$isProduction = $host === 'productie.vb74.nl';
$environment = $isProduction ? 'PRODUCTIE' : 'TEST';
$environmentLabel = $environment . 'OMGEVING';
$pageTitle = 'VB74 Web Development Platform – ' . $environment;
$description = $isProduction
    ? 'De productieomgeving van het VB74 Web Development Platform is bereikbaar.'
    : 'De testwebsite is bereikbaar. Deze pagina bevestigt dat de PHP-applicatie via de Webreus-testomgeving wordt uitgevoerd.';
$phpVersion = PHP_MAJOR_VERSION . '.' . PHP_MINOR_VERSION;
$release = htmlspecialchars(getenv('GITHUB_SHA') ?: 'local', ENT_QUOTES, 'UTF-8');
?><!doctype html>
<html lang="nl">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <meta name="robots" content="noindex,nofollow">
  <title><?= htmlspecialchars($pageTitle, ENT_QUOTES, 'UTF-8') ?></title>
  <style>
    :root { color-scheme: light; font-family: system-ui, sans-serif; background:#f3f6fb; color:#172033; }
    * { box-sizing:border-box; }
    body { margin:0; min-height:100vh; display:grid; place-items:center; padding:24px; }
    main { width:min(680px,100%); background:white; border:1px solid #dce4ef; border-radius:18px; padding:clamp(24px,5vw,44px); box-shadow:0 18px 50px #18345a12; }
    .tag { display:inline-block; padding:6px 11px; border-radius:99px; background:#e8f2ff; color:#1554a0; font-size:12px; font-weight:700; letter-spacing:.06em; }
    h1 { margin:18px 0 8px; font-size:clamp(28px,5vw,40px); letter-spacing:-.03em; }
    p { color:#526078; line-height:1.65; }
    dl { display:grid; grid-template-columns:1fr auto; gap:12px; border-top:1px solid #e8edf4; margin-top:28px; padding-top:20px; }
    dt { color:#526078; } dd { margin:0; font-weight:650; font-variant-numeric:tabular-nums; }
    .ok { color:#167447; }
    footer { margin-top:28px; font-size:12px; color:#77849a; overflow-wrap:anywhere; }
  </style>
</head>
<body>
<main>
  <span class="tag"><?= htmlspecialchars($environmentLabel, ENT_QUOTES, 'UTF-8') ?></span>
  <h1>VB74 Web Development Platform</h1>
  <p><?= htmlspecialchars($description, ENT_QUOTES, 'UTF-8') ?></p>
  <dl>
    <dt>Webserverstatus</dt><dd class="ok">Online</dd>
    <dt>PHP-runtime</dt><dd><?= htmlspecialchars($phpVersion, ENT_QUOTES, 'UTF-8') ?></dd>
    <dt>Omgeving</dt><dd><?= htmlspecialchars($environment, ENT_QUOTES, 'UTF-8') ?></dd>
  </dl>
  <footer>VB74 · Release <?= $release ?></footer>
</main>
</body>
</html>
