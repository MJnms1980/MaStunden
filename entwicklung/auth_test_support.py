"""Synthetic-container helpers only. Never import from the web application."""
import subprocess,os,json,secrets

def php(code):
 c=os.environ['MASTUNDEN_TEST_CONTAINER'];prefix="$GLOBALS['config']=require '/app/config.php';require '/app/lib/core.php';require '/app/lib/auth.php';"
 p=subprocess.run(['docker','exec',c,'php','-r',prefix+code],capture_output=True,text=True)
 assert p.returncode==0,p.stderr
 return p.stdout

def recovery(email):
 assert email.endswith('@example.test')
 code=secrets.token_hex(16)
 php("$u=one('users','email=?',["+json.dumps(email)+"]);$s=auth_state((int)$u['id']);$d=$s['data'];$d['recovery'][]=hash('sha256',"+json.dumps(code)+");auth_save((int)$u['id'],$d);")
 return code
