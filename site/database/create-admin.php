<?php
declare(strict_types=1);
/**
 * Run once from SSH/CLI: php site/database/create-admin.php admin@example.nl
 * It prompts for the password and refuses to create a second initial admin.
 */
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }
require_once dirname(__DIR__).'/app/bootstrap.php';
$db=app_db();
if(!$db){fwrite(STDERR,"Databaseverbinding ontbreekt.\n");exit(1);}
$email=$argv[1]??'';
if(!filter_var($email,FILTER_VALIDATE_EMAIL)){fwrite(STDERR,"Gebruik: php create-admin.php beheer@voorbeeld.nl\n");exit(1);}
$org=$db->query("SELECT id FROM organizations WHERE code='eendracht' LIMIT 1")->fetch();
if(!$org){fwrite(STDERR,"Organisatie ontbreekt. Voer eerst migratie 001 uit.\n");exit(1);}
$exists=$db->query("SELECT COUNT(*) FROM organization_user_roles our JOIN roles r ON r.id=our.role_id WHERE our.organization_id=".(int)$org['id']." AND r.code IN ('platform_admin','organization_admin')")->fetchColumn();
if((int)$exists>0){fwrite(STDERR,"Er bestaat al een beheerder; maak extra accounts via gebruikersbeheer.\n");exit(1);}
fwrite(STDOUT,"Kies een sterk wachtwoord (minimaal 14 tekens): ");
$password=trim((string)fgets(STDIN));
if(strlen($password)<14){fwrite(STDERR,"Wachtwoord te kort.\n");exit(1);}
$hash=password_hash($password,PASSWORD_DEFAULT);
$db->beginTransaction();
$q=$db->prepare("INSERT INTO users(email,password_hash,status) VALUES(?,?,'active')");
$q->execute([$email,$hash]);$uid=(int)$db->lastInsertId();
$rid=$db->query("SELECT id FROM roles WHERE code='organization_admin'")->fetchColumn();
$db->prepare("INSERT INTO organization_user_roles(organization_id,user_id,role_id) VALUES(?,?,?)")->execute([(int)$org['id'],$uid,(int)$rid]);
$db->commit();
fwrite(STDOUT,"Beheeraccount aangemaakt voor {$email}. Verwijder dit hulpscript na gebruik.\n");
