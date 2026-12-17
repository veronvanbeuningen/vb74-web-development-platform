<?php
declare(strict_types=1);
require_once __DIR__.'/bootstrap.php';

function mail_secret_key(): string {
    $base = (string) app_setting('DB_PASSWORD', '');
    if ($base === '') throw new RuntimeException('Mailbeveiligingssleutel ontbreekt.');
    return hash('sha256', 'eendracht-mail-settings-v1|' . $base, true);
}
function mail_encrypt(string $plain): string {
    if ($plain === '') return '';
    $iv = random_bytes(12); $tag = '';
    $cipher = openssl_encrypt($plain, 'aes-256-gcm', mail_secret_key(), OPENSSL_RAW_DATA, $iv, $tag);
    if ($cipher === false) throw new RuntimeException('SMTP-wachtwoord kon niet worden beveiligd.');
    return base64_encode($iv . $tag . $cipher);
}
function mail_decrypt(?string $encoded): string {
    if (!$encoded) return '';
    $raw = base64_decode($encoded, true);
    if ($raw === false || strlen($raw) < 29) return '';
    $plain = openssl_decrypt(substr($raw, 28), 'aes-256-gcm', mail_secret_key(), OPENSSL_RAW_DATA, substr($raw, 0, 12), substr($raw, 12, 16));
    return $plain === false ? '' : $plain;
}
function mail_settings(PDO $db, int $orgId): ?array {
    $q=$db->prepare('SELECT * FROM organization_mail_settings WHERE organization_id=? LIMIT 1');$q->execute([$orgId]);$s=$q->fetch();
    if(!$s)return null;
    $s['smtp_password']=mail_decrypt($s['smtp_password_encrypted']??null);
    return $s;
}
function smtp_send(PDO $db, int $orgId, string $to, string $subject, string $body, ?string $replyTo=null): bool {
    if (!filter_var($to,FILTER_VALIDATE_EMAIL)) return false;
    $s=mail_settings($db,$orgId);
    if(!$s || !filter_var($s['from_email'],FILTER_VALIDATE_EMAIL) || trim($s['smtp_host'])==='') {
        error_log('Eendracht mail not sent: SMTP is not configured.'); return false;
    }
    $host=$s['smtp_host'];$port=(int)$s['smtp_port'];$security=$s['smtp_security'];
    $remote=($security==='ssl'?'ssl://':'tcp://').$host.':'.$port;
    $errno=0;$errstr='';
    $socket=@stream_socket_client($remote,$errno,$errstr,15,STREAM_CLIENT_CONNECT);
    if(!$socket){error_log('Eendracht SMTP connection failed: '.$errno);return false;}
    stream_set_timeout($socket,15);
    $read=function()use($socket){$response='';while(($line=fgets($socket,515))!==false){$response.=$line;if(strlen($line)<4||$line[3]===' ')break;}return $response;};
    $write=function(string $line)use($socket,$read){fwrite($socket,$line."\r\n");$r=$read();return isset($r[0])&&in_array($r[0],['2','3'],true);};
    $ok=false;
    try{
        $greeting=$read();if(!str_starts_with($greeting,'2'))throw new RuntimeException('SMTP greeting rejected.');
        $helo=$_SERVER['HTTP_HOST']??'localhost';
        if(!$write('EHLO '.$helo))throw new RuntimeException('SMTP EHLO rejected.');
        if($security==='tls'){
            if(!$write('STARTTLS'))throw new RuntimeException('SMTP STARTTLS rejected.');
            if(!stream_socket_enable_crypto($socket,true,STREAM_CRYPTO_METHOD_TLS_CLIENT))throw new RuntimeException('SMTP TLS negotiation failed.');
            if(!$write('EHLO '.$helo))throw new RuntimeException('SMTP EHLO after TLS rejected.');
        }
        if($s['smtp_username']!==''){
            if(!$write('AUTH LOGIN')||!$write(base64_encode($s['smtp_username']))||!$write(base64_encode($s['smtp_password'])))throw new RuntimeException('SMTP authentication failed.');
        }
        if(!$write('MAIL FROM:<'.$s['from_email'].'>'))throw new RuntimeException('SMTP sender rejected.');
        if(!$write('RCPT TO:<'.$to.'>'))throw new RuntimeException('SMTP recipient rejected.');
        if(!$write('DATA'))throw new RuntimeException('SMTP DATA rejected.');
        $encodedSubject='=?UTF-8?B?'.base64_encode($subject).'?=';
        $fromName='=?UTF-8?B?'.base64_encode($s['from_name']).'?=';
        $headers="From: ".$fromName." <".$s['from_email'].">\r\nTo: <".$to.">\r\nSubject: ".$encodedSubject."\r\nMIME-Version: 1.0\r\nContent-Type: text/plain; charset=UTF-8\r\nContent-Transfer-Encoding: 8bit\r\n";
        $reply=$replyTo?:($s['reply_to_email']?:'');
        if($reply && filter_var($reply,FILTER_VALIDATE_EMAIL))$headers.="Reply-To: ".$reply."\r\n";
        $payload=$headers."\r\n".str_replace(["\r\n.","\n."],["\r\n..","\n.."],str_replace(["\r\n","\r"],"\n",$body));
        fwrite($socket,str_replace("\n","\r\n",$payload)."\r\n.\r\n");
        $result=$read();if(!str_starts_with($result,'2'))throw new RuntimeException('SMTP message rejected.');
        $write('QUIT');$ok=true;
    }catch(Throwable $e){error_log('Eendracht SMTP send failed: '.$e->getMessage());}
    fclose($socket);return $ok;
}
