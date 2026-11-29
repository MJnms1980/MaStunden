# MaStunden 1.1.0 – Prüfbericht

Stand: 29. November 2026.

## Durchgeführte Prüfungen

- PHP-Syntaxprüfung und vollständige Integrationssuite unter PHP 8.3 und PHP 8.4: bestanden.
- Isolierte Neuinstallation, Mitarbeiterrechte, CSRF, Monatsabschlüsse, Dokumentzugriff, PDF/CSV, verschlüsselte Sicherung und Wiederherstellung: bestanden.
- Prozessabbruch vor und nach einem Datenbank-Commit: neue Dateien bzw. bestätigte Löschungen werden entsprechend dem dauerhaften Dateijournal bereinigt.
- Ungültige Upload-Metadaten hinterlassen keine Dateien; Speicherlimit wird durchgesetzt.
- Dokumentrückmeldungen bleiben im Änderungsprotokoll mit Vorher-/Nachherwerten erhalten.
- Mitarbeiterlöschung bewahrt nicht betroffene Audit-Ereignisse und Sicherungsarchive; gelöschte Akteure werden anonymisiert.
- Ausdrücklich bestätigte Archiventfernung funktioniert.
- Parallele Lesezugriffe und blockierende Downloadausgabe halten andere Anfragen nicht mehr mit einer globalen exklusiven Sperre auf.
- Die ausdrücklich konfigurierbare Ausnahme für private SQL-Netze ist für öffentliche IP-Adressen und fremde Hostnamen gesperrt.
- Neuer reproduzierbarer Runner aus einem frischen temporären Verzeichnis mit eigenen Containern und synthetischen Daten unter PHP 8.4 erfolgreich durchgelaufen.

- SQL-Oberfläche mit tatsächlicher TLS-Verbindung: erfolgreicher Test ohne Änderung, Ablehnung falscher Zertifikatsnamen und geprüfte Konfigurationsumschaltung mit geschützter Rücknahmekopie.
- Updatepakete mit falscher Signatur, Pfadtraversierung, config.php, Downgrade und unbekanntem Schema werden abgewiesen.
- Updatezugriff und Bestätigung benötigen Administratorrechte, CSRF und eine frische Identitätsbestätigung; Fehlversuche werden begrenzt.
- Vollständiger signierter Updateablauf mit verschlüsselter Sicherung: Konfiguration und Sicherung bleiben erhalten, schreibende Mitarbeiteraktionen sind währenddessen gesperrt.
- Erzwungener Prozessabbruch nach Austausch einer PHP-Datei: der nächste HTTP-Aufruf stellt die bisherige Programmversion vor dem Laden der Module wieder her.
- Gesamter finaler Stand lokal unter PHP 8.3.35 und PHP 8.4 erfolgreich geprüft.

## Neue Prüfungen zur Anmeldung

- Neuinstallation und Schema-1-Migration mit unveränderten Konten, entwerteten Sitzungen und gesperrtem Upgrade-Endpunkt.
- Beschränkte Anmeldung vor Faktorbestätigung; kein Zugriff auf Mitarbeiterfunktionen und keine Registrierung eines Ersatzfaktors mit Passwort allein.
- TOTP-Einrichtung, Replay-Sperre und einmalige persönliche Wiederherstellungscodes.
- Tatsächliche WebAuthn-Registrierung mit synthetischem P-256-Schlüssel und signierte Anmeldung; falsche Origin, fehlende UV/UP, falsche Kontokennung und wiederverwendete Challenge werden abgewiesen.
- SMTP-Verbindung mit STARTTLS und Zertifikatsprüfung in einem lokalen Test-Mailserver; ausdrückliche E-Mail-Auswahl für Administratoren, Codebestätigung und Replay-Sperre. Keine externen Testmails.
- Verschlüsselte TOTP-Sicherung mit Wiederherstellung unter einem neuen Installationsschlüssel; alte Wiederherstellungscodes werden entwertet.
- Abhängigkeitsprüfung per Composer Audit ohne bekannte Meldungen zum Prüfzeitpunkt.

## Grenzen und Betriebsanforderungen

Diese Prüfungen sind keine Sicherheitszertifizierung. Sie ersetzen nicht die Prüfung der Hostingkonfiguration und der tatsächlich installierten PHP-/MySQL-/Systembibliotheksversionen. Eine sichere externe SQL-Verbindung benötigt TLS mit einem passenden Serverzertifikat und CA-Vertrauen. Wenn ein Hoster dies nicht bereitstellt, kann die Anwendung diese Verschlüsselung nicht selbst aktivieren. Die ausdrücklich mögliche Ausnahme für private Hostingnetze bleibt unverschlüsselt und wird unter Backup als Warnung angezeigt.

Die Wirksamkeit von Webserversperren wird für Speicher im Webverzeichnis periodisch über dessen fest konfigurierte HTTPS-Adresse geprüft; eine fehlgeschlagene Prüfung sperrt die Anwendung vorsorglich. Die Adresse muss bei einem Domain-/Pfadwechsel angepasst werden.

Keine umfassenden Lasttests mit großen Unternehmen, keine vollständige Browsermatrix und keine Tests gegen jede PHP-Hauptversion. PHP 8.5/8.6 sind mit dieser Veröffentlichung nicht ausdrücklich freigegeben. Historische Testprotokolle gehören zu den darin genannten Entwicklungsständen.

## Wiederholbare Tests

Siehe entwicklung/TESTS-LESEN.txt und entwicklung/run_tests.py. Die Tests laufen ausschließlich mit synthetischen Daten. Die GitHub-Konfiguration enthält zusätzlich eine Testmatrix für PHP 8.3 und 8.4. Der Erfolg eines entfernten GitHub-Laufs muss anhand seines jeweiligen Status geprüft werden.
