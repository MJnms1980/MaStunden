<?php
declare(strict_types=1);
function auth_mail_config(): array {$p=storage_path('mail-config.json');return is_file($p)?json_decode(file_get_contents($p),true,16,JSON_THROW_ON_ERROR):[];}
function auth_mail_ready(): bool {return !empty(auth_mail_config()['enabled']);}
function auth_mailer(array $c): PHPMailer\PHPMailer\PHPMailer {
 $m=new PHPMailer\PHPMailer\PHPMailer(true);$m->isSMTP();$m->Host=$c['host'];$m->Port=(int)$c['port'];$m->SMTPAuth=true;$m->Username=$c['username'];$m->Password=auth_open($c['password']);$m->SMTPSecure=$m->Port===465?PHPMailer\PHPMailer\PHPMailer::ENCRYPTION_SMTPS:PHPMailer\PHPMailer\PHPMailer::ENCRYPTION_STARTTLS;$m->SMTPAutoTLS=true;$m->Timeout=10;$m->SMTPOptions=['ssl'=>['verify_peer'=>true,'verify_peer_name'=>true,'allow_self_signed'=>false]];$m->CharSet='UTF-8';$m->setFrom($c['sender'],$c['name']);return $m;
}
function auth_mail_send(array $u,string $purpose): void {
 if(!auth_mail_ready())fail('E-Mail-Anmeldung ist für dieses Unternehmen noch nicht eingerichtet.');
 if($purpose==='login'&&!in_array('email',auth_methods($u),true))fail('E-Mail wurde nicht als Verfahren aktiviert.');
 $uid=(int)$u['id'];auth_rate('mail-minute',$uid,1,60);auth_rate('mail-hour',$uid,6,3600);auth_rate('mail-ip',0,20,3600);
 $code=(string)random_int(10000000,99999999);unset($_SESSION['auth_mail']);
 try{$m=auth_mailer(auth_mail_config());$m->addAddress($u['email']);$m->Subject='MaStunden – persönlicher Bestätigungscode';$m->Body="Ihr MaStunden-Code: $code\n\nEr ist fünf Minuten gültig und darf nicht weitergegeben werden. Falls Sie ihn nicht angefordert haben, ignorieren Sie diese Nachricht.";$m->send();}catch(Throwable $e){fail('Der Code konnte nicht versendet werden. Bitte später erneut versuchen oder ein anderes eingerichtetes Verfahren wählen.');}
 $_SESSION['auth_mail']=['uid'=>$uid,'purpose'=>$purpose,'address'=>$u['email'],'hash'=>hash_hmac('sha256',$code,cfg()['key']),'expires'=>time()+300,'tries'=>0];
}
function auth_mail_verify(array $u,string $code,string $purpose): void {
 $c=$_SESSION['auth_mail']??null;if(!$c||$c['uid']!==(int)$u['id']||$c['purpose']!==$purpose||$c['address']!==$u['email']||$c['expires']<time()||$c['tries']>=5)fail('Code abgelaufen. Bitte einen neuen Code anfordern.');
 $_SESSION['auth_mail']['tries']++;if(!hash_equals($c['hash'],hash_hmac('sha256',$code,cfg()['key'])))fail('Code ungültig.');unset($_SESSION['auth_mail']);
}
function auth_mail_settings(): void {
 auth_stepup();no_maintenance();$old=auth_mail_config();$host=post('smtp_host');$port=(int)post('smtp_port');$sender=post('smtp_sender');if(!preg_match('/^[a-zA-Z0-9.-]{1,253}$/D',$host)||!in_array($port,[465,587],true)||!filter_var($sender,FILTER_VALIDATE_EMAIL))fail('SMTP-Server, Port 465/587 und Absenderadresse prüfen.');
 $c=['enabled'=>false,'host'=>$host,'port'=>$port,'username'=>bounded(post('smtp_user'),190),'password'=>post('smtp_password')!==''?auth_seal((string)$_POST['smtp_password']):($old['password']??''),'sender'=>$sender,'name'=>bounded(post('smtp_name'),190)];if($c['password']===''||$c['username']==='')fail('SMTP-Zugangsdaten fehlen.');
 try{$m=auth_mailer($c);if(!$m->smtpConnect())fail('SMTP fehlgeschlagen.');$m->smtpClose();}catch(Throwable $e){fail('Verschlüsselte SMTP-Verbindung oder Anmeldung fehlgeschlagen. Einstellungen unverändert.');}
 $c['enabled']=true;mu_write(storage_path('mail-config.json'),json_encode($c,JSON_THROW_ON_ERROR));chmod(storage_path('mail-config.json'),0600);auth_event((int)user()['id'],'smtp_configured','TLS und SMTP-Anmeldung erfolgreich geprüft.');flash('Mailversand eingerichtet. Benutzer müssen E-Mail-Codes selbst ausdrücklich aktivieren.');
}
