import os,pathlib,subprocess,re,json,time
exec(pathlib.Path(__file__).with_name('integration.py').read_text().split('A=Client()')[0])
from auth_test_support import php,recovery
C=os.environ['MASTUNDEN_TEST_CONTAINER']
def run(args):
 p=subprocess.run(['docker','exec',C]+args,capture_output=True,text=True);assert p.returncode==0,p.stderr;return p.stdout
run(['openssl','req','-x509','-newkey','rsa:2048','-nodes','-keyout','/tmp/mfa-mail.key','-out','/tmp/mfa-mail.pem','-days','2','-subj','/CN=localhost','-addext','subjectAltName=DNS:localhost'])
run(['cp','/tmp/mfa-mail.pem','/usr/local/share/ca-certificates/mastunden-synthetic.crt']);run(['update-ca-certificates'])
subprocess.run(['docker','cp',str(pathlib.Path(__file__).with_name('smtp_fixture.php')),C+':/tmp/smtp_fixture.php'],check=True,capture_output=True)
subprocess.run(['docker','exec','-d',C,'php','/tmp/smtp_fixture.php'],check=True,capture_output=True)
for _ in range(20):
 if run(['php','-r',"$s=@stream_socket_client('tcp://127.0.0.1:587',$e,$m,1);echo $s?'ready':'';"])=='ready':break
 time.sleep(.1)
A=Client();A.get();A.post({'action':'login','email':'admin@example.test','password':'Admin-Test-Password-2026'});A.ok('email test session')
def fresh():
 A.get('index.php?page=security');A.post({'action':'auth_reauth','password':'Admin-Test-Password-2026','method':'recovery','code':recovery('admin@example.test')},'index.php?page=security');A.ok('fresh identity for mail settings')
fresh();A.get('index.php?page=auth_admin');A.post({'action':'auth_smtp','smtp_host':'localhost','smtp_port':'587','smtp_user':'synthetic','smtp_password':'Synthetic-Mail-2026','smtp_sender':'sender@example.test','smtp_name':'Synthetic'},'index.php?page=auth_admin');A.ok('verified TLS SMTP settings accepted')
assert php("echo empty(auth_state(1)['data']['email_enabled'])?'off':'on';")=='off'
fresh();A.post({'action':'auth_email_begin','optin':'0'},'index.php?page=security');A.denied('email requires explicit opt-in even for admin')
A.get('index.php?page=security');A.post({'action':'auth_email_begin','optin':'1'},'index.php?page=security');A.ok('explicit admin email enrollment sends only to test SMTP')
message=run(['cat','/tmp/mfa-mail-message.txt']);code=re.search(r'MaStunden-Code: (\d{8})',message).group(1)
A.post({'action':'auth_email_confirm','code':code},'index.php?page=security');A.ok('admin email address verified and enabled')
assert php("echo !empty(auth_state(1)['data']['email_enabled'])?'on':'off';")=='on'
A.auto=False;A.get();A.post({'action':'auth_logout'});A.post({'action':'login','email':'admin@example.test','password':'Admin-Test-Password-2026'});assert 'Bitte bestätigen' in A.body
# Test fixture clears only its own SMTP cooldown between enrollment and login.
php("q('DELETE FROM '.table('attempts').' WHERE bucket=?',[hash_hmac('sha256','mail-minute:1:',cfg()['key'])]);")
A.post({'action':'auth_mail_send'});A.ok('email login requires explicit send request')
message=run(['cat','/tmp/mfa-mail-message.txt']);code=re.search(r'MaStunden-Code: (\d{8})',message).group(1)
A.post({'action':'auth_factor','method':'email','code':code});A.ok('password plus explicit email code authenticates admin')
A.get('index.php?page=team');assert 'Ihr Team' in A.body
A.post({'action':'auth_logout'});A.post({'action':'login','email':'admin@example.test','password':'Admin-Test-Password-2026'});A.post({'action':'auth_factor','method':'email','code':code});A.denied('email code cannot be reused in another login')
print('ALL EMAIL MFA TESTS PASSED; no external messages sent')
