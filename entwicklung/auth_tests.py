import os,pathlib,json,re,base64,struct,hashlib,subprocess
exec(pathlib.Path(__file__).with_name('integration.py').read_text().split('A=Client()')[0])
from auth_test_support import php,recovery
A=Client(auto=False);A.get('install.php')
A.post({'host':'mastunden-db','port':'3306','database':'mastunden','username':'mastunden','db_password':'LocalTestApp-2026','prefix':os.environ['MASTUNDEN_TEST_PREFIX'],'auth_origin':BASE.rstrip('/'),'company':'Beispiel GmbH','name':'Beispiel Admin','email':'admin@example.test','password':'Admin-Test-Password-2026','repeat':'Admin-Test-Password-2026'},'install.php');A.ok('MFA fresh installation')
# Recreate an installed schema-1 state, then run the real one-time migration.
php("require '/app/update-bootstrap.php';require '/app/lib/migrations.php';$before=hash('sha256',json_encode(rows('users')));q('DROP TABLE '.table('authusers'));set_setting('schema_version','1');set_setting('recovery_hash','obsolete');$epoch=setting('session_epoch');unset($GLOBALS['config']['auth_origin']);migrate_mfa_schema("+json.dumps(BASE.rstrip('/'))+");$c=require '/app/config.php';if(setting('schema_version')!=='2'||setting('recovery_hash')!==''||$epoch===setting('session_epoch')||!isset($c['auth_origin'])||$before!==hash('sha256',json_encode(rows('users'))))exit(2);migrate_mfa_schema("+json.dumps(BASE.rstrip('/'))+");echo 'ok';")
print('PASS schema-1 migration preserves accounts, revokes sessions and is repeatable')
A.get('upgrade.php');A.denied('completed upgrade endpoint locked')
A.get()
A.post({'action':'login','email':'admin@example.test','password':' \tAdmin-Test-Password-2026 \n'});A.ok('legacy password whitespace accepted in enrollment-only session')
assert 'Passkey einrichten' in A.body
for page in ['reports','team','backup','audit','documents']:
 A.get('index.php?page='+page);assert 'Richten Sie zunächst' in A.body
A.post({'action':'user_save','name':'Unauthorized','email':'bad@example.test','role':'admin'});A.denied('pending session cannot change employees')
A.get();A.post({'action':'auth_totp_begin'});A.ok('TOTP enrollment QR generated locally')
secret=re.search(r'<code class="recovery">([^<]+)</code>',A.body).group(1)
code=php("echo OTPHP\\TOTP::create("+json.dumps(secret)+")->now();")
A.post({'action':'auth_totp_confirm','code':code});A.ok('TOTP confirmed');assert 'Wiederherstellungscodes sichern' in A.body
codes=re.search(r'<pre class="recovery">([^<]+)</pre>',A.body).group(1).splitlines();assert len(codes)==10
A.post({'action':'auth_codes_ack'});A.ok('personal recovery codes acknowledged')
A.post({'action':'auth_reauth','password':' \tAdmin-Test-Password-2026 \n','method':'recovery','code':codes[9]});A.ok('legacy password whitespace accepted for identity confirmation')
A.post({'action':'auth_logout'});A.post({'action':'login','email':'admin@example.test','password':'Admin-Test-Password-2026'});assert 'Bitte bestätigen' in A.body
A.post({'action':'auth_totp_begin'});A.denied('password-only session cannot enroll replacement factor')
A.get();A.post({'action':'auth_factor','method':'totp','code':code});A.denied('TOTP replay rejected')
A.get();A.post({'action':'auth_factor','method':'recovery','code':codes[0]});A.ok('single-use personal recovery works')
A.post({'action':'auth_logout'});A.post({'action':'login','email':'admin@example.test','password':'Admin-Test-Password-2026'});A.post({'action':'auth_factor','method':'recovery','code':codes[0]});A.denied('used recovery code rejected')
A.get();A.post({'action':'auth_factor','method':'recovery','code':codes[1]});A.ok('another recovery code works')
# WebAuthn assertions signed by a synthetic P-256 authenticator, verified by the actual library.
fixture=json.loads(php("$k=openssl_pkey_new(['private_key_type'=>OPENSSL_KEYTYPE_EC,'curve_name'=>'prime256v1']);openssl_pkey_export($k,$pem);$pub=openssl_pkey_get_details($k)['key'];file_put_contents('/tmp/synthetic-passkey.pem',$pem);echo json_encode(['pub'=>$pub,'x'=>base64_encode(openssl_pkey_get_details($k)['ec']['x']),'y'=>base64_encode(openssl_pkey_get_details($k)['ec']['y']),'handle'=>auth_state(1)['row']['handle']]);"))
id=base64.b64encode(os.urandom(32)).decode()
def cbor(v):
 def size(major,n):return bytes([(major<<5)|n]) if n<24 else bytes([(major<<5)|24,n]) if n<256 else bytes([(major<<5)|25])+struct.pack('>H',n)
 if isinstance(v,int):return size(0,v) if v>=0 else size(1,-1-v)
 if isinstance(v,bytes):return size(2,len(v))+v
 if isinstance(v,str):return size(3,len(v.encode()))+v.encode()
 if isinstance(v,dict):return size(5,len(v))+b''.join(cbor(k)+cbor(x) for k,x in v.items())
 raise ValueError('unsupported fixture type')
A.get('index.php?page=security');A.post({'action':'auth_passkey_options','purpose':'create'},'index.php?auth_api=1');options=json.loads(A.body)
assert options['publicKey']['authenticatorSelection']['userVerification']=='required'
client=json.dumps({'type':'webauthn.create','challenge':options['publicKey']['challenge'],'origin':BASE.rstrip('/')},separators=(',',':')).encode()
cose=cbor({1:2,3:-7,-1:1,-2:base64.b64decode(fixture['x']),-3:base64.b64decode(fixture['y'])})
ad=hashlib.sha256(b'localhost').digest()+bytes([0x4d])+struct.pack('>I',0)+bytes(16)+struct.pack('>H',len(base64.b64decode(id)))+base64.b64decode(id)+cose
attestation=cbor({'fmt':'none','authData':ad,'attStmt':{}})
A.post({'action':'auth_passkey_finish','client':base64.b64encode(client).decode(),'attestation':base64.b64encode(attestation).decode(),'label':'Synthetic passkey'},'index.php?auth_api=1');A.ok('actual WebAuthn passkey registration accepted')

def assertion(origin=None,flags=5,handle=None):
 A.get();A.post({'action':'auth_passkey_options','purpose':'login'},'index.php?auth_api=1');opts=json.loads(A.body)
 challenge=opts['publicKey']['challenge'];client=json.dumps({'type':'webauthn.get','challenge':challenge,'origin':origin or BASE.rstrip('/')},separators=(',',':')).encode()
 ad=hashlib.sha256(b'localhost').digest()+bytes([flags])+struct.pack('>I',0)
 signed=ad+hashlib.sha256(client).digest();sig=php("openssl_sign(base64_decode('"+base64.b64encode(signed).decode()+"'),$s,file_get_contents('/tmp/synthetic-passkey.pem'),OPENSSL_ALGO_SHA256);echo base64_encode($s);")
 return {'action':'auth_passkey_finish','credential':id,'client':base64.b64encode(client).decode(),'authenticator':base64.b64encode(ad).decode(),'signature':sig,'handle':base64.b64encode(bytes.fromhex(handle or fixture['handle'])).decode()}
A.post({'action':'auth_logout'})
# Backup eligible flag must agree with registration; UV and UP both required.
for label,kw in [('origin',{'origin':'https://wrong.example.org'}),('UV',{'flags':9}),('UP',{'flags':12}),('user handle',{'handle':'00'*32})]:
 payload=assertion(**kw);A.post(payload,'index.php?auth_api=1');A.denied('passkey rejects '+label)
payload=assertion(flags=13);A.post(payload,'index.php?auth_api=1');A.ok('passwordless passkey signature and UV accepted')
A.get('index.php?page=team');assert 'Ihr Team' in A.body
payload['csrf']=A.csrf_token;A.post(payload,'index.php?auth_api=1');A.denied('passkey challenge replay rejected')
# Backup encryption can be opened only with the archive password and rewrapped for a new installation key.
php("$r=rows('authusers');$b=auth_backup_rows($r,'Synthetic-Backup-2026');$GLOBALS['config']['key']=bin2hex(random_bytes(32));$restored=auth_backup_rows($b,'Synthetic-Backup-2026',true);$d=json_decode($restored[0]['data'],true);if(auth_open($d['totp'])!=="+json.dumps(secret)+"||$d['recovery']!==[])exit(2);echo 'ok';")
print('PASS TOTP secrets survive encrypted cross-key restore; old recovery codes invalidated')
# The global recovery entry point never authenticates.
A.get();A.post({'action':'auth_logout'});A.post({'action':'recovery','email':'admin@example.test','recovery_key':'old-global-key','password':'Changed-Password-2026'});A.denied('global recovery cannot bypass MFA')
print('ALL MFA SECURITY TESTS PASSED')
