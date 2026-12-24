<?php
declare(strict_types=1);
require_once __DIR__.'/app/mailer.php';
session_name('eendracht_password_reset');
session_set_cookie_params(['httponly'=>true,'secure'=>app_is_https(),'samesite'=>'Lax','path'=>(app_base_path()!==''?app_base_path().'/':'/')]);
if(session_status()!==PHP_SESSION_ACTIVE)session_start();
$db=app_db();if(!$db){http_response_code(503);exit('Dienst tijdelijk niet beschikbaar.');}
function prh(string $v):string{return htmlspecialchars($v,ENT_QUOTES,'UTF-8');}
if(empty($_SESSION['reset_csrf']))$_SESSION['reset_csrf']=bin2hex(random_bytes(32));
$notice='Als het e-mailadres bij een actief account hoort, ontvang je een e-mail met een resetlink.';
if($_SERVER['REQUEST_METHOD']==='POST'){
 if(!hash_equals($_SESSION['reset_csrf'],(string)($_POST['csrf']??''))){http_response_code(400);exit('Ongeldige aanvraag.');}
 $email=trim((string)($_POST['email']??''));
 if(filter_var($email,FILTER_VALIDATE_EMAIL)){
  $q=$db->prepare("SELECT u.id,u.email,our.organization_id FROM users u JOIN organization_user_roles our ON our.user_id=u.id JOIN organizations o ON o.id=our.organization_id WHERE u.email=? AND u.status='active' AND o.code='eendracht' LIMIT 1");$q->execute([$email]);$user=$q->fetch();
  if($user){
   $token=bin2hex(random_bytes(32));
   $db->prepare("UPDATE password_resets SET used_at=NOW() WHERE user_id=? AND used_at IS NULL")->execute([$user['id']]);
   $db->prepare("INSERT INTO password_resets(user_id,token_hash,expires_at) VALUES(?,?,DATE_ADD(NOW(),INTERVAL 60 MINUTE))")->execute([$user['id'],hash('sha256',$token)]);
   $resetUrl=app_absolute_url('/wachtwoord-resetten?token='.rawurlencode($token));
   smtp_send($db,(int)$user['organization_id'],$email,'Wachtwoord opnieuw instellen',"Er is een aanvraag gedaan om je wachtwoord voor Eendracht Digitaal opnieuw in te stellen.\n\nGebruik binnen 60 minuten deze eenmalige link:\n".$resetUrl."\n\nHeb je dit niet aangevraagd? Negeer deze e-mail.");
  }
 }
}
?><!doctype html><html lang="nl"><head><link rel="icon" type="image/png" href="<?=prh(app_url('/assets/images/Logo%20eendrachtafferden-metTekst-removebg.png?v=20261217'))?>"><link rel="apple-touch-icon" href="<?=prh(app_url('/assets/images/Logo%20eendrachtafferden-metTekst-removebg.png?v=20261217'))?>"><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Wachtwoord vergeten – Eendracht</title><link rel="stylesheet" href="<?=prh(app_url('/assets/css/admin.css'))?>"></head><body><main class="login"><h1>Wachtwoord vergeten</h1><p><?=prh($notice)?></p><form method="post" action="<?=prh(app_url('/wachtwoord-vergeten'))?>"><input type="hidden" name="csrf" value="<?=prh($_SESSION['reset_csrf'])?>"><label>E-mailadres<input type="email" name="email" autocomplete="email" required></label><button>Resetlink aanvragen</button></form><p><a href="<?=prh(app_url('/beheer'))?>">Terug naar inloggen</a></p></main></body></html>
