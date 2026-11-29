"""Restore a schema-1 archive through the actual browser workflow (synthetic data)."""
import os,pathlib,subprocess,json,re
exec(pathlib.Path(__file__).with_name('integration.py').read_text().split('A=Client()')[0])
from auth_test_support import php
C=os.environ['MASTUNDEN_TEST_CONTAINER']
subprocess.run(['docker','cp','work/sample-backup.zip',C+':/tmp/legacy.zip'],check=True,capture_output=True)
php("$z=new ZipArchive();$z->open('/tmp/legacy.zip');$z->setPassword('Backup-Encryption-2026');$m=json_decode($z->getFromName('manifest.json'),true);foreach(array_keys($m['entries']) as $n)if(($m['entries'][$n]['table']??'')==='authusers'){unset($m['entries'][$n]);$z->deleteName($n);}$m['schema']=1;$m['version']='1.0.9';$raw=json_encode($m);foreach(['manifest.json'=>$raw,'manifest.hmac'=>hash_hmac('sha256',$raw,'Backup-Encryption-2026')] as $n=>$v){$z->addFromString($n,$v);$z->setEncryptionName($n,ZipArchive::EM_AES_256);}$z->close();")
subprocess.run(['docker','cp',C+':/tmp/legacy.zip','work/legacy.zip'],check=True,capture_output=True)
A=Client();A.get();A.post({'action':'login','email':'admin@example.test','password':'Admin-Test-Password-2026'});A.ok('legacy restore admin login')
A.get('index.php?page=backup');A.post({'action':'restore_upload','archive_password':'Backup-Encryption-2026','backup_password':'Safety-Legacy-2026','confirm':'WIEDERHERSTELLEN'},'index.php?page=backup',{'archive':('legacy.zip','application/zip',pathlib.Path('work/legacy.zip').read_bytes())});A.ok('schema-1 backup accepted')
for i in range(180):
 action='backup_step' if 'name="action" value="backup_step"' in A.body else ('restore_step' if 'name="action" value="restore_step"' in A.body else None)
 if not action:break
 A.post({'action':action},'index.php?page=backup');A.ok('legacy restore phase '+str(i))
assert 'name="action" value="restore_commit"' in A.body
A.post({'action':'restore_commit','confirm':'DATEN ERSETZEN'},'index.php?page=backup');A.ok('legacy restore committed')
assert php("echo setting('schema_version').':'.q('SELECT COUNT(*) FROM '.table('authusers'))->fetchColumn();")=='2:0'
A.auto=False;A.post({'action':'login','email':'admin@example.test','password':'Admin-Test-Password-2026'});A.ok('legacy restored admin restricted to enrollment');assert 'Richten Sie zunächst' in A.body
A.get('index.php?page=reports');assert 'Richten Sie zunächst' in A.body
print('PASS legacy backup creates empty MFA state and requires admin enrollment')
