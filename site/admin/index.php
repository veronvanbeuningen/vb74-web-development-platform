<?php
declare(strict_types=1);
require_once dirname(__DIR__).'/app/bootstrap.php';
require_once dirname(__DIR__).'/app/facebook-news.php';
require_once dirname(__DIR__).'/app/mailer.php';
session_name('eendracht_admin');
session_set_cookie_params(['httponly'=>true,'secure'=>!empty($_SERVER['HTTPS'])&&$_SERVER['HTTPS']!=='off','samesite'=>'Lax','path'=>(app_base_path()!==''?app_base_path().'/':'/')]);
if(session_status()!==PHP_SESSION_ACTIVE) session_start();
$db=app_db();
if(!$db){http_response_code(503);exit('Database niet beschikbaar.');}
function e(string $v):string{return htmlspecialchars($v,ENT_QUOTES,'UTF-8');}
function go(string $q=''):never{header('Location: '.app_url('/beheer'.($q?'?'.$q:'')));exit;}
function csrf():string{if(empty($_SESSION['csrf']))$_SESSION['csrf']=bin2hex(random_bytes(32));return $_SESSION['csrf'];}
function check_csrf():void{if(!hash_equals($_SESSION['csrf']??'',(string)($_POST['csrf']??''))){http_response_code(400);exit('Ongeldige sessie. Vernieuw de pagina.');}}
function flash(string $s):void{$_SESSION['flash']=$s;}
function flash_modal(string $title,string $message):void{$_SESSION['flash_modal']=['title'=>$title,'message'=>$message];}
function store_content_image(array $file,int $orgId,int $userId,PDO $db):string{
 if(($file['error']??UPLOAD_ERR_NO_FILE)!==UPLOAD_ERR_OK)throw new RuntimeException('Selecteer een afbeelding om te uploaden.');
 if(($file['size']??0)>12000000)throw new RuntimeException('Afbeeldingen mogen maximaal 12 MB groot zijn.');
 $tmp=(string)$file['tmp_name'];$mime=(new finfo(FILEINFO_MIME_TYPE))->file($tmp);$info=@getimagesize($tmp);
 if(!$info||!in_array($mime,['image/jpeg','image/png','image/webp'],true))throw new RuntimeException('Gebruik een geldige JPG-, PNG- of WebP-afbeelding.');
 if($info[0]<1||$info[1]<1||$info[0]>8000||$info[1]>8000)throw new RuntimeException('Afbeelding heeft ongeldige afmetingen (maximaal 8000 × 8000 pixels).');
 if(!function_exists('imagewebp'))throw new RuntimeException('WebP-conversie ontbreekt op de server (PHP GD met WebP-ondersteuning).');
 $src=match($mime){'image/jpeg'=>@imagecreatefromjpeg($tmp),'image/png'=>@imagecreatefrompng($tmp),'image/webp'=>@imagecreatefromwebp($tmp),default=>false};if(!$src)throw new RuntimeException('Afbeelding kon niet worden gelezen.');
 $w=imagesx($src);$h=imagesy($src);$scale=min(1,3000/max($w,$h));$nw=max(1,(int)round($w*$scale));$nh=max(1,(int)round($h*$scale));
 $dst=imagecreatetruecolor($nw,$nh);imagealphablending($dst,false);imagesavealpha($dst,true);$transparent=imagecolorallocatealpha($dst,0,0,0,127);imagefill($dst,0,0,$transparent);imagecopyresampled($dst,$src,0,0,0,0,$nw,$nh,$w,$h);
 $dir=dirname(__DIR__).'/assets/uploads';if(!is_dir($dir)&&!mkdir($dir,0755,true)&&!is_dir($dir)){imagedestroy($src);imagedestroy($dst);throw new RuntimeException('Uploadmap kon niet worden aangemaakt.');}
 $name=bin2hex(random_bytes(16)).'.webp';$full=$dir.'/'.$name;$ok=imagewebp($dst,$full,82);imagedestroy($src);imagedestroy($dst);if(!$ok)throw new RuntimeException('WebP-bestand kon niet worden opgeslagen.');
 $relative='/assets/uploads/'.$name;$db->prepare('INSERT INTO content_media(organization_id,original_name,file_path,mime_type,width,height,file_size,uploaded_by) VALUES(?,?,?,?,?,?,?,?)')->execute([$orgId,mb_substr(basename((string)$file['name']),0,255),$relative,'image/webp',$nw,$nh,(int)filesize($full),$userId]);return $relative;
}
function resolve_event_image(PDO $db,int $orgId,int $userId,int $eventId=0):?string{
 $current=null;
 if($eventId>0){$q=$db->prepare('SELECT image_path FROM events WHERE id=? AND organization_id=?');$q->execute([$eventId,$orgId]);$current=$q->fetchColumn()?:null;}
 $file=$_FILES['event_image']??null;
 if($file&&($file['error']??UPLOAD_ERR_NO_FILE)!==UPLOAD_ERR_NO_FILE){return store_content_image($file,$orgId,$userId,$db);}
 $mediaId=(int)($_POST['image_media_id']??0);
 if($mediaId>0){$q=$db->prepare("SELECT file_path FROM content_media WHERE id=? AND organization_id=? AND mime_type LIKE 'image/%'");$q->execute([$mediaId,$orgId]);$path=$q->fetchColumn();if(!$path)throw new RuntimeException('De geselecteerde mediabibliotheekfoto is niet beschikbaar.');return (string)$path;}
 return $current;
}
function resolve_payment_qr(PDO $db,int $orgId,int $userId,?string $current=null):?string{
 $file=$_FILES['payment_qr_image']??null;
 if($file&&($file['error']??UPLOAD_ERR_NO_FILE)!==UPLOAD_ERR_NO_FILE){return store_content_image($file,$orgId,$userId,$db);}
 return $current;
}
function rows(PDO $db,string $sql,array $p=[]):array{$q=$db->prepare($sql);$q->execute($p);return $q->fetchAll();}
function one(PDO $db,string $sql,array $p=[]):?array{$q=$db->prepare($sql);$q->execute($p);return $q->fetch()?:null;}
function parse_performed_years(string $value):array{$parts=preg_split('/[\\s;]+/',trim($value),-1,PREG_SPLIT_NO_EMPTY)?:[];$years=[];foreach($parts as $part){if(!preg_match('/^\\d{4}$/',$part))throw new RuntimeException('Gebruik jaartallen van vier cijfers, gescheiden door spaties of puntkomma’s.');$year=(int)$part;if($year<1900||$year>2100)throw new RuntimeException('Uitvoeringsjaren moeten tussen 1900 en 2100 liggen.');$years[]=$year;}return array_values(array_unique($years));}
$org=one($db,"SELECT id FROM organizations WHERE code='eendracht' AND is_active=1");
if(!$org){http_response_code(503);exit('Database niet beschikbaar of migraties ontbreken.');}
$orgId=(int)$org['id'];
$me=$_SESSION['admin_user']??null;
// Always refresh role assignments from the database; never trust stale role data in a session.
if($me){
 $sessionUser=one($db,"SELECT u.id,u.email,u.status,GROUP_CONCAT(DISTINCT r.code) AS role_codes FROM users u LEFT JOIN organization_user_roles our ON our.user_id=u.id AND our.organization_id=? LEFT JOIN roles r ON r.id=our.role_id WHERE u.id=? GROUP BY u.id LIMIT 1",[$orgId,(int)$me['id']]);
 $freshRoles=$sessionUser?array_values(array_filter(explode(',',(string)($sessionUser['role_codes']??'')))):[];
 if(!$sessionUser||$sessionUser['status']!=='active'||!$freshRoles){
  unset($_SESSION['admin_user']);$me=null;
 }else{
  $me=['id'=>(int)$sessionUser['id'],'email'=>(string)$sessionUser['email'],'roles'=>$freshRoles];
  $_SESSION['admin_user']=$me;
 }
}
$roleCodes=$me['roles']??[];
$canBoardManage=(bool)array_intersect($roleCodes,['platform_admin','organization_admin','board']);
$canWebsiteManage=(bool)array_intersect($roleCodes,['platform_admin','organization_admin','website_communication']);
$canMembershipManage=(bool)array_intersect($roleCodes,['platform_admin','organization_admin','board','membership_admin']);
$canSystemManage=(bool)array_intersect($roleCodes,['platform_admin','organization_admin','website_communication']);
$canRoleManage=(bool)array_intersect($roleCodes,['platform_admin','organization_admin']);
$websiteActions=['facebook_sync','facebook_hide','facebook_unhide','facebook_clear','seasonal_atmosphere_save','public_form_settings_save','public_form_submission_status','sponsor_save','sponsor_delete','content_image_upload','content_video_add','content_media_delete_preview','content_media_delete_confirm','content_media_update','content_page_save'];
if($_SERVER['REQUEST_METHOD']==='POST'){
 check_csrf();$action=(string)($_POST['action']??'');
 if($action==='login'){
  $u=one($db,"SELECT u.id,u.email,u.password_hash,u.status,GROUP_CONCAT(DISTINCT r.code) AS role_codes FROM users u JOIN organization_user_roles our ON our.user_id=u.id JOIN roles r ON r.id=our.role_id WHERE u.email=? AND our.organization_id=? AND r.code IN ('platform_admin','organization_admin','board','membership_admin','website_communication','finance','music_manager','teacher','conductor','member','student','fanfare','slagwerk') GROUP BY u.id LIMIT 1",[trim((string)($_POST['email']??'')),$orgId]);
  if($u&&$u['status']==='active'&&password_verify((string)($_POST['password']??''),$u['password_hash'])){
   session_regenerate_id(true);$_SESSION['admin_user']=['id'=>(int)$u['id'],'email'=>$u['email'],'roles'=>explode(',',(string)$u['role_codes'])];
   $db->prepare("UPDATE users SET last_login_at=NOW() WHERE id=?")->execute([$u['id']]);go((string)($_GET['module']??'')==='agenda'?'module=agenda':'');
  } flash('Inloggen mislukt. Controleer je gegevens of accountstatus.');go('login');
 }
 if($action==='logout'){$_SESSION=[];session_destroy();go('login');}
 if($me&&!$canBoardManage&&!($canWebsiteManage&&in_array($action,$websiteActions,true))&&!($canMembershipManage&&in_array($action,['member','save_member','import_members'],true))&&!in_array($action,['login','logout'],true)){http_response_code(403);exit('Je account heeft geen rechten voor deze beheeractie.');}
 if(!$me){http_response_code(403);exit('Log eerst in.');}
 if(in_array($action,['facebook_sync','facebook_hide','facebook_unhide','facebook_clear'],true)){
  if(!array_intersect($me['roles']??[],['platform_admin','organization_admin','website_communication'])){http_response_code(403);exit('Niet toegestaan.');}
  try {
   if($action==='facebook_clear'){
    $db->beginTransaction();
    try {
     $countStmt=$db->prepare('SELECT COUNT(*) FROM facebook_news_posts WHERE organization_id=?');
     $countStmt->execute([$orgId]);
     $count=(int)$countStmt->fetchColumn();
     $db->prepare('DELETE FROM facebook_news_posts WHERE organization_id=?')->execute([$orgId]);
     $db->prepare('DELETE FROM facebook_news_sync_state WHERE organization_id=?')->execute([$orgId]);
     $db->commit();
     flash($count.' opgeslagen Facebook-berichten verwijderd. Synchroniseer opnieuw om ze terug te laden.');
    } catch(Throwable $e) { if($db->inTransaction())$db->rollBack(); throw $e; }
   } elseif($action==='facebook_sync'){
    $result=facebook_news_sync($db,$orgId);
    flash('Facebook bijgewerkt: '.$result['inserted'].' nieuwe berichten en '.$result['updated'].' bijgewerkt.');
   } else {
    $postId=(int)($_POST['post_id']??0);
    $hidden=$action==='facebook_hide'?1:0;
    $db->prepare('UPDATE facebook_news_posts SET is_hidden=? WHERE id=? AND organization_id=?')->execute([$hidden,$postId,$orgId]);
    flash($hidden?'Bericht verborgen op de nieuwspagina.':'Bericht weer zichtbaar gemaakt.');
   }
  } catch(Throwable $e) {
   error_log('Facebook news action failed: '.$e->getMessage());
   flash('Facebook-actie mislukt: '.$e->getMessage());
  }
  go('module=nieuws');
 }
 if($action==='seasonal_atmosphere_save'){
  if(!array_intersect($me['roles']??[],['platform_admin','organization_admin','website_communication'])){http_response_code(403);exit('Niet toegestaan.');}
  $theme=(string)($_POST['seasonal_theme']??'none');if(!in_array($theme,['none','christmas','carnival','summer'],true))$theme='none';
  $enabled=isset($_POST['seasonal_enabled'])?1:0;$start=trim((string)($_POST['seasonal_start']??''));$end=trim((string)($_POST['seasonal_end']??''));
  $parse=static function(string $v):?string{if($v==='')return null;$d=DateTimeImmutable::createFromFormat('Y-m-d\\TH:i',$v,new DateTimeZone('Europe/Amsterdam'));if(!$d||$d->format('Y-m-d\\TH:i')!==$v)throw new RuntimeException('Ongeldige datum.');return $d->format('Y-m-d H:i:s');};
  try{$from=$parse($start);$until=$parse($end);if($from&&$until&&$until<=$from)throw new RuntimeException('Einddatum moet na begindatum liggen.');$db->prepare('INSERT INTO seasonal_atmosphere_settings(organization_id,theme,is_enabled,starts_at,ends_at) VALUES(?,?,?,?,?) ON DUPLICATE KEY UPDATE theme=VALUES(theme),is_enabled=VALUES(is_enabled),starts_at=VALUES(starts_at),ends_at=VALUES(ends_at)')->execute([$orgId,$theme,$enabled,$from,$until]);flash('Seizoenssfeer opgeslagen.');}catch(Throwable $e){flash($e->getMessage());}
  go('module=sfeer');
 }
 if($action==='public_form_settings_save'){
  if(!array_intersect($me['roles']??[],['platform_admin','organization_admin','website_communication'])){http_response_code(403);exit('Niet toegestaan.');}
  $codes=['contact','membership','volunteer','club100','sponsor'];
  try{
   foreach($codes as $code){
    $email=trim((string)($_POST['destination_email'][$code]??''));
    if($email!==''&&!filter_var($email,FILTER_VALIDATE_EMAIL))throw new RuntimeException('Ongeldig bestemmingsmailadres bij formulier: '.$code);
    $site=$code==='contact'?trim((string)($_POST['turnstile_site_key']??'')):null;
    $secret=$code==='contact'?trim((string)($_POST['turnstile_secret_key']??'')):null;
    $existing=one($db,'SELECT turnstile_secret_encrypted FROM public_form_settings WHERE organization_id=? AND form_code=?',[$orgId,$code]);
    $encrypted=$code==='contact'?($secret!==''?mail_encrypt($secret):($existing['turnstile_secret_encrypted']??null)):null;
    $db->prepare('INSERT INTO public_form_settings(organization_id,form_code,destination_email,turnstile_site_key,turnstile_secret_encrypted) VALUES(?,?,?,?,?) ON DUPLICATE KEY UPDATE destination_email=VALUES(destination_email),turnstile_site_key=COALESCE(VALUES(turnstile_site_key),turnstile_site_key),turnstile_secret_encrypted=COALESCE(VALUES(turnstile_secret_encrypted),turnstile_secret_encrypted)')
      ->execute([$orgId,$code,$email?:null,$site,$encrypted]);
   }
   flash('Instellingen van de openbare formulieren opgeslagen.');
  }catch(Throwable $e){error_log('Public form settings save failed: '.$e->getMessage());flash($e->getMessage());}
  go('module=formulieren');
 }
 if($action==='public_form_submission_status'){
  if(!array_intersect($me['roles']??[],['platform_admin','organization_admin','website_communication'])){http_response_code(403);exit('Niet toegestaan.');}
  $status=(string)($_POST['status']??'new');
  if(!in_array($status,['new','in_progress','handled','archived'],true))$status='new';
  $db->prepare('UPDATE public_form_submissions SET status=? WHERE id=? AND organization_id=?')->execute([$status,(int)($_POST['submission_id']??0),$orgId]);
  flash('Aanmeldstatus bijgewerkt.');go('module=formulieren&tab=aanmeldingen');
 }
 if($action==='sponsor_save'){
  if(!array_intersect($me['roles']??[],['platform_admin','organization_admin','website_communication'])){http_response_code(403);exit('Niet toegestaan.');}
  $id=(int)($_POST['sponsor_id']??0);$name=trim((string)($_POST['name']??''));$url=trim((string)($_POST['website_url']??''));$alt=trim((string)($_POST['image_alt']??''));$order=(int)($_POST['sort_order']??0);$logo=trim((string)($_POST['existing_logo']??''));$mediaId=(int)($_POST['media_id']??0);
  try{
   if(isset($_FILES['logo_file'])&&($_FILES['logo_file']['error']??UPLOAD_ERR_NO_FILE)!==UPLOAD_ERR_NO_FILE)$logo=store_content_image($_FILES['logo_file'],$orgId,(int)$me['id'],$db);
   elseif($mediaId>0){$media=one($db,'SELECT file_path,tags FROM content_media WHERE id=? AND organization_id=?',[$mediaId,$orgId]);if($media){$logo=$media['file_path'];$logoTags=array_values(array_filter(array_map('trim',explode(',',(string)($media['tags']??'')))));$logoTags=array_values(array_filter($logoTags,static fn($tag)=>!in_array(mb_strtolower($tag),['logo','logo sponsor'],true)));$logoTags[]='Logo sponsor';$db->prepare('UPDATE content_media SET tags=? WHERE id=? AND organization_id=?')->execute([implode(',',$logoTags),$mediaId,$orgId]);}}
   if($name===''||$logo===''||($url!==''&&!filter_var($url,FILTER_VALIDATE_URL))){throw new RuntimeException('Vul een naam in, selecteer een logo en gebruik een geldige website-URL.');}
   if($id){$db->prepare('UPDATE content_sponsors SET name=?,logo_path=?,website_url=?,image_alt=?,sort_order=?,is_active=1 WHERE id=? AND organization_id=?')->execute([$name,$logo,$url?:null,$alt?:$name,$order,$id,$orgId]);}
   else{$db->prepare('INSERT INTO content_sponsors(organization_id,name,logo_path,website_url,image_alt,sort_order,is_active) VALUES(?,?,?,?,?,?,1)')->execute([$orgId,$name,$logo,$url?:null,$alt?:$name,$order]);}
   flash('Sponsor opgeslagen.');
  }catch(Throwable $e){error_log('Sponsor save failed: '.$e->getMessage());flash($e->getMessage());}
  go('module=sponsoren');
 }
 if($action==='sponsor_delete'){
  if(!array_intersect($me['roles']??[],['platform_admin','organization_admin','website_communication'])){http_response_code(403);exit('Niet toegestaan.');}
  $db->prepare('DELETE FROM content_sponsors WHERE id=? AND organization_id=?')->execute([(int)($_POST['sponsor_id']??0),$orgId]);flash('Sponsor verwijderd. Het logo blijft beschikbaar in de mediabibliotheek.');go('module=sponsoren');
 }
 if($action==='content_image_upload'){
  if(!array_intersect($me['roles']??[],['platform_admin','organization_admin','website_communication'])){http_response_code(403);exit('Niet toegestaan.');}
  try{store_content_image($_FILES['image_file']??[], $orgId,(int)$me['id'],$db);flash('Afbeelding geüpload en geconverteerd naar WebP.');}
  catch(Throwable $e){error_log('Content image upload failed: '.$e->getMessage());flash($e->getMessage());}
  go('module=media');
 }
 if($action==='content_video_add'){
  if(!array_intersect($me['roles']??[],['platform_admin','organization_admin','website_communication'])){http_response_code(403);exit('Niet toegestaan.');}
  try{
   $url=trim((string)($_POST['video_url']??''));$title=trim((string)($_POST['video_title']??''));$parts=parse_url($url);$host=strtolower((string)($parts['host']??''));$videoId='';
   if(in_array($host,['youtu.be','www.youtu.be'],true))$videoId=trim((string)($parts['path']??''),'/');
   elseif(in_array($host,['youtube.com','www.youtube.com','m.youtube.com'],true)){
    $queryParts=[];if(($parts['path']??'')==='/watch')parse_str((string)($parts['query']??''),$queryParts);
    $videoId=(string)($queryParts['v']??'');
    if(str_starts_with((string)($parts['path']??''),'/shorts/'))$videoId=explode('/',trim((string)$parts['path'],'/'))[1]??'';
    if(str_starts_with((string)($parts['path']??''),'/embed/'))$videoId=explode('/',trim((string)$parts['path'],'/'))[1]??'';
   }
   if(!preg_match('/^[a-zA-Z0-9_-]{11}$/',$videoId))throw new RuntimeException('Gebruik een geldige openbare YouTube-link.');
   $canonical='https://www.youtube.com/watch?v='.$videoId;
   if(one($db,'SELECT id FROM content_media WHERE organization_id=? AND file_path=?',[$orgId,$canonical]))throw new RuntimeException('Deze video staat al in de mediabibliotheek.');
   $db->prepare("INSERT INTO content_media(organization_id,original_name,file_path,mime_type,width,height,file_size,uploaded_by,title,tags) VALUES(?,?,?,'video/youtube',1280,720,0,?,?,?)")->execute([$orgId,$videoId,$canonical,(int)$me['id'],mb_substr($title,0,190)?:null,'Hoofdpagina']);
   flash('YouTube-video toegevoegd en geselecteerd voor de homepage.');
  }catch(Throwable $e){error_log('Content video add failed: '.$e->getMessage());flash($e->getMessage());}
  go('module=media');
 }
 if($action==='content_media_delete_preview'){
  if(!array_intersect($me['roles']??[],['platform_admin','organization_admin','website_communication'])){http_response_code(403);exit('Niet toegestaan.');}
  $mediaId=(int)($_POST['media_id']??0);
  $media=one($db,'SELECT id,file_path,original_name,title FROM content_media WHERE id=? AND organization_id=?',[$mediaId,$orgId]);
  if(!$media){flash('Foto niet gevonden.');go('module=media');}
  $_SESSION['media_delete_preview_id']=$mediaId;
  go('module=media&delete_check=1');
 }
 if($action==='content_media_delete_confirm'){
  if(!array_intersect($me['roles']??[],['platform_admin','organization_admin','website_communication'])){http_response_code(403);exit('Niet toegestaan.');}
  $mediaId=(int)($_POST['media_id']??0);
  $media=one($db,'SELECT id,file_path,mime_type FROM content_media WHERE id=? AND organization_id=?',[$mediaId,$orgId]);
  if(!$media){unset($_SESSION['media_delete_preview_id']);flash_modal('Verwijderen niet uitgevoerd','Mediabestand niet gevonden; mogelijk is het al verwijderd.');go('module=media');}
  $path=(string)$media['file_path'];
  try{
   $db->beginTransaction();
   $deleteStmt=$db->prepare('DELETE FROM content_media WHERE id=? AND organization_id=?');
   $deleteStmt->execute([$mediaId,$orgId]);
   if($deleteStmt->rowCount()!==1)throw new RuntimeException('Geen mediabestand verwijderd. Controleer of het bestand nog bestaat en bij deze vereniging hoort.');
   $db->commit();

   $fileRemoved=true;$fileMessage='';
   if(str_starts_with($path,'/assets/uploads/')){
    $uploadRoot=realpath(dirname(__DIR__).'/assets/uploads');
    $fullPath=realpath(dirname(__DIR__).$path);
    if($fullPath!==false&&$uploadRoot!==false&&str_starts_with($fullPath,$uploadRoot.DIRECTORY_SEPARATOR)){
     if(is_file($fullPath)&&!unlink($fullPath)){$fileRemoved=false;$fileMessage=' Het database-item is verwijderd, maar het fysieke bestand kon niet worden gewist. Controleer de schrijfrechten van de uploadmap.';}
    }elseif($fullPath!==false){$fileRemoved=false;$fileMessage=' Het database-item is verwijderd, maar het bestand staat buiten de toegestane uploadmap en is daarom niet gewist.';}
   }
   unset($_SESSION['media_delete_preview_id']);
   if(!$fileRemoved){error_log('Content media file unlink failed for media ID '.$mediaId.' path '.$path);flash_modal('Gedeeltelijk verwijderd','Het media-item is uit de bibliotheek verwijderd.'.$fileMessage);}
   elseif(($media['mime_type']??'')==='video/youtube'){flash_modal('Verwijderen geslaagd','De YouTube-video is verwijderd uit de mediabibliotheek. De video zelf blijft op YouTube staan.');}
   else{flash_modal('Verwijderen geslaagd','Het mediabestand en de databasevermelding zijn definitief verwijderd.');}
  }catch(Throwable $e){
   if($db->inTransaction())$db->rollBack();
   error_log('Content media delete failed for media ID '.$mediaId.': '.$e->getMessage());
   flash_modal('Verwijderen niet gelukt','Media verwijderen is niet gelukt: '.$e->getMessage());
  }
  go('module=media');
 }
 if($action==='content_media_update'){
  if(!array_intersect($me['roles']??[],['platform_admin','organization_admin','website_communication'])){http_response_code(403);exit('Niet toegestaan.');}
  $mediaId=(int)($_POST['media_id']??0);
  $selectedTags=array_values(array_unique(array_map(static function($tag){$tag=trim((string)$tag);return in_array(mb_strtolower($tag),['logo','logo sponsor'],true)?'Logo sponsor':(mb_strtolower($tag)==='jeugd en opleiding'?'Opleiding':$tag);},array_filter((array)($_POST['tags']??[]),static fn($tag)=>trim((string)$tag)!==''))));
  $newTag=trim((string)($_POST['new_tag']??''));$newTag=preg_replace('/[^\\p{L}\\p{N} &!\\x27-]/u','',$newTag);$newTag=function_exists('mb_substr')?mb_substr(trim($newTag),0,60):substr(trim($newTag),0,60);if(in_array(mb_strtolower($newTag),['logo','logo sponsor'],true))$newTag='Logo sponsor';
  if($newTag!=='')$selectedTags[]=$newTag;
  $selectedTags=array_values(array_unique($selectedTags));$tags=$selectedTags;
  $photoTitle=trim((string)($_POST['photo_title']??''));$photoTitle=function_exists('mb_substr')?mb_substr($photoTitle,0,190):substr($photoTitle,0,190);
  try{
   $exists=one($db,'SELECT id FROM content_media WHERE id=? AND organization_id=?',[$mediaId,$orgId]);
   if(!$exists)throw new RuntimeException('Foto niet gevonden.');
   $db->prepare('UPDATE content_media SET tags=?,title=? WHERE id=? AND organization_id=?')->execute([implode(',',$tags),$photoTitle?:null,$mediaId,$orgId]);
   flash('Foto-instellingen opgeslagen.');
  }catch(Throwable $e){error_log('Media metadata update failed: '.$e->getMessage());flash('Foto-instellingen opslaan is niet gelukt. Controleer of migratie 015 is uitgevoerd.');}
  go('module=media');
 }
 if($action==='content_page_save'){
  if(!array_intersect($me['roles']??[],['platform_admin','organization_admin','website_communication'])){http_response_code(403);exit('Niet toegestaan.');}
  $id=(int)($_POST['page_id']??0);$slug=trim((string)($_POST['slug']??''),'/');$title=trim((string)($_POST['title']??''));$eyebrow=trim((string)($_POST['eyebrow']??''));$intro=trim((string)($_POST['intro']??''));$body=trim((string)($_POST['body_text']??''));$imageTag=trim((string)($_POST['image_tag']??''));$image=trim((string)($_POST['image_url']??''));$alt=trim((string)($_POST['image_alt']??''));$mediaId=(int)($_POST['media_id']??0);if(isset($_FILES['page_image'])&&($_FILES['page_image']['error']??UPLOAD_ERR_NO_FILE)!==UPLOAD_ERR_NO_FILE){try{$image=store_content_image($_FILES['page_image'],$orgId,(int)$me['id'],$db);}catch(Throwable $e){flash($e->getMessage());go('module=pagina&edit='.$id);}}elseif($mediaId>0){$media=one($db,'SELECT file_path FROM content_media WHERE id=? AND organization_id=?',[$mediaId,$orgId]);if($media)$image=$media['file_path'];}
  if(!preg_match('/^[a-z0-9]+(?:[a-z0-9-]*[a-z0-9])?(?:\/[a-z0-9]+(?:[a-z0-9-]*[a-z0-9])?)*$/',$slug)||$title===''||($image!==''&&!filter_var($image,FILTER_VALIDATE_URL)&&!preg_match('#^/assets/uploads/[a-f0-9]{32}\\.webp$#',$image))){flash('Controleer de paginatitel, URL en afbeelding.');go('module=pagina');}
  $published=isset($_POST['is_published'])?1:0;$parent=trim((string)($_POST['parent_label']??''));$label=trim((string)($_POST['menu_label']??''));$order=(int)($_POST['sort_order']??0);$menuActive=isset($_POST['menu_active'])?1:0;
  try{
   if($id){$db->prepare('UPDATE content_pages SET slug=?,title=?,eyebrow=?,intro=?,body_text=?,image_url=?,image_alt=?,image_tag=?,is_published=? WHERE id=? AND organization_id=?')->execute([$slug,$title,$eyebrow,$intro,$body,$image?:null,$alt?:null,$imageTag?:null,$published,$id,$orgId]);$pageId=$id;}
   else{$db->prepare('INSERT INTO content_pages(organization_id,slug,title,eyebrow,intro,body_text,image_url,image_alt,image_tag,is_published) VALUES(?,?,?,?,?,?,?,?,?,?)')->execute([$orgId,$slug,$title,$eyebrow,$intro,$body,$image?:null,$alt?:null,$imageTag?:null,$published]);$pageId=(int)$db->lastInsertId();}
   if($label!==''&&$parent!==''){$db->prepare('INSERT INTO content_menu_items(organization_id,page_id,parent_label,label,sort_order,is_active) VALUES(?,?,?,?,?,?) ON DUPLICATE KEY UPDATE parent_label=VALUES(parent_label),label=VALUES(label),sort_order=VALUES(sort_order),is_active=VALUES(is_active)')->execute([$orgId,$pageId,$parent,$label,$order,$menuActive]);}
   else{$db->prepare('DELETE FROM content_menu_items WHERE organization_id=? AND page_id=?')->execute([$orgId,$pageId]);}
   flash('Pagina en menu-instelling opgeslagen.');
  }catch(Throwable $e){error_log('Content page save failed: '.$e->getMessage());flash('Pagina opslaan is niet gelukt. Controleer of migratie 009 is uitgevoerd.');}
  go('module=pagina&edit='.$pageId);
 }
 if($action==='save_member'){
  if(!array_intersect($me['roles']??[],['platform_admin','organization_admin','board','membership_admin'])){http_response_code(403);exit('Niet toegestaan.');}
  $pid=(int)($_POST['person_id']??0);$mid=(int)($_POST['membership_id']??0);$first=trim((string)($_POST['first_name']??''));$last=trim((string)($_POST['last_name']??''));$status=(string)($_POST['status']??'active');
  $exists=one($db,'SELECT p.id FROM persons p JOIN memberships m ON m.person_id=p.id WHERE p.id=? AND m.id=? AND m.organization_id=?',[$pid,$mid,$orgId]);
  if(!$exists||$first===''||$last===''||!in_array($status,['active','pending','paused','ended'],true)){flash('Controleer de lidgegevens.');go('module=leden');}
  try{
   $db->beginTransaction();
   $email=trim((string)($_POST['email']??''));if($email!==''&&!filter_var($email,FILTER_VALIDATE_EMAIL))throw new RuntimeException('Vul een geldig e-mailadres in.');
   $db->prepare('UPDATE persons SET first_name=?,middle_name=?,last_name=?,email=?,phone=?,date_of_birth=?,instrument=? WHERE id=?')->execute([$first,trim((string)($_POST['middle_name']??''))?:null,$last,$email?:null,trim((string)($_POST['phone']??''))?:null,($_POST['date_of_birth']??'')?:null,trim((string)($_POST['instrument']??''))?:null,$pid]);
   $db->prepare("UPDATE memberships SET membership_number=?,membership_type='Lid',status=?,start_date=? WHERE id=? AND organization_id=?")->execute([trim((string)($_POST['membership_number']??''))?:null,$status,($_POST['start_date']??'')?:null,$mid,$orgId]);
   if($canRoleManage&&isset($_POST['roles_present'])){
    $user=one($db,'SELECT id FROM users WHERE person_id=? FOR UPDATE',[$pid]);
    if($user){
     $selected=array_values(array_unique(array_filter(array_map('strval',(array)($_POST['roles']??[])))));
     $allowed=['board','membership_admin','website_communication','finance','music_manager','teacher','conductor','member','student','fanfare','slagwerk'];
     if(in_array('platform_admin',$roleCodes,true))$allowed=array_merge($allowed,['organization_admin','platform_admin']);
     if(in_array('organization_admin',$selected,true)&&!in_array('platform_admin',$roleCodes,true))throw new RuntimeException('Alleen een platformbeheerder kan organisatiebeheerder toekennen.');
     if(in_array('platform_admin',$selected,true)&&!in_array('platform_admin',$roleCodes,true))throw new RuntimeException('Alleen een superbeheerder kan superbeheer toekennen.');
     $selected=array_values(array_intersect($selected,$allowed));
     if(in_array('platform_admin',$roleCodes,true))$db->prepare('DELETE FROM organization_user_roles WHERE organization_id=? AND user_id=?')->execute([$orgId,(int)$user['id']]);
     else $db->prepare("DELETE our FROM organization_user_roles our JOIN roles r ON r.id=our.role_id WHERE our.organization_id=? AND our.user_id=? AND r.code NOT IN ('platform_admin','organization_admin')")->execute([$orgId,(int)$user['id']]);
     $findRole=$db->prepare('SELECT id FROM roles WHERE code=?');$addRole=$db->prepare('INSERT IGNORE INTO organization_user_roles(organization_id,user_id,role_id) VALUES(?,?,?)');
     foreach($selected as $code){$findRole->execute([$code]);$rid=$findRole->fetchColumn();if($rid)$addRole->execute([$orgId,(int)$user['id'],(int)$rid]);}
    }elseif(!empty($_POST['roles'])){throw new RuntimeException('Dit lid heeft nog geen account. Voeg een nieuw account alleen via de uitnodigingsprocedure toe.');}
   }
   $db->commit();flash('Lidgegevens en eventuele rollen opgeslagen. Er is geen uitnodiging verstuurd.');
  }catch(Throwable $e){if($db->inTransaction())$db->rollBack();error_log('Eendracht member update failed: '.$e->getMessage());flash($e->getMessage()?:'Lid bijwerken is niet gelukt. Controleer het lidnummer.');}
  go('module=leden');
 }
 if($action==='member'){
  if(!array_intersect($me['roles']??[],['platform_admin','organization_admin','board','membership_admin'])){http_response_code(403);exit('Niet toegestaan.');}
  $first=trim((string)($_POST['first_name']??''));$last=trim((string)($_POST['last_name']??''));$status=(string)($_POST['status']??'active');$email=trim((string)($_POST['email']??''));$membershipNumber=trim((string)($_POST['membership_number']??''))?:null;
  if($first===''||$last===''||!in_array($status,['pending','active','paused'],true)||($email!==''&&!filter_var($email,FILTER_VALIDATE_EMAIL))){flash('Vul een voornaam, achternaam, geldige lidstatus en eventueel een geldig e-mailadres in.');go('module=leden');}
  $selected=array_values(array_unique(array_filter(array_map('strval',(array)($_POST['roles']??[])))));
  $allowed=['board','membership_admin','website_communication','finance','music_manager','teacher','conductor','member','student','fanfare','slagwerk'];
  if(in_array('platform_admin',$roleCodes,true))$allowed=array_merge($allowed,['organization_admin','platform_admin']);
  if(array_diff($selected,$allowed)){flash('Je kunt één of meer toegestane rollen selecteren.');go('module=leden');}
  if($selected&&$email===''){flash('Voor het toekennen van accountrollen is een e-mailadres nodig.');go('module=leden');}
  $db->beginTransaction();
  try{
   $db->prepare("INSERT INTO persons(first_name,middle_name,last_name,email,phone,date_of_birth,instrument) VALUES(?,?,?,?,?,?,?)")->execute([$first,trim((string)($_POST['middle_name']??''))?:null,$last,$email?:null,trim((string)($_POST['phone']??''))?:null,($_POST['date_of_birth']??'')?:null,trim((string)($_POST['instrument']??''))?:null]);
   $person=(int)$db->lastInsertId();
   $db->prepare("INSERT INTO memberships(organization_id,person_id,membership_number,membership_type,status,start_date) VALUES(?,?,?,'Lid',?,?)")->execute([$orgId,$person,$membershipNumber,$status,($_POST['start_date']??'')?:null]);
   $inviteUrl=null;
   if($selected){
    $existingUser=one($db,'SELECT id,person_id FROM users WHERE email=? FOR UPDATE',[$email]);
    if($existingUser)throw new RuntimeException('Dit e-mailadres is al in gebruik bij een bestaand account. Koppel het bestaande account via de ledenadministratie.');
    $db->prepare("INSERT INTO users(person_id,email,password_hash,status) VALUES(?,?,?,'invited')")->execute([$person,$email,password_hash(bin2hex(random_bytes(32)),PASSWORD_DEFAULT)]);
    $userId=(int)$db->lastInsertId();$findRole=$db->prepare('SELECT id FROM roles WHERE code=?');$addRole=$db->prepare('INSERT IGNORE INTO organization_user_roles(organization_id,user_id,role_id) VALUES(?,?,?)');
    foreach($selected as $code){$findRole->execute([$code]);$rid=$findRole->fetchColumn();if($rid)$addRole->execute([$orgId,$userId,(int)$rid]);}
    $raw=bin2hex(random_bytes(32));$db->prepare('INSERT INTO user_invitations(user_id,token_hash,expires_at) VALUES(?,?,DATE_ADD(NOW(),INTERVAL 48 HOUR))')->execute([$userId,hash('sha256',$raw)]);
    $inviteUrl=app_absolute_url('/account-activeren?token='.rawurlencode($raw));
   }
   $db->commit();
   if($inviteUrl){$subject='Uitnodiging beheeromgeving Muziekvereniging Eendracht';$body="Beste ".$first.",\n\nJe hebt toegang gekregen tot Eendracht Digitaal. Stel binnen 48 uur je wachtwoord in via deze persoonlijke link:\n".$inviteUrl."\n\nHeb je deze uitnodiging niet verwacht? Dan kun je dit bericht negeren.\n\nMuziekvereniging Eendracht";$sent=smtp_send($db,$orgId,$email,$subject,$body);flash($sent?'Nieuw lid opgeslagen; de uitnodiging is per e-mail verstuurd.':'Nieuw lid opgeslagen, maar de uitnodiging kon niet worden verstuurd. Controleer de e-mailinstellingen.');}
   else flash('Nieuw lid opgeslagen.');
  }catch(Throwable $e){if($db->inTransaction())$db->rollBack();error_log('Eendracht member create failed: '.$e->getMessage());$msg='Lid opslaan is niet gelukt. ';if(str_contains(strtolower($e->getMessage()),'duplicate'))$msg.='Dit lidnummer bestaat al of het e-mailadres is al in gebruik.';else $msg.=$e->getMessage();flash($msg);}
  go('module=leden');
 }
 if($action==='music_genre_add'){
  $genre=trim((string)($_POST['genre_name']??''));
  if($genre===''||mb_strlen($genre)>80){flash('Vul een genrenaam in van maximaal 80 tekens.');go('module=bladmuziek');}
  try{$db->prepare('INSERT INTO music_genres(organization_id,genre) VALUES(?,?)')->execute([$orgId,$genre]);flash('Genre toegevoegd aan de keuzelijst.');}
  catch(Throwable $e){flash(str_contains(strtolower($e->getMessage()),'duplicate')?'Dit genre bestaat al.':'Genre toevoegen mislukt. Controleer of migratie 025 is uitgevoerd.');}
  go('module=bladmuziek');
 }
 if($action==='music_work_update'){
  $workId=(int)($_POST['work_id']??0);$title=trim((string)($_POST['title']??''));$genres=array_values(array_unique(array_filter(array_map(static fn($v)=>trim((string)$v),(array)($_POST['genres']??[])))));$composer=trim((string)($_POST['composer']??''));$arranger=trim((string)($_POST['arranger']??''));$publisher=trim((string)($_POST['publisher']??''));$ensemble=trim((string)($_POST['ensemble']??''));$notes=trim((string)($_POST['notes']??''));
  try{
   if($title==='')throw new RuntimeException('Vul een titel in.');
   $allowedGenres=array_column(rows($db,'SELECT genre FROM music_genres WHERE organization_id=?',[$orgId]),'genre');
   $genres=array_values(array_intersect($genres,$allowedGenres));
   $db->beginTransaction();
   $stmt=$db->prepare('UPDATE music_works SET title=?,type=?,composer=?,arranger=?,publisher=?,ensemble=?,notes=? WHERE id=? AND organization_id=?');
   $stmt->execute([$title,$genres[0]??null,$composer,$arranger,$publisher,$ensemble,$notes,$workId,$orgId]);
   if($stmt->rowCount()===0&&!one($db,'SELECT id FROM music_works WHERE id=? AND organization_id=?',[$workId,$orgId]))throw new RuntimeException('Muziekstuk niet gevonden.');
   $db->prepare('DELETE FROM music_work_genres WHERE work_id=? AND organization_id=?')->execute([$workId,$orgId]);
   $insertGenre=$db->prepare('INSERT INTO music_work_genres(organization_id,work_id,genre) VALUES(?,?,?)');
   foreach($genres as $genre)$insertGenre->execute([$orgId,$workId,$genre]);
   $db->commit();flash('Muziekstuk bijgewerkt.');
  }catch(Throwable $e){if($db->inTransaction())$db->rollBack();flash('Muziekstuk bijwerken mislukt: '.$e->getMessage());}
  go('module=bladmuziek');
 }
 if($action==='music_work_delete'){
  $workId=(int)($_POST['work_id']??0);$storedFiles=[];
  try{
   $work=one($db,'SELECT id FROM music_works WHERE id=? AND organization_id=?',[$workId,$orgId]);
   if(!$work)throw new RuntimeException('Muziekstuk niet gevonden; er is niets verwijderd.');
   $storedFiles=rows($db,'SELECT stored_name FROM sheet_files WHERE work_id=? AND organization_id=?',[$workId,$orgId]);
   $db->beginTransaction();
   $db->prepare('DELETE FROM music_work_performances WHERE work_id=? AND organization_id=?')->execute([$workId,$orgId]);
   $db->prepare('DELETE FROM sheet_files WHERE work_id=? AND organization_id=?')->execute([$workId,$orgId]);
   $delete=$db->prepare('DELETE FROM music_works WHERE id=? AND organization_id=?');$delete->execute([$workId,$orgId]);
   if($delete->rowCount()!==1)throw new RuntimeException('Muziekstuk kon niet worden verwijderd.');
   $db->commit();
   foreach($storedFiles as $stored){$name=(string)($stored['stored_name']??'');if(str_starts_with($name,'music/')){$base=realpath(dirname(__DIR__).'/storage/music');$path=$base!==false?realpath(dirname(__DIR__).'/storage/'.$name):false;if($base!==false&&$path!==false&&str_starts_with($path,$base.DIRECTORY_SEPARATOR)&&is_file($path))@unlink($path);}}
   flash('Muziekstuk, gekoppelde BUMA-registraties en partituurbestanden verwijderd.');
  }catch(Throwable $e){if($db->inTransaction())$db->rollBack();flash('Verwijderen mislukt: '.$e->getMessage());}
  go('module=bladmuziek');
 }
 if($action==='music_buma_add'){
  $workId=(int)($_POST['work_id']??0);$years=parse_performed_years((string)($_POST['performed_years']??$_POST['performed_year']??''));$concert=trim((string)($_POST['concert_name']??''));
  try{
   if(!one($db,'SELECT id FROM music_works WHERE id=? AND organization_id=?',[$workId,$orgId]))throw new RuntimeException('Muziekwerk niet gevonden.');
   if(!$years||$concert==='')throw new RuntimeException('Vul minimaal één geldig uitvoeringsjaar en een concertnaam in.');
   $insert=$db->prepare('INSERT INTO music_work_performances(organization_id,work_id,performed_year,concert_name,created_by) VALUES(?,?,?,?,?)');
   foreach($years as $year)$insert->execute([$orgId,$workId,$year,$concert,(int)$me['id']]);
   flash(count($years).' BUMA-uitvoeringsjaar/jaren toegevoegd.');
  }catch(Throwable $e){flash($e->getMessage());}
  go('module=bladmuziek');
 }
 if($action==='music_buma_group_update'){
  $workId=(int)($_POST['work_id']??0);$oldConcert=trim((string)($_POST['old_concert_name']??''));$concert=trim((string)($_POST['concert_name']??''));
  try{
   if(!one($db,'SELECT id FROM music_works WHERE id=? AND organization_id=?',[$workId,$orgId]))throw new RuntimeException('Muziekwerk niet gevonden.');
   $years=parse_performed_years((string)($_POST['performed_years']??''));
   if($oldConcert===''||$concert===''||!$years)throw new RuntimeException('Vul een concertnaam en minimaal één uitvoeringsjaar in.');
   $db->beginTransaction();
   $db->prepare('DELETE FROM music_work_performances WHERE organization_id=? AND work_id=? AND concert_name=?')->execute([$orgId,$workId,$oldConcert]);
   $insert=$db->prepare('INSERT INTO music_work_performances(organization_id,work_id,performed_year,concert_name,created_by) VALUES(?,?,?,?,?)');
   foreach($years as $year)$insert->execute([$orgId,$workId,$year,$concert,(int)$me['id']]);
   $db->commit();flash('BUMA-registratie bijgewerkt.');
  }catch(Throwable $e){if($db->inTransaction())$db->rollBack();flash('BUMA bijwerken mislukt: '.$e->getMessage());}
  go('module=bladmuziek&edit_work='.$workId.'#muziekstuk-bewerken');
 }
 if($action==='work'){
  $genres=array_values(array_unique(array_filter(array_map(static fn($v)=>trim((string)$v),(array)($_POST['genres']??[])))));
  $allowedGenres=array_column(rows($db,'SELECT genre FROM music_genres WHERE organization_id=?',[$orgId]),'genre');
  $genres=array_values(array_intersect($genres,$allowedGenres));
  $db->prepare("INSERT INTO music_works(organization_id,title,type,composer,arranger,publisher,ensemble,notes) VALUES(?,?,?,?,?,?,?,?)")->execute([$orgId,trim($_POST['title']),$genres[0]??null,trim($_POST['composer']??''),trim($_POST['arranger']??''),trim($_POST['publisher']??''),trim($_POST['ensemble']??''),trim($_POST['notes']??'')]);
  $workId=(int)$db->lastInsertId();
  $insertGenre=$db->prepare('INSERT INTO music_work_genres(organization_id,work_id,genre) VALUES(?,?,?)');
  foreach($genres as $genre)$insertGenre->execute([$orgId,$workId,$genre]);
  $f=$_FILES['sheet']??null;
  if($f&&$f['error']!==UPLOAD_ERR_NO_FILE){
   if($f['error']!==UPLOAD_ERR_OK||$f['size']>25000000){flash('Muziekstuk opgeslagen, maar PDF-upload mislukt (maximaal 25 MB).');go('module=bladmuziek');}
   $mime=(new finfo(FILEINFO_MIME_TYPE))->file($f['tmp_name']);
   if($mime!=='application/pdf'){flash('Muziekstuk opgeslagen, maar alleen PDF-bestanden zijn toegestaan.');go('module=bladmuziek');}
   $dir=dirname(__DIR__).'/storage/music';if(!is_dir($dir))mkdir($dir,0750,true);
   $stored=bin2hex(random_bytes(20)).'.pdf';
   if(!move_uploaded_file($f['tmp_name'],$dir.'/'.$stored)){flash('Muziekstuk opgeslagen, maar PDF kon niet veilig worden opgeslagen.');go('module=bladmuziek');}
   $db->prepare("INSERT INTO sheet_files(organization_id,work_id,original_name,stored_name,mime_type,file_size,uploaded_by) VALUES(?,?,?,?,?,?,?)")->execute([$orgId,$workId,basename($f['name']),'music/'.$stored,'application/pdf',(int)$f['size'],$me['id']]);
  }
  if(isset($_POST['buma'])){
   $years=parse_performed_years((string)($_POST['performed_years']??''));$concert=trim((string)($_POST['concert_name']??''));
   if($years&&$concert!==''){
    $insert=$db->prepare('INSERT INTO music_work_performances(organization_id,work_id,performed_year,concert_name,created_by) VALUES(?,?,?,?,?)');
    foreach($years as $year)$insert->execute([$orgId,$workId,$year,$concert,(int)$me['id']]);
   }else{flash('Muziekstuk opgeslagen. BUMA is niet geregistreerd: vul één of meer geldige jaren en een concertnaam in.');go('module=bladmuziek');}
  }
  flash('Muziekstuk opgeslagen en eventueel gekoppelde PDF toegevoegd.');go('module=bladmuziek');
 }
 if($action==='import_members'||$action==='import_works'){
  $f=$_FILES['csv']??null;
  if(!$f||$f['error']!==UPLOAD_ERR_OK||$f['size']>5000000){flash('Importbestand ontbreekt of is groter dan 5 MB.');go('module='.($action==='import_members'?'leden':'bladmuziek'));}
  $in=fopen($f['tmp_name'],'r');$header=fgetcsv($in,0,';');
  if(!$header){fclose($in);flash('CSV-bestand is leeg.');go('module='.($action==='import_members'?'leden':'bladmuziek'));}
  $header=array_map(fn($v)=>strtolower(trim(str_replace("\xEF\xBB\xBF",'',(string)$v))), $header);$count=0;$errors=0;
  while(($row=fgetcsv($in,0,';'))!==false){
   if(count($row)!==count($header)){$errors++;continue;}
   $r=array_combine($header,$row);
   try{
    if($action==='import_members'){
     $first=trim((string)($r['voornaam']??''));$last=trim((string)($r['achternaam']??''));
     if($first===''||$last===''){$errors++;continue;}
     $number=trim((string)($r['lidnummer']??''));$email=trim((string)($r['e-mail']??''));
     $existing=$number!==''?one($db,"SELECT m.id,m.person_id FROM memberships m WHERE m.organization_id=? AND m.membership_number=?",[$orgId,$number]):null;
     if(!$existing&&$email!=='')$existing=one($db,"SELECT m.id,m.person_id FROM memberships m JOIN persons p ON p.id=m.person_id WHERE m.organization_id=? AND p.email=?",[$orgId,$email]);
     if($existing){
      $db->prepare("UPDATE persons SET first_name=?,middle_name=?,last_name=?,email=?,phone=?,date_of_birth=?,instrument=? WHERE id=?")->execute([$first,trim((string)($r['tussenvoegsel']??'')), $last,$email?:null,trim((string)($r['telefoon']??''))?:null,trim((string)($r['geboortedatum']??''))?:null,trim((string)($r['instrument']??''))?:null,$existing['person_id']]);
      $db->prepare("UPDATE memberships SET membership_type=?,status=?,start_date=? WHERE id=?")->execute([trim((string)($r['type lid']??'Lid'))?:'Lid',in_array(($r['status']??'active'),['pending','active','paused','ended'],true)?$r['status']:'active',trim((string)($r['startdatum']??''))?:null,$existing['id']]);
     }else{
      $db->beginTransaction();
      $db->prepare("INSERT INTO persons(first_name,middle_name,last_name,email,phone,date_of_birth,instrument) VALUES(?,?,?,?,?,?,?)")->execute([$first,trim((string)($r['tussenvoegsel']??'')), $last,$email?:null,trim((string)($r['telefoon']??''))?:null,trim((string)($r['geboortedatum']??''))?:null,trim((string)($r['instrument']??''))?:null]);
      $pid=(int)$db->lastInsertId();
      $db->prepare("INSERT INTO memberships(organization_id,person_id,membership_number,membership_type,status,start_date) VALUES(?,?,?,?,?,?)")->execute([$orgId,$pid,$number?:null,trim((string)($r['type lid']??'Lid'))?:'Lid',in_array(($r['status']??'active'),['pending','active','paused','ended'],true)?$r['status']:'active',trim((string)($r['startdatum']??''))?:null]);
      $db->commit();
     }
    }else{
     $title=trim((string)($r['titel']??''));if($title===''){$errors++;continue;}
     $legacyGenre=trim((string)($r['genre']??$r['type']??''));
     $db->prepare("INSERT INTO music_works(organization_id,title,type,composer,arranger,publisher,ensemble,notes) VALUES(?,?,?,?,?,?,?,?)")->execute([$orgId,$title,$legacyGenre?:null,trim((string)($r['componist']??'')),trim((string)($r['arrangeur']??'')),trim((string)($r['uitgever']??'')),trim((string)($r['orkest / sectie']??'')),trim((string)($r['notities']??''))]);
     $importedWorkId=(int)$db->lastInsertId();
     if($legacyGenre!=='')$db->prepare('INSERT IGNORE INTO music_work_genres(organization_id,work_id,genre) VALUES(?,?,?)')->execute([$orgId,$importedWorkId,$legacyGenre]);
    }
    $count++;
   }catch(Throwable $e){if($db->inTransaction())$db->rollBack();$errors++;}
  }
  fclose($in);flash("$count regels verwerkt; $errors regels overgeslagen.");go('module='.($action==='import_members'?'leden':'bladmuziek'));
 }
 if($action==='upload'){
  $workId=(int)($_POST['work_id']??0);$f=$_FILES['sheet']??null;
  if(!$f||$f['error']!==UPLOAD_ERR_OK||$f['size']>25000000) {flash('Upload mislukt. Maximaal 25 MB.');go('module=bladmuziek');}
  $mime=(new finfo(FILEINFO_MIME_TYPE))->file($f['tmp_name']);
  if($mime!=='application/pdf'){flash('Alleen PDF-bestanden zijn toegestaan.');go('module=bladmuziek');}
  $dir=dirname(__DIR__).'/storage/music';if(!is_dir($dir))mkdir($dir,0750,true);
  $stored=bin2hex(random_bytes(20)).'.pdf';
  if(!move_uploaded_file($f['tmp_name'],$dir.'/'.$stored)){flash('Bestand kon niet veilig worden opgeslagen.');go('module=bladmuziek');}
  $db->prepare("INSERT INTO sheet_files(organization_id,work_id,original_name,stored_name,mime_type,file_size,uploaded_by) VALUES(?,?,?,?,?,?,?)")->execute([$orgId,$workId?:null,basename($f['name']),'music/'.$stored,'application/pdf',(int)$f['size'],$me['id']]);
  flash('PDF toegevoegd aan het archief.');go('module=bladmuziek');
 }
 if($action==='edit_product'){
  $id=(int)$_POST['id'];$existing=one($db,'SELECT payment_qr_url FROM shop_products WHERE id=? AND organization_id=?',[$id,$orgId]);$qr=resolve_payment_qr($db,$orgId,(int)$me['id'],$existing['payment_qr_url']??null);$db->prepare("UPDATE shop_products SET name=?,description=?,price=?,stock=?,is_active=?,payment_qr_url=? WHERE id=? AND organization_id=?")->execute([trim($_POST['name']),trim($_POST['description']??''),(float)$_POST['price'],($_POST['stock']??'')===''?null:(int)$_POST['stock'],isset($_POST['is_active'])?1:0,$qr,$id,$orgId]);
  flash('Product bijgewerkt.');go('module=verkoop');
 }
 if($action==='delete_event'){$id=(int)($_POST['id']??0);$db->prepare('DELETE FROM events WHERE id=? AND organization_id=?')->execute([$id,$orgId]);flash('Actie / evenement verwijderd.');go('module=verkoop');}
 if($action==='edit_event'){
  $id=(int)$_POST['id'];
  $eventImage=resolve_event_image($db,$orgId,(int)$me['id'],$id);$existingEvent=one($db,'SELECT payment_qr_url FROM events WHERE id=? AND organization_id=?',[$id,$orgId]);$paymentQr=resolve_payment_qr($db,$orgId,(int)$me['id'],$existingEvent['payment_qr_url']??null);$eventType=($_POST['event_type']??'event')==='action'?'action':'event';
  $startsAt=str_replace('T',' ',(string)$_POST['starts_at']);if(strlen($startsAt)===16)$startsAt.=':00';
  $ticketPrice=$eventType==='event'?max(0,(float)($_POST['ticket_price']??0)):0.0;
  $capacity=$eventType==='event'&&($_POST['ticket_capacity']??'')!==''?(int)$_POST['ticket_capacity']:null;
  $db->beginTransaction();
  try{
   $db->prepare("UPDATE events SET title=?,description=?,venue=?,starts_at=?,ticket_price=?,ticket_capacity=?,sales_open=?,event_type=?,payment_qr_url=?,sales_deadline=?,image_path=? WHERE id=? AND organization_id=?")->execute([trim($_POST['title']),trim($_POST['description']??''),trim($_POST['venue']??''),$startsAt,$ticketPrice,$capacity,isset($_POST['sales_open'])?1:0,$eventType,$paymentQr,($_POST['sales_deadline']??'')!==''?str_replace('T',' ',(string)$_POST['sales_deadline']):null,$eventImage?:null,$id,$orgId]);
   $db->prepare("DELETE ep FROM event_products ep JOIN events e ON e.id=ep.event_id WHERE ep.event_id=? AND e.organization_id=?")->execute([$id,$orgId]);
   $link=$db->prepare("INSERT IGNORE INTO event_products(event_id,product_id) SELECT ?,id FROM shop_products WHERE id=? AND organization_id=? AND is_active=1");
   foreach(array_unique(array_map('intval',$_POST['product_ids']??[])) as $pid){if($pid>0)$link->execute([$id,$pid,$orgId]);}
   $db->commit();
  }catch(Throwable $e){if($db->inTransaction())$db->rollBack();error_log('Eendracht event update failed: '.$e->getMessage());flash('Bijwerken is niet gelukt. Controleer of database-migratie 003 is uitgevoerd.');go('module=verkoop');}
  flash('Evenement / actie bijgewerkt.');go('module=verkoop');
 }
 if($action==='product'){
  $qr=resolve_payment_qr($db,$orgId,(int)$me['id']);
  $db->prepare("INSERT INTO shop_products(organization_id,name,description,price,stock,payment_qr_url) VALUES(?,?,?,?,?,?)")->execute([$orgId,trim($_POST['name']),trim($_POST['description']??''),(float)$_POST['price'],($_POST['stock']??'')===''?null:(int)$_POST['stock'],$qr]);
  flash('Product opgeslagen.');go('module=verkoop');
 }
 if($action==='event'){
  $eventImage=resolve_event_image($db,$orgId,(int)$me['id']);$paymentQr=resolve_payment_qr($db,$orgId,(int)$me['id']);
  $eventType=($_POST['event_type']??'event')==='action'?'action':'event';
  $ticketPrice=$eventType==='event'?max(0,(float)($_POST['ticket_price']??0)):0.0;
  $capacity=$eventType==='event'&&($_POST['ticket_capacity']??'')!==''?(int)$_POST['ticket_capacity']:null;
  $startRaw=(string)($_POST['starts_at']??'');
  $startsAt=str_replace('T',' ',$startRaw);
  if(strlen($startsAt)===16)$startsAt.=':00';
  if(trim((string)($_POST['title']??''))===''||$startsAt===''){
   flash('Vul minimaal een naam en datum/tijd in.');go('module=verkoop');
  }
  $productIds=array_values(array_unique(array_filter(array_map('intval',$_POST['product_ids']??[]),fn($id)=>$id>0)));
  if($eventType==='action'&&!$productIds){flash('Koppel minimaal één product aan de actie. Maak producten eerst aan bij Productbeheer.');go('module=verkoop');}
  $db->beginTransaction();
  try{
   $db->prepare("INSERT INTO events(organization_id,title,description,venue,starts_at,ticket_price,ticket_capacity,event_type,sales_open,sales_deadline,payment_qr_url,image_path) VALUES(?,?,?,?,?,?,?,?,?,?,?,?)")->execute([$orgId,trim($_POST['title']),trim($_POST['description']??''),trim($_POST['venue']??''),$startsAt,$ticketPrice,$capacity,$eventType,isset($_POST['sales_open'])?1:0,($_POST['sales_deadline']??'')!==''?str_replace('T',' ',(string)$_POST['sales_deadline']):null,$paymentQr,$eventImage?:null]);
   $eventId=(int)$db->lastInsertId();
   $link=$db->prepare("INSERT IGNORE INTO event_products(event_id,product_id) SELECT ?,id FROM shop_products WHERE id=? AND organization_id=? AND is_active=1");
   foreach($productIds as $pid)$link->execute([$eventId,$pid]);
   if($eventType==='action'){
    $check=$db->prepare("SELECT COUNT(*) FROM event_products WHERE event_id=?");$check->execute([$eventId]);
    if((int)$check->fetchColumn()===0)throw new RuntimeException('Geen geldige producten aan de actie gekoppeld.');
   }
   $db->commit();
  }catch(Throwable $e){if($db->inTransaction())$db->rollBack();error_log('Eendracht event save failed: '.$e->getMessage());flash('Opslaan is niet gelukt. Controleer of database-migratie 003 is uitgevoerd en probeer opnieuw.');go('module=verkoop');}
  flash($eventType==='action'?'Actie opgeslagen met de gekoppelde producten.':'Concert en ticketinstellingen opgeslagen.');go('module=verkoop');
 }
 if($action==='order'){
  $type=$_POST['order_type']==='ticket'?'ticket':'product';$qty=max(1,min(500,(int)$_POST['quantity']));$name=trim($_POST['item_name']);$price=max(0,(float)$_POST['unit_price']);$total=$qty*$price;
  $db->beginTransaction();$number='EA-'.date('ymd').'-'.strtoupper(bin2hex(random_bytes(3)));
  $db->prepare("INSERT INTO sales_orders(organization_id,order_number,customer_name,customer_email,order_type,total_amount,notes) VALUES(?,?,?,?,?,?,?)")->execute([$orgId,$number,trim($_POST['customer_name']),trim($_POST['customer_email']??''),$type,$total,trim($_POST['notes']??'')]);
  $oid=(int)$db->lastInsertId();$db->prepare("INSERT INTO sales_order_items(order_id,description,quantity,unit_price,line_total) VALUES(?,?,?,?,?)")->execute([$oid,$name,$qty,$price,$total]);$db->commit();
  flash('Verkoop geregistreerd: '.$number);go('module=verkoop');
 }
 if($action==='payment'){
  $oid=(int)$_POST['order_id'];$amount=max(0,(float)$_POST['amount']);$status=$_POST['status']==='paid'?'paid':'pending';
  $db->prepare("INSERT INTO payments(order_id,amount,method,status,reference,paid_at,recorded_by) SELECT id,?,?,?,?,IF(?='paid',NOW(),NULL),? FROM sales_orders WHERE id=? AND organization_id=?")->execute([$amount,$_POST['method'],$status,trim($_POST['reference']??''),$status,$me['id'],$oid,$orgId]);
  $db->prepare("UPDATE sales_orders so SET status=CASE WHEN (SELECT COALESCE(SUM(amount),0) FROM payments WHERE order_id=so.id AND status='paid')>=so.total_amount THEN 'paid' ELSE 'open' END WHERE so.id=? AND so.organization_id=?")->execute([$oid,$orgId]);
  flash('Betaling geregistreerd.');go('module=verkoop');
 }

 if(in_array($action,['agenda_save','agenda_delete','agenda_import'],true)){
  if(!array_intersect($me['roles']??[],['platform_admin','organization_admin','board'])){http_response_code(403);exit('Geen toegang tot agendabeheer.');}
  if($action==='agenda_delete'){$db->prepare('DELETE FROM agenda_events WHERE id=? AND organization_id=?')->execute([(int)$_POST['event_id'],$orgId]);flash('Agenda-item verwijderd.');go('module=agenda');}
  if($action==='agenda_import'){
   $id=(int)($_POST['event_id']??0);$f=$_FILES['program_csv']??null;
   if(!$f||$f['error']!==UPLOAD_ERR_OK||$f['size']>2000000){flash('CSV ontbreekt of is groter dan 2 MB.');go('module=agenda&edit='.$id);}
   $in=fopen($f['tmp_name'],'r');$head=fgetcsv($in,0,';');$lines=[];$n=0;
   if($head){$head=array_map(fn($v)=>strtolower(trim((string)$v)),$head);while(($row=fgetcsv($in,0,';'))!==false){if(count($row)!==count($head))continue;$r=array_combine($head,$row);$lines[]=implode(' | ',array_filter([trim((string)($r['onderdeel']??'')),trim((string)($r['titel']??$r['muziekstuk']??'')),trim((string)($r['componist']??''))]));$n++;}}
   fclose($in);$db->prepare('UPDATE agenda_events SET program_text=? WHERE id=? AND organization_id=?')->execute([implode("\n",$lines),$id,$orgId]);flash($n.' programmaregels geïmporteerd.');go('module=agenda&edit='.$id);
  }
  $id=(int)($_POST['event_id']??0);$title=trim((string)($_POST['title']??''));$date=(string)($_POST['event_date']??'');
  if($title===''||!preg_match('/^\d{4}-\d{2}-\d{2}$/',$date)){flash('Vul een titel en geldige datum in.');go('module=agenda');}
  $visibility=($_POST['visibility']??'public')==='private'?'private':'public';$groups=array_values(array_intersect(array_unique(array_map('strval',$_POST['audience_groups']??[])),['fanfare','slagwerk','leerlingen','bestuur']));
  if($visibility==='private'&&!$groups){flash('Selecteer minimaal één onderdeel voor een besloten item.');go('module=agenda'.($id?'&edit='.$id:''));}
  $parts=array_values(array_intersect(array_unique(array_map('strval',$_POST['parts']??[])),['fanfare','slagwerk','leerlingen','bestuur']));
  $ticketUrl=trim((string)($_POST['ticket_url']??''));if($ticketUrl!==''&&!filter_var($ticketUrl,FILTER_VALIDATE_URL)){flash('Ticketlink is ongeldig.');go('module=agenda'.($id?'&edit='.$id:''));}
  $photoPath=null;$photo=$_FILES['photo']??null;
  if($photo&&$photo['error']!==UPLOAD_ERR_NO_FILE){$mime=(new finfo(FILEINFO_MIME_TYPE))->file($photo['tmp_name']);$ext=['image/jpeg'=>'jpg','image/png'=>'png','image/webp'=>'webp'][$mime]??null;if(!$ext||$photo['size']>8000000){flash('Gebruik een JPG-, PNG- of WebP-foto van maximaal 8 MB.');go('module=agenda'.($id?'&edit='.$id:''));}$dir=dirname(__DIR__).'/assets/uploads/agenda';if(!is_dir($dir))mkdir($dir,0755,true);$name=bin2hex(random_bytes(18)).'.'.$ext;if(!move_uploaded_file($photo['tmp_name'],$dir.'/'.$name)){flash('Foto upload mislukt.');go('module=agenda');}$photoPath='/assets/uploads/agenda/'.$name;}
  $values=[$title,$date,$_POST['start_time']?:null,$_POST['doors_open_time']?:null,$_POST['end_time']?:null,trim((string)$_POST['venue_name']),trim((string)$_POST['city']),trim((string)$_POST['address']),json_encode($parts),$ticketUrl,trim((string)$_POST['ticket_status']),trim((string)$_POST['description']),trim((string)$_POST['private_info']),trim((string)$_POST['program_text']),$visibility,json_encode($groups),isset($_POST['is_published'])?1:0];
  if($id){$sql='UPDATE agenda_events SET title=?,event_date=?,start_time=?,doors_open_time=?,end_time=?,venue_name=?,city=?,address=?,parts_json=?,ticket_url=?,ticket_status=?,description=?,private_info=?,program_text=?,visibility=?,audience_groups_json=?,is_published=?'.($photoPath?',photo_path=?':'').' WHERE id=? AND organization_id=?';if($photoPath)$values[]=$photoPath;$values[]=$id;$values[]=$orgId;$db->prepare($sql)->execute($values);}
  else{$db->prepare('INSERT INTO agenda_events(organization_id,title,event_date,start_time,doors_open_time,end_time,venue_name,city,address,parts_json,ticket_url,ticket_status,description,private_info,program_text,visibility,audience_groups_json,is_published,photo_path,created_by) VALUES(?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)')->execute(array_merge([$orgId],$values,[$photoPath,$me['id']]));$id=(int)$db->lastInsertId();}
  foreach(($_FILES['attachments']['name']??[]) as $i=>$original){$err=$_FILES['attachments']['error'][$i]??4;if($err!==0||($_FILES['attachments']['size'][$i]??0)>20000000)continue;$tmp=$_FILES['attachments']['tmp_name'][$i];$mime=(new finfo(FILEINFO_MIME_TYPE))->file($tmp);if(!in_array($mime,['application/pdf','text/plain','text/csv','application/vnd.openxmlformats-officedocument.wordprocessingml.document','application/vnd.openxmlformats-officedocument.spreadsheetml.sheet'],true))continue;$dir=dirname(__DIR__).'/storage/agenda';if(!is_dir($dir))mkdir($dir,0750,true);$ext=strtolower(pathinfo((string)$original,PATHINFO_EXTENSION));$stored=bin2hex(random_bytes(18)).'.'.$ext;if(move_uploaded_file($tmp,$dir.'/'.$stored))$db->prepare("INSERT INTO agenda_event_files(organization_id,event_id,original_name,stored_name,mime_type,file_size,file_kind,uploaded_by) VALUES(?,?,?,?,?,?,'attachment',?)")->execute([$orgId,$id,basename((string)$original),'agenda/'.$stored,$mime,(int)$_FILES['attachments']['size'][$i],$me['id']]);}
  flash('Agenda-item opgeslagen.');go('module=agenda');
 }

}
// CSV-export voor Excel; alleen beschikbaar na aanmelden.
if(isset($_GET['export'])&&$me&&array_intersect($me['roles']??[],['platform_admin','organization_admin','board','membership_admin','finance'])){
 $kind=(string)$_GET['export'];
 if($kind==='leden'){
  header('Content-Type: text/csv; charset=UTF-8');header('Content-Disposition: attachment; filename="eendracht-leden.csv"');
  echo "\\xEF\\xBB\\xBF";$out=fopen('php://output','w');fputcsv($out,['Lidnummer','Voornaam','Tussenvoegsel','Achternaam','E-mail','Telefoon','Geboortedatum','Instrument','Type lid','Status','Startdatum'],';');
  foreach(rows($db,"SELECT m.membership_number,p.first_name,p.middle_name,p.last_name,p.email,p.phone,p.date_of_birth,p.instrument,m.membership_type,m.status,m.start_date FROM memberships m JOIN persons p ON p.id=m.person_id WHERE m.organization_id=? ORDER BY p.last_name,p.first_name",[$orgId]) as $r)fputcsv($out,$r,';');
  fclose($out);exit;
 }
 if($kind==='bestellingen'){
  header('Content-Type: text/csv; charset=UTF-8');header('Content-Disposition: attachment; filename="eendracht-bestellingen.csv"');
  echo "\\xEF\\xBB\\xBF";$out=fopen('php://output','w');
  fputcsv($out,['Bestelnummer','Besteldatum','Klantnaam','E-mail','Orderstatus','Betaalstatus','Betaald bedrag','Betaalmethode','Artikel','Aantal','Prijs per stuk','Regeltotaal','Notitie'],';');
  foreach(rows($db,"SELECT so.order_number,so.created_at,so.customer_name,so.customer_email,so.status,COALESCE((SELECT CASE WHEN SUM(p.amount)>=so.total_amount THEN 'betaald' WHEN SUM(p.amount)>0 THEN 'deels betaald' ELSE 'openstaand' END FROM payments p WHERE p.order_id=so.id AND p.status='paid'),'openstaand') AS betaalstatus,(SELECT COALESCE(SUM(p.amount),0) FROM payments p WHERE p.order_id=so.id AND p.status='paid') AS betaald_bedrag,(SELECT GROUP_CONCAT(DISTINCT p.method SEPARATOR ', ') FROM payments p WHERE p.order_id=so.id) AS betaalmethode,si.description,si.quantity,si.unit_price,si.line_total,so.delivery_method,so.delivery_address,so.delivery_note,so.notes FROM sales_orders so LEFT JOIN sales_order_items si ON si.order_id=so.id WHERE so.organization_id=? AND (?=0 OR EXISTS(SELECT 1 FROM sales_order_items fi WHERE fi.order_id=so.id AND fi.event_id=?)) ORDER BY so.created_at DESC,so.id,si.id",[$orgId,(int)($_GET['event_id']??0),(int)($_GET['event_id']??0)]) as $r)fputcsv($out,$r,';');
  fclose($out);exit;
 }
 if($kind==='buma'){
  $year=(int)($_GET['year']??date('Y'));
  if($year<1900||$year>2100){http_response_code(400);exit('Ongeldig uitvoeringsjaar.');}
  header('Content-Type: text/csv; charset=UTF-8');header('Content-Disposition: attachment; filename="eendracht-buma-'.$year.'.csv"');
  echo "\xEF\xBB\xBF";$out=fopen('php://output','w');fputcsv($out,['Uitvoeringsjaar','Concertnaam','Titel','Componist'],';');
  foreach(rows($db,'SELECT p.performed_year,p.concert_name,w.title,w.composer FROM music_work_performances p JOIN music_works w ON w.id=p.work_id AND w.organization_id=p.organization_id WHERE p.organization_id=? AND p.performed_year=? ORDER BY p.concert_name,w.title,w.composer',[$orgId,$year]) as $r)fputcsv($out,$r,';');
  fclose($out);exit;
 }
 if($kind==='bladmuziek'){
  header('Content-Type: text/csv; charset=UTF-8');header('Content-Disposition: attachment; filename="eendracht-bladmuziek.csv"');
  echo "\\xEF\\xBB\\xBF";$out=fopen('php://output','w');fputcsv($out,['Titel','Genre','Componist','Arrangeur','Uitgever','Orkest / sectie','Notities'],';');
  foreach(rows($db,"SELECT w.title,COALESCE((SELECT GROUP_CONCAT(g.genre ORDER BY g.genre SEPARATOR ', ') FROM music_work_genres g WHERE g.organization_id=w.organization_id AND g.work_id=w.id),w.type) AS genres,w.composer,w.arranger,w.publisher,w.ensemble,w.notes FROM music_works w WHERE w.organization_id=? ORDER BY w.title",[$orgId]) as $r)fputcsv($out,$r,';');
  fclose($out);exit;
 }
}
if(isset($_GET['download'])&&$me&&array_intersect($me['roles']??[],['platform_admin','organization_admin','board','music_manager','conductor','teacher'])){$f=one($db,"SELECT stored_name,original_name FROM sheet_files WHERE id=? AND organization_id=?",[(int)$_GET['download'],$orgId]);if($f){$path=dirname(__DIR__).'/storage/'.$f['stored_name'];if(is_file($path)){header('Content-Type: application/pdf');header('Content-Disposition: attachment; filename="'.rawurlencode($f['original_name']).'"');header('Content-Length: '.filesize($path));readfile($path);exit;}}http_response_code(404);exit('Bestand niet gevonden.');}
if(isset($_GET['agenda_file'])){$f=one($db,'SELECT f.original_name,f.stored_name,f.mime_type,e.visibility,e.audience_groups_json FROM agenda_event_files f JOIN agenda_events e ON e.id=f.event_id WHERE f.id=? AND f.organization_id=? AND e.organization_id=? AND e.is_published=1',[(int)$_GET['agenda_file'],$orgId,$orgId]);$allowedFile=false;if($f){$allowedFile=$f['visibility']==='public'||($me&&(bool)array_intersect($me['roles']??[],['platform_admin','organization_admin','board']));$target=json_decode((string)$f['audience_groups_json'],true)?:[];$roleMap=['fanfare'=>['fanfare','conductor','music_manager'],'slagwerk'=>['slagwerk','conductor','music_manager'],'leerlingen'=>['teacher','student'],'bestuur'=>['board','organization_admin','platform_admin']];if($me){foreach($target as $g){if(array_intersect($me['roles']??[],$roleMap[$g]??[]))$allowedFile=true;}}}if($f&&$allowedFile){$path=dirname(__DIR__).'/storage/'.$f['stored_name'];if(is_file($path)){header('Content-Type: '.$f['mime_type']);header('Content-Disposition: attachment; filename="'.rawurlencode($f['original_name']).'"');header('X-Content-Type-Options: nosniff');readfile($path);exit;}}http_response_code(404);exit('Bestand niet gevonden.');}
$module=(string)($_GET['module']??'dashboard');
if($me&&!$canBoardManage&&!$canWebsiteManage&&$canMembershipManage&&$module==='dashboard')$module='leden';
$moduleAllowed=match($module){
 'agenda'=>(bool)array_intersect($roleCodes,['platform_admin','organization_admin','board','membership_admin','finance','music_manager','teacher','conductor','member','student','fanfare','slagwerk']),
 'leden'=>$canMembershipManage,
 'status','errorlog','techniek','mailinstellingen'=>$canSystemManage,
 'dashboard'=>$canBoardManage||$canWebsiteManage,
  'bladmuziek','verkoop'=>$canBoardManage,
  'statistieken','pagina','formulieren','sponsoren','media','sfeer','nieuws'=>$canWebsiteManage,
 default=>false
};
if($me&&!$moduleAllowed){http_response_code(403);exit('Je account heeft geen toegang tot dit onderdeel.');}
$flash=$_SESSION['flash']??'';unset($_SESSION['flash']);$flashModal=$_SESSION['flash_modal']??null;unset($_SESSION['flash_modal']);
?><!doctype html><html lang="nl"><head><link rel="icon" type="image/png" href="/assets/images/Logo%20eendrachtafferden-metTekst-removebg.png?v=20261217"><link rel="apple-touch-icon" href="/assets/images/Logo%20eendrachtafferden-metTekst-removebg.png?v=20261217"><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Eendracht Digitaal</title><link rel="stylesheet" href="/assets/css/admin.css?v=20261221-status"><style>.admin-website-link{display:inline-flex;align-items:center;justify-content:center;gap:6px;padding:9px 14px;border:1px solid rgba(255,255,255,.55);border-radius:8px;color:inherit;text-decoration:none;font-weight:600;white-space:nowrap}.admin-website-link:hover{background:rgba(255,255,255,.12)}@media(max-width:600px){.admin-website-link{padding:7px 10px;font-size:13px}}.media-grid{display:grid;grid-template-columns:repeat(auto-fill,minmax(190px,1fr));gap:18px}.media-card{display:flex;flex-direction:column;gap:8px;padding:12px;border:1px solid #e5eaf0;border-radius:12px}.media-card img{width:100%;height:145px;object-fit:cover;border-radius:8px}.media-card small{color:#64748b}.media-card input{width:100%;font-size:11px}.media-delete-dialog{position:fixed;inset:50% auto auto 50%;transform:translate(-50%,-50%);z-index:1000;width:min(760px,calc(100vw - 28px));max-width:760px;max-height:88vh;overflow:auto;margin:0;padding:0;border:1px solid #d5e0e9;border-radius:16px;background:#fff;color:#17283d;box-shadow:0 24px 80px #102b4666}.media-delete-dialog::backdrop{background:#10243b99;backdrop-filter:blur(2px)}body:has(.media-delete-dialog[open]){overflow:hidden}body:has(.media-delete-dialog[open])::before{content:"";position:fixed;inset:0;z-index:999;background:#10243b99;backdrop-filter:blur(2px)}.media-delete-dialog-content{padding:clamp(20px,4vw,32px)}.media-delete-dialog-content h2{margin:0 0 14px;color:#142d46}.media-delete-dialog-content p,.media-delete-dialog-content li{font-size:13px;line-height:1.65;color:#526278}.media-delete-dialog-content ul{padding-left:22px;max-height:220px;overflow:auto}.media-delete-preview-image{display:block;max-width:260px;max-height:180px;width:auto;height:auto;object-fit:contain;border-radius:10px;margin:12px 0}.media-delete-dialog-actions{display:flex;align-items:center;gap:12px;flex-wrap:wrap;margin-top:22px}.media-delete-dialog-actions form{margin:0}.media-delete-dialog-content>button{margin-top:16px}</style></head><body><header class="admin-header"><a class="admin-brand" href="/beheer"><img src="/assets/images/Logo%20eendrachtafferden-metTekst-removebg.png?v=4e1be23" alt="Logo Muziekvereniging Eendracht"><span><strong>Eendracht Digitaal</strong><small>Beheeromgeving</small></span></a><a class="admin-website-link" href="/">← Terug naar Website</a><?php if($me):?><span class="admin-user"><?=e($me['email'])?></span><form method="post"><input type="hidden" name="csrf" value="<?=e(csrf())?>"><button name="action" value="logout">Uitloggen</button></form><?php endif;?></header>
<?php if($flashModal):?><dialog class="media-delete-dialog" open aria-labelledby="media-delete-result-title"><div class="media-delete-dialog-content"><h2 id="media-delete-result-title"><?=e((string)($flashModal['title']??'Resultaat'))?></h2><p><?=e((string)($flashModal['message']??''))?></p><button type="button" onclick="this.closest('dialog').close()">Sluiten</button></div></dialog><?php elseif($flash):?><div class="flash"><?=e($flash)?></div><?php endif;?>
<?php if(!$me):?><main class="login"><img class="login-logo" src="/assets/images/Logo%20eendrachtafferden-metTekst-removebg.png?v=4e1be23" alt="Logo Muziekvereniging Eendracht"><span class="login-eyebrow">EENDRACHT DIGITAAL</span><h1>Inloggen</h1><p>Beveiligde beheeromgeving van Muziekvereniging Eendracht.</p><form method="post"><input type="hidden" name="csrf" value="<?=e(csrf())?>"><input type="hidden" name="action" value="login"><label>E-mailadres<input type="email" name="email" required autocomplete="username"></label><label>Wachtwoord<input type="password" name="password" required autocomplete="current-password"></label><button>Inloggen</button></form><p><a href="/wachtwoord-vergeten">Wachtwoord vergeten?</a></p></main>
<?php else:?><div class="layout"><nav class="admin-nav"><?php $canManage=$canBoardManage;$canMembership=$canMembershipManage;$canWebsite=$canWebsiteManage;$canConfigure=$canSystemManage;$activeModule=(string)($_GET['module']??'dashboard');$isActive=static fn(string $module):string=>$activeModule===$module?' aria-current="page"':'';?><div class="nav-group"><span class="nav-heading">Start</span><?php if($canManage||$canWebsite):?><a href="/beheer"<?=$isActive('dashboard')?>>Dashboard</a><?php endif;?></div><?php if($canManage||$canMembership):?><div class="nav-group"><span class="nav-heading">Vereniging beheer</span><?php if($canManage):?><a href="/beheer?module=agenda"<?=$isActive('agenda')?>>Agenda</a><a href="/beheer?module=bladmuziek"<?=$isActive('bladmuziek')?>>Bladmuziekarchief</a><?php endif;?><?php if($canMembership):?><a href="/beheer?module=leden"<?=$isActive('leden')?>>Ledenadministratie</a><?php endif;?><?php if($canManage):?><a href="/beheer?module=verkoop"<?=$isActive('verkoop')?>>Verkoop & concertkaarten</a><?php endif;?></div><?php endif;?><?php if($canWebsite):?><div class="nav-group"><span class="nav-heading">Website & communicatie</span><a href="/beheer?module=nieuws"<?=$isActive('nieuws')?>>Facebook-nieuws</a><a href="/beheer?module=formulieren"<?=$isActive('formulieren')?>>Formulieren</a><a href="/beheer?module=media"<?=$isActive('media')?>>Mediabibliotheek</a><a href="/beheer?module=pagina"<?=$isActive('pagina')?>>Pagina's & menu</a><a href="/beheer?module=sponsoren"<?=$isActive('sponsoren')?>>Hoofdsponsoren</a><a href="/beheer?module=statistieken"<?=$isActive('statistieken')?>>Statistieken</a><a href="/beheer?module=sfeer"<?=$isActive('sfeer')?>>Seizoenssfeer</a></div><?php endif;?><?php if($canConfigure):?><div class="nav-group"><span class="nav-heading">Techniek</span><a href="/beheer/mailinstellingen"<?=$activeModule==='dashboard'&&str_contains($_SERVER['REQUEST_URI']??'','mailinstellingen')?' aria-current="page"':'';?>>E-mailinstellingen</a><a href="/beheer?module=errorlog"<?=$isActive('errorlog')?>>PHP-errorlog</a><a href="/beheer?module=status"<?=$isActive('status')?>>Status</a><a href="/beheer?module=techniek"<?=$isActive('techniek')?>>Website-wiki</a></div><?php endif;?></nav><main>

<?php if($module==='statistieken'):?>
<?php
if(!$canWebsiteManage){http_response_code(403);exit('Geen toegang.');}
$statCount=static function(PDO $db,string $sql,array $params=[]):int{try{$q=$db->prepare($sql);$q->execute($params);return (int)$q->fetchColumn();}catch(Throwable $e){return 0;}};
$stats=[
 ['label'=>'Websitepagina\'s','value'=>$statCount($db,'SELECT COUNT(*) FROM content_pages WHERE organization_id=?',[$orgId]),'detail'=>'CMS-pagina’s in beheer'],
 ['label'=>'Media-items','value'=>$statCount($db,'SELECT COUNT(*) FROM content_media WHERE organization_id=?',[$orgId]),'detail'=>'Foto’s en video’s in de bibliotheek'],
 ['label'=>'Facebook-berichten','value'=>$statCount($db,'SELECT COUNT(*) FROM facebook_news_posts WHERE organization_id=?',[$orgId]),'detail'=>'Opgeslagen berichten'],
 ['label'=>'Agenda-items','value'=>$statCount($db,'SELECT COUNT(*) FROM agenda_events WHERE organization_id=?',[$orgId]),'detail'=>'Publieke en besloten activiteiten'],
 ['label'=>'Formulierinzendingen','value'=>$statCount($db,'SELECT COUNT(*) FROM public_form_submissions WHERE organization_id=?',[$orgId]),'detail'=>'Ontvangen aanmeldingen en contactverzoeken'],
 ['label'=>'Hoofdsponsoren','value'=>$statCount($db,'SELECT COUNT(*) FROM content_sponsors WHERE organization_id=? AND is_active=1',[$orgId]),'detail'=>'Actieve sponsorvermeldingen'],
];
$recentSubmissions=[];try{$q=$db->prepare('SELECT form_code,COUNT(*) AS total,MAX(created_at) AS latest FROM public_form_submissions WHERE organization_id=? AND created_at>=DATE_SUB(NOW(),INTERVAL 30 DAY) GROUP BY form_code ORDER BY total DESC');$q->execute([$orgId]);$recentSubmissions=$q->fetchAll();}catch(Throwable $ignored){}
$mediaBytes=$statCount($db,'SELECT COALESCE(SUM(file_size),0) FROM content_media WHERE organization_id=?',[$orgId]);
$fbSync=null;try{$fbSync=one($db,'SELECT last_synced_at,last_error FROM facebook_news_sync_state WHERE organization_id=?',[$orgId]);}catch(Throwable $ignored){}
?>
<h1>Statistieken</h1><p class="page-intro">Inzicht in de inhoud en activiteit van de website. Technische details zijn alleen zichtbaar voor systeembeheerders.</p>
<div class="stats-grid"><?php foreach($stats as $stat):?><section class="stats-card"><span><?=e($stat['label'])?></span><strong><?=number_format($stat['value'],0,',','.')?></strong><small><?=e($stat['detail'])?></small></section><?php endforeach;?></div>
<section class="panel"><h2>Gebruik en activiteit</h2><p>Formulierinzendingen in de afgelopen 30 dagen, uitgesplitst naar type.</p>
<?php if($recentSubmissions):?><div class="stats-table-wrap"><table><thead><tr><th>Formulier</th><th>Inzendingen (30 dagen)</th><th>Laatste inzending</th></tr></thead><tbody><?php foreach($recentSubmissions as $row):?><tr><td><?=e(match($row['form_code']){'membership'=>'Nieuw lid','volunteer'=>'Vrijwilliger','club100'=>'Club van 100','sponsor'=>'Sponsor','contact'=>'Contactformulier',default=>(string)$row['form_code']})?></td><td><?=number_format((int)$row['total'],0,',','.')?></td><td><?=e($row['latest']?date('d/m/Y H:i',strtotime($row['latest'])):'—')?></td></tr><?php endforeach;?></tbody></table></div><?php else:?><p class="stats-empty">Geen formulierinzendingen in de afgelopen 30 dagen.</p><?php endif;?></section>
<section class="panel"><h2>Mediabibliotheek</h2><div class="stats-inline"><strong><?=number_format($mediaBytes/1048576,1,',','.')?> MB</strong><span>Totale omvang van geregistreerde media (foto’s; YouTube-video’s tellen niet mee).</span></div></section>
<section class="panel"><h2>Integratiestatus</h2><div class="stats-status"><span>Facebook-synchronisatie</span><?php if(!$fbSync||empty($fbSync['last_synced_at'])):?><strong class="status-neutral">Nog geen synchronisatie geregistreerd</strong><?php elseif(!empty($fbSync['last_error'])):?><strong class="status-error">Laatste synchronisatie met foutmelding</strong><?php else:?><strong class="status-ok">Laatste synchronisatie zonder geregistreerde fout</strong><?php endif;?></div><?php if($fbSync&&$fbSync['last_synced_at']):?><p>Laatste synchronisatie: <strong><?=e(date('d/m/Y H:i',strtotime($fbSync['last_synced_at'])))?></strong></p><?php endif;?><?php if($fbSync&&!empty($fbSync['last_error'])):?><p class="stats-warning"><?=e($fbSync['last_error'])?></p><?php endif;?><p><a href="/beheer?module=nieuws">Naar Facebook-nieuws →</a></p></section>
<?php endif;?>
<?php if($module==='status'):?>
<?php if(!$canConfigure){http_response_code(403);exit('Geen toegang.');}?>
<?php
$extensions=['pdo_mysql'=>'PDO MySQL','gd'=>'GD-afbeeldingen','curl'=>'cURL','mbstring'=>'Multibyte-teksten','fileinfo'=>'Bestandsherkenning','openssl'=>'OpenSSL'];
$extensionRows=[];foreach($extensions as $ext=>$label)$extensionRows[]=['label'=>$label,'ok'=>extension_loaded($ext)];
$dbVersion='Onbekend';$dbSize=null;$tableCount=0;try{$dbVersion=(string)$db->query('SELECT VERSION()')->fetchColumn();$dbInfo=$db->query('SELECT COUNT(*) AS tables_count,COALESCE(SUM(data_length+index_length),0) AS bytes FROM information_schema.tables WHERE table_schema=DATABASE()')->fetch();$tableCount=(int)($dbInfo['tables_count']??0);$dbSize=(int)($dbInfo['bytes']??0);}catch(Throwable $ignored){}
$root=realpath(dirname(__DIR__));$freeSpace=$root!==false?@disk_free_space($root):false;$totalSpace=$root!==false?@disk_total_space($root):false;
$docRoot=(string)($_SERVER['DOCUMENT_ROOT']??'');$errorPath='';$base=realpath($docRoot);if($base!==false){for($i=0;$i<4;$i++){$candidate=rtrim($base,DIRECTORY_SEPARATOR).DIRECTORY_SEPARATOR.'log'.DIRECTORY_SEPARATOR.'test'.DIRECTORY_SEPARATOR.'error.log';if(is_file($candidate)&&is_readable($candidate)){$errorPath=$candidate;break;}$parent=dirname($base);if($parent===$base)break;$base=$parent;}}
/* Tijdelijke, read-only inventarisatie van mogelijke back-upmappen rond DOCUMENT_ROOT. */
$backupDirectoryChecks=[];$backupFiles=[];$backupBase=realpath($docRoot);
if($backupBase!==false){
 $visited=[];
 for($level=0;$level<5;$level++){
  $roots=[$backupBase];
  foreach(['backup','backups','backup-test','backups-test','private','private/backups','data/backups'] as $relative){
   $candidateDir=$backupBase.DIRECTORY_SEPARATOR.str_replace('/',DIRECTORY_SEPARATOR,$relative);
   if(is_dir($candidateDir))$roots[]=$candidateDir;
  }
  foreach(array_unique($roots) as $scanDir){
   $real=realpath($scanDir);if($real===false||isset($visited[$real]))continue;$visited[$real]=true;
   $backupDirectoryChecks[$real]=['exists'=>is_dir($real),'readable'=>is_readable($real)];
   if(is_dir($real)&&is_readable($real)){
    $matches=glob(rtrim($real,DIRECTORY_SEPARATOR).DIRECTORY_SEPARATOR.'db_c27433_eendracht_test_*.sql.gz')?:[];
    foreach($matches as $file){if(is_file($file))$backupFiles[$file]=['readable'=>is_readable($file),'mtime'=>@filemtime($file),'size'=>@filesize($file)];}
   }
  }
  $parent=dirname($backupBase);if($parent===$backupBase)break;$backupBase=$parent;
 }
}
uksort($backupFiles,static function($a,$b)use($backupFiles){return ($backupFiles[$b]['mtime']??0)<=>($backupFiles[$a]['mtime']??0);});
$latestBackup=$backupFiles?array_key_first($backupFiles):null;
?>
<section class="panel"><h2>Technische gezondheid</h2><p>Live gemeten op de server waarop deze beheeromgeving draait. Waarden zijn momentopnames, geen historische metingen.</p>
<div class="stats-tech-grid">
<div><span>PHP-versie</span><strong><?=e(PHP_VERSION)?></strong></div><div><span>Database</span><strong><?=e($dbVersion)?></strong></div><div><span>Databasetabellen</span><strong><?=number_format($tableCount,0,',','.')?></strong></div><div><span>Databaseomvang</span><strong><?=$dbSize!==null?number_format($dbSize/1048576,1,',','.').' MB':'Niet beschikbaar'?></strong></div>
<div><span>Geheugenlimiet PHP</span><strong><?=e((string)ini_get('memory_limit'))?></strong></div><div><span>Maximale uitvoeringstijd</span><strong><?=e((string)ini_get('max_execution_time'))?> sec.</strong></div><div><span>Maximale upload</span><strong><?=e((string)ini_get('upload_max_filesize'))?></strong></div><div><span>Maximale POST-grootte</span><strong><?=e((string)ini_get('post_max_size'))?></strong></div>
<div><span>Vrije schijfruimte</span><strong><?=$freeSpace!==false?number_format($freeSpace/1073741824,2,',','.').' GB':'Niet beschikbaar'?></strong></div><div><span>Totale schijfruimte</span><strong><?=$totalSpace!==false?number_format($totalSpace/1073741824,2,',','.').' GB':'Niet beschikbaar'?></strong></div>
</div></section>
<section class="panel"><h2>PHP-extensies</h2><div class="stats-extension-grid"><?php foreach($extensionRows as $ext):?><div><span><?=e($ext['label'])?></span><strong class="<?=$ext['ok']?'status-ok':'status-error'?>"><?=$ext['ok']?'Beschikbaar':'Ontbreekt'?></strong></div><?php endforeach;?></div></section>
<section class="panel"><h2>Logging en serveromgeving</h2><p><strong>Server:</strong> <?=e((string)($_SERVER['SERVER_SOFTWARE']??'Niet bekend'))?></p><p><strong>Document root:</strong> <?=e($docRoot?:'Niet ingesteld')?></p><p><strong>PHP-errorlog:</strong> <?=$errorPath!==''?e($errorPath):'Niet gevonden op de bekende hostinglocaties'?></p><p><a href="/beheer?module=errorlog">Open PHP-errorlog →</a></p><p class="stats-note">Schijfruimte betreft de partitie waarop de websitebestanden staan; bij shared hosting kan dit de volledige serverpartitie zijn en niet het persoonlijke hostingquotum.</p></section>
<section class="panel"><h2>Databaseback-up: automatische testcontrole</h2><p>De server controleert alleen de bekende bestandsnaamstructuur in de websiteomgeving en aangrenzende hostingmappen. Er worden geen bestanden gewijzigd of geopend; alleen bestandsmetadata wordt gelezen.</p>
<?php if($latestBackup!==null):$backupInfo=$backupFiles[$latestBackup];?>
<p><strong class="status-ok">Back-upbestand gevonden</strong></p><div class="stats-tech-grid"><div><span>Bestandsnaam</span><strong><?=e(basename($latestBackup))?></strong></div><div><span>Laatst gewijzigd</span><strong><?=!empty($backupInfo['mtime'])?e(date('d/m/Y H:i',(int)$backupInfo['mtime'])):'Onbekend'?></strong></div><div><span>Bestandsgrootte</span><strong><?=isset($backupInfo['size'])&&$backupInfo['size']!==false?number_format((int)$backupInfo['size']/1048576,1,',','.').' MB':'Niet beschikbaar'?></strong></div><div><span>Leesbaar</span><strong class="<?=$backupInfo['readable']?'status-ok':'status-error'?>"><?=$backupInfo['readable']?'Ja':'Nee'?></strong></div></div>
<?php else:?><p><strong class="status-error">Geen passend back-upbestand gevonden</strong></p><?php endif;?>
<p><a class="button-secondary" href="/beheer?module=status">Controle opnieuw uitvoeren</a></p>
<h3>Gecontroleerde mappen</h3><p class="stats-note">De controle doorzoekt maximaal vijf niveaus boven de document root en bekende mappen zoals backup, backups en private/backups. Alleen directe bestanden met het verwachte TEST-bestandsnaamformaat worden meegenomen.</p>
<table><thead><tr><th>Map</th><th>Bestaat</th><th>Leesbaar</th></tr></thead><tbody><?php foreach($backupDirectoryChecks as $dir=>$check):?><tr><td><?=e($dir)?></td><td><?=$check['exists']?'Ja':'Nee'?></td><td><?=$check['readable']?'Ja':'Nee'?></td></tr><?php endforeach;?></tbody></table>
<?php if($backupFiles):?><h3>Gevonden back-upbestanden</h3><table><thead><tr><th>Bestand</th><th>Gewijzigd</th><th>Omvang</th><th>Leesbaar</th></tr></thead><tbody><?php foreach($backupFiles as $path=>$info):?><tr><td><?=e(basename($path))?></td><td><?=!empty($info['mtime'])?e(date('d/m/Y H:i',(int)$info['mtime'])):'Onbekend'?></td><td><?=isset($info['size'])&&$info['size']!==false?number_format((int)$info['size']/1048576,1,',','.').' MB':'—'?></td><td><?=$info['readable']?'Ja':'Nee'?></td></tr><?php endforeach;?></tbody></table><?php endif;?>
<p class="stats-note">Let op: gevonden en leesbaar betekent niet automatisch dat de databaseback-up volledig of herstelbaar is. De eerdere handmatig doorgegeven back-up was db_c27433_eendracht_test_2026-12-21_01-22.sql.gz.</p></section>
<h1>Technische status</h1>
<p class="stats-updated">Status opgehaald op <?=e(date('d/m/Y H:i:s'))?>.</p>
<?php endif;?>
<?php if($module==='pagina'):?>
<?php if(!array_intersect($me['roles']??[],['platform_admin','organization_admin','website_communication'])){http_response_code(403);exit('Niet toegestaan.');}?>
<h1>Websitepagina's & menu</h1><p class="page-intro">Beheer pagina-inhoud en bepaal waar pagina's in het hoofdmenu of een submenu verschijnen.</p>
<?php $pageEdit=isset($_GET['edit'])?one($db,'SELECT p.*,m.parent_label,m.label AS menu_label,m.sort_order,m.is_active AS menu_active FROM content_pages p LEFT JOIN content_menu_items m ON m.page_id=p.id AND m.organization_id=p.organization_id WHERE p.id=? AND p.organization_id=?',[(int)$_GET['edit'],$orgId]):null;?>
<section class="panel"><h2><?=$pageEdit?'Pagina bewerken':'Nieuwe pagina'?></h2><form method="post" enctype="multipart/form-data" class="grid"><input type="hidden" name="csrf" value="<?=e(csrf())?>"><input type="hidden" name="action" value="content_page_save"><input type="hidden" name="page_id" value="<?=$pageEdit?(int)$pageEdit['id']:0?>">
<label>Paginatitel<input name="title" maxlength="190" required value="<?=e($pageEdit['title']??'')?>"></label><label>URL-pad (zonder domein)<input name="slug" placeholder="vereniging/nieuwe-pagina" required value="<?=e($pageEdit['slug']??'')?>"></label><label>Subtitel / label<input name="eyebrow" value="<?=e($pageEdit['eyebrow']??'')?>"></label><label>Introductie<textarea name="intro" rows="3"><?=e($pageEdit['intro']??'')?></textarea></label><label>Fototag voor hoofdafbeelding<select name="image_tag"><option value="">Automatisch op basis van pagina-URL / Hoofdpagina als terugval</option><?php $pagePhotoTags=[];foreach(rows($db,"SELECT tags FROM content_media WHERE organization_id=? AND tags IS NOT NULL AND tags<>''",[$orgId]) as $tagRow){foreach(explode(',',(string)$tagRow['tags']) as $tagValue){$tagValue=trim($tagValue);if($tagValue!=='')$pagePhotoTags[$tagValue]=$tagValue;}}ksort($pagePhotoTags,SORT_NATURAL|SORT_FLAG_CASE);foreach($pagePhotoTags as $tagValue):?><option value="<?=e($tagValue)?>" <?=($pageEdit['image_tag']??'')===$tagValue?'selected':''?>><?=e($tagValue)?></option><?php endforeach;?></select><small>De website kiest een foto met deze tag. Als er geen tag of passende foto is, wordt een Hoofdpagina-foto gebruikt.</small></label><label>Pagina-inhoud<textarea name="body_text" rows="18" style="width:100%;font:inherit"><?=e($pageEdit['body_text']??'')?></textarea><small>Gebruik lege regels voor nieuwe alinea's. De tekst wordt veilig als platte tekst weergegeven.</small></label><label>Afbeelding uit mediabibliotheek<select name="media_id"><option value="0">Gebruik huidige / geen bibliotheekfoto</option><?php foreach(rows($db,'SELECT id,file_path,original_name FROM content_media WHERE organization_id=? ORDER BY created_at DESC',[$orgId]) as $media):?><option value="<?=$media['id']?>" <?=($pageEdit['image_url']??'')===$media['file_path']?'selected':''?>><?=e($media['original_name'])?></option><?php endforeach;?></select></label><label>Of direct een nieuwe foto toevoegen<input type="file" name="page_image" accept="image/jpeg,image/png,image/webp"><small>JPG, PNG of WebP · maximaal 12 MB · automatisch WebP (max. 3000 px).</small></label><label>Of externe afbeeldings-URL<input type="url" name="image_url" value="<?=e($pageEdit['image_url']??'')?>"></label><label>Alternatieve afbeeldingstekst<input name="image_alt" value="<?=e($pageEdit['image_alt']??'')?>"></label><label><input type="checkbox" name="is_published" value="1" <?=!$pageEdit||$pageEdit['is_published']?'checked':''?>> Gepubliceerd</label><hr><h3>Menu-instelling</h3><label>Hoofdmenu / bovenliggend menu-item<input name="parent_label" value="<?=e($pageEdit['parent_label']??'Vereniging')?>" placeholder="Vereniging"></label><label>Tekst in menu<input name="menu_label" value="<?=e($pageEdit['menu_label']??$pageEdit['title']??'')?>"></label><label>Volgorde in submenu<input type="number" name="sort_order" value="<?=e((string)($pageEdit['sort_order']??10))?>"></label><label><input type="checkbox" name="menu_active" value="1" <?=!$pageEdit||($pageEdit['menu_active']??0)?'checked':''?>> Tonen in menu</label><button>Pagina en menu opslaan</button></form></section>
<section class="panel"><h2>Bestaande pagina's</h2><table><tr><th>Pagina</th><th>URL</th><th>Status</th><th>Menu</th><th></th></tr><?php foreach(rows($db,'SELECT p.*,m.parent_label,m.label AS menu_label,m.sort_order,m.is_active AS menu_active FROM content_pages p LEFT JOIN content_menu_items m ON m.page_id=p.id AND m.organization_id=p.organization_id WHERE p.organization_id=? ORDER BY p.title',[$orgId]) as $p):?><tr><td><?=e($p['title'])?></td><td>/<?=e($p['slug'])?></td><td><?=$p['is_published']?'Gepubliceerd':'Concept'?></td><td><?=e($p['parent_label']?($p['parent_label'].' → '.$p['menu_label'].' (#'.$p['sort_order'].')'):'Niet gekoppeld')?></td><td><a href="/beheer?module=pagina&edit=<?=$p['id']?>">Bewerken</a></td></tr><?php endforeach;?></table></section>
<?php elseif($module==='formulieren'):?>
<?php if(!array_intersect($me['roles']??[],['platform_admin','organization_admin','website_communication'])){http_response_code(403);exit('Niet toegestaan.');}?>
<h1>Formulieren</h1><p class="page-intro">Beheer de bestemmingsadressen en Cloudflare-beveiliging en volg nieuwe aanmeldingen.</p>
<?php
$formRows=rows($db,'SELECT * FROM public_form_settings WHERE organization_id=?',[$orgId]);$formSettings=[];foreach($formRows as $fr)$formSettings[$fr['form_code']]=$fr;
$labels=['contact'=>'Contactformulier','membership'=>'Nieuw lid','volunteer'=>'Vrijwilliger','club100'=>'Club van 100','sponsor'=>'Sponsor'];
$defaults=['contact'=>'info@eendrachtafferden.nl','membership'=>'info@eendrachtafferden.nl','volunteer'=>'info@eendrachtafferden.nl','club100'=>'info@eendrachtafferden.nl','sponsor'=>'info@eendrachtafferden.nl'];
$tab=(string)($_GET['tab']??'instellingen');$selectedForm=(string)($_GET['form']??'');if(!array_key_exists($selectedForm,$labels))$selectedForm='';
?>
<?php if($tab==='aanmeldingen'):?>
<p><a class="button-secondary" href="/beheer?module=formulieren">&larr; Terug naar formulieren</a></p>
<section class="panel"><h2><?= $selectedForm!=='' ? 'Ingezonden formulieren: '.e($labels[$selectedForm]) : 'Alle ingezonden formulieren' ?></h2>
<?php if($selectedForm!==''):?><p><a href="/beheer?module=formulieren&tab=aanmeldingen">Bekijk alle ingezonden formulieren</a></p><?php endif;?>
<table><tr><th>Datum</th><th>Type</th><th>Naam</th><th>Contact</th><th>Details</th><th>Status</th></tr>
<?php foreach(rows($db,$selectedForm!==''?'SELECT * FROM public_form_submissions WHERE organization_id=? AND form_code=? ORDER BY created_at DESC LIMIT 300':'SELECT * FROM public_form_submissions WHERE organization_id=? ORDER BY created_at DESC LIMIT 300',$selectedForm!==''?[$orgId,$selectedForm]:[$orgId]) as $submission):?>
<tr><td><?=e(date('d/m/Y H:i',strtotime($submission['created_at'])))?></td><td><?=e($labels[$submission['form_code']]??$submission['form_code'])?></td><td><?=e($submission['name'])?></td><td><?=e($submission['email'])?><br><?=e($submission['phone']??'')?></td><td><?php if($submission['instrument']):?>Instrument: <?=e($submission['instrument'])?><br><?php endif;?><?php if($submission['volunteer_interest']):?>Inzet: <?=e($submission['volunteer_interest'])?><br><?php endif;?><?php if($submission['sponsorship_type']):?>Type: <?=e($submission['sponsorship_type'])?><br><?php endif;?><?php if($submission['sponsor_for']):?>Bestemming: <?=e($submission['sponsor_for'])?><br><?php endif;?><?php if($submission['sponsor_logo_path']):?><a href="<?=e($submission['sponsor_logo_path'])?>" target="_blank">Logo bekijken</a><br><?php endif;?><?=nl2br(e($submission['message']??''))?></td><td><form method="post"><input type="hidden" name="csrf" value="<?=e(csrf())?>"><input type="hidden" name="action" value="public_form_submission_status"><input type="hidden" name="submission_id" value="<?=$submission['id']?>"><select name="status"><option value="new" <?=$submission['status']==='new'?'selected':''?>>Nieuw</option><option value="in_progress" <?=$submission['status']==='in_progress'?'selected':''?>>In behandeling</option><option value="handled" <?=$submission['status']==='handled'?'selected':''?>>Afgehandeld</option><option value="archived" <?=$submission['status']==='archived'?'selected':''?>>Gearchiveerd</option></select><button>Opslaan</button></form></td></tr>
<?php endforeach;?></table></section>
<?php else:?>
<p><a class="button-primary" href="/beheer?module=formulieren&tab=aanmeldingen">Ingezonden formulieren</a></p>
<section class="panel"><h2>Bestemmingsadressen per formulier</h2><p>Stel per formulier in waar inzendingen naartoe worden gemaild. Via de knop bij elk formulier bekijk je direct de bijbehorende inzendingen. Leeg laten betekent terugvallen op het standaardadres <strong>info@eendrachtafferden.nl</strong>.</p>
<form method="post"><input type="hidden" name="csrf" value="<?=e(csrf())?>"><input type="hidden" name="action" value="public_form_settings_save">
<div class="form-setting-grid">
<?php foreach($labels as $code=>$label):?><div class="form-setting-card"><h3><?=e($label)?></h3><label>Bestemmingsmailadres<input type="email" name="destination_email[<?=$code?>]" value="<?=e($formSettings[$code]['destination_email']??$defaults[$code])?>" placeholder="info@eendrachtafferden.nl"></label><a class="button-secondary" href="/beheer?module=formulieren&tab=aanmeldingen&form=<?=e($code)?>">Bekijk inzendingen</a></div><?php endforeach;?>
</div>
<hr><h2>Cloudflare Turnstile</h2><p>Deze beveiliging wordt gebruikt voor alle openbare formulieren. Maak in Cloudflare een Managed-widget aan voor de domeinen waarop de website draait.</p>
<label>Turnstile Site Key<input name="turnstile_site_key" value="<?=e($formSettings['contact']['turnstile_site_key']??'')?>"></label>
<label>Turnstile Secret Key<input type="password" name="turnstile_secret_key" autocomplete="new-password" placeholder="Leeg laten om de huidige sleutel te behouden"></label>
<small>De geheime sleutel wordt versleuteld opgeslagen. Laat het veld leeg om de huidige sleutel te behouden.</small><button>Instellingen opslaan</button></form></section>
<?php endif;?>
<?php elseif($module==='sponsoren'):?>
<?php if(!array_intersect($me['roles']??[],['platform_admin','organization_admin','website_communication'])){http_response_code(403);exit('Niet toegestaan.');}?>
<h1>Hoofdsponsoren beheren</h1><p class="page-intro">De hoofdsponsors worden met hun logo op de hoofdpagina van de website weergegeven. Voeg hier sponsorlogo’s toe, pas gegevens aan of verwijder een hoofdsponsor. Logo’s worden veilig als WebP opgeslagen.</p>
<?php $sponsorEdit=isset($_GET['edit'])?one($db,'SELECT * FROM content_sponsors WHERE id=? AND organization_id=?',[(int)$_GET['edit'],$orgId]):null;?>
<section class="panel"><h2><?=$sponsorEdit?'Sponsor bewerken':'Nieuwe sponsor toevoegen'?></h2><form method="post" enctype="multipart/form-data" class="grid"><input type="hidden" name="csrf" value="<?=e(csrf())?>"><input type="hidden" name="action" value="sponsor_save"><input type="hidden" name="sponsor_id" value="<?=$sponsorEdit?(int)$sponsorEdit['id']:0?>"><input type="hidden" name="existing_logo" value="<?=e($sponsorEdit['logo_path']??'')?>"><label>Naam sponsor<input name="name" required maxlength="190" value="<?=e($sponsorEdit['name']??'')?>"></label><label>Website (optioneel)<input type="url" name="website_url" value="<?=e($sponsorEdit['website_url']??'')?>" placeholder="https://..."></label><label>Logo uit mediabibliotheek<select name="media_id"><option value="0">Gebruik bestaand logo / upload hieronder</option><?php foreach(rows($db,"SELECT id,file_path,original_name FROM content_media WHERE organization_id=? AND (FIND_IN_SET('Logo sponsor',REPLACE(tags,' ',''))>0 OR FIND_IN_SET('logo',REPLACE(tags,' ',''))>0) ORDER BY created_at DESC",[$orgId]) as $media):?><option value="<?=$media['id']?>"><?=e($media['original_name'])?></option><?php endforeach;?></select></label><label>Of logo uploaden (optioneel)<input type="file" name="logo_file" accept="image/jpeg,image/png,image/webp"><small>JPG, PNG of WebP · maximaal 12 MB. Selecteer een logo uit de mediabibliotheek óf upload een bestand. Een upload is niet verplicht als je een bestaand logo kiest.</small></label><label>Alternatieve tekst<input name="image_alt" value="<?=e($sponsorEdit['image_alt']??'')?>"></label><label>Volgorde<input type="number" name="sort_order" value="<?=e((string)($sponsorEdit['sort_order']??10))?>"></label><button>Sponsor opslaan</button><?php if($sponsorEdit):?><a class="button-secondary" href="/beheer?module=sponsoren">Annuleren</a><?php endif;?></form></section>
<section class="panel"><h2>Hoofdsponsoren</h2><div class="media-grid"><?php foreach(rows($db,'SELECT * FROM content_sponsors WHERE organization_id=? ORDER BY sort_order,name',[$orgId]) as $sponsor):?><article class="media-card"><img src="<?=e($sponsor['logo_path'])?>" alt="<?=e($sponsor['image_alt']?:$sponsor['name'])?>" loading="lazy"><strong><?=e($sponsor['name'])?></strong><small><?=e($sponsor['website_url']??'Geen website ingesteld')?></small><a href="/beheer?module=sponsoren&edit=<?=$sponsor['id']?>">Bewerken</a><form method="post" onsubmit="return confirm('Deze sponsor van de website verwijderen?')"><input type="hidden" name="csrf" value="<?=e(csrf())?>"><input type="hidden" name="action" value="sponsor_delete"><input type="hidden" name="sponsor_id" value="<?=$sponsor['id']?>"><button class="button-secondary">Verwijderen</button></form></article><?php endforeach;?></div></section>
<?php elseif($module==='media'):?>
<?php if(!array_intersect($me['roles']??[],['platform_admin','organization_admin','website_communication'])){http_response_code(403);exit('Niet toegestaan.');}?>
<?php
// Normaliseer bestaande logotags direct, zonder schemawijziging of migratie.
foreach(rows($db,'SELECT id,tags FROM content_media WHERE organization_id=? AND tags IS NOT NULL AND tags<>""',[$orgId]) as $tagCleanupRow){
 $cleanTags=[];
 foreach(array_filter(array_map('trim',explode(',',(string)$tagCleanupRow['tags']))) as $cleanTag){
  if(in_array(mb_strtolower($cleanTag),['logo','logo sponsor'],true))$cleanTag='Logo sponsor';
  if(!in_array($cleanTag,$cleanTags,true))$cleanTags[]=$cleanTag;
 }
 $cleanTagString=implode(',',$cleanTags);
 if($cleanTagString!==(string)$tagCleanupRow['tags'])$db->prepare('UPDATE content_media SET tags=? WHERE id=? AND organization_id=?')->execute([$cleanTagString,(int)$tagCleanupRow['id'],$orgId]);
}
?>
<h1>Mediabibliotheek</h1><p class="page-intro">Beheer foto's en YouTube-video's op één plek. De tag Hoofdpagina bepaalt welke media in de homepagegalerij verschijnen.</p>
<section class="panel"><h2>YouTube-video toevoegen</h2><form method="post" class="grid"><input type="hidden" name="csrf" value="<?=e(csrf())?>"><input type="hidden" name="action" value="content_video_add"><label>YouTube-link<input type="url" name="video_url" placeholder="https://youtu.be/..." required></label><label>Titel (optioneel)<input type="text" name="video_title" maxlength="190"></label><button>Video toevoegen</button></form><p>Video's blijven op YouTube staan en worden op de website in een ingebouwde speler afgespeeld.</p></section>
<section class="panel"><h2>Nieuwe foto uploaden</h2><form method="post" enctype="multipart/form-data" class="grid"><input type="hidden" name="csrf" value="<?=e(csrf())?>"><input type="hidden" name="action" value="content_image_upload"><label>Afbeelding<input type="file" name="image_file" accept="image/jpeg,image/png,image/webp" required><small>JPG, PNG of WebP · maximaal 12 MB · max. 3000 px aan de langste zijde.</small></label><button>Uploaden en converteren naar WebP</button></form></section>
<?php
$mediaDeletePreview=null;$mediaDeleteRefs=[];
if(isset($_GET['delete_check'],$_SESSION['media_delete_preview_id'])){
 $mediaDeletePreview=one($db,'SELECT id,file_path,mime_type,original_name,title FROM content_media WHERE id=? AND organization_id=?',[(int)$_SESSION['media_delete_preview_id'],$orgId]);
 if($mediaDeletePreview){
  $p=(string)$mediaDeletePreview['file_path'];
  foreach([
   'CMS-pagina’s'=>['sql'=>'SELECT title AS label,slug AS detail FROM content_pages WHERE organization_id=? AND (image_url=? OR body_text LIKE ?)','params'=>[$orgId,$p,'%'.$p.'%']],
   'Sponsorlogo’s'=>['sql'=>'SELECT name AS label,website_url AS detail FROM content_sponsors WHERE organization_id=? AND logo_path=?','params'=>[$orgId,$p]],
   'Agenda-items'=>['sql'=>'SELECT title AS label,event_date AS detail FROM agenda_events WHERE organization_id=? AND photo_path=?','params'=>[$orgId,$p]]
  ] as $kind=>$spec){foreach(rows($db,$spec['sql'],$spec['params']) as $ref)$mediaDeleteRefs[]=['kind'=>$kind,'label'=>$ref['label'],'detail'=>$ref['detail']??''];}
  $needle=basename($p);$root=dirname(__DIR__);$it=new RecursiveIteratorIterator(new RecursiveDirectoryIterator($root,FilesystemIterator::SKIP_DOTS));
  foreach($it as $file){if(!$file->isFile()||$file->getSize()>2000000)continue;$ext=strtolower($file->getExtension());if(!in_array($ext,['php','html','css','js','json','xml','txt'],true))continue;if(str_contains($file->getPathname(),DIRECTORY_SEPARATOR.'uploads'.DIRECTORY_SEPARATOR))continue;$contents=@file_get_contents($file->getPathname());if($contents!==false&&str_contains($contents,$needle))$mediaDeleteRefs[]=['kind'=>'Vaste verwijzing in websitebestanden','label'=>str_replace($root.'/','',$file->getPathname()),'detail'=>'Bestand bevat de bestandsnaam'];}
 }
}
?>
<?php $defaultMediaTags=['Hoofdpagina','Maestro','Dinnershow','Eendracht L!VE','Opleiding','Carnaval','Koningsdag','Sinterklaas','Kerst','Concert en Concours','Fanfare','DCAP','Oafersweekend','Logo sponsor','Overige'];$mediaTagOptions=$defaultMediaTags;foreach(rows($db,'SELECT tags FROM content_media WHERE organization_id=? AND tags IS NOT NULL AND tags<>""',[$orgId]) as $tagRow){foreach(array_filter(array_map('trim',explode(',',(string)$tagRow['tags']))) as $existingTag){$existingTag=in_array(mb_strtolower($existingTag),['logo','logo sponsor'],true)?'Logo sponsor':(mb_strtolower($existingTag)==='jeugd en opleiding'?'Opleiding':$existingTag);if(!in_array($existingTag,$mediaTagOptions,true))$mediaTagOptions[]=$existingTag;}}sort($mediaTagOptions,SORT_NATURAL|SORT_FLAG_CASE);?>
<?php if($mediaDeletePreview):?><dialog class="media-delete-dialog" open aria-labelledby="media-delete-preview-title"><div class="media-delete-dialog-content"><h2 id="media-delete-preview-title">Controle vóór verwijderen</h2><p>De controle is uitgevoerd. Bekijk de gevonden verwijzingen voordat je definitief verwijdert:</p><p><strong><?=e($mediaDeletePreview['title']?:$mediaDeletePreview['original_name'])?></strong><br><code><?=e($mediaDeletePreview['file_path'])?></code></p><?php if(($mediaDeletePreview['mime_type']??'')==='video/youtube'):$previewVideoId=(string)$mediaDeletePreview['original_name'];?><img src="<?=e('https://img.youtube.com/vi/'.$previewVideoId.'/hqdefault.jpg')?>" alt="<?=e($mediaDeletePreview['title']?:$mediaDeletePreview['original_name'])?>" class="media-delete-preview-image"><?php else:?><img src="<?=e($mediaDeletePreview['file_path'])?>" alt="<?=e($mediaDeletePreview['title']?:$mediaDeletePreview['original_name'])?>" class="media-delete-preview-image"><?php endif;?>
<?php if($mediaDeleteRefs):?><h3>Gevonden verwijzingen</h3><p>Deze media wordt op de volgende plekken gebruikt. Na verwijderen kan de afbeelding of video daar niet meer zichtbaar zijn.</p><ul><?php foreach($mediaDeleteRefs as $ref):?><li><strong><?=e($ref['kind'])?>:</strong> <?=e($ref['label'])?><?=!empty($ref['detail'])?' — '.e((string)$ref['detail']):''?></li><?php endforeach;?></ul><?php else:?><p>Er zijn geen verwijzingen gevonden in CMS-pagina’s, sponsorlogo’s, agenda-items of vaste websitebestanden.</p><?php endif;?>
<div class="media-delete-dialog-actions"><form method="post" class="inline"><input type="hidden" name="csrf" value="<?=e(csrf())?>"><input type="hidden" name="media_id" value="<?=$mediaDeletePreview['id']?>"><button class="button-danger" name="action" value="content_media_delete_confirm">Definitief verwijderen</button></form><a class="button-secondary" href="/beheer?module=media">Annuleren</a></div></div></dialog><?php endif;?>
<section class="panel"><h2>Beschikbare media</h2><p>Beheer titels en tags. Voeg de tag Hoofdpagina toe om een foto of video op de homepage te tonen.</p><div class="media-grid"><?php foreach(rows($db,'SELECT * FROM content_media WHERE organization_id=? ORDER BY created_at DESC',[$orgId]) as $media):?><?php $selectedMediaTags=array_values(array_filter(array_map(static function($tag){$tag=trim($tag);return in_array(mb_strtolower($tag),['logo','logo sponsor'],true)?'Logo sponsor':$tag;},explode(',',(string)($media['tags']??'')))));?><article class="media-card"><?php $isVideoMedia=($media['mime_type']??'')==='video/youtube';$mediaVideoId=$isVideoMedia?(string)$media['original_name']:'';?><img src="<?=e($isVideoMedia?'https://img.youtube.com/vi/'.$mediaVideoId.'/hqdefault.jpg':$media['file_path'])?>" alt="<?=e($media['title']??$media['original_name'])?>" loading="lazy"><?php if($selectedMediaTags):?><div class="media-selected-tags"><?php foreach($selectedMediaTags as $selectedTag):?><span><?=e($selectedTag)?></span><?php endforeach;?></div><?php else:?><small class="media-no-tags">Nog geen tags geselecteerd</small><?php endif;?><small><?=e($media['width'].' × '.$media['height'])?> px · <?=number_format((int)$media['file_size']/1024,0,',','.')?> KB · WebP</small><form method="post" class="media-meta-form"><input type="hidden" name="csrf" value="<?=e(csrf())?>"><input type="hidden" name="action" value="content_media_update"><input type="hidden" name="media_id" value="<?=$media['id']?>"><label>Titel (optioneel)<input type="text" name="photo_title" maxlength="190" value="<?=e($media['title']??'')?>" placeholder="Bijvoorbeeld: Eendracht L!VE 2026"></label><details class="media-tag-dropdown"><summary>Thema-tags beheren <span><?=count($selectedMediaTags)?> geselecteerd</span></summary><div class="media-tag-dropdown-content"><div class="media-tag-options"><?php foreach($mediaTagOptions as $tag):?><label><input type="checkbox" name="tags[]" value="<?=e($tag)?>" <?=in_array($tag,$selectedMediaTags,true)?'checked':''?>> <?=e($tag)?></label><?php endforeach;?></div><div class="media-new-tag"><label>Nieuwe tag toevoegen<input type="text" name="new_tag" maxlength="60" placeholder="Typ een nieuwe tag"></label><small>De nieuwe tag wordt bij opslaan aan deze foto toegevoegd en daarna ook bij andere foto's beschikbaar.</small></div></div></details><button>Media opslaan</button></form><input readonly value="<?=e($media['file_path'])?>" onclick="this.select()"><a href="/beheer?module=pagina">Gebruiken in een pagina</a><form method="post" class="media-delete-form"><input type="hidden" name="csrf" value="<?=e(csrf())?>"><input type="hidden" name="media_id" value="<?=$media['id']?>"><button class="button-danger" name="action" value="content_media_delete_preview">Media verwijderen</button></form></article><?php endforeach;?></div></section>
<?php elseif($module==='agenda'):?><?php $canManageAgenda=(bool)array_intersect($me['roles']??[],['platform_admin','organization_admin','board']);?>
<h1>Agendabeheer</h1><p class="page-intro">Beheer publieke evenementen en besloten verenigingsactiviteiten. Besloten informatie wordt niet op de publieke website getoond.</p>
<?php $editing=isset($_GET['edit'])?one($db,'SELECT * FROM agenda_events WHERE id=? AND organization_id=?',[(int)$_GET['edit'],$orgId]):null;$eventRows=rows($db,'SELECT * FROM agenda_events WHERE organization_id=? ORDER BY event_date DESC,start_time DESC',[$orgId]);$groups=['fanfare'=>'Fanfare','slagwerk'=>'Slagwerk','leerlingen'=>'Leerlingen','bestuur'=>'Bestuur'];$parts=$editing?json_decode((string)$editing['parts_json'],true)?:[]:[];$audience=$editing?json_decode((string)$editing['audience_groups_json'],true)?:[]:[];?>
<?php if($canManageAgenda):?><section class="panel"><h2><?=$editing?'Agenda-item bewerken':'Nieuw agenda-item'?></h2><form method="post" enctype="multipart/form-data" class="agenda-form"><input type="hidden" name="csrf" value="<?=e(csrf())?>"><input type="hidden" name="action" value="agenda_save"><input type="hidden" name="event_id" value="<?=$editing?(int)$editing['id']:0?>">
<div class="grid"><label>Titel<input name="title" required maxlength="190" value="<?=e($editing['title']??'')?>"></label><label>Datum<input type="date" name="event_date" required value="<?=e($editing['event_date']??'')?>"></label><label>Aanvangstijd<input type="time" name="start_time" value="<?=e($editing['start_time']??'')?>"></label><label>Zaal open<input type="time" name="doors_open_time" value="<?=e($editing['doors_open_time']??'')?>"></label><label>Eindtijd<input type="time" name="end_time" value="<?=e($editing['end_time']??'')?>"></label><label>Locatie / zaal<input name="venue_name" value="<?=e($editing['venue_name']??'')?>"></label><label>Stad / dorp<input name="city" value="<?=e($editing['city']??'Afferden')?>"></label><label>Adres<input name="address" value="<?=e($editing['address']??'')?>"></label></div>
<div class="agenda-fieldset"><strong>Onderdelen die meedoen</strong><div class="agenda-checks"><?php foreach($groups as $k=>$v):?><label><input type="checkbox" name="parts[]" value="<?=$k?>" <?=in_array($k,$parts,true)?'checked':''?>> <?=$v?></label><?php endforeach;?></div></div>
<div class="grid"><label>Ticketlink<input type="url" name="ticket_url" value="<?=e($editing['ticket_url']??'')?>" placeholder="https://..."></label><label>Toegang / ticketstatus<input name="ticket_status" value="<?=e($editing['ticket_status']??'')?>" placeholder="Gratis toegang / € 12,50 / uitverkocht"></label></div>
<label>Omschrijving<textarea name="description" rows="4"><?=e($editing['description']??'')?></textarea></label>
<div class="grid"><label>Foto (JPG, PNG, WebP · max. 8 MB)<input type="file" name="photo" accept="image/jpeg,image/png,image/webp"></label><label>Bijlagen (PDF, CSV, TXT, DOCX, XLSX · max. 20 MB per bestand)<input type="file" name="attachments[]" multiple></label></div>
<div class="agenda-fieldset"><strong>Zichtbaarheid</strong><label class="agenda-inline"><input type="radio" name="visibility" value="public" <?=(!$editing||$editing['visibility']==='public')?'checked':''?>> Publiek</label><label class="agenda-inline"><input type="radio" name="visibility" value="private" <?=($editing&&$editing['visibility']==='private')?'checked':''?>> Besloten</label><div class="agenda-checks"><?php foreach($groups as $k=>$v):?><label><input type="checkbox" name="audience_groups[]" value="<?=$k?>" <?=in_array($k,$audience,true)?'checked':''?>> <?=$v?></label><?php endforeach;?></div></div>
<label>Meer info (afgeschermd)<textarea name="private_info" rows="4"><?=e($editing['private_info']??'')?></textarea></label>
<label>Programma / setlist<textarea name="program_text" rows="6" placeholder="Onderdeel | Muziekstuk | Componist"><?=e($editing['program_text']??'')?></textarea></label>
<?php if($editing):?><div class="agenda-fieldset"><strong>Bijlagen</strong><?php foreach(rows($db,'SELECT id,original_name FROM agenda_event_files WHERE event_id=? AND organization_id=? ORDER BY created_at',[$editing['id'],$orgId]) as $file):?><p><a href="/beheer?agenda_file=<?=$file['id']?>"><?=e($file['original_name'])?></a></p><?php endforeach;?></div><?php endif;?>
<label class="agenda-inline"><input type="checkbox" name="is_published" value="1" <?=(!$editing||$editing['is_published'])?'checked':''?>> Gepubliceerd</label><div class="agenda-actions"><button>Opslaan</button><?php if($editing):?><a class="button-secondary" href="/beheer?module=agenda">Annuleren</a><?php endif;?></div></form><?php if($editing):?><form method="post" enctype="multipart/form-data" class="agenda-csv-import"><input type="hidden" name="csrf" value="<?=e(csrf())?>"><input type="hidden" name="action" value="agenda_import"><input type="hidden" name="event_id" value="<?=$editing['id']?>"><label>Programma / setlist CSV<input type="file" name="program_csv" accept=".csv" required></label><button>CSV importeren</button></form><?php endif;?></section><?php endif;?>
<?php $allAgenda=rows($db,'SELECT * FROM agenda_events WHERE organization_id=? ORDER BY event_date DESC,start_time DESC',[$orgId]);$groupRoles=['fanfare'=>['fanfare','conductor','music_manager'],'slagwerk'=>['slagwerk','conductor','music_manager'],'leerlingen'=>['teacher','student'],'bestuur'=>['board','organization_admin','platform_admin']];$eventRows=[];foreach($allAgenda as $item){$aud=json_decode((string)$item['audience_groups_json'],true)?:[];$allowed=$canManageAgenda||$item['visibility']==='public';$canSeePrivate=$canManageAgenda;foreach($aud as $g){if(array_intersect($me['roles']??[],$groupRoles[$g]??[])){$allowed=true;$canSeePrivate=true;}}$item['_can_see_private']=$canSeePrivate;if($allowed)$eventRows[]=$item;}?>
<section class="panel"><h2>Agenda-items</h2><div class="agenda-table-wrap"><table><thead><tr><th>Datum</th><th>Titel</th><th>Locatie</th><th>Zichtbaarheid</th><th>Status</th><th></th></tr></thead><tbody><?php foreach($eventRows as $ev):?><tr><td><?=e(date('d/m/Y',strtotime($ev['event_date'])))?></td><td><strong><?=e($ev['title'])?></strong></td><td><?=e(trim(($ev['venue_name']??'').' '.($ev['city']??'')))?></td><td><?=$ev['visibility']==='public'?'Publiek':'Besloten'?></td><td><?=$ev['is_published']?'Gepubliceerd':'Concept'?><?php if($ev['_can_see_private']&&$ev['private_info']):?><br><small><?=nl2br(e($ev['private_info']))?></small><?php endif;?><?php if($ev['_can_see_private']&&$ev['program_text']):?><br><details><summary>Programma / setlist</summary><pre><?=e($ev['program_text'])?></pre></details><?php endif;?></td><td><?php if($canManageAgenda):?><a href="/beheer?module=agenda&edit=<?=$ev['id']?>">Bewerken</a><form method="post" class="agenda-delete" onsubmit="return confirm('Agenda-item verwijderen?')"><input type="hidden" name="csrf" value="<?=e(csrf())?>"><input type="hidden" name="action" value="agenda_delete"><input type="hidden" name="event_id" value="<?=$ev['id']?>"><button class="button-danger">Verwijderen</button></form><?php endif;?></td></tr><?php endforeach;?></tbody></table></div></section>
<?php elseif($module==='sfeer'):?>
<?php if(!array_intersect($me['roles']??[],['platform_admin','organization_admin','website_communication'])){http_response_code(403);exit('Niet toegestaan.');}?>
<?php $seasonal=one($db,'SELECT * FROM seasonal_atmosphere_settings WHERE organization_id=?',[$orgId])??['theme'=>'none','is_enabled'=>0,'starts_at'=>null,'ends_at'=>null];?>
<h1>Seizoenssfeer</h1><p class="page-intro">Kies een sfeer en schakel deze direct in of plan een periode. De website schakelt buiten de periode automatisch terug.</p>
<section class="panel"><form method="post" class="form-grid"><input type="hidden" name="csrf" value="<?=e(csrf())?>"><input type="hidden" name="action" value="seasonal_atmosphere_save">
<label class="form-full">Sfeer<select name="seasonal_theme"><option value="none" <?=$seasonal['theme']==='none'?'selected':''?>>Geen</option><option value="christmas" <?=$seasonal['theme']==='christmas'?'selected':''?>>Kerst</option><option value="carnival" <?=$seasonal['theme']==='carnival'?'selected':''?>>Carnaval</option><option value="summer" <?=$seasonal['theme']==='summer'?'selected':''?>>Zomer</option></select></label>
<label class="form-full"><input type="checkbox" name="seasonal_enabled" value="1" <?=$seasonal['is_enabled']?'checked':''?>> Sfeer inschakelen</label>
<label>Begint op<input type="datetime-local" name="seasonal_start" value="<?=$seasonal['starts_at']?e(date('Y-m-d\\TH:i',strtotime($seasonal['starts_at']))):''?>"></label>
<label>Eindigt op<input type="datetime-local" name="seasonal_end" value="<?=$seasonal['ends_at']?e(date('Y-m-d\\TH:i',strtotime($seasonal['ends_at']))):''?>"></label>
<div class="form-full"><button type="submit">Instellingen opslaan</button></div></form></section>
<?php elseif($module==='techniek'):?><?php if(!array_intersect($me['roles']??[],['platform_admin','organization_admin','website_communication'])){http_response_code(403);exit('Geen toegang.');}?>
<h1>Website-wiki</h1><p class="page-intro">Gebruikershandleiding voor het dagelijks beheer van Eendracht Digitaal. Eerst het gebruik van de website en administratie; daarna een apart technisch deel.</p>
<div class="wiki-layout"><aside class="wiki-toc panel"><strong>Gebruikersdeel</strong>
<a href="#gebruik-start">1. Inloggen & navigeren</a><a href="#gebruik-pagina">2. Pagina's & menu</a><a href="#gebruik-media">3. Mediabibliotheek</a><a href="#gebruik-formulieren">4. Formulieren</a><a href="#gebruik-nieuws">5. Facebook-nieuws</a><a href="#gebruik-sponsors">6. Sponsoren</a><a href="#gebruik-leden">7. Leden & accounts</a><a href="#gebruik-muziek">8. Bladmuziek</a><a href="#gebruik-agenda">9. Agenda</a><a href="#gebruik-verkoop">10. Verkoop & kaarten</a><a href="#gebruik-mail">11. E-mail</a><a href="#gebruik-rechten">12. Rollen</a><a href="#gebruik-vragen">13. Veelvoorkomende vragen</a>
<strong>Technisch deel</strong><a href="#tech-platform">14. Platformopbouw</a><a href="#tech-cms">15. CMS en vaste pagina's</a><a href="#tech-routes">16. Routes</a><a href="#tech-omgeving">17. Omgevingen & versies</a><a href="#tech-database">18. Database & migraties</a><a href="#tech-integraties">19. Integraties</a><a href="#tech-release">20. Releases</a><a href="#tech-security">21. Beveiliging</a><a href="#tech-docs">22. Documentatie</a><a href="#tech-backup">23. Back-up & herstel</a></aside><div class="wiki-content">
<section class="panel wiki-section" id="gebruik-start"><span class="eyebrow">GEBRUIKERSHANDLEIDING · 01</span><h2>Inloggen & navigeren</h2><p>Open <code>/beheer</code> en log in met je persoonlijke account. Je ziet alleen onderdelen waarvoor je rechten hebt. De navigatie is ingedeeld in Start, Vereniging beheer, Website & communicatie en Techniek.</p><p><strong>Mobiele navigatie:</strong> open het menu om de pagina-opties te bekijken. De socialmedia-iconen staan direct onder de laatste menuoptie, dus direct na de navigatielijst en niet onderaan het scherm.</p><div class="wiki-table-wrap"><table><thead><tr><th>Groep</th><th>Onderdeel</th><th>Gebruik</th></tr></thead><tbody><tr><td>Start</td><td>Dashboard</td><td>Startpunt van de beheeromgeving.</td></tr><tr><td>Vereniging beheer</td><td>Ledenadministratie</td><td>Leden, lidmaatschappen, accounts en rollen.</td></tr><tr><td>Vereniging beheer</td><td>Bladmuziekarchief</td><td>Muziekcatalogus en PDF-partituren.</td></tr><tr><td>Vereniging beheer</td><td>Verkoop & concertkaarten</td><td>Producten, evenementen, acties, bestellingen en betalingen.</td></tr><tr><td>Vereniging beheer</td><td>Agenda</td><td>Activiteiten, repetities en verenigingsagenda.</td></tr><tr><td>Website & communicatie</td><td>Pagina's & menu</td><td>CMS-pagina's en navigatie.</td></tr><tr><td>Website & communicatie</td><td>Formulieren</td><td>Bestemmingsadressen en inzendingen.</td></tr><tr><td>Website & communicatie</td><td>Mediabibliotheek</td><td>Foto's, video's, titels en tags.</td></tr><tr><td>Website & communicatie</td><td>Facebook-nieuws</td><td>Synchroniseren en berichten verbergen/tonen.</td></tr><tr><td>Website & communicatie</td><td>Sponsoren</td><td>Logo's, links en volgorde.</td></tr><tr><td>Techniek</td><td>Website-wiki, e-mailinstellingen, PHP-errorlog en status</td><td>Technisch beheer; rol Website beheer en communicatie of hoger.</td></tr></tbody></table></div><p>Gebruik 'Wachtwoord vergeten?' op het inlogscherm. Deel nooit wachtwoorden of persoonlijke uitnodigingslinks.</p></section>
<section class="panel wiki-section" id="gebruik-pagina"><span class="eyebrow">GEBRUIKERSHANDLEIDING · 02</span><h2>Pagina's & menu</h2><p>Via Website & communicatie → Pagina's & menu kun je CMS-pagina's toevoegen en bewerken. Beheer titel, URL-pad, subtitel, introductie, hoofdtekst, afbeelding, alternatieve tekst, publicatiestatus en menu-instelling.</p><ul><li>Gebruik een uniek URL-pad zonder domeinnaam.</li><li>Kies een foto uit de bibliotheek, upload een foto of gebruik een externe URL.</li><li>Stel bovenliggende menugroep, menutekst en volgorde in.</li><li>Publiceer de pagina en schakel desgewenst de menuvermelding in.</li></ul><p>Een gepubliceerde pagina hoeft niet in het menu te staan. Sommige onderdelen zijn vaste pagina's in de programmatuur; zie het technische deel.</p></section>
<section class="panel wiki-section" id="gebruik-media"><span class="eyebrow">GEBRUIKERSHANDLEIDING · 03</span><h2>Mediabibliotheek</h2><p>Upload JPG-, PNG- of WebP-foto's. Leg een titel en thema-tags vast en geef aan of de foto voor de homepage bedoeld is. Thema's omvatten Maestro, Dinnershow, Eendracht L!VE, Opleiding, Carnaval, Koningsdag, Sinterklaas, Kerst, Concert en Concours, Fanfare, DCAP, Oafersweekend en Overige.</p><p>De tag <strong>Hoofdpagina</strong> wordt gebruikt voor de homepagegalerij en als terugval voor pagina-afbeeldingen. Logo's, posters en te kleine afbeeldingen worden overgeslagen. YouTube-video's kunnen als media-items voor de homepagegalerij worden opgenomen.</p><p><strong>Mediabestand verwijderen:</strong> kies eerst de controle-/verwijderactie. De controle opent in een apart venster met preview en gevonden verwijzingen. Bevestig pas nadat je het juiste item hebt gecontroleerd. Na de actie verschijnt een apart resultaatvenster. Lees ook meldingen over gedeeltelijke verwijdering: het database-item kan zijn verwijderd terwijl het fysieke bestand niet kon worden opgeruimd. Verwijderen is definitief.</p></section>
<section class="panel wiki-section" id="gebruik-formulieren"><span class="eyebrow">GEBRUIKERSHANDLEIDING · 04</span><h2>Formulieren</h2><p>Op de formulierenpagina staat bovenaan de knop <strong>Ingezonden formulieren</strong> voor het totaaloverzicht. Daaronder heeft ieder formulier — Contactformulier, Nieuw lid, Vrijwilliger, Club van 100 en Sponsor — een eigen kaart. Pas op de kaart het bestemmingsmailadres aan en gebruik <strong>Bekijk inzendingen</strong> om direct de inzendingen van dat formulier te openen. Een leeg adres valt terug op <code>info@eendrachtafferden.nl</code>. In het inzendingenoverzicht kun je alle inzendingen bekijken of op formulier filteren; via de teruglink keer je terug naar het formulierenoverzicht. De status per inzending kan worden gewijzigd naar Nieuw, In behandeling, Afgehandeld of Gearchiveerd. De openbare formulieren gebruiken Cloudflare Turnstile; de geheime sleutel wordt beveiligd opgeslagen.</p></section>
<section class="panel wiki-section" id="gebruik-nieuws"><span class="eyebrow">GEBRUIKERSHANDLEIDING · 05</span><h2>Facebook-nieuws</h2><p>Bekijk de laatste synchronisatie en eventuele foutmelding, start handmatig een synchronisatie en verberg of toon berichten. De automatische synchronisatie loopt via een geplande servertaak. De koppeling gebruikt een Page Access Token dat is afgeleid van een Meta-systeemgebruiker die aan de app en Facebook-pagina is toegewezen. Bij storingen controleert technisch beheer de Facebook-configuratie en cronjob. Tokens blijven geheim en worden uitsluitend op de server opgeslagen.</p></section>
<section class="panel wiki-section" id="gebruik-sponsors"><span class="eyebrow">GEBRUIKERSHANDLEIDING · 06</span><h2>Sponsoren</h2><p>Voeg een sponsor toe met naam, optionele website en een logo uit de mediabibliotheek of een upload. Bewerk gegevens, wijzig de volgorde of verwijder een vermelding. Controleer de publieke sponsorpagina na opslaan.</p></section>
<section class="panel wiki-section" id="gebruik-leden"><span class="eyebrow">GEBRUIKERSHANDLEIDING · 07</span><h2>Ledenadministratie & accounts</h2><p>Beheer naam, contactgegevens, geboortedatum, instrument, lidnummer, status en startdatum. Leden kunnen handmatig of via CSV worden toegevoegd. Gebruik puntkomma's als scheidingsteken. De import matcht op lidnummer en anders op e-mailadres; controleer het bestand vooraf. Gebruik het zoekveld om een lid op naam, e-mailadres of lidnummer te vinden.</p><p>Rollen en autorisaties worden bij het wijzigen van een lid beheerd; het aparte blok voor rollen is vervallen. Bij het opslaan van een bestaand lid worden rollen direct bijgewerkt zonder uitnodiging. Bij een nieuw lid kunnen één of meer rollen worden geselecteerd; dan wordt voor het nieuwe account een activatie-uitnodiging verstuurd die 48 uur geldig is. Nieuw lid toevoegen en CSV-import/export staan achter uitklapbare knoppen. Ken alleen minimaal noodzakelijke rechten toe.</p></section>
<section class="panel wiki-section" id="gebruik-muziek"><span class="eyebrow">GEBRUIKERSHANDLEIDING · 08</span><h2>Bladmuziekarchief</h2><p>Registreer titel, type, componist, arrangeur, uitgever, orkest/sectie en notities. Catalogusgegevens kunnen via CSV worden geïmporteerd en geëxporteerd. Partituren worden als PDF geüpload (maximaal 25 MB) en veilig opgeslagen.</p></section>
<section class="panel wiki-section" id="gebruik-agenda"><span class="eyebrow">GEBRUIKERSHANDLEIDING · 09</span><h2>Agenda</h2><p>Beheer activiteiten en repetities. Agenda-items kunnen openbaar of besloten zijn en aan doelgroepen zoals Fanfare, Slagwerk, Leerlingen of Bestuur worden gekoppeld. Leg datum, tijd, locatie, omschrijving en bijlagen vast. Controleer doelgroep en publicatiestatus voor publicatie.</p></section>
<section class="panel wiki-section" id="gebruik-verkoop"><span class="eyebrow">GEBRUIKERSHANDLEIDING · 10</span><h2>Verkoop & concertkaarten</h2><ol><li>Maak producten aan met naam, omschrijving, prijs en eventuele voorraad.</li><li>Maak een concert/evenement met datum, tijd, locatie, ticketprijs en capaciteit, of een actie met gekoppelde producten.</li><li>Controleer voor een concert de openbare route <code>/kaarten?event=&lt;event_id&gt;</code>. Het algemene overzicht staat op <code>/kaarten</code>; acties staan op <code>/acties</code>.</li><li>Registreer bestellingen en betalingen.</li></ol><p><strong>Let op:</strong> betalingen worden handmatig geregistreerd. Ga niet uit van automatische betaalproviderverwerking of automatische ticketuitgifte.</p></section>
<section class="panel wiki-section" id="gebruik-mail"><span class="eyebrow">GEBRUIKERSHANDLEIDING · 11</span><h2>E-mailinstellingen</h2><p>Bevoegde beheerders stellen SMTP in en versturen een testmail. Na elke wijziging: opslaan, testmail versturen en ontvangst controleren. Wachtwoorden en tokens horen niet in documentatie of chat.</p></section>
<section class="panel wiki-section" id="gebruik-rechten"><span class="eyebrow">GEBRUIKERSHANDLEIDING · 12</span><h2>Rollen & rechten</h2><p><code>platform_admin</code> en <code>organization_admin</code> hebben volledig beheer inclusief roltoekenning. <code>board</code> heeft uitsluitend toegang tot Vereniging beheer. <code>website_communication</code> heeft toegang tot Website & communicatie en Techniek, maar niet tot Vereniging beheer of roltoekenning. <code>membership_admin</code> heeft uitsluitend toegang tot de ledenadministratie (aanmaken, wijzigen, importeren en exporteren). Overige leden- en doelgroeprollen hebben agenda-toegang. Rollen worden bij ieder verzoek opnieuw uit de database geladen. Na accountactivering wordt een eventueel eerder ingelogd beheeraccount in dezelfde browser uitgelogd. Een bestaand account wordt niet automatisch aan een ander ledenrecord gekoppeld.</p></section>
<section class="panel wiki-section" id="gebruik-vragen"><span class="eyebrow">GEBRUIKERSHANDLEIDING · 13</span><h2>Veelvoorkomende vragen</h2><ul><li><strong>Pagina ontbreekt in menu:</strong> controleer publicatie, bovenliggende groep, menutekst en menu-actief.</li><li><strong>Foto ontbreekt op homepage:</strong> controleer tag Hoofdpagina en homepage-selectie.</li><li><strong>Formuliermail komt niet aan:</strong> controleer bestemmingsadres en SMTP-test; kijk ook bij Aanmeldingen.</li><li><strong>Uitnodiging ontbreekt:</strong> controleer e-mailadres en SMTP.</li><li><strong>Bestelling lijkt niet betaald:</strong> controleer geregistreerde betalingen en ordertotaal.</li></ul></section>
<section class="panel wiki-section" id="tech-platform"><span class="eyebrow">TECHNISCH BEHEER · 14</span><h2>Platformopbouw</h2><p>De publieke site staat in <code>site/index.php</code>, beheer in <code>site/admin/index.php</code>, bootstrap in <code>site/app/bootstrap.php</code>, migraties in <code>site/database/migrations/</code> en mailhelper in <code>site/app/mailer.php</code>. CSS staat in <code>site/assets/css/</code>. De applicatie is server-rendered PHP en gebruikt PDO met MySQL/MariaDB.</p><p>De mobiele navigatie wordt gestyled in <code>site/assets/css/site.css</code>. De navigatie is op mobiel inhoudsgestuurd; <code>.mobile-nav-socials</code> volgt direct op de laatste menuoptie en gebruikt geen automatische flexmarge om naar de onderkant van het scherm te schuiven.</p></section>
<section class="panel wiki-section" id="tech-cms"><span class="eyebrow">TECHNISCH BEHEER · 15</span><h2>CMS en vaste pagina's</h2><p>CMS-inhoud staat in <code>content_pages</code>; menu-items in <code>content_menu_items</code>. Publieke routering, templates en bijzondere secties zijn deels rechtstreeks in <code>site/index.php</code> opgebouwd. De site gebruikt dus een gemengd model. CMS-records zijn via beheer aanpasbaar; vaste templates en interacties vragen een codewijziging en deployment.</p></section>
<section class="panel wiki-section" id="tech-routes"><span class="eyebrow">TECHNISCH BEHEER · 16</span><h2>Routes</h2><div class="wiki-table-wrap"><table><thead><tr><th>Route</th><th>Functie</th></tr></thead><tbody><tr><td><code>/</code></td><td>Publieke Eendracht-site</td></tr><tr><td><code>/opmaat</code></td><td>OPMAAT</td></tr><tr><td><code>/beheer?module=pagina</code></td><td>CMS</td></tr><tr><td><code>/beheer?module=formulieren</code></td><td>Formulieren</td></tr><tr><td><code>/beheer?module=media</code></td><td>Mediabibliotheek</td></tr><tr><td><code>/beheer?module=nieuws</code></td><td>Facebook-nieuws</td></tr><tr><td><code>/beheer?module=sponsoren</code></td><td>Sponsoren</td></tr><tr><td><code>/beheer?module=agenda</code></td><td>Agenda</td></tr><tr><td><code>/beheer?module=leden</code></td><td>Leden</td></tr><tr><td><code>/beheer?module=bladmuziek</code></td><td>Bladmuziek</td></tr><tr><td><code>/beheer?module=verkoop</code></td><td>Verkoop</td></tr><tr><td><code>/beheer?module=techniek</code></td><td>Wiki</td></tr><tr><td><code>/beheer/mailinstellingen</code></td><td>SMTP</td></tr><tr><td><code>/kaarten</code> en <code>/acties</code></td><td>Publiek bestellen</td></tr></tbody></table></div></section>
<section class="panel wiki-section" id="tech-omgeving"><span class="eyebrow">TECHNISCH BEHEER · 17</span><h2>Omgevingen & versies</h2><p><strong>TEST:</strong> <code>https://vb74.nl/eendracht/test/</code>, branch <code>develop</code>, eigen database. <strong>PRODUCTIE:</strong> <code>https://vb74.nl/eendracht/productie/</code>, eigen database en uitsluitend handmatige, beschermde vrijgave. De oude subdomeinen blijven voorlopig als terugvaloptie bestaan. CI configureert PHP 8.6 en Node.js 22; de werkelijke PHP-versie op hosting en MySQL/MariaDB- en Apache-versies moeten per omgeving worden geverifieerd. TEST wordt via GitHub Actions en expliciete FTPS op poort 21 gepubliceerd naar <code>web/eendracht/test</code>; PRODUCTIE gebruikt <code>web/eendracht/productie</code>. De FTPS-login start één niveau boven <code>web</code>.</p><p>De bootstrap selecteert <code>site/config/test.php</code> of <code>site/config/productie.php</code> op basis van het URL-pad <code>/eendracht/test</code> of <code>/eendracht/productie</code> (legacy-detectie voor de oude subdomeinen blijft beschikbaar). <code>app_url()</code> houdt interne links en redirects binnen de juiste subdirectory; <code>app_absolute_url()</code> doet dit ook voor volledige links in e-mailuitnodigingen en wachtwoordherstel. De HTML-uitvoercontrole verwerkt root-relatieve links, afbeeldingen en formulieracties, inclusief <code>formaction</code>. Beide omgevingen gebruiken afzonderlijke databases en sessiecookiepaden. De configuratiebestanden blijven uitsluitend op de server en buiten Git. Omgevingsvariabelen hebben voorrang. De TEST-smoketest gebruikt <code>TEST_BASE_URL</code> (standaard <code>https://vb74.nl/eendracht/test</code>); de productie-smoketest gebruikt optioneel <code>PROD_BASE_URL</code>.</p></section>
<section class="panel wiki-section" id="tech-database"><span class="eyebrow">TECHNISCH BEHEER · 18</span><h2>Database & migraties</h2><p>Migraties 001 t/m 024 staan onder <code>site/database/migrations/</code>. Ze omvatten basisstructuur, muziek, verkoop, accounts, mail, Facebook, agenda, CMS, media, verenigingspagina's, formulieren, homepagevideo's, seizoenssfeer en de rol Website beheer en communicatie. Migratie 021 maakt de tabel <code>seasonal_atmosphere_settings</code> aan; migratie 022 voegt de rol <code>website_communication</code> toe; migratie 023 voegt verkoopdeadlines, QR-betaalinstructies en afhaal-/bezorggegevens toe; migratie 024 voegt <code>events.image_path</code> toe voor actie- en evenementfoto's. Migraties 022, 023 en 024 zijn als geïmporteerd in TEST bevestigd. Migraties worden niet automatisch door deployment uitgevoerd. Migraties 016 en 017 zijn eerder als geïmporteerd in TEST bevestigd; controleer overige statussen rechtstreeks op de database voordat je ze uitvoert.</p><p><a href="https://github.com/veronvanbeuningen/vb74-web-development-platform/tree/develop/site/database/migrations" target="_blank" rel="noopener">SQL-migraties in GitHub</a> · <a href="https://github.com/veronvanbeuningen/vb74-web-development-platform/blob/develop/docs/technisch-overzicht.md" target="_blank" rel="noopener">Technisch overzicht</a></p></section>
<section class="panel wiki-section" id="tech-integraties"><span class="eyebrow">TECHNISCH BEHEER · 19</span><h2>Integraties</h2><ul><li>Facebook: Page ID, Page Access Token, cron-secret en optionele IP-allowlist in beschermde configuratie; zie <code>docs/facebook-news.md</code>.</li><li>Formulieren: Cloudflare Turnstile.</li><li>Media: PHP GD met WebP-ondersteuning en schrijfbare uploadmap.</li><li>Mail: eigen SMTP-helper met TLS; controleer mailconfiguratie na rotatie van databasegeheimen.</li><li>Partituren: <code>site/storage/music</code>, afgeschermd en via beheer aangeboden.</li></ul></section>
<section class="panel wiki-section" id="tech-release"><span class="eyebrow">TECHNISCH BEHEER · 20</span><h2>Releases</h2><ol><li>Werk in een feature- of fix-branch en open een PR naar <code>develop</code>.</li><li>Na merge voert GitHub Actions checks uit en publiceert het TEST-artifact via FTPS.</li><li>Controleer de workflow op completed/success en test de gewijzigde functionaliteit op TEST.</li><li>Voer vereiste SQL-migraties afzonderlijk uit; deployment voert ze niet automatisch uit.</li><li>Productie wordt alleen via de aparte handmatige beschermde workflow vrijgegeven.</li></ol></section>
<section class="panel wiki-section" id="tech-security"><span class="eyebrow">TECHNISCH BEHEER · 21</span><h2>Beveiliging</h2><ul><li>Rolgebaseerde autorisatie, sessiebeveiliging en CSRF-controle.</li><li>Wachtwoorden gehasht; uitnodigings- en reset-tokens gehasht en tijdelijk geldig.</li><li>SMTP-geheimen versleuteld opgeslagen.</li><li>Uploads gevalideerd en afgeschermd opgeslagen.</li><li>Database-, FTPS-, SMTP- en API-geheimen nooit committen of documenteren.</li><li>Beperk exports en gebruik geen echte persoonsgegevens in testdata.</li></ul></section>
<section class="panel wiki-section" id="tech-backup"><span class="eyebrow">TECHNISCH BEHEER · 23</span><h2>Back-up & herstel</h2><p><strong>Belangrijk:</strong> GitHub bevat de applicatiecode en SQL-migraties, maar niet de actuele databasegegevens, geüploade bestanden of serverconfiguratie. Een geslaagde deployment is dus geen volledige back-up.</p><h3>Handmatig veiligstellen — hoogste prioriteit</h3><ol><li><strong>Database TEST:</strong> exporteer via phpMyAdmin de volledige TEST-database, inclusief structuur en gegevens, als SQL of gecomprimeerd SQL-bestand.</li><li><strong>Database PRODUCTIE:</strong> herhaal dit afzonderlijk voor de PRODUCTIE-database. Controleer de databasenaam zorgvuldig en houd de exports strikt gescheiden.</li><li><strong>Uploads:</strong> download via FTPS de volledige map <code>site/assets/uploads/</code>, inclusief alle submappen.</li><li><strong>Opslag:</strong> download via FTPS de volledige map <code>site/storage/</code>, inclusief partituren en beschermde bestanden.</li><li><strong>Configuratie:</strong> stel <code>site/config/test.php</code> en <code>site/config/productie.php</code> veilig. Deze bevatten geheimen en moeten versleuteld worden opgeslagen.</li></ol><h3>Overige herstelgegevens</h3><ul><li>Leg hosting-, domein- en DNS-instellingen en documentroots vast.</li><li>Leg cronjob-opdrachten en schema-instellingen vast, waaronder de Facebook-sync.</li><li>Zorg voor hersteltoegang tot GitHub, Webreus, domeinbeheer en Meta.</li><li>Bewaar SMTP-, Facebook-, Turnstile-, database- en FTPS-geheimen uitsluitend in een wachtwoordkluis of versleutelde back-up; nooit in gewone documenten of e-mail.</li></ul><h3>Opslag en controle</h3><p>Bewaar back-ups buiten de Webreus-hosting, bij voorkeur op twee verschillende locaties. Gebruik herkenbare namen met omgeving en datum, bijvoorbeeld <code>TEST_database_YYYY-MM-DD.sql.gz</code> en <code>PRODUCTIE_database_YYYY-MM-DD.sql.gz</code>. Controleer of bestanden leesbaar zijn, vergelijk waar mogelijk aantallen en omvang van downloads en voer periodiek een proefherstel uit in een geïsoleerde omgeving. Een bestand dat alleen gevonden of gedownload is, is nog geen bewezen herstelbare back-up.</p><p><strong>Let op:</strong> database-exporten en uploads kunnen persoonsgegevens en vertrouwelijke informatie bevatten. Beperk toegang. De huidige GitHub-deployment maakt geen database- of bestandenback-up. Zie ook <code>docs/it-continuity-disaster-recovery.md</code> voor het volledige herstelplan.</p></section><section class="panel wiki-section" id="tech-docs"><span class="eyebrow">TECHNISCH BEHEER · 22</span><h2>Documentatie</h2><p>Werk bij relevante wijzigingen zowel de gebruikerswiki <code>docs/website-wiki.md</code>, het technische overzicht <code>docs/technisch-overzicht.md</code> als deze ingebouwde wiki bij. Noteer migraties, uitvoeringsstatus, routes, rollen en alleen tests die daadwerkelijk zijn uitgevoerd.</p><p><a href="https://github.com/veronvanbeuningen/vb74-web-development-platform/blob/develop/docs/website-wiki.md" target="_blank" rel="noopener">Gebruikerswiki in GitHub</a> · <a href="https://github.com/veronvanbeuningen/vb74-web-development-platform/blob/develop/docs/technisch-overzicht.md" target="_blank" rel="noopener">Technisch overzicht in GitHub</a></p></section>
</div></div>
<?php elseif($module==='nieuws'):?><?php if(!array_intersect($me['roles']??[],['platform_admin','organization_admin','website_communication'])){http_response_code(403);exit('Geen toegang.');}
$newsTableMissing=false;
try {
 $newsState=one($db,'SELECT last_synced_at,last_error FROM facebook_news_sync_state WHERE organization_id=?',[$orgId]);
 $newsItems=rows($db,'SELECT id,message,published_at,permalink_url,is_hidden FROM facebook_news_posts WHERE organization_id=? ORDER BY published_at DESC LIMIT 100',[$orgId]);
} catch(Throwable $e) { $newsState=null; $newsItems=[]; $newsTableMissing=true; }
?>
<h1>Facebook-nieuws</h1>
<p class="page-intro">Beheer de automatische nieuwsberichten van de Facebook-pagina Muziekvereniging Eendracht Afferden.</p>
<?php if($newsTableMissing):?><section class="panel"><h2>Database nog niet ingericht</h2><p>Voer eerst migratie <code>007_facebook_news.sql</code> uit op de TEST-database. Daarna kun je de Facebook-koppeling synchroniseren.</p></section><?php endif;?>
<section class="panel">
<h2>Facebook-koppeling</h2>
<p><strong>Page ID:</strong> <?=e((string)app_setting('FACEBOOK_PAGE_ID','Niet ingesteld'))?></p>
<p><strong>Page Access Token:</strong> <?=facebook_news_configured()?'Ingesteld (waarde afgeschermd)':'Niet ingesteld'?></p>
<p><strong>Laatste synchronisatie:</strong> <?=e($newsState['last_synced_at']??'Nog niet uitgevoerd')?></p>
<?php if(!empty($newsState['last_error'])):?><p class="form-error"><?=e($newsState['last_error'])?></p><?php endif;?>
<form method="post"><input type="hidden" name="csrf" value="<?=e(csrf())?>"><button name="action" value="facebook_sync" <?=facebook_news_configured()?'':'disabled'?>>Nu synchroniseren</button></form>
<form method="post" onsubmit="return confirm('Weet je zeker dat je alle opgeslagen Facebook-berichten wilt verwijderen? Ook verborgen berichten en hun zichtbaarheid worden verwijderd. Je kunt ze daarna opnieuw synchroniseren.')"><input type="hidden" name="csrf" value="<?=e(csrf())?>"><button class="button-secondary" name="action" value="facebook_clear" <?= $newsTableMissing ? 'disabled' : '' ?>>Alle opgeslagen berichten wissen</button></form>
<p class="muted">Wissen verwijdert alleen de lokaal opgeslagen Facebook-berichten voor Eendracht, niet de berichten op Facebook zelf. Daarna kun je opnieuw synchroniseren.</p>
<p class="muted">De automatische synchronisatie draait ieder uur via een PHP CLI-cronjob op de TEST-hosting. Zie de Facebook-nieuwsintegratie in de projectdocumentatie.</p>
</section>
<section class="panel"><h2>Berichten beheren</h2><?php if(!$newsItems):?><p>Er zijn nog geen Facebook-berichten opgeslagen. Voer eerst een synchronisatie uit.</p><?php else:?><div class="table-wrap"><table><tr><th>Datum</th><th>Bericht</th><th>Facebook</th><th>Zichtbaarheid</th><th>Actie</th></tr><?php foreach($newsItems as $item):?><tr><td><?=e(date('d/m/Y H:i',strtotime($item['published_at'])))?></td><td><?=e(mb_strimwidth((string)$item['message'],0,180,'…'))?></td><td><?php if($item['permalink_url']):?><a href="<?=e($item['permalink_url'])?>" target="_blank" rel="noopener">Open ↗</a><?php endif;?></td><td><?=$item['is_hidden']?'Verborgen':'Zichtbaar'?></td><td><form method="post" class="inline"><input type="hidden" name="csrf" value="<?=e(csrf())?>"><input type="hidden" name="post_id" value="<?=$item['id']?>"><button name="action" value="<?=$item['is_hidden']?'facebook_unhide':'facebook_hide'?>"><?=$item['is_hidden']?'Toon':'Verberg'?></button></form></td></tr><?php endforeach;?></table></div><?php endif;?></section>
<?php elseif($module==='leden'):?><h1>Ledenadministratie</h1>
<section class="panel"><h2>Lid zoeken</h2><form method="get" class="inline"><input type="hidden" name="module" value="leden"><label>Zoek op naam, e-mailadres of lidnummer<input type="search" name="q" value="<?=e((string)($_GET['q']??''))?>" placeholder="Typ een naam, e-mailadres of lidnummer"></label><button type="submit">Zoeken</button><?php if(trim((string)($_GET['q']??''))!==''):?><a href="/beheer?module=leden">Wis filter</a><?php endif;?></form></section>
<details class="panel"><summary><strong>Nieuw lid toevoegen</strong></summary><form method="post" class="grid" style="margin-top:16px"><input type="hidden" name="csrf" value="<?=e(csrf())?>"><input type="hidden" name="action" value="member"><label>Voornaam<input name="first_name" required></label><label>Tussenvoegsel<input name="middle_name"></label><label>Achternaam<input name="last_name" required></label><label>E-mail<input type="email" name="email"></label><label>Telefoon<input name="phone"></label><label>Geboortedatum<input type="date" name="date_of_birth"></label><label>Instrument<input name="instrument" placeholder="Bijv. trompet"></label><label>Lidnummer<input name="membership_number"></label><label>Status<select name="status"><option value="active">Actief</option><option value="pending">In afwachting</option><option value="paused">Gepauzeerd</option></select></label><label>Startdatum<input type="date" name="start_date"></label><?php if($canRoleManage):?><fieldset><legend>Rollen en accounttoegang</legend><p>Selecteer één of meer rollen. Alleen bij een nieuw account wordt een uitnodiging verstuurd.</p><?php foreach(['organization_admin'=>'Organisatiebeheerder','platform_admin'=>'Superbeheerder','board'=>'Bestuur','membership_admin'=>'Ledenadministratie','website_communication'=>'Website beheer en communicatie','finance'=>'Financieel beheer','music_manager'=>'Muziekbeheer','teacher'=>'Docent','conductor'=>'Dirigent','member'=>'Lid','student'=>'Leerling','fanfare'=>'Fanfare','slagwerk'=>'Slagwerk'] as $code=>$label):?><?php if(!in_array($code,['organization_admin','platform_admin'],true)||in_array('platform_admin',$roleCodes,true)):?><label><input type="checkbox" name="roles[]" value="<?=$code?>"> <?=e($label)?></label><?php endif;?><?php endforeach;?></fieldset><?php endif;?><button>Nieuw lid opslaan</button></form></details>
<details class="panel"><summary><strong>Leden importeren / exporteren</strong></summary><div style="margin-top:16px"><p>Gebruik CSV met puntkomma's; Excel kan dit bestand direct openen.</p><p><a href="/beheer?export=leden">Leden exporteren naar Excel</a></p><form method="post" enctype="multipart/form-data" class="grid"><input type="hidden" name="csrf" value="<?=e(csrf())?>"><input type="hidden" name="action" value="import_members"><label>CSV-bestand<input type="file" name="csv" accept=".csv,text/csv" required></label><button>Importeer leden</button></form></div></details>
<?php $editId=(int)($_GET['edit']??0);$edit=$editId?one($db,"SELECT p.*,m.id AS membership_id,m.membership_number,m.membership_type,m.status,m.start_date FROM persons p JOIN memberships m ON m.person_id=p.id WHERE p.id=? AND m.organization_id=? LIMIT 1",[$editId,$orgId]):null;?>
<?php if($edit):?><section class="panel"><h2>Lid aanpassen: <?=e(trim($edit['first_name'].' '.$edit['middle_name'].' '.$edit['last_name']))?></h2><form method="post" class="grid"><input type="hidden" name="csrf" value="<?=e(csrf())?>"><input type="hidden" name="action" value="save_member"><input type="hidden" name="person_id" value="<?=$edit['id']?>"><input type="hidden" name="membership_id" value="<?=$edit['membership_id']?>"><label>Voornaam<input name="first_name" value="<?=e($edit['first_name'])?>" required></label><label>Tussenvoegsel<input name="middle_name" value="<?=e($edit['middle_name']??'')?>"></label><label>Achternaam<input name="last_name" value="<?=e($edit['last_name'])?>" required></label><label>E-mail<input type="email" name="email" value="<?=e($edit['email']??'')?>"></label><label>Telefoon<input name="phone" value="<?=e($edit['phone']??'')?>"></label><label>Geboortedatum<input type="date" name="date_of_birth" value="<?=e($edit['date_of_birth']??'')?>"></label><label>Instrument<input name="instrument" value="<?=e($edit['instrument']??'')?>"></label><label>Lidnummer<input name="membership_number" value="<?=e($edit['membership_number']??'')?>"></label><label>Status<select name="status"><?php foreach(['active'=>'Actief','pending'=>'In afwachting','paused'=>'Gepauzeerd','ended'=>'Beëindigd'] as $v=>$label):?><option value="<?=$v?>" <?=$edit['status']===$v?'selected':''?>><?=$label?></option><?php endforeach;?></select></label><label>Startdatum<input type="date" name="start_date" value="<?=e($edit['start_date']??'')?>"></label>
<?php if($canRoleManage):?><?php $editAccess=one($db,"SELECT u.id,GROUP_CONCAT(DISTINCT r.code) AS role_codes FROM users u LEFT JOIN organization_user_roles our ON our.user_id=u.id AND our.organization_id=? LEFT JOIN roles r ON r.id=our.role_id WHERE u.person_id=? GROUP BY u.id",[$orgId,$edit['id']]);?><fieldset><legend>Rollen en autorisaties</legend><input type="hidden" name="roles_present" value="1"><?php if(!$editAccess):?><p>Dit lid heeft nog geen account. Rollen kunnen bij een nieuw lid met uitnodiging worden toegekend.</p><?php else:?><p>Selecteer één of meer bestaande rollen. Bij opslaan worden de rollen direct aangepast; er wordt geen uitnodiging verstuurd.</p><?php foreach(['organization_admin'=>'Organisatiebeheerder','platform_admin'=>'Superbeheerder','board'=>'Bestuur','membership_admin'=>'Ledenadministratie','website_communication'=>'Website beheer en communicatie','finance'=>'Financieel beheer','music_manager'=>'Muziekbeheer','teacher'=>'Docent','conductor'=>'Dirigent','member'=>'Lid','student'=>'Leerling','fanfare'=>'Fanfare','slagwerk'=>'Slagwerk'] as $code=>$label):?><?php if(!in_array($code,['organization_admin','platform_admin'],true)||in_array('platform_admin',$roleCodes,true)):?><label><input type="checkbox" name="roles[]" value="<?=$code?>" <?=in_array($code,explode(',',(string)($editAccess['role_codes']??'')),true)?'checked':''?>> <?=e($label)?></label><?php endif;?><?php endforeach;?><?php endif;?></fieldset><?php endif;?>
<button>Wijzigingen opslaan</button><a href="/beheer?module=leden">Annuleren</a></form></section><?php endif;?>
<section class="panel"><h2>Ledenoverzicht</h2><p>Klik op een lid om de gegevens aan te passen.</p><div class="table-wrap"><table><tr><th>Naam</th><th>E-mail</th><th>Geboortedatum</th><th>Instrument</th><th>Lidnummer</th><th>Status</th><th>Rollen</th></tr><?php $memberSearch=trim((string)($_GET['q']??''));$memberRows=rows($db,"SELECT p.id,p.first_name,p.middle_name,p.last_name,p.email,p.date_of_birth,p.instrument,m.membership_number,m.status,GROUP_CONCAT(DISTINCT r.name ORDER BY r.name SEPARATOR ', ') AS role_names FROM memberships m JOIN persons p ON p.id=m.person_id LEFT JOIN users u ON u.person_id=p.id LEFT JOIN organization_user_roles our ON our.user_id=u.id AND our.organization_id=m.organization_id LEFT JOIN roles r ON r.id=our.role_id WHERE m.organization_id=? AND (?='' OR CONCAT_WS(' ',p.first_name,p.middle_name,p.last_name,p.email,m.membership_number) LIKE ?) GROUP BY p.id,m.id ORDER BY p.last_name,p.first_name",[$orgId,$memberSearch,'%'.$memberSearch.'%']);?><?php foreach($memberRows as $r):?><tr><td><a href="/beheer?module=leden&edit=<?=$r['id']?><?= $memberSearch!==''?'&q='.rawurlencode($memberSearch):'' ?>"><?=e(trim($r['first_name'].' '.$r['middle_name'].' '.$r['last_name']))?></a></td><td><?=e($r['email']??'')?></td><td><?=e($r['date_of_birth']??'')?></td><td><?=e($r['instrument']??'')?></td><td><?=e($r['membership_number']??'')?></td><td><?=e($r['status'])?></td><td><?=e($r['role_names']?:'Geen accountrollen')?></td></tr><?php endforeach;?><?php if(!$memberRows):?><tr><td colspan="7">Geen leden gevonden voor deze zoekopdracht.</td></tr><?php endif;?></table></div></section>
<?php elseif($module==='bladmuziek'):?>
<h1>Bladmuziekarchief</h1>
<p class="page-intro">Beheer de muziekcatalogus, partituren, YouTube-voorbeelden en BUMA-uitvoeringen.</p>
<?php
$musicTextFilters=['title'=>'Titel','composer'=>'Componist','arranger'=>'Arrangeur','publisher'=>'Uitgever','ensemble'=>'Bezetting','notes'=>'Notities','original_name'=>'Bestandsnaam'];
$musicBumaSchemaReady=true;
try{$genreOptions=rows($db,'SELECT genre FROM music_genres WHERE organization_id=? ORDER BY genre',[$orgId]);$db->query('SELECT genre FROM music_work_genres LIMIT 0');}
catch(Throwable $e){$genreOptions=[];$musicBumaSchemaReady=false;}
$selectedMusicGenres=array_values(array_intersect(array_map('strval',(array)($_GET['music_genres']??[])),array_column($genreOptions,'genre')));
$musicWhere=['w.organization_id=?'];$musicParams=[$orgId];
foreach($musicTextFilters as $field=>$label){$value=trim((string)($_GET['music_'.$field]??''));if($value!==''){$column=$field==='original_name'?'s.original_name':'w.'.$field;$musicWhere[]=$column.' LIKE ?';$musicParams[]='%'.$value.'%';}}
if($selectedMusicGenres){$placeholders=implode(',',array_fill(0,count($selectedMusicGenres),'?'));$musicWhere[]="(SELECT COUNT(DISTINCT mg.genre) FROM music_work_genres mg WHERE mg.organization_id=w.organization_id AND mg.work_id=w.id AND mg.genre IN ($placeholders))=?";$musicParams=array_merge($musicParams,$selectedMusicGenres,[count($selectedMusicGenres)]);}
$musicSql="SELECT DISTINCT w.id,w.title,w.type,w.composer,w.arranger,w.publisher,w.ensemble,w.notes,s.id AS file_id,s.original_name FROM music_works w LEFT JOIN sheet_files s ON s.work_id=w.id AND s.organization_id=w.organization_id WHERE ".implode(' AND ',$musicWhere)." ORDER BY w.title,s.original_name";
$musicRows=rows($db,$musicSql,$musicParams);
?>
<?php $editMusicWorkId=(int)($_GET['edit_work']??0);$editMusicWork=$editMusicWorkId>0?one($db,'SELECT * FROM music_works WHERE id=? AND organization_id=?',[$editMusicWorkId,$orgId]):null;$editMusicGenres=$editMusicWork?array_column(rows($db,'SELECT genre FROM music_work_genres WHERE work_id=? AND organization_id=? ORDER BY genre',[$editMusicWorkId,$orgId]),'genre'):[];$editBumaGroups=$editMusicWork?rows($db,'SELECT concert_name,GROUP_CONCAT(performed_year ORDER BY performed_year SEPARATOR \"; \") AS years FROM music_work_performances WHERE organization_id=? AND work_id=? GROUP BY concert_name ORDER BY concert_name',[$orgId,$editMusicWorkId]):[];?>
<?php if($editMusicWork):?><section class="panel" id="muziekstuk-bewerken"><h2>Muziekstuk bewerken</h2><form method="post" class="grid"><input type="hidden" name="csrf" value="<?=e(csrf())?>"><input type="hidden" name="action" value="music_work_update"><input type="hidden" name="work_id" value="<?=$editMusicWork['id']?>"><label>Titel<input name="title" value="<?=e($editMusicWork['title'])?>" required></label><div><span class="music-filter-label">Genres</span><details class="music-genre-picker"><summary><?=count($editMusicGenres)?count($editMusicGenres).' geselecteerd':'Genres kiezen'?></summary><div class="music-genre-options"><?php foreach($genreOptions as $genre):?><label><input type="checkbox" name="genres[]" value="<?=e($genre['genre'])?>" <?=in_array($genre['genre'],$editMusicGenres,true)?'checked':''?>> <?=e($genre['genre'])?></label><?php endforeach;?></div></details></div><label>Componist<input name="composer" value="<?=e($editMusicWork['composer']??'')?>"></label><label>Arrangeur<input name="arranger" value="<?=e($editMusicWork['arranger']??'')?>"></label><label>Uitgever<input name="publisher" value="<?=e($editMusicWork['publisher']??'')?>"></label><label>Bezetting<input name="ensemble" value="<?=e($editMusicWork['ensemble']??'')?>"></label><label>Notities<input name="notes" value="<?=e($editMusicWork['notes']??'')?>"></label><div><button>Wijzigingen opslaan</button> <a class="button-secondary" href="/beheer?module=bladmuziek">Annuleren</a></div></form><div class="music-buma-editor"><h3>BUMA-registraties</h3><?php if(!$editBumaGroups):?><p class="muted">Nog geen BUMA-registraties voor dit muziekstuk.</p><?php endif;?><?php foreach($editBumaGroups as $bumaGroup):?><form method="post" class="grid music-buma-group"><input type="hidden" name="csrf" value="<?=e(csrf())?>"><input type="hidden" name="action" value="music_buma_group_update"><input type="hidden" name="work_id" value="<?=$editMusicWork['id']?>"><input type="hidden" name="old_concert_name" value="<?=e($bumaGroup['concert_name'])?>"><label>Uitvoeringsjaren<input name="performed_years" value="<?=e((string)$bumaGroup['years'])?>" placeholder="2024 2025; 2026" required></label><label>Concertnaam<input name="concert_name" value="<?=e($bumaGroup['concert_name'])?>" required></label><button>BUMA-registratie bijwerken</button></form><?php endforeach;?><form method="post" class="grid music-buma-group"><input type="hidden" name="csrf" value="<?=e(csrf())?>"><input type="hidden" name="action" value="music_buma_add"><input type="hidden" name="work_id" value="<?=$editMusicWork['id']?>"><label>Uitvoeringsjaren<input name="performed_years" placeholder="2024 2025; 2026" required></label><label>Concertnaam<input name="concert_name" placeholder="Bijv. Eendracht L!VE" required></label><button>BUMA-uitvoering toevoegen</button></form></div><p class="muted">De gekoppelde partituur blijft behouden.</p></section><?php elseif($editMusicWorkId>0):?><p class="form-error">Dit muziekstuk is niet gevonden.</p><?php endif;?>
<section class="panel"><h2>Overzicht bladmuziek</h2>
<form method="get" class="grid music-filter-grid"><input type="hidden" name="module" value="bladmuziek"><?php foreach($musicTextFilters as $field=>$label):?><label><?=e($label)?><input type="search" name="music_<?=e($field)?>" value="<?=e((string)($_GET['music_'.$field]??''))?>" placeholder="Zoek <?=mb_strtolower(e($label))?>"></label><?php endforeach;?><div><span class="music-filter-label">Genres</span><details class="music-genre-picker"><summary><?=count($selectedMusicGenres)?count($selectedMusicGenres).' geselecteerd':'Alle genres'?></summary><div class="music-genre-options"><?php foreach($genreOptions as $genre):?><label><input type="checkbox" name="music_genres[]" value="<?=e($genre['genre'])?>" <?=in_array($genre['genre'],$selectedMusicGenres,true)?'checked':''?>> <?=e($genre['genre'])?></label><?php endforeach;?></div></details></div><div><button>Zoeken</button> <a class="button-secondary" href="/beheer?module=bladmuziek">Wissen</a></div></form>
<p class="stats-note"><?=count($musicRows)?> resultaat/resultaten.</p>
<div style="overflow-x:auto"><table><thead><tr><th>Titel</th><th>Genre</th><th>Componist</th><th>Bezetting</th><th>Bestand</th><th>YouTube</th><th>BUMA</th><th>Acties</th></tr></thead><tbody>
<?php foreach($musicRows as $r):$rowGenres=$musicBumaSchemaReady?array_column(rows($db,'SELECT genre FROM music_work_genres WHERE organization_id=? AND work_id=? ORDER BY genre',[$orgId,(int)$r['id']]),'genre'):[];$youtubeQuery=trim(implode(' ',array_filter([(string)$r['title'],(string)($r['composer']??''),(string)($r['ensemble']??'')])));$bumaEntries=$musicBumaSchemaReady?rows($db,'SELECT performed_year,concert_name FROM music_work_performances WHERE organization_id=? AND work_id=? ORDER BY performed_year DESC,concert_name',[$orgId,(int)$r['id']]):[];?><tr><td><?=e($r['title'])?></td><td><?php foreach($rowGenres as $tag):?><span class="music-genre-tag"><?=e($tag)?></span><?php endforeach;?></td><td><?=e($r['composer']??'')?></td><td><?=e($r['ensemble']??'')?></td><td><?php if($r['file_id']):?><a href="/beheer?download=<?=$r['file_id']?>"><?=e($r['original_name'])?></a><?php else:?>Nog geen PDF<?php endif;?></td><td><a href="https://www.youtube.com/results?search_query=<?=rawurlencode($youtubeQuery)?>" target="_blank" rel="noopener noreferrer">▶ Zoek op YouTube</a></td><td><?php if(!$musicBumaSchemaReady):?><span class="muted">Migratie 025 vereist</span><?php else:?><?php if($bumaEntries):?><small><?php foreach($bumaEntries as $entry):?><?=e((string)$entry['performed_year'])?> · <?=e($entry['concert_name'])?><br><?php endforeach;?></small><?php else:?><small>Nog niet geregistreerd</small><?php endif;?><details><summary>BUMA toevoegen</summary><form method="post" class="grid"><input type="hidden" name="csrf" value="<?=e(csrf())?>"><input type="hidden" name="action" value="music_buma_add"><input type="hidden" name="work_id" value="<?=$r['id']?>"><label>Uitvoeringsjaren<input name="performed_years" placeholder="2024 2025; 2026" value="<?=date('Y')?>" required></label><label>Concertnaam<input name="concert_name" required></label><button>Uitvoeringen opslaan</button></form></details><?php endif;?></td><td><a class="button-secondary" href="/beheer?module=bladmuziek&amp;edit_work=<?=$r['id']?>#muziekstuk-bewerken">Bewerken</a> <form method="post" class="inline" onsubmit="return confirm('Weet je zeker dat je dit muziekstuk wilt verwijderen? Ook de gekoppelde BUMA-registraties en partituurbestanden worden verwijderd.')"><input type="hidden" name="csrf" value="<?=e(csrf())?>"><input type="hidden" name="action" value="music_work_delete"><input type="hidden" name="work_id" value="<?=$r['id']?>"><button type="submit" class="button-danger">Verwijderen</button></form></td></tr><?php endforeach;?>
</tbody></table></div></section>
<section class="panel"><details><summary><strong>Bladmuziek beheren</strong></summary>
<section class="panel"><h2>Excel importeren / exporteren</h2><p><a href="/beheer?export=bladmuziek">Bladmuziek exporteren naar Excel</a></p><form method="post" enctype="multipart/form-data" class="grid"><input type="hidden" name="csrf" value="<?=e(csrf())?>"><input type="hidden" name="action" value="import_works"><label>CSV-bestand<input type="file" name="csv" accept=".csv,text/csv" required></label><button>Importeer bladmuziek</button></form><small>Gebruik de kolomnaam Genre; bestaande CSV-bestanden met Type blijven ook ondersteund.</small></section>
<section class="panel"><h2>Genres beheren</h2><?php if(!$musicBumaSchemaReady):?><p class="form-error">Voer eerst migraties <strong>025_music_genres_and_buma.sql</strong> en <strong>026_music_work_multiple_genres.sql</strong> uit op de TEST-database. Daarna zijn genrebeheer en BUMA-registratie beschikbaar.</p><?php else:?><form method="post" class="inline"><input type="hidden" name="csrf" value="<?=e(csrf())?>"><input type="hidden" name="action" value="music_genre_add"><label>Nieuw genre<input name="genre_name" maxlength="80" placeholder="Naam nieuw genre" required></label><button>Genre toevoegen</button></form><p class="muted">Beschikbare genres: <?=e(implode(', ',array_column($genreOptions,'genre')))?></p><?php endif;?></section>
<section class="panel"><h2>Muziekstuk toevoegen</h2><form method="post" enctype="multipart/form-data" class="grid"><input type="hidden" name="csrf" value="<?=e(csrf())?>"><input type="hidden" name="action" value="work"><label>Titel<input name="title" required></label><div><span class="music-filter-label">Genres</span><details class="music-genre-picker"><summary>Genres kiezen</summary><div class="music-genre-options"><?php foreach($genreOptions as $genre):?><label><input type="checkbox" name="genres[]" value="<?=e($genre['genre'])?>"> <?=e($genre['genre'])?></label><?php endforeach;?></div></details></div><label>Componist<input name="composer"></label><label>Arrangeur<input name="arranger"></label><label>Uitgever<input name="publisher"></label><label>Bezetting<input name="ensemble"></label><label>Notities<input name="notes"></label><label><input type="checkbox" name="buma" id="new-work-buma"> BUMA-uitvoering registreren</label><label>Uitvoeringsjaren<input name="performed_years" placeholder="2024 2025; 2026" value="<?=date('Y')?>"><small>Meerdere jaren zijn toegestaan; scheid ze met spaties of puntkomma’s.</small></label><label>Concertnaam<input name="concert_name" placeholder="Bijv. Eendracht L!VE"></label><label>Partituur (PDF, optioneel)<input type="file" name="sheet" accept="application/pdf"></label><button>Opslaan</button></form></section>

</details></section>
<section class="panel" id="buma-overzicht"><h2>BUMA-overzicht</h2><?php if(!$musicBumaSchemaReady):?><p class="form-error">BUMA-overzicht wordt beschikbaar na uitvoering van migraties 025 en 026 op TEST.</p><?php else:?><?php $bumaYear=(int)($_GET['buma_year']??date('Y'));if($bumaYear<1900||$bumaYear>2100)$bumaYear=(int)date('Y');$bumaRows=rows($db,'SELECT p.performed_year,p.concert_name,w.title,w.composer FROM music_work_performances p JOIN music_works w ON w.id=p.work_id AND w.organization_id=p.organization_id WHERE p.organization_id=? AND p.performed_year=? ORDER BY p.concert_name,w.title,w.composer',[$orgId,$bumaYear]);?><form method="get" class="inline"><input type="hidden" name="module" value="bladmuziek"><label>Uitvoeringsjaar<input type="number" name="buma_year" min="1900" max="2100" value="<?=$bumaYear?>"></label><button>Toon BUMA-lijst</button></form> <a class="button-secondary" href="/beheer?export=buma&amp;year=<?=$bumaYear?>">Exporteer BUMA-lijst (Excel/CSV)</a><p class="stats-note"><?=$bumaYear?> · <?=count($bumaRows)?> geregistreerde uitvoering(en).</p><?php if(!$bumaRows):?><p>Voor dit jaar zijn nog geen BUMA-uitvoeringen geregistreerd.</p><?php else:?><div style="overflow-x:auto"><table><thead><tr><th>Concert</th><th>Titel</th><th>Componist</th></tr></thead><tbody><?php $lastConcert=null;foreach($bumaRows as $buma):if($lastConcert!==$buma['concert_name']):$lastConcert=$buma['concert_name'];?><tr><th colspan="3"><?=e($lastConcert)?></th></tr><?php endif;?><tr><td></td><td><?=e($buma['title'])?></td><td><?=e($buma['composer']??'')?></td></tr><?php endforeach;?></tbody></table></div><?php endif;?><?php endif;?></section>
<?php elseif($module==='verkoop'):?><h1>Verkoopbeheer: Tickets & Acties</h1><section class="panel"><details><summary><strong>Acties en ticketverkopen bewerken of verwijderen</strong></summary><?php foreach(rows($db,"SELECT * FROM events WHERE organization_id=? ORDER BY starts_at DESC",[$orgId]) as $ev):?><form method="post" enctype="multipart/form-data" class="grid" style="border-top:1px solid #e8edf2;padding:15px 0"><input type="hidden" name="csrf" value="<?=e(csrf())?>"><input type="hidden" name="action" value="edit_event"><input type="hidden" name="id" value="<?=$ev['id']?>"><label>Naam<input name="title" value="<?=e($ev['title'])?>" required></label><label>Type<select name="event_type"><option value="event" <?=$ev['event_type']==='event'?'selected':''?>>Evenement / concert</option><option value="action" <?=$ev['event_type']==='action'?'selected':''?>>Actie</option></select></label><label>Datum en tijd<input type="datetime-local" name="starts_at" value="<?=e(date('Y-m-d\\TH:i',strtotime($ev['starts_at'])))?>" required></label><label>Locatie<input name="venue" value="<?=e($ev['venue']??'')?>"></label><label>Ticketprijs (€)<input type="number" step=".01" min="0" name="ticket_price" value="<?=e((string)$ev['ticket_price'])?>"></label><label>Capaciteit<input type="number" min="1" name="ticket_capacity" value="<?=e((string)($ev['ticket_capacity']??''))?>"></label><label>Omschrijving<input name="description" value="<?=e($ev['description']??'')?>"></label><?php if(!empty($ev['image_path'])):?><div><img src="<?=e($ev['image_path'])?>" alt="Huidige actiefoto" style="width:180px;height:90px;object-fit:cover;border-radius:8px"></div><?php endif;?><label>Nieuwe actiefoto uploaden<input type="file" name="event_image" accept="image/jpeg,image/png,image/webp"></label><label>Of kies foto uit mediabibliotheek<input type="search" class="event-media-search" placeholder="Zoek op bestandsnaam of titel"><select name="image_media_id" class="event-media-select"><option value="0">Huidige foto behouden</option><?php foreach(rows($db,"SELECT id,original_name,title FROM content_media WHERE organization_id=? AND mime_type LIKE 'image/%' ORDER BY created_at DESC",[$orgId]) as $eventMedia):?><option value="<?=$eventMedia['id']?>"><?=e(($eventMedia['title']?:$eventMedia['original_name']))?></option><?php endforeach;?></select></label><label>Bestellen tot<input type="datetime-local" name="sales_deadline" value="<?=e(!empty($ev['sales_deadline'])?date('Y-m-d\\TH:i',strtotime($ev['sales_deadline'])):'')?>"></label><label>QR-code totaalbedrag uploaden<input type="file" name="payment_qr_image" accept="image/jpeg,image/png,image/webp"><small>Laat leeg om de huidige QR-code te behouden.</small></label><?php if(!empty($ev['payment_qr_url'])):?><div><img src="<?=e(app_url((string)$ev['payment_qr_url']))?>" alt="Huidige betaal-QR-code" style="width:150px;height:auto"></div><?php endif;?><label><input type="checkbox" name="sales_open" value="1" <?=$ev['sales_open']?'checked':''?>> <?=$ev['event_type']==='action'?'Toon actie op website en open bestellingen':'Kaartverkoop open'?></label><?php if($ev['event_type']==='event'):$sold=(int)(one($db,"SELECT COALESCE(SUM(i.quantity),0) AS n FROM sales_order_items i JOIN sales_orders so ON so.id=i.order_id WHERE i.event_id=? AND so.status<>'cancelled'",[$ev['id']])['n']??0);?><p><strong>Kaarten verkocht:</strong> <?=$sold?> · <strong>Resterend:</strong> <?=$ev['ticket_capacity']===null?'Onbeperkt':max(0,(int)$ev['ticket_capacity']-$sold)?></p><?php endif;?><label>Producten bij deze actie<select name="product_ids[]" multiple size="4"><?php foreach(rows($db,"SELECT id,name FROM shop_products WHERE organization_id=? AND is_active=1 ORDER BY name",[$orgId]) as $p):?><option value="<?=$p['id']?>" <?=one($db,"SELECT event_id FROM event_products WHERE event_id=? AND product_id=?",[$ev['id'],$p['id']])?'selected':''?>><?=e($p['name'])?></option><?php endforeach;?></select></label><button>Evenement / actie bijwerken</button></form><form method="post" onsubmit="return confirm('Deze actie of ticketverkoop verwijderen?')"><input type="hidden" name="csrf" value="<?=e(csrf())?>"><input type="hidden" name="action" value="delete_event"><input type="hidden" name="id" value="<?=$ev['id']?>"><button class="button-danger">Verwijderen</button></form><?php endforeach;?></details><script>document.querySelectorAll('.event-media-search').forEach(search=>{const select=search.nextElementSibling;const options=[...select.options].map(o=>({value:o.value,text:o.text}));search.addEventListener('input',()=>{const q=search.value.toLocaleLowerCase();const selected=select.value;select.replaceChildren(...options.filter(o=>!q||o.text.toLocaleLowerCase().includes(q)).map(o=>new Option(o.text,o.value)));if([...select.options].some(o=>o.value===selected))select.value=selected;});});</script></section><section class="panel"><details><summary><strong>Producten beheren</strong></summary><section class="panel"><h2>Product toevoegen</h2><form method="post" enctype="multipart/form-data" class="grid"><input type="hidden" name="csrf" value="<?=e(csrf())?>"><input type="hidden" name="action" value="product"><label>Product<input name="name" required></label><label>Prijs (€)<input type="number" step=".01" min="0" name="price" required></label><label>Voorraad (leeg = onbeperkt)<input type="number" min="0" name="stock"></label><label>Omschrijving<input name="description"></label><label>QR-code voor betaling uploaden<input type="file" name="payment_qr_image" accept="image/jpeg,image/png,image/webp"><small>JPG, PNG of WebP · max. 12 MB.</small></label><button>Product opslaan</button></form></section><section class="panel"><h2>Aangemaakte producten bewerken</h2><?php foreach(rows($db,"SELECT * FROM shop_products WHERE organization_id=? ORDER BY name",[$orgId]) as $p):?><form method="post" enctype="multipart/form-data" class="grid" style="border-top:1px solid #e8edf2;padding:15px 0"><input type="hidden" name="csrf" value="<?=e(csrf())?>"><input type="hidden" name="action" value="edit_product"><input type="hidden" name="id" value="<?=$p['id']?>"><label>Product<input name="name" value="<?=e($p['name'])?>" required></label><label>Prijs (€)<input type="number" step=".01" min="0" name="price" value="<?=e((string)$p['price'])?>" required></label><label>Voorraad<input type="number" min="0" name="stock" value="<?=e((string)($p['stock']??''))?>"></label><label>Omschrijving<input name="description" value="<?=e($p['description']??'')?>"></label><label>QR-code voor betaling uploaden<input type="file" name="payment_qr_image" accept="image/jpeg,image/png,image/webp"><small>Laat leeg om de huidige QR-code te behouden.</small></label><?php if(!empty($p['payment_qr_url'])):?><div><img src="<?=e(app_url((string)$p['payment_qr_url']))?>" alt="Huidige betaal-QR-code" style="width:150px;height:auto"></div><?php endif;?><label><input type="checkbox" name="is_active" value="1" <?=$p['is_active']?'checked':''?>> Actief / bestelbaar</label><button>Product bijwerken</button></form><?php endforeach;?></section></details></section><section class="panel"><details><summary><strong>Nieuwe actie of ticketbestelformulier aanmaken</strong></summary><form method="post" enctype="multipart/form-data" class="grid" id="create-event-form"><input type="hidden" name="csrf" value="<?=e(csrf())?>"><input type="hidden" name="action" value="event"><label>Naam<input name="title" required></label><label>Type<select name="event_type" id="new-event-type"><option value="event">Concert / evenement</option><option value="action">Actie</option></select></label><label>Datum en tijd<input type="datetime-local" name="starts_at" required></label><label>Locatie<input name="venue"></label><label id="new-ticket-price">Ticketprijs (€)<input type="number" step=".01" min="0" name="ticket_price" value="0"></label><label id="new-ticket-capacity">Maximaal aantal kaarten<input type="number" min="1" name="ticket_capacity"></label><label>Bestellen tot<input type="datetime-local" name="sales_deadline"></label><label>QR-code totaalbedrag uploaden<input type="file" name="payment_qr_image" accept="image/jpeg,image/png,image/webp"><small>JPG, PNG of WebP · max. 12 MB.</small></label><label id="new-event-publish"><input type="checkbox" name="sales_open" value="1" checked> Kaartverkoop direct zichtbaar en geopend</label><label>Omschrijving<input name="description"></label><label>Actiefoto uploaden<input type="file" name="event_image" accept="image/jpeg,image/png,image/webp"><small>JPG, PNG of WebP · max. 12 MB. Uploaden wordt automatisch omgezet naar WebP.</small></label><label>Of kies een foto uit de mediabibliotheek<input type="search" class="event-media-search" placeholder="Zoek op bestandsnaam of titel"><select name="image_media_id" class="event-media-select"><option value="0">Geen bibliotheekfoto</option><?php foreach(rows($db,"SELECT id,file_path,original_name,title FROM content_media WHERE organization_id=? AND mime_type LIKE 'image/%' ORDER BY created_at DESC",[$orgId]) as $eventMedia):?><option value="<?=$eventMedia['id']?>"><?=e(($eventMedia['title']?:$eventMedia['original_name']))?></option><?php endforeach;?></select></label><label id="new-action-products">Producten voor deze actie<select name="product_ids[]" multiple size="5"><?php foreach(rows($db,"SELECT id,name,price FROM shop_products WHERE organization_id=? AND is_active=1 ORDER BY name",[$orgId]) as $p):?><option value="<?=$p['id']?>"><?=e($p['name'])?> – € <?=number_format((float)$p['price'],2,',','.')?></option><?php endforeach;?></select><small>Selecteer één of meer producten. De productprijzen worden gebruikt in het bestelformulier.</small></label><button>Opslaan</button></form><script>(()=>{const type=document.getElementById('new-event-type'),price=document.getElementById('new-ticket-price'),capacity=document.getElementById('new-ticket-capacity'),products=document.getElementById('new-action-products');function sync(){const action=type.value==='action';price.hidden=action;capacity.hidden=action;products.hidden=!action;price.querySelector('input').required=!action;}type.addEventListener('change',sync);sync();})();</script></details></section><section class="panel"><h2>Verkoop registreren</h2><form method="post" class="grid"><input type="hidden" name="csrf" value="<?=e(csrf())?>"><input type="hidden" name="action" value="order"><label>Type<select name="order_type"><option value="product">Product</option><option value="ticket">Concertkaart</option></select></label><label>Klantnaam<input name="customer_name" required></label><label>E-mail<input type="email" name="customer_email"></label><label>Artikel / concert<input name="item_name" required></label><label>Aantal<input type="number" name="quantity" min="1" max="500" value="1" required></label><label>Prijs per stuk (€)<input type="number" name="unit_price" min="0" step=".01" required></label><label>Notitie<input name="notes"></label><button>Verkoop registreren</button></form></section><section class="panel"><details><summary><strong>Bestellingen en betalingen bekijken</strong></summary><form method="get" class="grid"><input type="hidden" name="module" value="verkoop"><label>Filter op actie / ticket<select name="event_id"><option value="0">Alle bestellingen</option><?php foreach(rows($db,"SELECT id,title FROM events WHERE organization_id=? ORDER BY starts_at DESC",[$orgId]) as $filterEvent):?><option value="<?=$filterEvent['id']?>" <?=(int)($_GET['event_id']??0)===(int)$filterEvent['id']?'selected':''?>><?=e($filterEvent['title'])?></option><?php endforeach;?></select></label><button>Filter toepassen</button></form><p><a href="/beheer?module=verkoop&export=bestellingen&event_id=<?=(int)($_GET['event_id']??0)?>">Exporteer geselecteerde bestellingen (CSV)</a></p><table><tr><th>Order</th><th>Klant</th><th>Type</th><th>Totaal</th><th>Status</th><th>Betaling registreren</th></tr><?php foreach(rows($db,"SELECT so.*,GROUP_CONCAT(DISTINCT ev.title SEPARATOR ', ') AS event_title FROM sales_orders so LEFT JOIN sales_order_items si ON si.order_id=so.id LEFT JOIN events ev ON ev.id=si.event_id WHERE so.organization_id=? AND (?=0 OR EXISTS(SELECT 1 FROM sales_order_items fi WHERE fi.order_id=so.id AND fi.event_id=?)) GROUP BY so.id ORDER BY so.created_at DESC",[$orgId,(int)($_GET['event_id']??0),(int)($_GET['event_id']??0)]) as $o):?><tr><td><?=e($o['order_number'])?></td><td><?=e($o['customer_name'])?><br><?=e($o['customer_email']??'')?></td><td><?=e($o['event_title']??$o['order_type'])?><br><?=e($o['delivery_method']??'')?> <?=e($o['delivery_address']??'')?></td><td>€ <?=number_format((float)$o['total_amount'],2,',','.')?></td><td><?=e($o['status'])?></td><td><form method="post" class="inline"><input type="hidden" name="csrf" value="<?=e(csrf())?>"><input type="hidden" name="action" value="payment"><input type="hidden" name="order_id" value="<?=$o['id']?>"><input type="number" name="amount" step=".01" min="0" value="<?=e((string)$o['total_amount'])?>" required><select name="method"><option value="bank_transfer">Bank</option><option value="cash">Contant</option><option value="pin">Pin</option><option value="online">Online</option><option value="other">Anders</option></select><select name="status"><option value="paid">Betaald</option><option value="pending">Openstaand</option></select><input name="reference" placeholder="Kenmerk"><button>Opslaan</button></form></td></tr><?php endforeach;?></table></section>
<?php elseif($module==='errorlog'):?><?php if(!$canConfigure){http_response_code(403);exit('Geen toegang.');}?>
<?php
// The hosting account keeps one shared error log at the account root: /root/log/error.log.
$documentRootRaw = (string)($_SERVER['DOCUMENT_ROOT'] ?? '');
$documentRoot = $documentRootRaw !== '' ? realpath($documentRootRaw) : false;
$appRoot = realpath(dirname(__DIR__));
$searchBases = array_values(array_filter([$documentRoot, $appRoot], static fn($v)=>$v!==false));
$errorLogCandidates = [];
foreach($searchBases as $base){
    for($i=0;$i<=5;$i++){
        $candidate = rtrim($base,DIRECTORY_SEPARATOR).DIRECTORY_SEPARATOR.'log'.DIRECTORY_SEPARATOR.'error.log';
        $errorLogCandidates[$candidate] = ['exists'=>file_exists($candidate),'is_file'=>is_file($candidate),'readable'=>is_file($candidate)&&is_readable($candidate)];
        $parent=dirname($base); if($parent===$base) break; $base=$parent;
    }
}
$errorLogPath='';
foreach($errorLogCandidates as $candidate=>$status){if($status['is_file']&&$status['readable']){$errorLogPath=$candidate;break;}}
$errorLogLines=[]; $errorLogReadFailed=false;
if($errorLogPath!==''){
    $handle=@fopen($errorLogPath,'rb');
    if($handle!==false){
        $size=fseek($handle,0,SEEK_END)===0?ftell($handle):false;
        if($size!==false){$readSize=min((int)$size,524288);fseek($handle,-$readSize,SEEK_END);$buffer=$readSize>0?fread($handle,$readSize):'';$errorLogLines=array_reverse(array_slice(preg_split('/\\r?\\n/',trim((string)$buffer))?:[],-200));}
        else{$errorLogReadFailed=true;}
        fclose($handle);
    }else{$errorLogReadFailed=true;}
}
$errorLogRefreshedAt = date('d/m/Y H:i:s');
?>
<h1>PHP-errorlog</h1><p class="page-intro">Serverlog van de hostingomgeving. Alleen de laatste 200 regels worden getoond.</p>
<section class="panel"><div class="errorlog-toolbar"><span>Hostinglog: error.log</span><a class="button-secondary" href="/beheer?module=errorlog">Vernieuwen</a></div>
<p><strong>Laatste verversing:</strong> <?=e($errorLogRefreshedAt)?> (servertijd)</p>
<p><strong>DOCUMENT_ROOT:</strong> <?=e($documentRoot !== false ? $documentRoot : ($documentRootRaw !== '' ? $documentRootRaw : 'niet ingesteld'))?></p>
<?php if($errorLogPath !== ''):?>
<p><strong>Gevonden en leesbaar:</strong> <?=e($errorLogPath)?></p>
<?php if($errorLogReadFailed):?><p>Het bestand is gevonden, maar kon niet worden geopend of gelezen.</p>
<?php elseif(!$errorLogLines):?><p>Het logbestand is bereikbaar, maar bevat momenteel geen logregels.</p>
<?php else:?><pre class="errorlog-view"><?=e(implode("\n",$errorLogLines))?></pre><?php endif;?>
<?php else:?>
<p>Geen leesbaar logbestand gevonden op de gecontroleerde locaties. Hieronder staan de controles (alleen zichtbaar voor beheerders):</p>
<table><tr><th>Gecontroleerd pad</th><th>Bestaat</th><th>Bestand</th><th>Leesbaar</th></tr>
<?php foreach($errorLogCandidates as $candidate=>$status):?><tr><td><?=e($candidate)?></td><td><?=$status['exists']?'Ja':'Nee'?></td><td><?=$status['is_file']?'Ja':'Nee'?></td><td><?=$status['readable']?'Ja':'Nee'?></td></tr><?php endforeach;?>
</table>
<?php endif;?></section>
<?php else:?><h1>Eendracht Digitaal</h1><p>Centraal beheer voor de vereniging.</p><div class="tiles"><?php if($canBoardManage):?><a href="/beheer?module=agenda"><strong>Agenda</strong><span>Evenementen, repetities en activiteiten</span></a><a href="/beheer?module=bladmuziek"><strong>Bladmuziekarchief</strong><span>Catalogus en beveiligde PDF's</span></a><a href="/beheer?module=leden"><strong>Ledenadministratie</strong><span>Personen en lidmaatschappen</span></a><a href="/beheer?module=verkoop"><strong>Producten & concertkaarten</strong><span>Verkoop, bestellingen en betalingen</span></a><?php endif;?><?php if($canWebsiteManage):?><a href="/beheer?module=pagina"><strong>Websitepagina's & menu</strong><span>Pagina's bewerken en menu-indeling beheren</span></a><a href="/beheer?module=nieuws"><strong>Facebook-nieuws</strong><span>Berichten synchroniseren en beheren</span></a><a href="/beheer?module=media"><strong>Mediabibliotheek</strong><span>Foto's en video's beheren</span></a><a class="wiki-tile" href="/beheer?module=techniek"><strong>Techniek & website-wiki</strong><span>E-mailinstellingen, status, errorlog en documentatie</span><em>Bekijk documentatie →</em></a><?php endif;?></div><?php endif;?></main></div><?php endif;?></body></html>

<?php /* Agenda module lint checkpoint. */ ?>
