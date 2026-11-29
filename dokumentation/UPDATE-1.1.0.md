# Update von 1.0.9 auf 1.1.0

Dieses Update ergänzt persönliche Anmeldesicherheit und verändert die Datenbank von Schema 1 auf Schema 2. Bestehende Konten, Zeiten, Dokumente und Einstellungen bleiben erhalten. Administratoren richten bei der nächsten Anmeldung einen Passkey oder ein anderes zugelassenes Verfahren ein. Mitarbeiter dürfen zunächst weiter ihr Passwort verwenden; die Pflicht für alle lässt sich unter Anmeldesicherheit einschalten.

## Voraussetzungen und Sicherung

PHP 8.3 oder 8.4 mit Sodium, OpenSSL und Phar sowie den bisherigen Erweiterungen. Die Datei `web/lib/dependencies.phar` enthält die benötigten Bibliotheken; Composer auf dem Webserver ist nicht nötig. HTTPS muss gültig sein.

Ein vollständiges verschlüsseltes Anwendungsbackup herunterladen und das Passwort sicher aufbewahren. Alte Programmdateien einschließlich `config.php` und privaten Speicher separat geschützt sichern. Laufende Sicherungen oder Updatevorbereitungen vorher abschließen.

## Einmaliger Dateiaustausch per FTPS

1. Wartungsfenster beginnen. Die bisherige `index.php` sichern und vorübergehend durch folgende Wartungsseite ersetzen:

   ```php
   <?php
   http_response_code(503);
   header('Retry-After: 60');
   header('Cache-Control: no-store');
   exit('MaStunden wird aktualisiert. Bitte später erneut versuchen.');
   ```

2. Alle Dateien aus `web/` übertragen, **außer `index.php` zunächst zuletzt**. `config.php`, `install-lock.php` und privaten Speicher nicht ersetzen oder löschen. Keine Dateien aus `entwicklung/` hochladen. Übertragung vollständig abschließen.
3. `https://stunden.example.org/upgrade.php` aufrufen (eigene Adresse, gegebenenfalls Unterverzeichnis). Mit einem vorhandenen aktiven Administratorkonto bestätigen, Sicherung bestätigen und die feste HTTPS-Adresse **ohne Pfad** eintragen. Bei `https://example.org/zeit/` lautet sie `https://example.org`.
4. Nach erfolgreicher Aktualisierung die neue `index.php` übertragen. `upgrade.php` sperrt sich nach der Migration selbst. Es ist keine Neuinstallation nötig.
5. Alte Sitzungen werden beendet. Administratoren melden sich mit ihrem bisherigen Passwort an und richten zuerst ihr persönliches Verfahren ein; vorher ist kein Zugriff auf Mitarbeiterdaten möglich. Persönliche Wiederherstellungscodes sicher aufbewahren.

Der Update-Assistent von 1.0.9 akzeptiert dieses Paket absichtlich nicht: Schema und Update-Protokoll ändern sich. Nach diesem einmaligen Umstieg unterstützt der Assistent passende signierte Folgeupdates für Schema 2.

## Rückfall bei einer fehlgeschlagenen Migration

Während der Reparatur die Wartungsseite beibehalten. Ist Schema 2 noch nicht aktiviert, können die alten Programmdateien und die gesicherte `config.php` zurückgespielt werden. Wurde Schema 2 aktiviert oder wurden bereits neue Faktoren eingerichtet, zuerst den gesamten vorab gesicherten Datenbankbestand und die passende private Ablage wiederherstellen und dann die alten Programmdateien aktivieren. Neue Eingaben nach dem Sicherungszeitpunkt wären dabei verloren. Keine einzelne MFA-Tabelle manuell entfernen, solange die neue Version genutzt wird.

## Änderungen

- Passkeys mit verpflichtender Gerätebestätigung; passwortlose Anmeldung.
- TOTP mit Replay-Schutz, lokalem QR-Code und verschlüsselter Speicherung.
- Freiwillige E-Mail-Codes, auch für Administratoren; Mitarbeiter benötigen Freigabe. SMTP mit geprüftem TLS, keine SMS.
- Persönliche Einmal-Wiederherstellungscodes, beschränkte Neueinrichtung durch Administratoren.
- Erneute Identitätsbestätigung vor sicherheitsrelevanten Änderungen.
- Verschlüsselte Backups berücksichtigen MFA; alte Wiederherstellungscodes werden nach Restore ungültig.
- Alter globaler Notfallschlüssel kann keinen Zugang mehr herstellen.
