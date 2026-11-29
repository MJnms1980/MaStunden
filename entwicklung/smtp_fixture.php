<?php
// Synthetic local TLS SMTP fixture. Not part of web/ and never deployed.
$context=stream_context_create(['ssl'=>['local_cert'=>'/tmp/mfa-mail.pem','local_pk'=>'/tmp/mfa-mail.key']]);
$server=stream_socket_server('tcp://127.0.0.1:587',$errno,$error,STREAM_SERVER_BIND|STREAM_SERVER_LISTEN,$context);if(!$server)exit(2);
while($c=stream_socket_accept($server,120)){
 stream_set_timeout($c,10);fwrite($c,"220 localhost test SMTP\r\n");$tls=false;$auth=false;
 while(($line=fgets($c))!==false){$line=rtrim($line,"\r\n");
  if(str_starts_with($line,'EHLO'))fwrite($c,"250-localhost\r\n".($tls?"250-AUTH LOGIN PLAIN\r\n":"250-STARTTLS\r\n")."250 OK\r\n");
  elseif($line==='STARTTLS'){fwrite($c,"220 TLS ready\r\n");$tls=stream_socket_enable_crypto($c,true,STREAM_CRYPTO_METHOD_TLS_SERVER)===true;if(!$tls)break;}
  elseif(str_starts_with($line,'AUTH LOGIN')){fwrite($c,"334 VXNlcm5hbWU6\r\n");$u=base64_decode(trim(fgets($c)));fwrite($c,"334 UGFzc3dvcmQ6\r\n");$p=base64_decode(trim(fgets($c)));$auth=$tls&&$u==='synthetic'&&$p==='Synthetic-Mail-2026';fwrite($c,$auth?"235 Authenticated\r\n":"535 Denied\r\n");}
  elseif(str_starts_with($line,'AUTH PLAIN')){$v=explode("\0",base64_decode(substr($line,11)));$auth=$tls&&($v[1]??'')==='synthetic'&&($v[2]??'')==='Synthetic-Mail-2026';fwrite($c,$auth?"235 Authenticated\r\n":"535 Denied\r\n");}
  elseif(str_starts_with($line,'MAIL FROM:'))fwrite($c,$auth?"250 OK\r\n":"530 Authenticate\r\n");
  elseif(str_starts_with($line,'RCPT TO:'))fwrite($c,$auth&&str_contains($line,'@example.test')?"250 OK\r\n":"550 Synthetic addresses only\r\n");
  elseif($line==='DATA'&&$auth){fwrite($c,"354 Data\r\n");$data='';while(($l=fgets($c))!==false&&$l!==".\r\n")$data.=$l;file_put_contents('/tmp/mfa-mail-message.txt',$data);fwrite($c,"250 Stored\r\n");}
  elseif($line==='QUIT'){fwrite($c,"221 Bye\r\n");break;}else fwrite($c,"250 OK\r\n");
 }fclose($c);
}
