<?php
declare(strict_types=1);
require_once dirname(__DIR__) . '/app/bootstrap.php';
session_name('eendracht_shop');
session_set_cookie_params(['httponly'=>true,'secure'=>!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off','samesite'=>'Lax','path'=>'/']);
if (session_status() !== PHP_SESSION_ACTIVE) session_start();
$db = app_db();
if (!$db) { http_response_code(503); exit('Bestellen is tijdelijk niet beschikbaar.'); }
function sh(string $value): string { return htmlspecialchars($value, ENT_QUOTES, 'UTF-8'); }
function token(): string {
    if (empty($_SESSION['shop_csrf'])) $_SESSION['shop_csrf'] = bin2hex(random_bytes(32));
    return $_SESSION['shop_csrf'];
}
$org = $db->query("SELECT id,name FROM organizations WHERE code='eendracht' AND is_active=1")->fetch();
if (!$org) { http_response_code(503); exit('Vereniging niet beschikbaar.'); }
$notice = '';
$confirmation = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!hash_equals($_SESSION['shop_csrf'] ?? '', (string)($_POST['csrf'] ?? ''))) {
        http_response_code(400); exit('Ongeldige aanvraag.');
    }
    $kind = ($_POST['kind'] ?? '') === 'ticket' ? 'ticket' : 'product';
    $id = (int)($_POST['item_id'] ?? 0);
    $qty = max(1, min(20, (int)($_POST['quantity'] ?? 1)));
    $name = trim((string)($_POST['customer_name'] ?? ''));
    $email = trim((string)($_POST['customer_email'] ?? ''));
    if ($name === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $notice = 'Vul je naam en een geldig e-mailadres in.';
    } else {
        if ($kind === 'product') {
            $itemQuery = $db->prepare("SELECT id,name,price,stock FROM shop_products WHERE id=? AND organization_id=? AND is_active=1");
        } else {
            $itemQuery = $db->prepare("SELECT id,title AS name,ticket_price AS price,ticket_capacity AS stock FROM events WHERE id=? AND organization_id=? AND sales_open=1 AND starts_at>NOW()");
        }
        $itemQuery->execute([$id, $org['id']]);
        $item = $itemQuery->fetch();
        if (!$item) {
            $notice = 'Dit artikel of concert is niet meer beschikbaar.';
        } else {
            $soldQuery = $kind === 'product'
                ? "SELECT COALESCE(SUM(i.quantity),0) FROM sales_order_items i JOIN sales_orders o ON o.id=i.order_id WHERE i.product_id=? AND o.status<>'cancelled'"
                : "SELECT COALESCE(SUM(i.quantity),0) FROM sales_order_items i JOIN sales_orders o ON o.id=i.order_id WHERE i.event_id=? AND o.status<>'cancelled'";
            $soldStmt = $db->prepare($soldQuery);
            $soldStmt->execute([$id]);
            $sold = (int)$soldStmt->fetchColumn();
            $capacity = $item['stock'] === null ? null : (int)$item['stock'];
            if ($capacity !== null && $sold + $qty > $capacity) {
                $notice = $kind === 'ticket' ? 'Er zijn niet voldoende kaarten beschikbaar.' : 'Er is onvoldoende voorraad beschikbaar.';
            } else {
                $db->beginTransaction();
                try {
                    $number = 'EA-' . date('ymd') . '-' . strtoupper(bin2hex(random_bytes(3)));
                    $total = $qty * (float)$item['price'];
                    $db->prepare("INSERT INTO sales_orders(organization_id,order_number,customer_name,customer_email,order_type,total_amount,status) VALUES(?,?,?,?,?,?,'open')")
                        ->execute([$org['id'], $number, $name, $email, $kind, $total]);
                    $order = (int)$db->lastInsertId();
                    $db->prepare("INSERT INTO sales_order_items(order_id,product_id,event_id,description,quantity,unit_price,line_total) VALUES(?,?,?,?,?,?,?)")
                        ->execute([$order, $kind === 'product' ? $id : null, $kind === 'ticket' ? $id : null, $item['name'], $qty, $item['price'], $total]);
                    $db->commit();
                    $confirmation = $number;
                } catch (Throwable $error) {
                    if ($db->inTransaction()) $db->rollBack();
                    throw $error;
                }
            }
        }
    }
}
$products = $db->prepare("SELECT id,name,description,price FROM shop_products WHERE organization_id=? AND is_active=1 ORDER BY name");
$products->execute([$org['id']]);
$products = $products->fetchAll();
$events = $db->prepare("SELECT id,title,description,venue,starts_at,ticket_price FROM events WHERE organization_id=? AND sales_open=1 AND starts_at>NOW() ORDER BY starts_at");
$events->execute([$org['id']]);
$events = $events->fetchAll();
?>
<!doctype html>
<html lang="nl">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<title>Bestellen bij Eendracht</title>
<link rel="stylesheet" href="/assets/css/admin.css">
</head>
<body>
<header><a href="/"><strong>Muziekvereniging Eendracht</strong><small>Bestellen &amp; concertkaarten</small></a><span>Steun onze vereniging</span></header>
<main>
<h1>Bestellen bij Eendracht</h1>
<p>Met je bestelling steun je de muziekvereniging. Concertkaarten en actieproducten bestel je hier.</p>
<?php if ($confirmation): ?>
<section class="panel">
<h2>Bedankt voor je bestelling!</h2>
<p>Je bestelnummer is <strong><?= sh($confirmation) ?></strong>. We hebben je bestelling geregistreerd. De vereniging neemt contact met je op over de betaling en afhandeling.</p>
<p><strong>Let op:</strong> dit is nog geen online betaling of toegangsbewijs.</p>
</section>
<?php else: ?>
<?php if ($notice): ?><div class="flash"><?= sh($notice) ?></div><?php endif; ?>
<?php foreach ([['Producten voor de vereniging',$products,'product'],['Concertkaarten',$events,'ticket']] as [$heading,$items,$itemKind]): ?>
<section class="panel">
<h2><?= sh($heading) ?></h2>
<?php if (!$items): ?><p>Er zijn momenteel geen <?= sh(strtolower($heading)) ?> beschikbaar.</p><?php endif; ?>
<?php foreach ($items as $item): ?>
<form method="post" class="grid" style="border-top:1px solid #e8edf2;padding:15px 0">
<input type="hidden" name="csrf" value="<?= sh(token()) ?>">
<input type="hidden" name="kind" value="<?= sh($itemKind) ?>">
<input type="hidden" name="item_id" value="<?= (int)$item['id'] ?>">
<div>
<strong><?= sh($item['name'] ?? $item['title']) ?></strong>
<p><?= sh($item['description'] ?? '') ?></p>
<?php if ($itemKind === 'ticket'): ?><small><?= sh(date('d-m-Y H:i',strtotime($item['starts_at']))) ?> · <?= sh($item['venue'] ?? '') ?></small><?php endif; ?>
<p><strong>€ <?= number_format((float)($item['price'] ?? $item['ticket_price']),2,',','.') ?></strong></p>
</div>
<label>Aantal<input type="number" name="quantity" min="1" max="20" value="1" required></label>
<label>Naam<input name="customer_name" required></label>
<label>E-mailadres<input type="email" name="customer_email" required></label>
<button type="submit">Bestelling plaatsen</button>
</form>
<?php endforeach; ?>
</section>
<?php endforeach; ?>
<?php endif; ?>
<p><a href="/">← Terug naar Eendracht</a></p>
</main>
</body>
</html>
