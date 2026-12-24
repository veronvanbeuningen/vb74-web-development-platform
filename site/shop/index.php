<?php
declare(strict_types=1);
require_once dirname(__DIR__) . '/app/bootstrap.php';
require_once dirname(__DIR__) . '/app/mailer.php';
session_name('eendracht_shop');
session_set_cookie_params(['httponly'=>true,'secure'=>!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off','samesite'=>'Lax','path'=>(app_base_path()!==''?app_base_path().'/':'/')]);
if (session_status() !== PHP_SESSION_ACTIVE) session_start();
$requestPath=parse_url($_SERVER['REQUEST_URI']??'/',PHP_URL_PATH)?:'/';
$basePath=app_base_path();
if($basePath!==''&&($requestPath===$basePath||str_starts_with($requestPath,$basePath.'/'))){$requestPath=substr($requestPath,strlen($basePath))?:'/';}
$pageType=(trim($requestPath,'/')==='acties')?'action':'event';
$pageTitle=$pageType==='action'?'Acties & verenigingsverkoop':'Concertkaarten bestellen';
$pageIntro=$pageType==='action'?'Steun Eendracht met onze acties. Bekijk de lopende acties en bestel eenvoudig online.':'Reserveer kaarten voor onze concerten en evenementen van Eendracht.';
$db=app_db(); if(!$db){http_response_code(503);exit('Bestellen is tijdelijk niet beschikbaar.');}
function sh(string $v):string{return htmlspecialchars($v,ENT_QUOTES,'UTF-8');}
function token():string{if(empty($_SESSION['shop_csrf']))$_SESSION['shop_csrf']=bin2hex(random_bytes(32));return $_SESSION['shop_csrf'];}
function available(PDO $db,string $kind,int $id):?int{
 if($kind==='ticket'){$q=$db->prepare("SELECT ticket_capacity FROM events WHERE id=?");$q->execute([$id]);$cap=$q->fetchColumn();if($cap===false||$cap===null)return null;$q=$db->prepare("SELECT COALESCE(SUM(i.quantity),0) FROM sales_order_items i JOIN sales_orders o ON o.id=i.order_id WHERE i.event_id=? AND o.status<>'cancelled'");$q->execute([$id]);return max(0,(int)$cap-(int)$q->fetchColumn());}
 $q=$db->prepare("SELECT stock FROM shop_products WHERE id=?");$q->execute([$id]);$cap=$q->fetchColumn();if($cap===false||$cap===null)return null;$q=$db->prepare("SELECT COALESCE(SUM(i.quantity),0) FROM sales_order_items i JOIN sales_orders o ON o.id=i.order_id WHERE i.product_id=? AND o.status<>'cancelled'");$q->execute([$id]);return max(0,(int)$cap-(int)$q->fetchColumn());
}
$org=$db->query("SELECT id,name FROM organizations WHERE code='eendracht' AND is_active=1")->fetch();if(!$org){http_response_code(503);exit('Vereniging niet beschikbaar.');}
$notice='';$confirmation='';$confirmationQr='';
if($_SERVER['REQUEST_METHOD']==='POST'){
 if(!hash_equals($_SESSION['shop_csrf']??'',(string)($_POST['csrf']??''))){http_response_code(400);exit('Ongeldige aanvraag.');}
 $actionId=(int)($_POST['event_id']??0);$name=trim((string)($_POST['customer_name']??''));$email=trim((string)($_POST['customer_email']??''));$customerAddress=trim((string)($_POST['customer_address']??''));
 if($name===''||!filter_var($email,FILTER_VALIDATE_EMAIL)||($pageType==='action'&&($_POST['delivery_method']??'pickup')==='delivery'&&$customerAddress===''))$notice='Vul je naam, een geldig e-mailadres en bij bezorgen je adres in.';
 else{
  $event=null;
  if($actionId){$q=$db->prepare("SELECT id,title,ticket_price,ticket_capacity,event_type,sales_deadline,payment_qr_url FROM events WHERE id=? AND organization_id=? AND sales_open=1 AND starts_at>NOW() AND (sales_deadline IS NULL OR sales_deadline>=NOW()) AND event_type=?");$q->execute([$actionId,$org['id'],$pageType]);$event=$q->fetch()?:null;if(!$event)$notice='Deze actie of dit evenement is niet meer beschikbaar.';}
  $lines=[];$total=0.0;$hasTicket=false;
  $ticketQty=max(0,min(20,(int)($_POST['ticket_quantity']??0)));
  if(!$notice&&$ticketQty>0){
   if(!$event)$notice='Selecteer een geldig evenement voor de kaarten.';
   elseif(($left=available($db,'ticket',(int)$event['id']))!==null&&$ticketQty>$left)$notice='Er zijn niet voldoende kaarten beschikbaar.';
   else{$price=(float)$event['ticket_price'];$lines[]=['product_id'=>null,'event_id'=>(int)$event['id'],'description'=>$event['title'].' – ticket','quantity'=>$ticketQty,'unit_price'=>$price,'line_total'=>$ticketQty*$price];$total+=$ticketQty*$price;$hasTicket=true;}
  }
  $posted=$_POST['products']??[];
  if(!$notice&&is_array($posted))foreach($posted as $pid=>$rawQty){
   $qty=max(0,min(99,(int)$rawQty));if(!$qty)continue;$pid=(int)$pid;
   $q=$db->prepare("SELECT id,name,price,stock FROM shop_products WHERE id=? AND organization_id=? AND is_active=1");$q->execute([$pid,$org['id']]);$p=$q->fetch();
   if(!$p){$notice='Een van de gekozen producten is niet meer beschikbaar.';break;}
   if(($left=available($db,'product',$pid))!==null&&$qty>$left){$notice='Onvoldoende voorraad voor '.$p['name'].'.';break;}
   $price=(float)$p['price'];$line=$qty*$price;$lines[]=['product_id'=>$pid,'event_id'=>null,'description'=>$p['name'],'quantity'=>$qty,'unit_price'=>$price,'line_total'=>$line];$total+=$line;
  }
  if(!$notice&&!$lines)$notice='Kies minimaal één product of ticket.';
  if(!$notice){
   $db->beginTransaction();
   try{$number='EA-'.date('ymd').'-'.strtoupper(bin2hex(random_bytes(3)));
    $db->prepare("INSERT INTO sales_orders(organization_id,order_number,customer_name,customer_email,customer_address,order_type,total_amount,status,notes,delivery_method,delivery_address,delivery_note) VALUES(?,?,?,?,?,?,?,'open',?,?,?,?)")->execute([$org['id'],$number,$name,$email,$customerAddress,$hasTicket?'ticket':'product',$total,$event?'Bestelling voor: '.$event['title']:null,$pageType==='action'?($_POST['delivery_method']??'pickup'):null,$pageType==='action'&&($_POST['delivery_method']??'pickup')==='delivery'?$customerAddress:'St. Victorstraat 24, Afferden',$pageType==='action'?trim((string)($_POST['delivery_note']??'')):null]);
    $oid=(int)$db->lastInsertId();$ins=$db->prepare("INSERT INTO sales_order_items(order_id,product_id,event_id,description,quantity,unit_price,line_total) VALUES(?,?,?,?,?,?,?)");
    foreach($lines as $line)$ins->execute([$oid,$line['product_id'],$line['event_id'],$line['description'],$line['quantity'],$line['unit_price'],$line['line_total']]);
    $db->commit();$confirmation=$number;$confirmationQr=(string)($event['payment_qr_url']??'');if($confirmationQr===''){foreach($lines as $line){if(!empty($line['product_id'])){$qr=$db->prepare('SELECT payment_qr_url FROM shop_products WHERE id=?');$qr->execute([$line['product_id']]);$candidate=(string)($qr->fetchColumn()?:'');if($candidate!==''){$confirmationQr=$candidate;break;}}}}
    $detailLines=[];foreach($lines as $line)$detailLines[]=$line['quantity'].' x '.$line['description'].' – € '.number_format($line['line_total'],2,',','.');
    $receipt="Bedankt voor je bestelling bij Muziekvereniging Eendracht.\n\nBestelnummer: ".$number."\n".implode("\n",$detailLines)."\n\nTotaal: € ".number_format($total,2,',','.')."\n\nWe nemen contact met je op over betaling en afhandeling.";
    smtp_send($db,(int)$org['id'],$email,'Bevestiging bestelling '.$number,$receipt);
    $mailSettings=mail_settings($db,(int)$org['id']);
    if(!empty($mailSettings['notification_email']))smtp_send($db,(int)$org['id'],$mailSettings['notification_email'],'Nieuwe bestelling '.$number,"Nieuwe bestelling van ".$name." (".$email.").\n\n".$receipt);
   }catch(Throwable $e){if($db->inTransaction())$db->rollBack();throw $e;}
  }
 }
}
$eventsQ=$db->prepare("SELECT id,title,description,venue,starts_at,ticket_price,ticket_capacity,event_type,sales_deadline,payment_qr_url FROM events WHERE organization_id=? AND sales_open=1 AND starts_at>NOW() AND (sales_deadline IS NULL OR sales_deadline>=NOW()) AND event_type=? ORDER BY starts_at");$eventsQ->execute([$org['id'],$pageType]);$events=$eventsQ->fetchAll();
$groups=[];
foreach($events as $ev){$q=$db->prepare("SELECT p.id,p.name,p.description,p.price,p.stock FROM event_products ep JOIN shop_products p ON p.id=ep.product_id WHERE ep.event_id=? AND p.organization_id=? AND p.is_active=1 ORDER BY ep.sort_order,p.name");$q->execute([$ev['id'],$org['id']]);$ev['products']=$q->fetchAll();$groups[]=$ev;}
$general=$db->prepare("SELECT p.id,p.name,p.description,p.price,p.stock FROM shop_products p WHERE p.organization_id=? AND p.is_active=1 AND NOT EXISTS(SELECT 1 FROM event_products ep WHERE ep.product_id=p.id) ORDER BY p.name");$general->execute([$org['id']]);$generalProducts=$pageType==='action'?$general->fetchAll():[];
?>
<!doctype html><html lang="nl"><head><link rel="icon" type="image/png" href="/assets/images/Logo%20eendrachtafferden-metTekst-removebg.png?v=20261217"><link rel="apple-touch-icon" href="/assets/images/Logo%20eendrachtafferden-metTekst-removebg.png?v=20261217"><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title><?=sh($pageTitle)?> | Muziekvereniging Eendracht</title><link rel="preconnect" href="https://fonts.googleapis.com"><link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700&family=Manrope:wght@500;600;700;800&display=swap" rel="stylesheet"><link rel="stylesheet" href="/assets/css/site.css"><style>
.shop-main{width:100%;max-width:1440px;box-sizing:border-box;margin:0 auto;padding:clamp(52px,7vw,100px) clamp(22px,6vw,88px) 76px}.shop-heading-panel{max-width:1120px;box-sizing:border-box;margin:0 auto 28px;padding:clamp(24px,4vw,42px);border:1px solid #e1e8ee;border-radius:8px 8px 28px 8px;background:#fff;box-shadow:0 14px 40px #17324d0b}.shop-heading-panel h1{font:800 clamp(38px,5vw,58px)/1.08 Manrope,sans-serif;letter-spacing:-.05em;color:#142d46;margin:12px 0 14px}.shop-intro{max-width:760px;color:#607086;line-height:1.8;margin:0}.order-card{max-width:1120px;margin:22px auto;padding:clamp(20px,4vw,32px);border:1px solid var(--line);border-radius:22px;background:#fff;box-shadow:0 14px 40px #17324d0b}.order-card h2{margin-top:0;font-size:25px}.order-row{display:grid;grid-template-columns:minmax(0,1fr) 110px 120px;gap:16px;align-items:center;padding:15px 0;border-top:1px solid var(--line)}.order-row input{width:100%;box-sizing:border-box}.order-row small{display:block;color:var(--muted);margin-top:5px;line-height:1.5}.order-row label,.customer-fields label{font-size:12px;font-weight:700;color:#526278}.order-row input,.customer-fields input{margin-top:6px;padding:11px 12px;border:1px solid #dce3eb;border-radius:10px;font:inherit}.order-total{display:flex;justify-content:space-between;align-items:center;border-top:2px solid var(--line);padding:20px 0;font-size:1.1rem;font-weight:800}.customer-fields{display:grid;grid-template-columns:1fr 1fr;gap:14px;margin:20px 0}.customer-fields label{display:grid;gap:4px}.order-card button{background:var(--accent);color:white;border:0;border-radius:999px;padding:14px 22px;font:700 12px Manrope,sans-serif;cursor:pointer}.order-card button:hover{filter:brightness(.92)}.order-step{border:1px solid #e6d9c7;border-radius:16px;padding:18px;margin:18px 0;background:#fffaf2}.order-step h3{color:#7b2638}.shop-notice{max-width:1120px;margin:20px auto;padding:16px 20px;border-radius:14px;background:var(--soft);color:#17324b}.shop-back{display:inline-block;margin-top:28px;color:var(--accent);font-weight:700;text-decoration:none}@media(max-width:650px){.site-header{height:auto;min-height:72px;padding-top:12px;padding-bottom:12px}.order-row{grid-template-columns:1fr 85px}.order-row .price{grid-column:1}.customer-fields{grid-template-columns:1fr}}
</style></head><body class="brand-eendracht"><header class="site-header"><a class="brand" href="/"><img class="brand-logo" src="/assets/images/Logo%20eendrachtafferden-metTekst-removebg.png?v=4e1be23" alt="Logo Muziekvereniging Eendracht"><span>Muziekvereniging Eendracht<small>Muziekvereniging Afferden</small></span></a><nav class="desktop-nav"><details class="nav-dropdown"><summary>Vereniging <span aria-hidden="true">⌄</span></summary><div class="dropdown-menu"><a href="/vereniging/informatie">Informatie</a><a href="/vereniging/fanfare">Fanfare</a><a href="/vereniging/slagwerkgroep">Slagwerkgroep</a><a href="/vereniging/bestuur">Bestuur</a><a href="/vereniging/club-van-100">Club van 100</a><a href="/vereniging/historie">Historie</a></div></details><a href="/#agenda">Agenda</a><a href="/#nieuws">Nieuws</a><a href="/#media">Media</a><a href="/#sponsors">Sponsors</a><a href="/kaarten">Concertkaarten</a><a href="/acties">Acties</a><a href="/opmaat">Muziekles</a></nav><a class="nav-cta" href="/#agenda">Bekijk agenda</a></header><main class="shop-main"><header class="shop-heading-panel"><span class="section-kicker">STEUN ONZE VERENIGING</span><h1><?=sh($pageType==='action'?'Oliebollenactie':$pageTitle)?></h1><p class="shop-intro"><?=sh($pageType==='action'?'Versgebakken oliebollen en appelbeignets. Met je bestelling steun je onze vereniging. Bestellen kan tot 24 december 2026 om 23.59 uur.':$pageIntro)?></p></header>
<?php if($confirmation):?><section class="panel"><h2>Bedankt voor je bestelling!</h2><p>Je bestelnummer is <strong><?=sh($confirmation)?></strong>. We nemen contact met je op over de afhandeling.</p><?php if($confirmationQr!==''):?><h3>Betalen via QR-code</h3><p>Scan de QR-code met je bankapp. Bij een QR-code voor een zelf in te vullen bedrag vul je het bestelbedrag van € <?=number_format((float)$total,2,',','.')?> in.</p><img src="<?=sh($confirmationQr)?>" alt="QR-code voor betaling" style="display:block;max-width:260px;width:100%;height:auto"><?php endif;?><p><strong>Let op:</strong> dit is een betaalinstructie; de betaling wordt niet automatisch gecontroleerd.</p></section>
<?php else:?><?php if($notice):?><div class="shop-notice"><?=sh($notice)?></div><?php endif;?>
<?php foreach($groups as $ev):?><form method="post" class="order-card order-form"><input type="hidden" name="csrf" value="<?=sh(token())?>"><input type="hidden" name="event_id" value="<?=(int)$ev['id']?>"><h2><?=sh($ev['title'])?><?=($ev['event_type']==='action'?' – actie':'')?></h2><?php if($ev['description']):?><p><?=sh($ev['description'])?></p><?php endif;?><small><?=sh(date('d-m-Y H:i',strtotime($ev['starts_at'])))?> · <?=sh($ev['venue']??'')?></small>
<?php if((float)$ev['ticket_price']>0):$remaining=available($db,'ticket',(int)$ev['id']);?><div class="order-row"><div><strong>Toegang / ticket</strong><small>€ <?=number_format((float)$ev['ticket_price'],2,',','.')?> per stuk<?php if($remaining!==null):?> · Nog <?=$remaining?> beschikbaar<?php endif;?></small></div><label>Aantal<input class="qty" type="number" name="ticket_quantity" min="0" max="20" value="0" data-price="<?=sh((string)$ev['ticket_price'])?>"></label><div class="price">€ <span class="line-total">0,00</span></div></div><?php endif;?>
<?php foreach($ev['products'] as $p):?><div class="order-row"><div><strong><?=sh($p['name'])?></strong><small><?=sh($p['description']??'')?> · € <?=number_format((float)$p['price'],2,',','.')?></small></div><label>Aantal<input class="qty" type="number" name="products[<?=(int)$p['id']?>]" min="0" max="99" value="0" data-price="<?=sh((string)$p['price'])?>"></label><div class="price">€ <span class="line-total">0,00</span></div></div><?php endforeach;?>
<?php if(!$ev['products']&&(float)$ev['ticket_price']<=0):?><p>Voor deze actie zijn nog geen bestelbare artikelen gekoppeld.</p><?php endif;?>
<div class="customer-fields"><label>Naam<input name="customer_name" required></label><label>E-mailadres<input type="email" name="customer_email" required></label><label>Adres (bij bezorgen verplicht)<input name="customer_address" autocomplete="street-address"></label></div><?php if($pageType==='action'):?><div class="order-step"><h3>Ophalen of bezorgen?</h3><label><input type="radio" name="delivery_method" value="pickup" checked> Ophalen · 31 december 10.00–12.30 uur</label><p>St. Victorstraat 24, Afferden</p><label><input type="radio" name="delivery_method" value="delivery"> Bezorgen · 31 december 11.00–12.30 uur</label><p>Bij afwezigheid plaatsen we de bestelling bij de voordeur.</p><label>Bezorginstructie<textarea name="delivery_note" rows="2"></textarea></label></div><?php endif;?><div class="order-total"><span>Totaalbedrag</span><span>€ <span class="grand-total">0,00</span></span></div><button type="submit">Bestelling plaatsen</button></form><?php endforeach;?>
<?php if($generalProducts):?><form method="post" class="order-card order-form"><input type="hidden" name="csrf" value="<?=sh(token())?>"><input type="hidden" name="event_id" value="0"><h2>Verenigingsproducten</h2><?php foreach($generalProducts as $p):?><div class="order-row"><div><strong><?=sh($p['name'])?></strong><small><?=sh($p['description']??'')?> · € <?=number_format((float)$p['price'],2,',','.')?></small></div><label>Aantal<input class="qty" type="number" name="products[<?=(int)$p['id']?>]" min="0" max="99" value="0" data-price="<?=sh((string)$p['price'])?>"></label><div class="price">€ <span class="line-total">0,00</span></div></div><?php endforeach;?><div class="customer-fields"><label>Naam<input name="customer_name" required></label><label>E-mailadres<input type="email" name="customer_email" required></label></div><div class="order-total"><span>Totaalbedrag</span><span>€ <span class="grand-total">0,00</span></span></div><button type="submit">Bestelling plaatsen</button></form><?php endif;?>
<?php if(!$groups&&!$generalProducts):?><section class="panel"><p>Er zijn momenteel geen <?=($pageType==='action'?'acties':'concerten of evenementen')?> beschikbaar om te bestellen.</p></section><?php endif;?><?php endif;?><a class="shop-back" href="/">← Terug naar Eendracht</a></main>
<script>
document.querySelectorAll('.order-form').forEach(form=>{const fmt=n=>n.toLocaleString('nl-NL',{minimumFractionDigits:2,maximumFractionDigits:2});function calc(){let sum=0;form.querySelectorAll('.qty').forEach(input=>{const line=Math.max(0,Number(input.value)||0)*Math.max(0,Number(input.dataset.price)||0);sum+=line;const out=input.closest('.order-row').querySelector('.line-total');if(out)out.textContent=fmt(line);});form.querySelector('.grand-total').textContent=fmt(sum);}form.querySelectorAll('.qty').forEach(input=>input.addEventListener('input',calc));calc();});
</script>
<button class="back-to-top" type="button" aria-label="Terug naar het hoofdmenu" title="Terug naar boven"><span aria-hidden="true">↑</span></button>
<script>
(() => {
  const button = document.querySelector('.back-to-top');
  if (!button) return;
  const updateVisibility = () => button.classList.toggle('is-visible', window.scrollY > 420);
  window.addEventListener('scroll', updateVisibility, { passive: true });
  updateVisibility();
  button.addEventListener('click', () => {
    window.scrollTo({ top: 0, behavior: window.matchMedia('(prefers-reduced-motion: reduce)').matches ? 'auto' : 'smooth' });
  });
})();
</script></body></html>