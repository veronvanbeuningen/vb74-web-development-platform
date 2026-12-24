<?php
declare(strict_types=1);
require_once __DIR__.'/app/bootstrap.php';
session_name('eendracht_password_reset_complete');
session_set_cookie_params(['httponly'=>true,'secure'=>app_is_https(),'samesite'=>'Lax','path'=>(app_base_path()!==''?app_base_path().'/':'/')]);
if(session_status()!==PHP_SESSION_ACTIVE)session_start();
$db=app_db();if(!$db){http_response_code(503);exit('Dienst tijdelijk niet beschikbaar.');}
function prch(string $v):string{return htmlspecialchars($v,ENT_QUOTES,'UTF-8');}
if(empty($_SESSION['reset_complete_csrf']))$_SESSION['reset_complete_csrf']=bin2hex(random_bytes(32));
$token=(string)($_GET['token']??$_POST['token']??'');
$q=$db->prepare("SELECT id,user_id FROM password_resets WHERE token_hash=? AND used_at IS NULL AND expires_at>NOW() LIMIT 1");$q->execute([$token!==''?hash('sha256',$token):'']);$reset=$q->fetch();
$error='';$done=false;
if($_SERVER['REQUEST_METHOD']==='POST'){
 if(!hash_equals($_SESSION['reset_complete_csrf'],(string)($_POST['csrf']??''))){http_response_code(400);exit('Ongeldige aanvraag.');}
 if(!$reset)$error='Deze resetlink is ongeldig of verlopen.';
 else{$pw=(string)($_POST['password']??'');$confirm=(string)($_POST['confirm_password']??'');
  if(strlen($pw)<14)$error='Kies een wachtwoord van minimaal 14 tekens.';
  elseif($pw!==$confirm)$error='De wachtwoorden komen niet overeen.';
  else{$db->beginTransaction();try{$db->prepare("UPDATE users SET password_hash=? WHERE id=? AND status='active'")->execute([password_hash($pw,PASSWORD_DEFAULT),$reset['user_id']]);$db->prepare("UPDATE password_resets SET used_at=NOW() WHERE id=?")->execute([$reset['id']]);$db->prepare("UPDATE password_resets SET used_at=NOW() WHERE user_id=? AND used_at IS NULL")->execute([$reset['user_id']]);$db->commit();$done=true;}catch(Throwable $e){$db->rollBack();throw $e;}}
 }
}
?><!doctype html><html lang="nl"><head><link rel="icon" type="image/png" href="<?=prch(app_url('/assets/images/Logo%20eendrachtafferden-metTekst-removebg.png?v=20261217'))?>"><link rel="apple-touch-icon" href="<?=prch(app_url('/assets/images/Logo%20eendrachtafferden-metTekst-removebg.png?v=20261217'))?>"><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Nieuw wachtwoord – Eendracht</title><link rel="stylesheet" href="<?=prch(app_url('/assets/css/admin.css'))?>"></head><body><main class="login"><h1>Nieuw wachtwoord instellen</h1><?php if($done):?><p>Je wachtwoord is gewijzigd. Je kunt nu <a href="<?=prch(app_url('/beheer'))?>">inloggen</a>.</p><?php elseif(!$reset):?><p>Deze resetlink is ongeldig of verlopen. Vraag een nieuwe link aan.</p><?php else:?><?php if($error):?><div class="flash"><?=prch($error)?></div><?php endif;?><form method="post" action="<?=prch(app_url('/wachtwoord-resetten'))?>"><input type="hidden" name="csrf" value="<?=prch($_SESSION['reset_complete_csrf'])?>"><input type="hidden" name="token" value="<?=prch($token)?>"><label>Nieuw wachtwoord<input type="password" name="password" minlength="14" autocomplete="new-password" required></label><label>Herhaal wachtwoord<input type="password" name="confirm_password" minlength="14" autocomplete="new-password" required></label><button>Wachtwoord wijzigen</button></form><?php endif;?></main></body></html>
