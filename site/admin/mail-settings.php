<?php
declare(strict_types=1);
require_once dirname(__DIR__).'/app/mailer.php';
session_name('eendracht_admin');
session_set_cookie_params(['httponly'=>true,'secure'=>!empty($_SERVER['HTTPS'])&&$_SERVER['HTTPS']!=='off','samesite'=>'Lax','path'=>'/']);
if(session_status()!==PHP_SESSION_ACTIVE)session_start();
$db=app_db();$me=$_SESSION['admin_user']??null;
if(!$db||!$me){http_response_code(403);exit('Log eerst in.');}
if(!array_intersect($me['roles']??[],['platform_admin','organization_admin','website_communication'])){http_response_code(403);exit('Alleen Website beheer en communicatie, organisatiebeheer en superbeheer kunnen mailinstellingen wijzigen.');}
$org=$db->query("SELECT id FROM organizations WHERE code='eendracht' AND is_active=1")->fetch();if(!$org){http_response_code(503);exit('Vereniging niet beschikbaar.');}$orgId=(int)$org['id'];
if(empty($_SESSION['mail_csrf']))$_SESSION['mail_csrf']=bin2hex(random_bytes(32));
$notice='';
if($_SERVER['REQUEST_METHOD']==='POST'){
 if(!hash_equals($_SESSION['mail_csrf'],(string)($_POST['csrf']??''))){http_response_code(400);exit('Ongeldige aanvraag.');}
 if(($_POST['action']??'')==='save'){
  $host=trim((string)($_POST['smtp_host']??''));$port=(int)($_POST['smtp_port']??587);$security=(string)($_POST['smtp_security']??'tls');
  $from=trim((string)($_POST['from_email']??''));$fromName=trim((string)($_POST['from_name']??'Muziekvereniging Eendracht'));
  $notify=trim((string)($_POST['notification_email']??''));$reply=trim((string)($_POST['reply_to_email']??''));$username=trim((string)($_POST['smtp_username']??''));
  if($host===''||$port<1||$port>65535||!in_array($security,['tls','ssl','none'],true)||!filter_var($from,FILTER_VALIDATE_EMAIL)||($notify!==''&&!filter_var($notify,FILTER_VALIDATE_EMAIL))||($reply!==''&&!filter_var($reply,FILTER_VALIDATE_EMAIL)))$notice='Controleer SMTP-server, poort en e-mailadressen.';
  else{$old=mail_settings($db,$orgId);$pw=(string)($_POST['smtp_password']??'');$enc=$pw!==''?mail_encrypt($pw):($old['smtp_password_encrypted']??null);
   $db->prepare("INSERT INTO organization_mail_settings(organization_id,smtp_host,smtp_port,smtp_security,smtp_username,smtp_password_encrypted,from_name,from_email,reply_to_email,notification_email) VALUES(?,?,?,?,?,?,?,?,?,?) ON DUPLICATE KEY UPDATE smtp_host=VALUES(smtp_host),smtp_port=VALUES(smtp_port),smtp_security=VALUES(smtp_security),smtp_username=VALUES(smtp_username),smtp_password_encrypted=VALUES(smtp_password_encrypted),from_name=VALUES(from_name),from_email=VALUES(from_email),reply_to_email=VALUES(reply_to_email),notification_email=VALUES(notification_email)")->execute([$orgId,$host,$port,$security,$username,$enc,$fromName,$from,$reply?:null,$notify?:null]);
   $notice='Mailinstellingen opgeslagen.';
  }
 }elseif(($_POST['action']??'')==='test'){
  $notice=smtp_send($db,$orgId,trim((string)($_POST['test_email']??'')),'Testbericht Eendracht Digitaal','Dit is een testbericht. De SMTP-instellingen werken.')?'Testmail verzonden.':'Testmail mislukt. Controleer SMTP-server, poort, TLS en inloggegevens.';
 }
}
$s=mail_settings($db,$orgId)??['smtp_host'=>'','smtp_port'=>587,'smtp_security'=>'tls','smtp_username'=>'','from_name'=>'Muziekvereniging Eendracht','from_email'=>'','reply_to_email'=>'','notification_email'=>''];
function mh(string $v):string{return htmlspecialchars($v,ENT_QUOTES,'UTF-8');}
?><!doctype html><html lang="nl"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>E-mailinstellingen – Eendracht</title><link rel="stylesheet" href="/assets/css/admin.css"></head><body><main class="login" style="width:min(900px,96%)"><h1>E-mailinstellingen</h1><p>Vul hier de SMTP-gegevens van de mailbox/provider in. Deze instelling wordt gebruikt voor accountuitnodigingen, wachtwoordherstel en bestel-/formulierberichten. Het SMTP-wachtwoord wordt versleuteld opgeslagen. Laat het wachtwoordveld leeg om het bestaande wachtwoord te behouden.</p><?php if($notice):?><div class="flash"><?=mh($notice)?></div><?php endif;?>
<form method="post" class="grid"><input type="hidden" name="csrf" value="<?=mh($_SESSION['mail_csrf'])?>"><input type="hidden" name="action" value="save"><label>SMTP-server<input name="smtp_host" value="<?=mh($s['smtp_host'])?>" required></label><label>Poort<input type="number" name="smtp_port" min="1" max="65535" value="<?=mh((string)$s['smtp_port'])?>" required></label><label>Beveiliging<select name="smtp_security"><?php foreach(['tls'=>'STARTTLS (meestal 587)','ssl'=>'SSL/TLS (meestal 465)','none'=>'Geen (alleen intern)'] as $v=>$label):?><option value="<?=$v?>" <?=$s['smtp_security']===$v?'selected':''?>><?=$label?></option><?php endforeach;?></select></label><label>SMTP-gebruikersnaam<input name="smtp_username" value="<?=mh($s['smtp_username']??'')?>"></label><label>SMTP-wachtwoord<input type="password" name="smtp_password" autocomplete="new-password" placeholder="Leeg laten om te behouden"></label><label>Afzendernaam<input name="from_name" value="<?=mh($s['from_name'])?>" required></label><label>Afzender e-mailadres<input type="email" name="from_email" value="<?=mh($s['from_email'])?>" required></label><label>Antwoordadres<input type="email" name="reply_to_email" value="<?=mh($s['reply_to_email']??'')?>"></label><label>Meldingen ontvangen op<input type="email" name="notification_email" value="<?=mh($s['notification_email']??'')?>"></label><button>Instellingen opslaan</button></form>
<section><h2>Verbinding testen</h2><form method="post"><input type="hidden" name="csrf" value="<?=mh($_SESSION['mail_csrf'])?>"><input type="hidden" name="action" value="test"><label>Testmail naar<input type="email" name="test_email" value="<?=mh($me['email'])?>" required></label><button>Verstuur testmail</button></form></section><p><a href="/beheer?module=leden">Terug naar beheer</a></p></main></body></html>
