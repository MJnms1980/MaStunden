<?php
declare(strict_types=1);
function migrate_mfa_schema(string $origin): void {
 if(setting('schema_version')==='2')return;
 if(setting('schema_version')!=='1')fail('Nicht unterstützte Ausgangsversion.');
 if(!preg_match('~^https://[a-z0-9.-]+(?::[0-9]+)?$~D',$origin)&&!(getenv('MASTUNDEN_LOCAL_TEST')==='1'&&preg_match('~^http://(localhost|127\.0\.0\.1):[0-9]+$~D',$origin)))fail('Feste HTTPS-Adresse ohne Pfad erforderlich.');
 if(is_file(storage_path('maintenance.json'))||is_file(storage_path('update-state.json')))fail('Zuerst laufende Sicherung oder Updatevorbereitung abschließen.');
 $definition=schema()['authusers'];q('CREATE TABLE IF NOT EXISTS '.table('authusers').' ('.$definition.') ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci');
 if((int)q('SELECT COUNT(*) FROM '.table('authusers'))->fetchColumn()!==0)fail('Vorhandene MFA-Daten verhindern eine erneute Ersteinrichtung.');
 $root=dirname(__DIR__);$c=cfg();$c['auth_origin']=$origin;
 $old=file_get_contents($root.'/config.php');mu_write(storage_path('config-before-mfa.php'),$old);chmod(storage_path('config-before-mfa.php'),0600);
 $tmp=$root.'/config-new.php';$f=fopen($tmp,'wb');if(!$f)fail('Konfiguration nicht schreibbar.');
 try{if(!chmod($tmp,0600))fail('Konfiguration nicht geschützt.');$text="<?php\nreturn ".var_export($c,true).";\n";if(fwrite($f,$text)!==strlen($text)||!fflush($f)||!fsync($f))fail('Konfiguration konnte nicht gespeichert werden.');}finally{fclose($f);}
 if(!rename($tmp,$root.'/config.php'))fail('Konfiguration konnte nicht aktiviert werden.');if(function_exists('opcache_invalidate'))opcache_invalidate($root.'/config.php',true);
 db()->beginTransaction();try{set_setting('recovery_hash','');set_setting('session_epoch',bin2hex(random_bytes(16)));set_setting('mfa_all','0');set_setting('schema_version','2');db()->commit();}catch(Throwable $e){if(db()->inTransaction())db()->rollBack();throw $e;}
}
