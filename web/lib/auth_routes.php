<?php
declare(strict_types=1);
function auth_find_passkey(string $id): ?array {foreach(rows('authusers') as $r){$d=json_decode($r['data'],true,64,JSON_THROW_ON_ERROR);if(isset($d['passkeys'][$id]))return [$r,$d,$d['passkeys'][$id]];}return null;}
function auth_passkey_options(string $purpose): object {
 auth_rate('passkey-options',0,60);$w=auth_webauthn();$u=null;
 if($purpose==='create'){$u=auth_person();auth_fresh();no_maintenance();$s=auth_state((int)$u['id']);if(count($s['data']['passkeys']??[])>=10)fail('Höchstens zehn Passkeys pro Konto.');$args=$w->getCreateArgs(hex2bin($s['row']['handle']),$u['email'],$u['name'],60,true,true,null,array_map('base64_decode',array_keys($s['data']['passkeys']??[])));}
 elseif($purpose==='stepup'){$u=auth_person();if(!user())fail('Bitte anmelden.');$d=auth_state((int)$u['id'])['data'];if(empty($d['passkeys']))fail('Kein Passkey eingerichtet.');$args=$w->getGetArgs(array_map('base64_decode',array_keys($d['passkeys'])),60,true,true,true,true,true,true);}
 else{$u=auth_pending();$args=$w->getGetArgs([],60,true,true,true,true,true,true);$purpose='login';}
 $_SESSION['auth_challenge']=['purpose'=>$purpose,'challenge'=>base64_encode($w->getChallenge()->getBinaryString()),'uid'=>$u?(int)$u['id']:null,'expires'=>time()+300,'epoch'=>setting('session_epoch')];return $args;
}
function auth_passkey_finish(): void {
 auth_rate('passkey-verify',0,30);$c=$_SESSION['auth_challenge']??null;unset($_SESSION['auth_challenge']);if(!$c||$c['expires']<time()||($c['epoch']??'')!==setting('session_epoch'))fail('Passkey-Anfrage abgelaufen. Bitte erneut beginnen.');
 $GLOBALS['auth_next']=$c['purpose']==='login'?'index.php':'index.php?page=security';$w=auth_webauthn();$client=auth_client(post('client'));$challenge=auth_b64($c['challenge']);
 if($c['purpose']==='create'){
  $u=auth_person();if((int)$u['id']!==$c['uid'])fail('Sitzung stimmt nicht überein.');auth_fresh();no_maintenance();$s=auth_state((int)$u['id']);$d=$s['data'];
  $result=$w->processCreate($client,auth_b64(post('attestation')),$challenge,true,true,false,false);$id=base64_encode($result->credentialId);if(auth_find_passkey($id))fail('Passkey bereits registriert.');
  $first=!auth_configured($u);$d['passkeys'][$id]=['key'=>$result->credentialPublicKey,'counter'=>$result->signatureCounter??0,'backup'=>(bool)$result->isBackupEligible,'name'=>bounded(post('label','Mein Passkey'),80),'created'=>now(),'last_used'=>null,'rp'=>parse_url(auth_origin(),PHP_URL_HOST)];auth_save((int)$u['id'],$d,true);
  if($first)auth_recovery_new((int)$u['id']);auth_event((int)$u['id'],'passkey_added');notify((int)$u['id'],'Ein neuer Passkey wurde für Ihr Konto eingerichtet.');if(!user())auth_finish($u,'passkey');return;
 }
 $id=base64_encode(auth_b64(post('credential')));$found=auth_find_passkey($id);if(!$found)fail('Passkey-Anmeldung fehlgeschlagen.');[$r,$d,$key]=$found;$u=one('users','id=? AND active=1',[(int)$r['user_id']]);
 if(!$u||($c['uid']!==null&&(int)$u['id']!==$c['uid'])||($key['rp']??'')!==parse_url(auth_origin(),PHP_URL_HOST))fail('Passkey-Anmeldung fehlgeschlagen.');
 $handle=post('handle');if(($handle===''&&$c['uid']===null)||($handle!==''&&!hash_equals(hex2bin($r['handle']),auth_b64($handle))))fail('Passkey-Kontozuordnung stimmt nicht.');
 $ad=auth_b64(post('authenticator'));$authData=new lbuchs\WebAuthn\Attestation\AuthenticatorData($ad);if((bool)$authData->getIsBackupEligible()!==(bool)$key['backup']||($authData->getIsBackup()&&!$authData->getIsBackupEligible()))fail('Passkey-Eigenschaften stimmen nicht.');
 $w->processGet($client,$ad,auth_b64(post('signature')),$key['key'],$challenge,$key['backup']?null:(int)$key['counter'],true,true);
 $d['passkeys'][$id]['counter']=$w->getSignatureCounter()??0;$d['passkeys'][$id]['last_used']=now();auth_save((int)$u['id'],$d);
 if($c['purpose']==='stepup'){if(!user()||(int)user()['id']!==(int)$u['id'])fail('Sitzung abgelaufen.');auth_mark_fresh($u);}else auth_finish($u,'passkey');
 auth_event((int)$u['id'],'passkey_verified');
}
function auth_action(string $a): void {
 if($a==='login'){auth_password_login();return;}
 if($a==='auth_factor'){$u=auth_pending();if(!$u)fail('Bitte zuerst mit Passwort anmelden.');auth_code_verify($u,post('method'),post('code'));auth_finish($u,post('method'));auth_event((int)$u['id'],'factor_verified');return;}
 if($a==='auth_passkey_finish'){auth_passkey_finish();return;}
 if($a==='auth_logout'){$_SESSION=[];session_regenerate_id(true);return;}
 $u=auth_person();$uid=(int)$u['id'];$s=auth_state($uid);$d=$s['data'];
 if($a==='auth_codes_ack'){unset($_SESSION['auth_codes']);return;}
 if($a==='auth_mail_send'){auth_mail_send($u,'login');flash('Code versendet.');return;}
 if($a==='auth_reauth'){
  if(!user())fail('Bitte anmelden.');auth_rate('reauth',$uid);if(!password_verify((string)($_POST['password']??''),$u['password'])){fail('Bestätigung fehlgeschlagen.');}
  if(auth_configured($u)||auth_required($u))auth_code_verify($u,post('method'),post('code'));auth_mark_fresh($u);auth_success('reauth',$uid);flash('Identität für fünf Minuten bestätigt. Führen Sie jetzt die gewünschte Aktion aus.');return;
 }
 auth_fresh();no_maintenance();
 if($a==='auth_totp_begin'){if(!empty($d['totp']))fail('Authenticator ist bereits eingerichtet.');$_SESSION['auth_totp_setup']=['uid'=>$uid,'secret'=>ParagonIE\ConstantTime\Base32::encodeUpperUnpadded(random_bytes(20)),'expires'=>time()+600];return;}
 if($a==='auth_totp_confirm'){
  auth_rate('setup',$uid);$t=$_SESSION['auth_totp_setup']??null;if(!$t||$t['uid']!==$uid||$t['expires']<time())fail('Einrichtung abgelaufen. Bitte neu beginnen.');$otp=OTPHP\TOTP::create($t['secret']);$step=intdiv(time(),30);$matched=null;for($i=-1;$i<=1;$i++)if(hash_equals($otp->at(($step+$i)*30),post('code')))$matched=$step+$i;if($matched===null)fail('Authenticator-Code ungültig.');$first=!auth_configured($u);$d['totp']=auth_seal($t['secret']);$d['totp_last']=$matched;auth_save($uid,$d,true);unset($_SESSION['auth_totp_setup']);if($first)auth_recovery_new($uid);auth_event($uid,'totp_added');notify($uid,'Ein Authenticator wurde für Ihr Konto eingerichtet.');if(!user())auth_finish($u,'totp');return;
 }
 if($a==='auth_email_begin'){if($u['role']!=='admin'&&empty($d['email_allowed']))fail('Ein Administrator muss E-Mail zunächst freigeben.');if(post('optin')!=='1')fail('Bitte E-Mail ausdrücklich auswählen.');auth_mail_send($u,'enroll');$_SESSION['auth_email_optin']=$uid;return;}
 if($a==='auth_email_confirm'){
  if(($_SESSION['auth_email_optin']??0)!==$uid)fail('E-Mail bitte zuerst ausdrücklich auswählen.');auth_rate('setup',$uid);auth_mail_verify($u,post('code'),'enroll');$first=!auth_configured($u);$d['email_enabled']=true;$d['email_address']=$u['email'];auth_save($uid,$d,true);unset($_SESSION['auth_email_optin']);if($first)auth_recovery_new($uid);auth_event($uid,'email_factor_added');if(!user())auth_finish($u,'email');return;
 }
 if($a==='auth_recovery_new'){if(!auth_configured($u))fail('Zuerst einen Faktor einrichten.');auth_recovery_new($uid);auth_event($uid,'recovery_codes_rotated');return;}
 if($a==='auth_remove'){
  $kind=post('kind');if($kind==='passkey')unset($d['passkeys'][post('credential_id')]);elseif($kind==='totp')unset($d['totp'],$d['totp_last']);elseif($kind==='email')unset($d['email_enabled'],$d['email_address']);else fail('Ungültiges Verfahren.');
  if(empty($d['passkeys'])&&empty($d['totp'])&&empty($d['email_enabled']))fail('Bitte zuerst ein Ersatzverfahren einrichten.');auth_save($uid,$d,true);auth_event($uid,'factor_removed',$kind);notify($uid,'Ein Anmeldeverfahren wurde von Ihrem Konto entfernt.');return;
 }
 if($a==='auth_smtp'){auth_mail_settings();return;}
 if($a==='auth_policy'){auth_stepup();set_setting('mfa_all',post('mfa_all')==='1'?'1':'0');set_setting('session_epoch',bin2hex(random_bytes(16)));auth_event($uid,'mfa_policy_changed');$_SESSION=[];return;}
 if($a==='auth_email_allow'){auth_stepup();$other=(int)post('user_id');if(!one('users','id=?',[$other]))fail('Benutzer fehlt.');$od=auth_state($other)['data'];$od['email_allowed']=true;auth_save($other,$od);auth_event($uid,'email_factor_approved','Freigabe für Benutzer-ID '.$other);notify($other,'E-Mail-Codes sind für Ihr Konto freigegeben. Aktivierung freiwillig unter Mein Konto → Sicherheit.');return;}
 if($a==='auth_reset'){
  auth_stepup();$other=(int)post('user_id');if($other===$uid)fail('Das eigene Konto nicht auf diesem Weg zurücksetzen.');if(!one('users','id=?',[$other]))fail('Benutzer fehlt.');$reason=require_reason();$od=auth_state($other)['data'];$token=bin2hex(random_bytes(24));$od['reset']=['hash'=>hash('sha256',$token),'expires'=>time()+1800];auth_save($other,$od,true);$_SESSION['auth_reset_once']=$token;auth_event($uid,'mfa_reset_prepared','Benutzer-ID '.$other.': '.$reason);notify($other,'Ein Administrator hat einen einmaligen Neueinrichtungszugang vorbereitet. Wenden Sie sich zur Identitätsprüfung an Ihren Administrator.');return;
 }
 fail('Unbekannter Sicherheitsvorgang.');
}
function auth_reset_consume(): void {no_maintenance();
 $u=auth_pending();if(!$u)fail('Bitte zuerst mit Passwort anmelden.');$uid=(int)$u['id'];auth_rate('reset',$uid);$d=auth_state($uid)['data'];$r=$d['reset']??null;if(!$r||$r['expires']<time()||!hash_equals($r['hash'],hash('sha256',post('reset_token'))))fail('Neueinrichtungscode ungültig oder abgelaufen.');
 auth_save($uid,['email_allowed'=>$d['email_allowed']??false],true);unset($_SESSION['auth_challenge'],$_SESSION['auth_mail']);auth_event($uid,'mfa_reset_consumed');
}
function auth_route(): bool {
 $a=post('action');$api=isset($_GET['auth_api']);
 try{
  if($_SERVER['REQUEST_METHOD']==='POST'&&($a==='login'||$a==='recovery'||str_starts_with($a,'auth_'))){csrf_check();if((int)($_SERVER['CONTENT_LENGTH']??0)>400000)fail('Anfrage zu groß.');
   if($a==='recovery')fail('Der installationsweite Notfallschlüssel erlaubt keinen Direktzugang mehr. Verwenden Sie einen persönlichen Wiederherstellungscode oder den Administrator.');
   if($api&&$a==='auth_passkey_options'){header('Content-Type: application/json');echo json_encode(auth_passkey_options(post('purpose')),JSON_THROW_ON_ERROR);return true;}
   if($a==='auth_reset_consume')auth_reset_consume();else auth_action($a);
   if($api){header('Content-Type: application/json');echo json_encode(['ok'=>true,'redirect'=>$GLOBALS['auth_next']??'index.php?page=security']);return true;}
   go(!user()?'index.php':(in_array($a,['auth_smtp','auth_email_allow','auth_reset'],true)?'index.php?page=auth_admin':(in_array($a,['login','auth_factor'],true)?'index.php':'index.php?page=security')));
  }
 }catch(Throwable $e){http_response_code(400);$msg=$e instanceof PDOException?'Vorgang fehlgeschlagen. Bitte erneut versuchen.':($e instanceof lbuchs\WebAuthn\WebAuthnException?'Passkey konnte nicht bestätigt werden. Bitte erneut versuchen.':$e->getMessage());if($api){header('Content-Type: application/json');echo json_encode(['error'=>$msg]);return true;}$GLOBALS['error']=$msg;auth_render();return true;}
 if($api){http_response_code(405);return true;}
 if(!user()||!empty($_SESSION['auth_codes'])||(user()&&auth_required(user())&&!auth_configured(user()))){
  if(user()&&auth_required(user())&&!auth_configured(user()))auth_set_pending(user());if($_SERVER['REQUEST_METHOD']==='POST')http_response_code(403);auth_render();return true;
 }
 return false;
}
