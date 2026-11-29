<?php
declare(strict_types=1);
require_once 'phar://'.__DIR__.'/dependencies.phar/autoload.php';
function auth_state(int $uid): array {
 $r=one('authusers','user_id=?',[$uid]);
 if(!$r){q('INSERT IGNORE INTO '.table('authusers').' (user_id,handle,revision,data) VALUES (?,?,1,?)',[$uid,bin2hex(random_bytes(32)),'{}']);$r=one('authusers','user_id=?',[$uid]);}
 return ['row'=>$r,'data'=>json_decode($r['data'],true,64,JSON_THROW_ON_ERROR)];
}
function auth_save(int $uid,array $data,bool $revoke=false): void {
 $s=auth_state($uid);$revision=(int)$s['row']['revision']+($revoke?1:0);
 update('authusers',(int)$s['row']['id'],['data'=>json_encode($data,JSON_THROW_ON_ERROR),'revision'=>$revision]);
 if(($_SESSION['uid']??0)===$uid)$_SESSION['auth_revision']=$revision;
 if(($_SESSION['auth_pending']['uid']??0)===$uid)$_SESSION['auth_pending']['revision']=$revision;
}
function auth_key(?string $backupPassword=null): string {return hash('sha256',($backupPassword===null?'mastunden-mfa:'.cfg()['key']:'mastunden-backup:'.$backupPassword),true);}
function auth_seal(string $plain,?string $backupPassword=null): string {$n=random_bytes(SODIUM_CRYPTO_SECRETBOX_NONCEBYTES);return base64_encode($n.sodium_crypto_secretbox($plain,$n,auth_key($backupPassword)));}
function auth_open(string $cipher,?string $backupPassword=null): string {$b=base64_decode($cipher,true);if($b===false||strlen($b)<SODIUM_CRYPTO_SECRETBOX_NONCEBYTES+SODIUM_CRYPTO_SECRETBOX_MACBYTES)fail('Authentifizierungsgeheimnis beschädigt.');$p=sodium_crypto_secretbox_open(substr($b,24),substr($b,0,24),auth_key($backupPassword));if($p===false)fail('Authentifizierungsgeheimnis kann nicht entschlüsselt werden.');return $p;}
function auth_required(array $u): bool {return $u['role']==='admin'||setting('mfa_all','0')==='1';}
function auth_methods(array $u): array {
 $d=auth_state((int)$u['id'])['data'];$m=[];
 if(!empty($d['passkeys']))$m[]='passkey';if(!empty($d['totp']))$m[]='totp';
 if(!empty($d['email_enabled'])&&hash_equals((string)($d['email_address']??''),$u['email'])&&auth_mail_ready())$m[]='email';return $m;
}
function auth_configured(array $u): bool {$d=auth_state((int)$u['id'])['data'];return !empty($d['passkeys'])||!empty($d['totp'])||!empty($d['email_enabled']);}
function auth_rate(string $purpose,int $uid=0,int $limit=5,int $seconds=900): void {
 $bucket=substr(hash_hmac('sha256',$purpose.':'.$uid.':'.($uid?'':($_SERVER['REMOTE_ADDR']??'')),cfg()['key']),0,64);
 if(count(rows('attempts','bucket=? AND attempted_at>?',[$bucket,gmdate('Y-m-d H:i:s',time()-$seconds)]))>=$limit)fail('Zu viele Versuche. Bitte später erneut versuchen.');insert('attempts',['bucket'=>$bucket,'attempted_at'=>now()]);
}
function auth_success(string $purpose,int $uid): void {$bucket=hash_hmac('sha256',$purpose.':'.$uid.':'.($uid?'':($_SERVER['REMOTE_ADDR']??'')),cfg()['key']);q('DELETE FROM '.table('attempts').' WHERE bucket=?',[$bucket]);}
function auth_user_session(): ?array {
 if(empty($_SESSION['uid'])||($_SESSION['auth_complete']??false)!==true)return null;
 $u=one('users','id=? AND active=1',[(int)$_SESSION['uid']]);if(!$u)return null;$s=auth_state((int)$u['id']);
 if(!hash_equals(hash('sha256',$u['password']),(string)($_SESSION['password_sig']??''))||!hash_equals(setting('session_epoch'),(string)($_SESSION['epoch']??''))||(int)$s['row']['revision']!==(int)($_SESSION['auth_revision']??0)||time()-(int)($_SESSION['last_activity']??0)>3600)return null;
 return $u;
}
function auth_pending(): ?array {
 $p=$_SESSION['auth_pending']??null;if(!$p||time()-$p['created']>600)return null;
 $u=one('users','id=? AND active=1',[$p['uid']]);if(!$u||!hash_equals(hash('sha256',$u['password']),$p['sig'])||!hash_equals(setting('session_epoch'),$p['epoch'])||(int)auth_state((int)$u['id'])['row']['revision']!==$p['revision'])return null;return $u;
}
function auth_person(): array {$u=user()??auth_pending();if(!$u)fail('Bitte erneut anmelden.');return $u;}
function auth_set_pending(array $u): void {
 session_regenerate_id(true);unset($_SESSION['uid'],$_SESSION['auth_complete'],$_SESSION['auth_fresh'],$_SESSION['auth_challenge']);
 $_SESSION['auth_pending']=['uid'=>(int)$u['id'],'created'=>time(),'sig'=>hash('sha256',$u['password']),'epoch'=>setting('session_epoch'),'revision'=>(int)auth_state((int)$u['id'])['row']['revision']];
}
function auth_finish(array $u,string $method): void {
 session_regenerate_id(true);$_SESSION['uid']=(int)$u['id'];$_SESSION['auth_complete']=true;$_SESSION['password_sig']=hash('sha256',$u['password']);$_SESSION['epoch']=setting('session_epoch');$_SESSION['last_activity']=time();$_SESSION['auth_revision']=(int)auth_state((int)$u['id'])['row']['revision'];$_SESSION['csrf']=bin2hex(random_bytes(32));$_SESSION['auth_method']=$method;
 auth_success('login-ip',0);unset($_SESSION['auth_pending'],$_SESSION['auth_challenge'],$_SESSION['auth_mail'],$_SESSION['auth_fresh']);if($method!=='password')auth_mark_fresh($u);
}
function auth_password_login(): void {
 auth_rate('login-ip',0,30);$email=strtolower(post('email'));$uid=one('users','email=?',[$email])['id']??0;auth_rate('login-user',(int)$uid,10);
 $u=one('users','email=? AND active=1',[$email]);if(!$u||!password_verify((string)($_POST['password']??''),$u['password']))fail('Anmeldung fehlgeschlagen.');
 auth_success('login-user',(int)$u['id']);auth_set_pending($u);if(!auth_required($u)&&!auth_configured($u))auth_finish($u,'password');
}
function auth_fresh(): void {
 $u=auth_person();if(!user()){if(auth_configured($u))fail('Bitte zunächst den eingerichteten zweiten Faktor bestätigen.');return;}
 $f=$_SESSION['auth_fresh']??null;
 if(!$f||$f['uid']!==(int)$u['id']||time()-$f['time']>300||$f['revision']!==(int)auth_state((int)$u['id'])['row']['revision'])fail('Bitte die Identität unter Mein Konto → Sicherheit erneut bestätigen.');
}
function auth_stepup(): void {require_admin();auth_fresh();unset($_SESSION['auth_fresh']);}
function auth_mark_fresh(array $u): void {$_SESSION['auth_fresh']=['uid'=>(int)$u['id'],'time'=>time(),'revision'=>(int)auth_state((int)$u['id'])['row']['revision']];}
function auth_recovery_new(int $uid): void {
 $d=auth_state($uid)['data'];$codes=[];$hashes=[];for($i=0;$i<10;$i++){$c=bin2hex(random_bytes(16));$codes[]=implode('-',str_split($c,8));$hashes[]=hash('sha256',$c);}$d['recovery']=$hashes;auth_save($uid,$d,true);$_SESSION['auth_codes']=$codes;
}
function auth_code_verify(array $u,string $method,string $code): void {
 $uid=(int)$u['id'];auth_rate('factor',$uid);$d=auth_state($uid)['data'];
 if($method==='totp'&&!empty($d['totp'])){
  $otp=OTPHP\TOTP::create(auth_open($d['totp']));$step=intdiv(time(),30);$matched=null;
  if(preg_match('/^[0-9]{6}$/D',$code))for($i=-1;$i<=1;$i++)if($step+$i>(int)($d['totp_last']??-1)&&hash_equals($otp->at(($step+$i)*30),$code))$matched=$step+$i;
  if($matched===null)fail('Code ungültig, abgelaufen oder bereits verwendet.');$d['totp_last']=$matched;auth_save($uid,$d);auth_success('factor',$uid);return;
 }
 if($method==='recovery'){$normalized=strtolower(str_replace(['-',' '],'',$code));$hash=hash('sha256',$normalized);foreach($d['recovery']??[] as $k=>$h)if(hash_equals($h,$hash)){unset($d['recovery'][$k]);$d['recovery']=array_values($d['recovery']);auth_save($uid,$d);auth_success('factor',$uid);return;}fail('Wiederherstellungscode ungültig oder bereits verwendet.');}
 if($method==='email'&&in_array('email',auth_methods($u),true)){auth_mail_verify($u,$code,'login');auth_success('factor',$uid);return;}
 fail('Dieses Verfahren ist nicht eingerichtet.');
}
function auth_origin(): string {$o=(string)(cfg()['auth_origin']??'');if(!preg_match('~^https://[a-z0-9.-]+(?::[0-9]+)?$~D',$o)&&!(getenv('MASTUNDEN_LOCAL_TEST')==='1'&&preg_match('~^http://(localhost|127\.0\.0\.1):[0-9]+$~D',$o)))fail('Die feste Passkey-Adresse ist noch nicht eingerichtet.');return $o;}
function auth_webauthn(): lbuchs\WebAuthn\WebAuthn {return new lbuchs\WebAuthn\WebAuthn('MaStunden',(string)parse_url(auth_origin(),PHP_URL_HOST),['none'],true);}
function auth_b64(string $s): string {$b=base64_decode(strtr($s,'-_','+/'),true);if($b===false||strlen($b)>131072)fail('Ungültige Passkey-Daten.');return $b;}
function auth_client(string $s): string {$raw=auth_b64($s);$v=json_decode($raw,true,16,JSON_THROW_ON_ERROR);if(($v['origin']??'')!==auth_origin()||!empty($v['crossOrigin'])||isset($v['topOrigin']))fail('Passkey stammt von einer anderen Adresse.');return $raw;}
function auth_event(int $uid,string $action,string $detail=''): void {insert('audit',['actor_id'=>$uid,'action'=>$action,'entity'=>'authentication','entity_id'=>$uid,'before_json'=>null,'after_json'=>null,'reason'=>$detail,'created_at'=>now()]);}
function auth_backup_rows(array $rows,string $password,bool $restore=false): array {
 foreach($rows as &$r){$d=json_decode($r['data'],true,64,JSON_THROW_ON_ERROR);if(!empty($d['totp']))$d['totp']=$restore?auth_seal(auth_open($d['totp'],$password)):auth_seal(auth_open($d['totp']),$password);if($restore){unset($d['reset']);$d['recovery']=[];$d['totp_last']=intdiv(time(),30);$r['revision']=(int)$r['revision']+1;}$r['data']=json_encode($d,JSON_THROW_ON_ERROR);}return $rows;
}
