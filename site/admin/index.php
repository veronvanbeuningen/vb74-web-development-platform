<?php
declare(strict_types=1);
require_once dirname(__DIR__).'/app/bootstrap.php';
require_once dirname(__DIR__).'/app/mailer.php';
session_name('eendracht_admin');
session_set_cookie_params(['httponly'=>true,'secure'=>!empty($_SERVER['HTTPS'])&&$_SERVER['HTTPS']!=='off','samesite'=>'Lax','path'=>'/']);
if(session_status()!==PHP_SESSION_ACTIVE) session_start();
$db=app_db();
if(!$db){http_response_code(503);exit('Database niet beschikbaar.');}
function e(string $v):string{return htmlspecialchars($v,ENT_QUOTES,'UTF-8');}
function go(string $q=''):never{header('Location: /beheer'.($q?'?'.$q:''));exit;}
function csrf():string{if(empty($_SESSION['csrf']))$_SESSION['csrf']=bin2hex(random_bytes(32));return $_SESSION['csrf'];}
function check_csrf():void{if(!hash_equals($_SESSION['csrf']??'',(string)($_POST['csrf']??''))){http_response_code(400);exit('Ongeldige sessie. Vernieuw de pagina.');}}
function flash(string $s):void{$_SESSION['flash']=$s;}
function rows(PDO $db,string $sql,array $p=[]):array{$q=$db->prepare($sql);$q->execute($p);return $q->fetchAll();}
function one(PDO $db,string $sql,array $p=[]):?array{$q=$db->prepare($sql);$q->execute($p);return $q->fetch()?:null;}
$org=one($db,"SELECT id FROM organizations WHERE code='eendracht' AND is_active=1");
if(!$org){http_response_code(503);exit('Database niet beschikbaar of migraties ontbreken.');}
$orgId=(int)$org['id'];
$me=$_SESSION['admin_user']??null;
if($_SERVER['REQUEST_METHOD']==='POST'){
 check_csrf();$action=(string)($_POST['action']??'');
 if($action==='login'){
  $u=one($db,"SELECT u.id,u.email,u.password_hash,u.status,GROUP_CONCAT(DISTINCT r.code) AS role_codes FROM users u JOIN organization_user_roles our ON our.user_id=u.id JOIN roles r ON r.id=our.role_id WHERE u.email=? AND our.organization_id=? AND r.code IN ('platform_admin','organization_admin','board','membership_admin','finance','music_manager') GROUP BY u.id LIMIT 1",[trim((string)($_POST['email']??'')),$orgId]);
  if($u&&$u['status']==='active'&&password_verify((string)($_POST['password']??''),$u['password_hash'])){
   session_regenerate_id(true);$_SESSION['admin_user']=['id'=>(int)$u['id'],'email'=>$u['email'],'roles'=>explode(',',(string)$u['role_codes'])];
   $db->prepare("UPDATE users SET last_login_at=NOW() WHERE id=?")->execute([$u['id']]);go();
  } flash('Inloggen mislukt. Controleer je gegevens of accountstatus.');go('login');
 }
 if($action==='logout'){$_SESSION=[];session_destroy();go('login');}
 if(!$me){http_response_code(403);exit('Log eerst in.');}
 if($action==='assign_access'){
  $roles=$me['roles']??[];
  if(!array_intersect($roles,['platform_admin','organization_admin'])){http_response_code(403);exit('Alleen organisatiebeheerders mogen beheerdersrollen toekennen.');}
  $personId=(int)($_POST['person_id']??0);
  $member=one($db,"SELECT p.id,p.email,p.first_name,p.last_name FROM persons p JOIN memberships m ON m.person_id=p.id WHERE p.id=? AND m.organization_id=?",[$personId,$orgId]);
  if(!$member||!filter_var($member['email'],FILTER_VALIDATE_EMAIL)){flash('Lid niet gevonden of heeft geen geldig e-mailadres.');go('module=leden');}
  $selected=array_values(array_unique(array_filter(array_map('strval',$_POST['roles']??[]))));
  $allowed=['organization_admin','board','membership_admin','finance','music_manager','teacher','conductor','member'];
  if(in_array('platform_admin',$roles,true))$allowed[]='platform_admin';
  if(in_array('organization_admin',$selected,true)&&!in_array('platform_admin',$roles,true)) {flash('Alleen een platformbeheerder kan organisatiebeheerder toekennen.');go('module=leden');}
  if(in_array('platform_admin',$selected,true)&&!in_array('platform_admin',$roles,true)){http_response_code(403);exit('Alleen een superbeheerder kan superbeheer toekennen.');}
  $selected=array_values(array_intersect($selected,$allowed));
  if(!$selected){flash('Selecteer minimaal één rol.');go('module=leden');}
  $db->beginTransaction();
  try{
   $user=one($db,"SELECT id FROM users WHERE email=?",[$member['email']]);
   $newAccount=false;
   if(!$user){$db->prepare("INSERT INTO users(person_id,email,password_hash,status) VALUES(?,?,?,'invited')")->execute([$personId,$member['email'],password_hash(bin2hex(random_bytes(32)),PASSWORD_DEFAULT)]);$userId=(int)$db->lastInsertId();$newAccount=true;}
   else{$userId=(int)$user['id'];$db->prepare("UPDATE users SET person_id=? WHERE id=?")->execute([$personId,$userId]);}
   if(in_array('platform_admin',$roles,true))$db->prepare("DELETE FROM organization_user_roles WHERE organization_id=? AND user_id=?")->execute([$orgId,$userId]);else $db->prepare("DELETE our FROM organization_user_roles our JOIN roles r ON r.id=our.role_id WHERE our.organization_id=? AND our.user_id=? AND r.code NOT IN ('platform_admin','organization_admin')")->execute([$orgId,$userId]);
   $findRole=$db->prepare("SELECT id FROM roles WHERE code=?");
   $addRole=$db->prepare("INSERT IGNORE INTO organization_user_roles(organization_id,user_id,role_id) VALUES(?,?,?)");
   foreach($selected as $code){$findRole->execute([$code]);$rid=$findRole->fetchColumn();if($rid)$addRole->execute([$orgId,$userId,(int)$rid]);}
   $db->prepare("UPDATE users SET status='invited' WHERE id=? AND last_login_at IS NULL")->execute([$userId]);
   $db->prepare("UPDATE user_invitations SET used_at=NOW() WHERE user_id=? AND used_at IS NULL")->execute([$userId]);
   $raw=bin2hex(random_bytes(32));$db->prepare("INSERT INTO user_invitations(user_id,token_hash,expires_at) VALUES(?,?,DATE_ADD(NOW(),INTERVAL 48 HOUR))")->execute([$userId,hash('sha256',$raw)]);
   $db->commit();
   $url=((!empty($_SERVER['HTTPS'])&&$_SERVER['HTTPS']!=='off')?'https':'http').'://'.($_SERVER['HTTP_HOST']??'').'/account-activeren?token='.$raw;
   $subject='Uitnodiging beheeromgeving Muziekvereniging Eendracht';
   $body="Beste ".$member['first_name'].",\n\nJe hebt toegang gekregen tot Eendracht Digitaal. Stel binnen 48 uur je wachtwoord in via deze persoonlijke link:\n".$url."\n\nHeb je deze uitnodiging niet verwacht? Dan kun je dit bericht negeren.\n\nMuziekvereniging Eendracht";
   $sent=smtp_send($db,$orgId,$member['email'],$subject,$body);
   flash($sent?'Rol(len) toegekend; de uitnodiging is per e-mail verstuurd.':'Rol(len) toegekend, maar e-mail kon niet worden verstuurd. Controleer de mailconfiguratie en verstuur daarna een nieuwe uitnodiging.');
  }catch(Throwable $e){if($db->inTransaction())$db->rollBack();throw $e;}
  go('module=leden');
 }
 if($action==='save_member'){
  if(!array_intersect($me['roles']??[],['platform_admin','organization_admin','membership_admin'])){http_response_code(403);exit('Niet toegestaan.');}
  $pid=(int)($_POST['person_id']??0);$mid=(int)($_POST['membership_id']??0);$first=trim((string)($_POST['first_name']??''));$last=trim((string)($_POST['last_name']??''));$status=(string)($_POST['status']??'active');
  $exists=one($db,'SELECT p.id FROM persons p JOIN memberships m ON m.person_id=p.id WHERE p.id=? AND m.id=? AND m.organization_id=?',[$pid,$mid,$orgId]);
  if(!$exists||$first===''||$last===''||!in_array($status,['active','pending','paused','ended'],true)){flash('Controleer de lidgegevens.');go('module=leden');}
  try{$db->beginTransaction();$db->prepare('UPDATE persons SET first_name=?,middle_name=?,last_name=?,email=?,phone=?,date_of_birth=?,instrument=? WHERE id=?')->execute([$first,trim((string)($_POST['middle_name']??''))?:null,$last,trim((string)($_POST['email']??''))?:null,trim((string)($_POST['phone']??''))?:null,($_POST['date_of_birth']??'')?:null,trim((string)($_POST['instrument']??''))?:null,$pid]);$db->prepare('UPDATE memberships SET membership_number=?,membership_type=?,status=?,start_date=? WHERE id=? AND organization_id=?')->execute([trim((string)($_POST['membership_number']??''))?:null,trim((string)($_POST['membership_type']??'Lid'))?:'Lid',$status,($_POST['start_date']??'')?:null,$mid,$orgId]);$db->commit();flash('Lidgegevens bijgewerkt.');}catch(Throwable $e){if($db->inTransaction())$db->rollBack();error_log('Eendracht member update failed: '.$e->getMessage());flash('Lid bijwerken is niet gelukt. Controleer het lidnummer.');}go('module=leden');
 }
 if($action==='member'){
  $first=trim((string)($_POST['first_name']??''));$last=trim((string)($_POST['last_name']??''));
  $status=(string)($_POST['status']??'active');
  $membershipNumber=trim((string)($_POST['membership_number']??''))?:null;
  if($first===''||$last===''||!in_array($status,['pending','active','paused'],true)){
   flash('Vul een voornaam, achternaam en geldige lidstatus in.');go('module=leden');
  }
  $db->beginTransaction();
  try{
   $db->prepare("INSERT INTO persons(first_name,middle_name,last_name,email,phone,date_of_birth,instrument) VALUES(?,?,?,?,?,?,?)")->execute([$first,trim((string)($_POST['middle_name']??''))?:null,$last,trim((string)($_POST['email']??''))?:null,trim((string)($_POST['phone']??''))?:null,($_POST['date_of_birth']??'')?:null,trim((string)($_POST['instrument']??''))?:null]);
   $person=(int)$db->lastInsertId();
   $db->prepare("INSERT INTO memberships(organization_id,person_id,membership_number,membership_type,status,start_date) VALUES(?,?,?,?,?,?)")->execute([$orgId,$person,$membershipNumber,trim((string)($_POST['membership_type']??'Lid'))?:'Lid',$status,($_POST['start_date']??'')?:null]);
   $db->commit();flash('Lid opgeslagen.');
  }catch(Throwable $e){
   if($db->inTransaction())$db->rollBack();
   error_log('Eendracht member create failed: '.$e->getMessage());
   $msg='Lid opslaan is niet gelukt. ';
   if(str_contains(strtolower($e->getMessage()),'instrument')||str_contains(strtolower($e->getMessage()),'unknown column'))$msg.='Controleer of database-migratie 003 is uitgevoerd.';
   elseif(str_contains(strtolower($e->getMessage()),'duplicate'))$msg.='Dit lidnummer bestaat al. Gebruik een ander lidnummer.';
   else $msg.='Controleer de ingevoerde gegevens en de database-inrichting.';
   flash($msg);
  }
  go('module=leden');
 }
 if($action==='work'){
  $db->prepare("INSERT INTO music_works(organization_id,title,type,composer,arranger,publisher,ensemble,notes) VALUES(?,?,?,?,?,?,?,?)")->execute([$orgId,trim($_POST['title']),trim($_POST['type']??'')?:null,trim($_POST['composer']??''),trim($_POST['arranger']??''),trim($_POST['publisher']??''),trim($_POST['ensemble']??''),trim($_POST['notes']??'')]);
  flash('Muziekstuk opgeslagen.');go('module=bladmuziek');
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
     $db->prepare("INSERT INTO music_works(organization_id,title,type,composer,arranger,publisher,ensemble,notes) VALUES(?,?,?,?,?,?,?,?)")->execute([$orgId,$title,trim((string)($r['type']??''))?:null,trim((string)($r['componist']??'')),trim((string)($r['arrangeur']??'')),trim((string)($r['uitgever']??'')),trim((string)($r['orkest / sectie']??'')),trim((string)($r['notities']??''))]);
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
  $id=(int)$_POST['id'];$db->prepare("UPDATE shop_products SET name=?,description=?,price=?,stock=?,is_active=? WHERE id=? AND organization_id=?")->execute([trim($_POST['name']),trim($_POST['description']??''),(float)$_POST['price'],($_POST['stock']??'')===''?null:(int)$_POST['stock'],isset($_POST['is_active'])?1:0,$id,$orgId]);
  flash('Product bijgewerkt.');go('module=verkoop');
 }
 if($action==='edit_event'){
  $id=(int)$_POST['id'];$eventType=($_POST['event_type']??'event')==='action'?'action':'event';
  $startsAt=str_replace('T',' ',(string)$_POST['starts_at']);if(strlen($startsAt)===16)$startsAt.=':00';
  $ticketPrice=$eventType==='event'?max(0,(float)($_POST['ticket_price']??0)):0.0;
  $capacity=$eventType==='event'&&($_POST['ticket_capacity']??'')!==''?(int)$_POST['ticket_capacity']:null;
  $db->beginTransaction();
  try{
   $db->prepare("UPDATE events SET title=?,description=?,venue=?,starts_at=?,ticket_price=?,ticket_capacity=?,sales_open=?,event_type=? WHERE id=? AND organization_id=?")->execute([trim($_POST['title']),trim($_POST['description']??''),trim($_POST['venue']??''),$startsAt,$ticketPrice,$capacity,isset($_POST['sales_open'])?1:0,$eventType,$id,$orgId]);
   $db->prepare("DELETE ep FROM event_products ep JOIN events e ON e.id=ep.event_id WHERE ep.event_id=? AND e.organization_id=?")->execute([$id,$orgId]);
   $link=$db->prepare("INSERT IGNORE INTO event_products(event_id,product_id) SELECT ?,id FROM shop_products WHERE id=? AND organization_id=? AND is_active=1");
   foreach(array_unique(array_map('intval',$_POST['product_ids']??[])) as $pid){if($pid>0)$link->execute([$id,$pid,$orgId]);}
   $db->commit();
  }catch(Throwable $e){if($db->inTransaction())$db->rollBack();error_log('Eendracht event update failed: '.$e->getMessage());flash('Bijwerken is niet gelukt. Controleer of database-migratie 003 is uitgevoerd.');go('module=verkoop');}
  flash('Evenement / actie bijgewerkt.');go('module=verkoop');
 }
 if($action==='product'){
  $db->prepare("INSERT INTO shop_products(organization_id,name,description,price,stock) VALUES(?,?,?,?,?)")->execute([$orgId,trim($_POST['name']),trim($_POST['description']??''),(float)$_POST['price'],($_POST['stock']??'')===''?null:(int)$_POST['stock']]);
  flash('Product opgeslagen.');go('module=verkoop');
 }
 if($action==='event'){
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
   $db->prepare("INSERT INTO events(organization_id,title,description,venue,starts_at,ticket_price,ticket_capacity,event_type) VALUES(?,?,?,?,?,?,?,?)")->execute([$orgId,trim($_POST['title']),trim($_POST['description']??''),trim($_POST['venue']??''),$startsAt,$ticketPrice,$capacity,$eventType]);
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
}
// CSV-export voor Excel; alleen beschikbaar na aanmelden.
if(isset($_GET['export'])&&$me){
 $kind=(string)$_GET['export'];
 if($kind==='leden'){
  header('Content-Type: text/csv; charset=UTF-8');header('Content-Disposition: attachment; filename="eendracht-leden.csv"');
  echo "\\xEF\\xBB\\xBF";$out=fopen('php://output','w');fputcsv($out,['Lidnummer','Voornaam','Tussenvoegsel','Achternaam','E-mail','Telefoon','Geboortedatum','Instrument','Type lid','Status','Startdatum'],';');
  foreach(rows($db,"SELECT m.membership_number,p.first_name,p.middle_name,p.last_name,p.email,p.phone,p.date_of_birth,p.instrument,m.membership_type,m.status,m.start_date FROM memberships m JOIN persons p ON p.id=m.person_id WHERE m.organization_id=? ORDER BY p.last_name,p.first_name",[$orgId]) as $r)fputcsv($out,$r,';');
  fclose($out);exit;
 }
 if($kind==='bladmuziek'){
  header('Content-Type: text/csv; charset=UTF-8');header('Content-Disposition: attachment; filename="eendracht-bladmuziek.csv"');
  echo "\\xEF\\xBB\\xBF";$out=fopen('php://output','w');fputcsv($out,['Titel','Type','Componist','Arrangeur','Uitgever','Orkest / sectie','Notities'],';');
  foreach(rows($db,"SELECT title,type,composer,arranger,publisher,ensemble,notes FROM music_works WHERE organization_id=? ORDER BY title",[$orgId]) as $r)fputcsv($out,$r,';');
  fclose($out);exit;
 }
}
if(isset($_GET['download'])&&$me){$f=one($db,"SELECT stored_name,original_name FROM sheet_files WHERE id=? AND organization_id=?",[(int)$_GET['download'],$orgId]);if($f){$path=dirname(__DIR__).'/storage/'.$f['stored_name'];if(is_file($path)){header('Content-Type: application/pdf');header('Content-Disposition: attachment; filename="'.rawurlencode($f['original_name']).'"');header('Content-Length: '.filesize($path));readfile($path);exit;}}http_response_code(404);exit('Bestand niet gevonden.');}
$module=(string)($_GET['module']??'dashboard');$flash=$_SESSION['flash']??'';unset($_SESSION['flash']);
?><!doctype html><html lang="nl"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Eendracht Digitaal</title><link rel="stylesheet" href="/assets/css/admin.css"></head><body><header><a href="/beheer"><strong>Eendracht Digitaal</strong><small>Beheeromgeving</small></a><?php if($me):?><span><?=e($me['email'])?></span><form method="post"><input type="hidden" name="csrf" value="<?=e(csrf())?>"><button name="action" value="logout">Uitloggen</button></form><?php endif;?></header>
<?php if($flash):?><div class="flash"><?=e($flash)?></div><?php endif;?>
<?php if(!$me):?><main class="login"><h1>Inloggen</h1><p>Beveiligde beheeromgeving van Muziekvereniging Eendracht.</p><form method="post"><input type="hidden" name="csrf" value="<?=e(csrf())?>"><input type="hidden" name="action" value="login"><label>E-mailadres<input type="email" name="email" required autocomplete="username"></label><label>Wachtwoord<input type="password" name="password" required autocomplete="current-password"></label><button>Inloggen</button></form><p><a href="/wachtwoord-vergeten">Wachtwoord vergeten?</a></p></main>
<?php else:?><div class="layout"><nav><a href="/beheer">Dashboard</a><a href="/beheer?module=leden">Ledenadministratie</a><a href="/beheer?module=bladmuziek">Bladmuziekarchief</a><a href="/beheer?module=verkoop">Producten & concertkaarten</a><?php if(array_intersect($me['roles']??[],['platform_admin','organization_admin'])):?><a href="/beheer?module=techniek">Techniek & documentatie</a><a href="/beheer/mailinstellingen">E-mailinstellingen</a><?php endif;?></nav><main>
<?php if($module==='techniek'):?><?php if(!array_intersect($me['roles']??[],['platform_admin','organization_admin'])){http_response_code(403);exit('Geen toegang.');}?>
<h1>Techniek & documentatie</h1>
<p>Technisch naslagpunt voor beheer van Eendracht Digitaal. Bijgewerkt: 17 december 2026. De uitgebreide documentatie staat in de GitHub-repository.</p>
<section class="panel"><h2>Technische opzet – gekozen producten en versies</h2><table><thead><tr><th>Onderdeel</th><th>Gekozen oplossing</th><th>Versie / status</th></tr></thead><tbody><tr><td>Applicatie</td><td>Maatwerk PHP (geen WordPress)</td><td>PHP 8.6 ingesteld bij WebReus; TEST/PRODUCTIE-host controleren</td></tr><tr><td>Database</td><td>MySQL-compatibel: InnoDB, utf8mb4</td><td>MySQL/MariaDB en exacte versie op hosting nog verifiëren</td></tr><tr><td>Databasekoppeling</td><td>PHP PDO + MySQL-driver</td><td>PDO-emulated prepares uitgeschakeld</td></tr><tr><td>Webserver</td><td>Apache/.htaccess, URL-rewrites</td><td>Apache-versie/modules nog verifiëren</td></tr><tr><td>CI</td><td>GitHub Actions, actions/checkout@v4, shivammathur/setup-php@v2</td><td>PHP-lint op PHP 8.6</td></tr><tr><td>TEST-deployment</td><td>GitHub Actions + FTPS</td><td>FTPS-secrets; workflowdetails in repository</td></tr><tr><td>Mail</td><td>Eigen PHP SMTP-helper</td><td>STARTTLS/SSL; AES-256-GCM voor SMTP-wachtwoord</td></tr><tr><td>Bestanden</td><td>Lokale beschermde serveropslag</td><td>PDF in site/storage/music</td></tr></tbody></table><p>De exacte serverversies zijn niet in de broncode vastgelegd. Deze moeten op de hosting worden gecontroleerd; er worden geen versies gegokt. <a href="https://github.com/veronvanbeuningen/vb74-web-development-platform">GitHub-repository openen</a> · <a href="https://github.com/veronvanbeuningen/vb74-web-development-platform/blob/develop/docs/technisch-overzicht.md">Volledig technisch overzicht</a></p></section>
<section class="panel"><h2>Omgevingen en branches</h2><ul><li><strong>TEST:</strong> test.vb74.nl – integratie en acceptatie; gekoppeld aan <code>develop</code>.</li><li><strong>PRODUCTIE:</strong> productie.vb74.nl – aparte database en afzonderlijke handmatige release.</li><li><strong>main:</strong> baseline/historische branch.</li><li><strong>develop:</strong> integratiebranch; merge activeert TEST-deployment.</li><li><strong>feature/* en fix/*:</strong> wijzigingen via pull request naar develop.</li></ul><p>Openstaande wijziging op peildatum: <a href="https://github.com/veronvanbeuningen/vb74-web-development-platform/pull/26">PR #26 – Type in muziekarchief</a>. Niet samengevoegd; migratie 006 is daarom nog niet als uitgerold beschouwd.</p></section>
<section class="panel"><h2>Tools en deployment</h2><ul><li>PHP 8.2, MySQL/MariaDB, PDO en Apache/.htaccess.</li><li>GitHub: repository, commits, branches en pull requests.</li><li>GitHub Actions: PHP-syntaxcontrole en TEST-deployment.</li><li>FTPS: publicatie van de sitebestanden; inloggegevens uitsluitend als GitHub Secrets.</li><li>SMTP-helper in PHP: uitnodigingen, bestellingen en wachtwoordherstel.</li></ul><p>Databaseconfiguratie staat op de server in de afgeschermde map <code>site/config/</code>. Geheimen horen nooit in Git of documentatie.</p></section>
<section class="panel"><h2>Functionaliteiten</h2><ul><li>Publieke verenigingswebsite en OPMAAT-route.</li><li>Ledenadministratie met geboortedatum, instrument en CSV-import/export.</li><li>Rollen en accountuitnodigingen, accountactivering en wachtwoordherstel.</li><li>Bladmuziekcatalogus en beveiligde PDF-opslag; Type volgt via PR #26.</li><li>Productbeheer, evenementen en acties met meerdere bestelbare producten.</li><li>Publieke bestelformulieren, orderbeheer en handmatige betalingsregistratie.</li><li>SMTP-instellingen, testmail en order-/uitnodigingsmails.</li></ul></section>
<section class="panel"><h2>Database-migraties</h2><ol><li><code>001_initial_schema.sql</code> – kernschema.</li><li><code>002_eendracht_digitaal_modules.sql</code> – muziekbestanden, verkoop en evenementen.</li><li><code>003_members_import_actions.sql</code> – instrument, acties en productkoppelingen.</li><li><code>004_user_invitations.sql</code> – accountuitnodigingen.</li><li><code>005_mail_and_password_resets.sql</code> – SMTP en wachtwoordreset.</li><li><code>006_music_work_type.sql</code> – Type in muziekarchief; pas uitvoeren na merge en TEST-release van PR #26.</li></ol><p>Voer migraties eerst uit op TEST. PRODUCTIE alleen na expliciete vrijgave.</p></section>
<section class="panel"><h2>Beheer- en releaseafspraken</h2><ul><li>Werk in feature/fix-branches en maak een pull request naar develop.</li><li>Werk README, technische documentatie en deze pagina bij als techniek, functionaliteit, rollen, routes of migraties veranderen.</li><li>Controleer Actions-resultaat en test de functionaliteit op TEST.</li><li>Productie blijft onaangeroerd zonder expliciete toestemming.</li></ul><p><a href="https://github.com/veronvanbeuningen/vb74-web-development-platform/blob/develop/README.md">README</a> · <a href="https://github.com/veronvanbeuningen/vb74-web-development-platform/tree/develop/site/database/migrations">Alle database-migraties</a></p></section>
<?php elseif($module==='leden'):?><h1>Ledenadministratie</h1><section class="panel"><h2>Nieuw lid</h2><form method="post" class="grid"><input type="hidden" name="csrf" value="<?=e(csrf())?>"><input type="hidden" name="action" value="member"><label>Voornaam<input name="first_name" required></label><label>Tussenvoegsel<input name="middle_name"></label><label>Achternaam<input name="last_name" required></label><label>E-mail<input type="email" name="email"></label><label>Telefoon<input name="phone"></label><label>Geboortedatum<input type="date" name="date_of_birth"></label><label>Instrument<input name="instrument" placeholder="Bijv. trompet"></label><label>Lidnummer<input name="membership_number"></label><label>Type lid<input name="membership_type" value="Lid"></label><label>Status<select name="status"><option value="active">Actief</option><option value="pending">In afwachting</option><option value="paused">Gepauzeerd</option></select></label><label>Startdatum<input type="date" name="start_date"></label><button>Opslaan</button></form></section><section class="panel"><h2>Excel importeren / exporteren</h2><p>Gebruik CSV met puntkomma's; Excel kan dit bestand direct openen.</p><p><a href="/beheer?export=leden">Leden exporteren naar Excel</a></p><form method="post" enctype="multipart/form-data" class="grid"><input type="hidden" name="csrf" value="<?=e(csrf())?>"><input type="hidden" name="action" value="import_members"><label>CSV-bestand<input type="file" name="csv" accept=".csv,text/csv" required></label><button>Importeer leden</button></form></section><section class="panel"><h2>Beheerrollen en toegang</h2><p>Beheerdersrollen kunnen alleen door organisatiebeheerders worden toegekend. Het lid ontvangt een uitnodiging om zelf een wachtwoord in te stellen.</p><?php foreach(rows($db,"SELECT p.id,p.first_name,p.middle_name,p.last_name,p.email,u.id AS user_id,GROUP_CONCAT(DISTINCT r.code) AS role_codes FROM memberships m JOIN persons p ON p.id=m.person_id LEFT JOIN users u ON u.person_id=p.id LEFT JOIN organization_user_roles our ON our.user_id=u.id AND our.organization_id=m.organization_id LEFT JOIN roles r ON r.id=our.role_id WHERE m.organization_id=? GROUP BY p.id,u.id ORDER BY p.last_name,p.first_name",[$orgId]) as $access):?><form method="post" class="grid" style="border-top:1px solid #e8edf2;padding:12px 0"><input type="hidden" name="csrf" value="<?=e(csrf())?>"><input type="hidden" name="action" value="assign_access"><input type="hidden" name="person_id" value="<?=$access['id']?>"><strong><?=e(trim($access['first_name'].' '.$access['middle_name'].' '.$access['last_name']))?></strong><span><?=e($access['email']??'Geen e-mailadres')?></span><?php foreach(['platform_admin'=>'Superbeheerder','organization_admin'=>'Organisatiebeheerder (alle rechten)','board'=>'Bestuur','membership_admin'=>'Ledenadministratie','finance'=>'Financieel beheer','music_manager'=>'Muziekbeheer','teacher'=>'Docent','conductor'=>'Dirigent','member'=>'Lid'] as $code=>$label):?><?php if(!in_array($code,['organization_admin','platform_admin'],true)||in_array('platform_admin',$me['roles']??[],true)):?><label><input type="checkbox" name="roles[]" value="<?=$code?>" <?=in_array($code,explode(',',(string)$access['role_codes']),true)?'checked':''?>> <?=e($label)?></label><?php endif;?><?php endforeach;?><button <?=empty($access['email'])?'disabled':''?>>Rollen opslaan en uitnodigen</button></form><?php endforeach;?></section><?php $editId=(int)($_GET['edit']??0);$edit= $editId?one($db,"SELECT p.*,m.id AS membership_id,m.membership_number,m.membership_type,m.status,m.start_date FROM persons p JOIN memberships m ON m.person_id=p.id WHERE p.id=? AND m.organization_id=? LIMIT 1",[$editId,$orgId]):null;?>
<?php if($edit):?><section class="panel"><h2>Lid aanpassen: <?=e(trim($edit['first_name'].' '.$edit['middle_name'].' '.$edit['last_name']))?></h2><form method="post" class="grid"><input type="hidden" name="csrf" value="<?=e(csrf())?>"><input type="hidden" name="action" value="save_member"><input type="hidden" name="person_id" value="<?=$edit['id']?>"><input type="hidden" name="membership_id" value="<?=$edit['membership_id']?>"><label>Voornaam<input name="first_name" value="<?=e($edit['first_name'])?>" required></label><label>Tussenvoegsel<input name="middle_name" value="<?=e($edit['middle_name']??'')?>"></label><label>Achternaam<input name="last_name" value="<?=e($edit['last_name'])?>" required></label><label>E-mail<input type="email" name="email" value="<?=e($edit['email']??'')?>"></label><label>Telefoon<input name="phone" value="<?=e($edit['phone']??'')?>"></label><label>Geboortedatum<input type="date" name="date_of_birth" value="<?=e($edit['date_of_birth']??'')?>"></label><label>Instrument<input name="instrument" value="<?=e($edit['instrument']??'')?>"></label><label>Lidnummer<input name="membership_number" value="<?=e($edit['membership_number']??'')?>"></label><label>Type lid<input name="membership_type" value="<?=e($edit['membership_type']??'Lid')?>"></label><label>Status<select name="status"><?php foreach(['active'=>'Actief','pending'=>'In afwachting','paused'=>'Gepauzeerd','ended'=>'Beëindigd'] as $v=>$label):?><option value="<?=$v?>" <?=$edit['status']===$v?'selected':''?>><?=$label?></option><?php endforeach;?></select></label><label>Startdatum<input type="date" name="start_date" value="<?=e($edit['start_date']??'')?>"></label><button>Wijzigingen opslaan</button><a href="/beheer?module=leden">Annuleren</a></form></section>
<?php if($edit && filter_var((string)$edit['email'],FILTER_VALIDATE_EMAIL)):?>
<?php $editAccess=one($db,"SELECT u.id,GROUP_CONCAT(DISTINCT r.code) AS role_codes FROM users u LEFT JOIN organization_user_roles our ON our.user_id=u.id AND our.organization_id=? LEFT JOIN roles r ON r.id=our.role_id WHERE u.person_id=? GROUP BY u.id",[$orgId,$edit['id']]);?>
<section class="panel"><h2>Rollen en accounttoegang</h2><p>Vink de gewenste rollen aan en sla op. Een gebruiker ontvangt een uitnodiging om een account te activeren of opnieuw toegang in te stellen.</p>
<form method="post" class="grid"><input type="hidden" name="csrf" value="<?=e(csrf())?>"><input type="hidden" name="action" value="assign_access"><input type="hidden" name="person_id" value="<?=$edit['id']?>">
<?php foreach(['platform_admin'=>'Superbeheerder','organization_admin'=>'Organisatiebeheerder (alle rechten)','board'=>'Bestuur','membership_admin'=>'Ledenadministratie','finance'=>'Financieel beheer','music_manager'=>'Muziekbeheer','teacher'=>'Docent','conductor'=>'Dirigent','member'=>'Lid'] as $code=>$label):?>
<?php if(in_array($code,['platform_admin','organization_admin'],true)&&!in_array('platform_admin',$me['roles']??[],true)):?><span><?=e($label)?> (alleen superbeheer)</span><?php else:?><label><input type="checkbox" name="roles[]" value="<?=$code?>" <?=in_array($code,explode(',',(string)($editAccess['role_codes']??'')),true)?'checked':''?>> <?=e($label)?></label><?php endif;?>
<?php endforeach;?><button>Rollen opslaan en uitnodiging versturen</button></form></section><?php endif;?>
<?php endif;?>
<section class="panel"><h2>Ledenoverzicht</h2><p>Klik op een lid om de gegevens aan te passen.</p><table><tr><th>Naam</th><th>E-mail</th><th>Geboortedatum</th><th>Instrument</th><th>Lidnummer</th><th>Status</th><th>Rollen</th></tr><?php foreach(rows($db,"SELECT p.id,p.first_name,p.middle_name,p.last_name,p.email,p.date_of_birth,p.instrument,m.membership_number,m.status,GROUP_CONCAT(DISTINCT r.name ORDER BY r.name SEPARATOR ', ') AS role_names FROM memberships m JOIN persons p ON p.id=m.person_id LEFT JOIN users u ON u.person_id=p.id LEFT JOIN organization_user_roles our ON our.user_id=u.id AND our.organization_id=m.organization_id LEFT JOIN roles r ON r.id=our.role_id WHERE m.organization_id=? GROUP BY p.id,m.id ORDER BY p.last_name,p.first_name",[$orgId]) as $r):?><tr><td><a href="/beheer?module=leden&edit=<?=$r['id']?>"><?=e(trim($r['first_name'].' '.$r['middle_name'].' '.$r['last_name']))?></a></td><td><?=e($r['email']??'')?></td><td><?=e($r['date_of_birth']??'')?></td><td><?=e($r['instrument']??'')?></td><td><?=e($r['membership_number']??'')?></td><td><?=e($r['status'])?></td><td><?=e($r['role_names']?:'Geen accountrollen')?></td></tr><?php endforeach;?></table></section>
<?php elseif($module==='bladmuziek'):?><h1>Bladmuziekarchief</h1><section class="panel"><h2>Excel importeren / exporteren</h2><p><a href="/beheer?export=bladmuziek">Bladmuziek exporteren naar Excel</a></p><form method="post" enctype="multipart/form-data" class="grid"><input type="hidden" name="csrf" value="<?=e(csrf())?>"><input type="hidden" name="action" value="import_works"><label>CSV-bestand<input type="file" name="csv" accept=".csv,text/csv" required></label><button>Importeer bladmuziek</button></form></section><section class="panel"><h2>Muziekstuk toevoegen</h2><form method="post" class="grid"><input type="hidden" name="csrf" value="<?=e(csrf())?>"><input type="hidden" name="action" value="work"><label>Titel<input name="title" required></label><label>Type<input name="type" placeholder="Bijv. mars, concertwerk, muziekstuk"></label><label>Componist<input name="composer"></label><label>Arrangeur<input name="arranger"></label><label>Uitgever<input name="publisher"></label><label>Orkest / sectie<input name="ensemble"></label><label>Notities<input name="notes"></label><button>Opslaan</button></form></section><section class="panel"><h2>Partituur uploaden (PDF)</h2><form method="post" enctype="multipart/form-data" class="grid"><input type="hidden" name="csrf" value="<?=e(csrf())?>"><input type="hidden" name="action" value="upload"><label>Muziekstuk<select name="work_id"><option value="0">Niet gekoppeld</option><?php foreach(rows($db,"SELECT id,title FROM music_works WHERE organization_id=? ORDER BY title",[$orgId]) as $w):?><option value="<?=$w['id']?>"><?=e($w['title'])?></option><?php endforeach;?></select></label><label>PDF-bestand<input type="file" name="sheet" accept="application/pdf" required></label><button>Uploaden</button></form></section><section class="panel"><h2>Archief</h2><table><tr><th>Titel</th><th>Type</th><th>Componist</th><th>Bestand</th></tr><?php foreach(rows($db,"SELECT w.title,w.type,w.composer,s.id,s.original_name FROM music_works w LEFT JOIN sheet_files s ON s.work_id=w.id WHERE w.organization_id=? ORDER BY w.title",[$orgId]) as $r):?><tr><td><?=e($r['title'])?></td><td><?=e($r['type']??'')?></td><td><?=e($r['composer']??'')?></td><td><?php if($r['id']):?><a href="/beheer?download=<?=$r['id']?>"><?=e($r['original_name'])?></a><?php else:?>Nog geen PDF<?php endif;?></td></tr><?php endforeach;?></table></section>
<?php elseif($module==='verkoop'):?><h1>Producten & concertkaarten</h1><section class="panel"><h2>Product toevoegen</h2><form method="post" class="grid"><input type="hidden" name="csrf" value="<?=e(csrf())?>"><input type="hidden" name="action" value="product"><label>Product<input name="name" required></label><label>Prijs (€)<input type="number" step=".01" min="0" name="price" required></label><label>Voorraad (leeg = onbeperkt)<input type="number" min="0" name="stock"></label><label>Omschrijving<input name="description"></label><button>Product opslaan</button></form></section><section class="panel"><h2>Aangemaakte producten bewerken</h2><?php foreach(rows($db,"SELECT * FROM shop_products WHERE organization_id=? ORDER BY name",[$orgId]) as $p):?><form method="post" class="grid" style="border-top:1px solid #e8edf2;padding:15px 0"><input type="hidden" name="csrf" value="<?=e(csrf())?>"><input type="hidden" name="action" value="edit_product"><input type="hidden" name="id" value="<?=$p['id']?>"><label>Product<input name="name" value="<?=e($p['name'])?>" required></label><label>Prijs (€)<input type="number" step=".01" min="0" name="price" value="<?=e((string)$p['price'])?>" required></label><label>Voorraad<input type="number" min="0" name="stock" value="<?=e((string)($p['stock']??''))?>"></label><label>Omschrijving<input name="description" value="<?=e($p['description']??'')?>"></label><label><input type="checkbox" name="is_active" value="1" <?=$p['is_active']?'checked':''?>> Actief / bestelbaar</label><button>Product bijwerken</button></form><?php endforeach;?></section><section class="panel"><h2>Concert of actie aanmaken</h2><form method="post" class="grid" id="create-event-form"><input type="hidden" name="csrf" value="<?=e(csrf())?>"><input type="hidden" name="action" value="event"><label>Naam<input name="title" required></label><label>Type<select name="event_type" id="new-event-type"><option value="event">Concert / evenement</option><option value="action">Actie</option></select></label><label>Datum en tijd<input type="datetime-local" name="starts_at" required></label><label>Locatie<input name="venue"></label><label id="new-ticket-price">Ticketprijs (€)<input type="number" step=".01" min="0" name="ticket_price" value="0"></label><label id="new-ticket-capacity">Aantal tickets / capaciteit<input type="number" min="1" name="ticket_capacity"></label><label>Omschrijving<input name="description"></label><label id="new-action-products">Producten voor deze actie<select name="product_ids[]" multiple size="5"><?php foreach(rows($db,"SELECT id,name,price FROM shop_products WHERE organization_id=? AND is_active=1 ORDER BY name",[$orgId]) as $p):?><option value="<?=$p['id']?>"><?=e($p['name'])?> – € <?=number_format((float)$p['price'],2,',','.')?></option><?php endforeach;?></select><small>Selecteer één of meer producten. De productprijzen worden gebruikt in het bestelformulier.</small></label><button>Opslaan</button></form><script>(()=>{const type=document.getElementById('new-event-type'),price=document.getElementById('new-ticket-price'),capacity=document.getElementById('new-ticket-capacity'),products=document.getElementById('new-action-products');function sync(){const action=type.value==='action';price.hidden=action;capacity.hidden=action;products.hidden=!action;price.querySelector('input').required=!action;}type.addEventListener('change',sync);sync();})();</script></section><section class="panel"><h2>Aangemaakte evenementen en acties bewerken</h2><?php foreach(rows($db,"SELECT * FROM events WHERE organization_id=? ORDER BY starts_at DESC",[$orgId]) as $ev):?><form method="post" class="grid" style="border-top:1px solid #e8edf2;padding:15px 0"><input type="hidden" name="csrf" value="<?=e(csrf())?>"><input type="hidden" name="action" value="edit_event"><input type="hidden" name="id" value="<?=$ev['id']?>"><label>Naam<input name="title" value="<?=e($ev['title'])?>" required></label><label>Type<select name="event_type"><option value="event" <?=$ev['event_type']==='event'?'selected':''?>>Evenement / concert</option><option value="action" <?=$ev['event_type']==='action'?'selected':''?>>Actie</option></select></label><label>Datum en tijd<input type="datetime-local" name="starts_at" value="<?=e(date('Y-m-d\\TH:i',strtotime($ev['starts_at'])))?>" required></label><label>Locatie<input name="venue" value="<?=e($ev['venue']??'')?>"></label><label>Ticketprijs (€)<input type="number" step=".01" min="0" name="ticket_price" value="<?=e((string)$ev['ticket_price'])?>"></label><label>Capaciteit<input type="number" min="1" name="ticket_capacity" value="<?=e((string)($ev['ticket_capacity']??''))?>"></label><label>Omschrijving<input name="description" value="<?=e($ev['description']??'')?>"></label><label><input type="checkbox" name="sales_open" value="1" <?=$ev['sales_open']?'checked':''?>> Verkoop open</label><label>Producten bij deze actie<select name="product_ids[]" multiple size="4"><?php foreach(rows($db,"SELECT id,name FROM shop_products WHERE organization_id=? AND is_active=1 ORDER BY name",[$orgId]) as $p):?><option value="<?=$p['id']?>" <?=one($db,"SELECT event_id FROM event_products WHERE event_id=? AND product_id=?",[$ev['id'],$p['id']])?'selected':''?>><?=e($p['name'])?></option><?php endforeach;?></select></label><button>Evenement / actie bijwerken</button></form><?php endforeach;?></section><section class="panel"><h2>Verkoop registreren</h2><form method="post" class="grid"><input type="hidden" name="csrf" value="<?=e(csrf())?>"><input type="hidden" name="action" value="order"><label>Type<select name="order_type"><option value="product">Product</option><option value="ticket">Concertkaart</option></select></label><label>Klantnaam<input name="customer_name" required></label><label>E-mail<input type="email" name="customer_email"></label><label>Artikel / concert<input name="item_name" required></label><label>Aantal<input type="number" name="quantity" min="1" max="500" value="1" required></label><label>Prijs per stuk (€)<input type="number" name="unit_price" min="0" step=".01" required></label><label>Notitie<input name="notes"></label><button>Verkoop registreren</button></form></section><section class="panel"><h2>Bestellingen en betalingen</h2><table><tr><th>Order</th><th>Klant</th><th>Type</th><th>Totaal</th><th>Status</th><th>Betaling registreren</th></tr><?php foreach(rows($db,"SELECT * FROM sales_orders WHERE organization_id=? ORDER BY created_at DESC LIMIT 100",[$orgId]) as $o):?><tr><td><?=e($o['order_number'])?></td><td><?=e($o['customer_name'])?></td><td><?=e($o['order_type'])?></td><td>€ <?=number_format((float)$o['total_amount'],2,',','.')?></td><td><?=e($o['status'])?></td><td><form method="post" class="inline"><input type="hidden" name="csrf" value="<?=e(csrf())?>"><input type="hidden" name="action" value="payment"><input type="hidden" name="order_id" value="<?=$o['id']?>"><input type="number" name="amount" step=".01" min="0" value="<?=e((string)$o['total_amount'])?>" required><select name="method"><option value="bank_transfer">Bank</option><option value="cash">Contant</option><option value="pin">Pin</option><option value="online">Online</option><option value="other">Anders</option></select><select name="status"><option value="paid">Betaald</option><option value="pending">Openstaand</option></select><input name="reference" placeholder="Kenmerk"><button>Opslaan</button></form></td></tr><?php endforeach;?></table></section>
<?php else:?><h1>Eendracht Digitaal</h1><p>Centraal beheer voor de vereniging.</p><div class="tiles"><a href="/beheer?module=leden"><strong>Ledenadministratie</strong><span>Personen en lidmaatschappen</span></a><a href="/beheer?module=bladmuziek"><strong>Bladmuziekarchief</strong><span>Catalogus en beveiligde PDF's</span></a><a href="/beheer?module=verkoop"><strong>Producten & concertkaarten</strong><span>Verkoop, bestellingen en betalingen</span></a></div><?php endif;?></main></div><?php endif;?></body></html>
