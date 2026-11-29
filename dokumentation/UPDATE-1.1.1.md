# MaStunden 1.1.1 – Passwortkompatibilität

Führende und abschließende Leerzeichen werden beim Anmelden wieder genauso behandelt wie beim Speichern eines Passworts und in Version 1.0.9. Die Korrektur gilt auch für die erneute Identitätsbestätigung und upgrade.php. Passwörter, Konten und Faktoren werden nicht geändert; MFA wird nicht abgeschaltet.

Von 1.1.0: Programmdateien sichern und die Dateien aus web/ per FTPS ersetzen, index.php zuletzt. config.php und privaten Speicher erhalten. Keine erneute Migration oder Installation durchführen. Alternativ das separat signierte Updatepaket über den Update-Assistenten installieren; dafür Identität bestätigen und Sicherungspasswort angeben.

Von 1.0.9: Die einmalige Migration nach UPDATE-1.1.0.md bleibt erforderlich. Das neue Installationspaket enthält bereits die Korrektur.

Für die erste Einrichtung zuerst mit dem bisherigen Passwort anmelden. Erst danach den eigenen Passkey oder Authenticator registrieren. Ein noch nicht eingerichteter Passkey kann nicht zur Anmeldung verwendet werden.
