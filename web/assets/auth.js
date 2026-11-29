'use strict';
const decode = s => Uint8Array.from(atob(s.replace(/-/g,'+').replace(/_/g,'/')),c=>c.charCodeAt(0));
const encode = b => b ? btoa(String.fromCharCode(...new Uint8Array(b))) : '';
const request = async values => {
 const token=document.querySelector('#auth-csrf')?.value;
 const response=await fetch('index.php?auth_api=1',{method:'POST',credentials:'same-origin',headers:{'Content-Type':'application/x-www-form-urlencoded'},body:new URLSearchParams({csrf:token,...values})});
 const result=await response.json();if(!response.ok||result.error)throw new Error(result.error||'Anfrage fehlgeschlagen.');return result;
};
document.querySelectorAll('.passkey-button').forEach(button=>button.addEventListener('click',async()=>{
 const status=document.querySelector('#auth-status');button.disabled=true;
 try{
  if(!window.PublicKeyCredential)throw new Error('Dieser Browser unterstützt keine Passkeys. Verwenden Sie ein anderes eingerichtetes Verfahren.');
  status.textContent='Bitte bestätigen Sie die Anfrage auf Ihrem Gerät.';
  const purpose=button.dataset.purpose;const options=await request({action:'auth_passkey_options',purpose});const p=options.publicKey;
  p.challenge=decode(p.challenge);if(p.user)p.user.id=decode(p.user.id);for(const k of ['allowCredentials','excludeCredentials'])if(p[k])p[k]=p[k].map(x=>({...x,id:decode(x.id)}));
  const credential=purpose==='create'?await navigator.credentials.create({publicKey:p}):await navigator.credentials.get({publicKey:p});if(!credential)throw new Error('Keine Bestätigung erhalten.');
  const r=credential.response;const result=await request({action:'auth_passkey_finish',credential:encode(credential.rawId),client:encode(r.clientDataJSON),attestation:encode(r.attestationObject),authenticator:encode(r.authenticatorData),signature:encode(r.signature),handle:encode(r.userHandle),label:document.querySelector('#passkey-label')?.value||'Mein Passkey'});
  location.href=result.redirect;
 }catch(e){status.textContent=e.name==='NotAllowedError'?'Vorgang abgebrochen oder Zeit abgelaufen. Bitte erneut versuchen.':e.message;button.disabled=false;}
}));
