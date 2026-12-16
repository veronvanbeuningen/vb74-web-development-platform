<?php
declare(strict_types=1);
date_default_timezone_set(getenv('APP_TIMEZONE') ?: 'Europe/Amsterdam');
function app_db(): ?PDO {
 static $pdo=null; static $attempted=false;
 if($attempted)return $pdo; $attempted=true;
 $host=getenv('DB_HOST');$name=getenv('DB_NAME');$user=getenv('DB_USER');$pass=getenv('DB_PASSWORD');
 if(!$host||!$name||!$user||$pass===false)return null;
 try{$pdo=new PDO("mysql:host={$host};dbname={$name};charset=utf8mb4",$user,$pass,[PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION,PDO::ATTR_DEFAULT_FETCH_MODE=>PDO::FETCH_ASSOC,PDO::ATTR_EMULATE_PREPARES=>false]);}
 catch(Throwable $e){error_log('Eendracht database connection failed: '.$e->getMessage());}
 return $pdo;
}