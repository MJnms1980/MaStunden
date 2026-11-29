# Persönliche Anmeldesicherheit

## Passkey (bevorzugt)

Unter Mein Konto → Sicherheit „Passkey einrichten“ wählen. Ein kompatibler Browser öffnet die Geräteabfrage. Geräte-PIN, Fingerabdruck oder Gesichtserkennung sind verpflichtend. Danach reicht „Mit Passkey anmelden“ ohne separates Passwort. Bis zu zehn Passkeys können pro Konto gespeichert werden. Ein zweiter Passkey oder TOTP erleichtert den Gerätewechsel. Synchronisierte Passkeys werden unterstützt.

## Authenticator (TOTP)

QR-Code auf der Sicherheitsseite mit einer Authenticator-App scannen und den angezeigten Code bestätigen. Der QR-Code entsteht lokal auf dem Server; kein externer QR-Dienst erhält das Geheimnis. Anmeldung anschließend mit Passwort und sechsstelliger Zahl. Bereits verwendete Zeitcodes sind gesperrt; für eine direkt folgende Bestätigung den nächsten Code abwarten. Gerätezeit automatisch synchronisieren.

## E-Mail ausdrücklich aktivieren

Administratoren hinterlegen unter Anmeldesicherheit einen SMTP-Server (Port 465 mit TLS oder 587 mit STARTTLS), Zugang und Absender. Zertifikate werden geprüft. Die Speicheraktion prüft die SMTP-Verbindung und Anmeldung, versendet aber keine Testmail.

Mitarbeiter benötigen eine Freigabe durch einen Administrator. Administratoren dürfen E-Mail selbst wählen. Danach unter Mein Konto → Sicherheit die ausdrückliche Auswahl bestätigen und einen Code an die eigene Kontoadresse senden. Erst nach Bestätigung ist E-Mail aktiv. Bei jeder Anmeldung wird der Versand bewusst angefordert. Codes sind fünf Minuten gültig, haben eine begrenzte Versuchszahl und sind nur einmal in der anfordernden Sitzung verwendbar. Bei Ausfall des Mailservers wird kein ungesicherter Passwortzugang freigeschaltet. SMS wird nicht unterstützt.

## Regeln und wichtige Aktionen

Administratoren müssen immer ein Verfahren einrichten. Für Mitarbeiter ist es standardmäßig freiwillig. Unter Anmeldesicherheit kann ein Administrator die Pflicht für alle einschalten; dabei enden bestehende Sitzungen. Ein einmal aktiviertes Verfahren wird bei der Anmeldung auch für freiwillig abgesicherte Mitarbeiter verlangt.

Vor Kontoänderungen, SQL-Einstellungen, Updates, Backups und Änderungen an den eigenen Faktoren kann eine erneute Identitätsbestätigung nötig sein. Sie gilt höchstens fünf Minuten und wird bei geschützten Administratoraktionen verbraucht. Dafür Passkey verwenden oder Passwort und eingerichteten Code bestätigen. Danach zur gewünschten Funktion zurückkehren.

## Wiederherstellung

Bei der ersten Einrichtung werden zehn persönliche Wiederherstellungscodes einmal angezeigt. In einem Passwortmanager sichern. Ein Code ersetzt bei der Anmeldung nach dem Passwort den verlorenen Faktor und ist danach verbraucht. Neue Codes unter Sicherheit machen alle alten ungültig.

Ein anderer Administrator kann nach persönlicher Identitätsprüfung einen einmaligen Neueinrichtungscode ausgeben. Er gilt 30 Minuten und allein nicht als Anmeldung: Der Betroffene benötigt zusätzlich sein Kontopasswort. Erst beim Einlösen werden alte Faktoren entfernt und eine beschränkte Einrichtungssitzung geöffnet. Sicherheitsänderungen werden protokolliert.

**Wenn kein Administrator mehr Zugang hat:** Der Betreiber muss seinen bereits bestehenden, geschützten Datenbankzugang im Hostingpanel verwenden. Vor Änderungen eine Sicherung erstellen und das richtige Tabellenpräfix sowie die betroffene Administrator-ID prüfen. In `<präfix>authusers` ausschließlich für diese `user_id` das Feld `data` auf `{}` setzen und `revision` um 1 erhöhen. Dadurch werden alte Sitzungen ungültig und beim nächsten Passwortlogin muss ein neuer Faktor eingerichtet werden. Das setzt den Besitz des Hosting-/Datenbankzugangs voraus und umgeht keine Rechte des Hosters. Falls auch das Passwort fehlt, einen neuen Hash lokal mit PHP `password_hash` erstellen und ausschließlich das Passwortfeld dieses Kontos ersetzen. Nie öffentliche Reset-Skripte oder Online-Hashdienste verwenden. Den Eingriff intern dokumentieren. Der alte globale Notfallschlüssel funktioniert nicht mehr.

## Backup, Wiederherstellung und Domainwechsel

Backups enthalten verschlüsselte TOTP-Geheimnisse und öffentliche Passkey-Daten. Beim Import wird TOTP mit dem neuen Installationsschlüssel verschlüsselt. Alte Wiederherstellungscodes, Neueinrichtungscodes und Sitzungen werden ungültig; persönliche Codes danach neu erzeugen. SMTP-Zugang und private Serverkonfiguration müssen separat geschützt gesichert werden.

Passkeys sind an den Domainnamen gebunden. Vor einem Domainwechsel TOTP oder einen anderen erreichbaren Zugang einrichten. Die neue feste HTTPS-Adresse in `config.php` unter `auth_origin` hinterlegen. Auf der neuen Domain erneut Passkeys registrieren; der bisherige Passkey gilt dort nicht. Installation in Unterverzeichnissen ist möglich, die feste Adresse enthält keinen Pfad. Mehrere getrennte Unternehmen erhalten getrennte Installationen und möglichst eigene Datenbanken und Subdomains.
