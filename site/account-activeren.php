<?php
declare(strict_types=1);
require_once __DIR__.'/app/bootstrap.php';
session_name('eendracht_activation');
session_set_cookie_params(['httponly'=>true,'secure'=>app_is_https(),'samesite'=>'Lax','path'=>(app_base_path()!==''?app_base_path().'/':'/')]);
if(session_status()!==PHP_SESSION_ACTIVE)session_start();
$db=app_db();if(!$db){http_response_code(503);exit('Dienst tijdelijk niet beschikbaar.');}
function ah(string $v):string{return htmlspecialchars($v,ENT_QUOTES,'UTF-8');}
if(empty($_SESSION['activation_csrf']))$_SESSION['activation_csrf']=bin2hex(random_bytes(32));
$token=(string)($_GET['token']??$_POST['token']??'');
$q=$db->prepare("SELECT i.id,i.user_id,u.email FROM user_invitations i JOIN users u ON u.id=i.user_id WHERE i.token_hash=? AND i.used_at IS NULL AND i.expires_at>NOW() AND u.status IN ('invited','active') LIMIT 1");
$q->execute([$token!==''?hash('sha256',$token):'']);$invite=$q->fetch();
$error='';$done=false;
if($_SERVER['REQUEST_METHOD']==='POST'){
 if(!hash_equals($_SESSION['activation_csrf'],(string)($_POST['csrf']??''))){http_response_code(400);exit('Ongeldige aanvraag.');}
 if(!$invite)$error='Deze uitnodigingslink is ongeldig of verlopen.';
 else{$password=(string)($_POST['password']??'');$confirm=(string)($_POST['confirm_password']??'');
  if(strlen($password)<14)$error='Kies een wachtwoord van minimaal 14 tekens.';
  elseif($password!==$confirm)$error='De wachtwoorden komen niet overeen.';
  else{$db->beginTransaction();try{$db->prepare("UPDATE users SET password_hash=?,status='active' WHERE id=?")->execute([password_hash($password,PASSWORD_DEFAULT),$invite['user_id']]);$db->prepare("UPDATE user_invitations SET used_at=NOW() WHERE id=?")->execute([$invite['id']]);$db->commit();$done=true;
   // Clear any existing admin login in this browser so activation cannot appear to log in as another account.
   session_write_close();
   $adminCookiePath=app_base_path()!==''?app_base_path().'/':'/';
   session_name('eendracht_admin');
   session_set_cookie_params(['httponly'=>true,'secure'=>app_is_https(),'samesite'=>'Lax','path'=>$adminCookiePath]);
   if(session_status()!==PHP_SESSION_ACTIVE)session_start();
   $_SESSION=[];
   session_destroy();
   setcookie('eendracht_admin','',['expires'=>time()-3600,'path'=>$adminCookiePath,'secure'=>app_is_https(),'httponly'=>true,'samesite'=>'Lax']);}catch(Throwable $e){$db->rollBack();throw $e;}}
 }
}
?><!doctype html><html lang="nl"><head><link rel="icon" type="image/png" href="<?=ah(app_url('/assets/images/Logo%20eendrachtafferden-metTekst-removebg.png?v=20261217'))?>"><link rel="apple-touch-icon" href="<?=ah(app_url('/assets/images/Logo%20eendrachtafferden-metTekst-removebg.png?v=20261217'))?>"><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Account activeren – Eendracht</title><link rel="stylesheet" href="<?=ah(app_url('/assets/css/admin.css'))?>"></head><body><main class="login"><h1>Account activeren</h1><?php if($done):?><p>Je wachtwoord is ingesteld voor <strong><?=ah($invite['email'])?></strong>. Een eventueel eerder ingelogd beheeraccount is uitgelogd. Log nu opnieuw in met dit e-mailadres via <a href="<?=ah(app_url('/beheer'))?>">Eendracht Digitaal</a>.</p><?php elseif(!$invite):?><p>Deze uitnodigingslink is ongeldig of verlopen. Vraag een beheerder om een nieuwe uitnodiging.</p><?php else:?> <p>Stel een wachtwoord in voor <?=ah($invite['email'])?>. De link is eenmalig en 48 uur geldig.</p><?php if($error):?><div class="flash"><?=ah($error)?></div><?php endif;?><form method="post" action="<?=ah(app_url('/account-activeren'))?>"><input type="hidden" name="csrf" value="<?=ah($_SESSION['activation_csrf'])?>"><input type="hidden" name="token" value="<?=ah($token)?>"><label>Nieuw wachtwoord<input type="password" name="password" minlength="14" autocomplete="new-password" required></label><label>Herhaal wachtwoord<input type="password" name="confirm_password" minlength="14" autocomplete="new-password" required></label><button>Wachtwoord instellen</button></form><?php endif;?></main></body></html>
