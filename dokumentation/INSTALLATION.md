# MaStunden – Installation und Betrieb

## Installation vorbereiten

### Über diese Anleitung

MaStunden 1.1.1 · Stand: 3. Dezember 2026. Für Betreiber und Administratoren. Die Bedienung im Alltag beschreibt das separate Benutzerhandbuch „Erste Schritte“.

MaStunden erfasst Arbeitszeiten, Pausen, Abwesenheiten und Unterlagen. Monatsberichte, Benutzerverwaltung und verschlüsselte Sicherungen sind enthalten. Eine Lohnabrechnung ist nicht enthalten.

### 1. Hosting bereitstellen

Für den dokumentierten Stand sind PHP 8.3 oder 8.4 und MySQL ab 8.0 vorgesehen. MariaDB wird vom Installationsprogramm abgewiesen. Die Domain benötigt gültiges HTTPS, das auch PHP als HTTPS erkennt.

PHP benötigt PDO MySQL, ZIP mit AES-256, Fileinfo, Mbstring, GD, OpenSSL, Sodium, Phar und iconv. Für die optionale FTPS-Einrichtung und für geschützten Speicher im Webverzeichnis wird cURL mit den passenden Protokollen benötigt. Für Passkeys muss JavaScript im Browser aktiv sein.

Die Datenbank muss bereits existieren. Benötigt werden Lese- und Schreibrechte sowie Rechte zum Anlegen, Ändern, Löschen und gemeinsamen Umbenennen von Tabellen. Als Planung: mindestens 128 MB PHP-Speicher, 256 MB für größere Bestände; ausreichend Platz für Originaldaten, Backup und Wiederherstellung.

SSH, Composer, Node.js und Docker sind auf dem Webserver nicht erforderlich. Die mitgelieferte Datei lib/dependencies.phar gehört vollständig zum Programm.

### 2. Domain und Zielordner wählen

Beispiel: https://stunden.example.org/ mit dem Zielordner /httpdocs/. Auch https://example.org/zeit/ ist möglich. Alle Adressen, Personen und Ordnerbeispiele in diesen Unterlagen sind durch eigene Angaben zu ersetzen.

Die „Feste HTTPS-Adresse (ohne Pfad)“ lautet im ersten Beispiel https://stunden.example.org, im zweiten https://example.org. Sie bindet Passkeys an den Domainnamen. Keinen Unterordner, keine Abfrageparameter und keine fremde Domain eintragen.

Für jedes Unternehmen eine eigene Installation mit eigener Konfiguration und eigenem privaten Speicher verwenden; vorzugsweise auch eine eigene Datenbank. Bei gemeinsam genutzter Datenbank sind unterschiedliche Tabellenpräfixe erforderlich.

### 3. Paket übertragen

Das Installationspaket entpacken. Nur den Inhalt von web/ per FTPS in den vorgesehenen Zielordner laden, einschließlich assets/, lib/ und der übrigen Dateien. dokumentation/ und entwicklung/ gehören nicht in das öffentliche Programmverzeichnis.

Diese Anleitung umfasst Vorbereitung, Einrichtung, Verwaltung, Sicherungen, Updates, SQL-Zugang und Hilfe. Für Mitarbeiter gibt es das separate Benutzerhandbuch „Erste Schritte“.

## Installieren und erstmals anmelden

### 4. Installationsassistent ausfüllen

Im Browser https://stunden.example.org/install.php öffnen; bei einer Installation im Unterordner den Pfad ergänzen. Systemprüfungen beachten.

Die feste HTTPS-Adresse ohne Pfad sowie SQL-Server, Port, Datenbankname, Datenbankbenutzer und Datenbankpasswort eintragen. Angaben des Hosters verwenden; Website-Domain, FTPS-Server und SQL-Server können verschieden sein. Das Tabellenpräfix darf noch nicht belegt sein.

Externe SQL-Verbindungen benötigen TLS mit Zertifikatsprüfung. Falls nötig das CA-Zertifikat des Anbieters geschützt bereitstellen und dessen absoluten Serverpfad angeben. Ohne eigene CA-Datei wird der Zertifikatsspeicher des Servers verwendet.

Unternehmen, Administratorname und Anmelde-E-Mail selbst eingeben; diese Felder sind nicht vorausgefüllt. Ein eigenes Passwort wählen, wiederholen und „MaStunden installieren“ anklicken. Die Oberfläche verlangt 12–72 Zeichen; technisch wird die UTF-8-Bytezahl geprüft. Bei vielen Sonderzeichen kann die zulässige Länge deshalb früher erreicht sein.

### Optional: FTPS-Einrichtung

Wenn PHP die benötigten Dateien oder Ordner nicht anlegen darf, „Optional: Dateien mit FTP / FTPS einrichten“ öffnen und „FTP-Einrichtung verwenden“ aktivieren. FTPS-Server, Port, Benutzer, Passwort und den im FTP-Programm sichtbaren Ordner mit install.php eintragen.

Diese integrierte Einrichtung unterstützt ausschließlich FTPS, kein unverschlüsseltes FTP und kein SFTP. Der Zugang muss den Ordner oberhalb des öffentlichen Webverzeichnisses erreichen; PHP muss den erzeugten Speicher anschließend lesen und beschreiben können. Die FTP-Zugangsdaten werden nicht dauerhaft gespeichert.

### 5. Ersten Administrator absichern

Nach der Installation mit der angegebenen E-Mail und „Mit Passwort fortfahren“ anmelden. Ein Passkey kann erst genutzt werden, nachdem er für dieses Konto eingerichtet wurde.

„Passkey einrichten“ wählen und die Geräteabfrage bestätigen, oder „Authenticator einrichten“ wählen, den QR-Code scannen und den aktuellen Code eingeben. Administratoren müssen ein persönliches Verfahren einrichten, bevor sie auf die Anwendung zugreifen können.

Die zehn persönlichen Wiederherstellungscodes sicher aufbewahren und „Aufbewahrung bestätigen“ wählen. Jeder Code funktioniert einmal zusammen mit dem Passwort. Ein installationsweiter Notfallschlüssel existiert nicht mehr.

## Unternehmen und Team einrichten

### Was automatisch angelegt wird

MaStunden erstellt die Tabellen, config.php und den privaten Speicher. Zuerst wird ein Ordner außerhalb des öffentlichen Bereichs versucht, ersatzweise ein per .htaccess und HTTPS-Prüfung gesperrter Ordner im Programmverzeichnis. Ohne wirksamen Schutz wird abgebrochen.

config.php enthält Zugangsdaten, Speicherpfad und Installationsschlüssel. Diese Datei und den vollständigen privaten Speicher bei Updates behalten und separat geschützt sichern. Nach erfolgreicher Einrichtung ist install.php gesperrt.

### Unternehmen

Unter „Unternehmen“ Name, Anschrift, Kontakt, Zeitzone, Firmenlogo und gegebenenfalls Links zu Impressum und Datenschutz pflegen. Das Firmenlogo ist austauschbar; die IT-Janz-Entwicklerkennzeichnung ist über die Anwendung nicht änderbar.

Feiertage müssen manuell eingetragen werden. Die Auswahl des Bundeslands erzeugt keinen Feiertagskalender. Pausen- und Ruhezeithinweise ändern keine erfassten Zeiten und ziehen keine Pausen automatisch ab.

### Mitarbeiter und Administratoren

Vor dem Anlegen oder Ändern eines Kontos unter „Mein Konto“ die Identität bestätigen. Danach zu „Mitarbeiter“ zurückkehren und „Mitarbeiter anlegen“ oder „Bearbeiten“ öffnen.

Name, E-Mail, Rolle und Beschäftigungsbeginn eintragen; ein vorläufiges Passwort sicher übermitteln. Es wird keine automatische Einladung versendet. Mitarbeiter sehen ihre eigenen Daten; Administratoren können die Daten anderer Mitarbeiter verwalten.

Alle neuen Konten starten ohne Arbeitszeitmodell. Ohne ausdrücklich hinterlegtes Modell entstehen keine Sollstunden. Ein leerer Urlaubsanspruch bedeutet 0 Tage; auch für den ersten Administrator wird kein Urlaub vorgegeben.

Unter „Mitarbeiter → Bearbeiten → Arbeitszeitmodelle“ Stunden pro Wochentag und das Gültigkeitsdatum festlegen. Vorangegangene Modelle bleiben erhalten. Rückwirkende Sollstunden können Minussalden erzeugen, wenn Arbeitszeiten fehlen.

Der jährliche Grund-Urlaubsanspruch wird bei der Kontoanlage festgelegt und ist beim Bearbeiten schreibgeschützt. Für Übertrag, anteiligen Urlaub oder Änderungen eines Jahres „Saldo- und Urlaubskorrektur“ mit einem Buchungsdatum in diesem Jahr verwenden. Der Unterschied zum vorhandenen Anspruch wird als Korrektur gebucht; Fehler durch Gegenbuchung berichtigen.

Korrekturen verwenden Dezimalstunden: 1,5 bzw. 1.5 entspricht 90 Minuten. Berichte zeigen Stunden:Minuten, also 1:30. Vorzeichen und das vom Browser akzeptierte Dezimalzeichen beachten.

## Verwaltung und Datensicherung

### Anmeldesicherheit verwalten

Unter „Anmeldesicherheit“ kann die Absicherung für alle Mitarbeiter verpflichtend werden. Administratoren benötigen sie immer. Eine Änderung der Richtlinie beendet vorhandene Sitzungen.

Eine erneute Identitätsbestätigung gilt höchstens fünf Minuten und wird bei geschützten Administratoraktionen verbraucht. Passkey oder Passwort mit eingerichtetem Code verwenden; danach zur gewünschten Funktion zurückkehren. Für die Bestätigung per Passkey die Unterseite „Mein Konto → Passkeys und Anmeldesicherheit“ öffnen.

E-Mail-Codes sind freiwillig, auch für Administratoren. Zuerst SMTP mit geprüftem TLS einrichten: Port 465 oder 587, Zugang und Absender. „SMTP prüfen und speichern“ prüft Verbindung und Anmeldung, versendet aber keine Testmail. Mitarbeiter brauchen zusätzlich eine Freigabe und müssen E-Mail selbst auswählen sowie ihre Adresse per Code bestätigen. SMS wird nicht unterstützt.

### Freigaben und Änderungsnachweise

Unter „Freigaben“ Abwesenheitsanträge bearbeiten; eine Begründung ist dabei optional. Eingereichte oder freigegebene Monate vor Korrekturen mit Begründung zurückgeben bzw. wieder öffnen. Bemerkungen stehen am Eintrag, Rückmeldungen am Antrag oder Dokument; Änderungsgründe stehen im „Änderungsprotokoll“.

### Konten, Begründungen und Aufbewahrung

Unter „Mitarbeiter → Bearbeiten“ können Administratoren Konten deaktivieren oder mit den angezeigten Bestätigungen dauerhaft löschen. Das eigene angemeldete Konto und der letzte aktive Administrator sind geschützt. Vor einer Löschung die betrieblichen Aufbewahrungsvorgaben klären.

Begründungen zu Änderungen und Löschungen stehen im „Änderungsprotokoll“. Es ist über die Anwendung nicht editierbar, aber keine extern zertifizierte Archivierung.

Backups, Exporte und Sicherungen des Hosters werden durch eine Mitarbeiterlöschung nicht automatisch entfernt. Sie können gelöschte Daten zurückbringen. Archive im Programm werden einzeln mit frischer Identitätsbestätigung, Begründung und ausdrücklicher Bestätigung gelöscht.

### Was das Backup enthält

Das AES-verschlüsselte Archiv enthält Datenbank, Unterlagen, Logos und Einstellungen, einschließlich Passwort-Hashes und der für die Sicherung umverschlüsselten TOTP-Geheimnisse. Öffentliche Passkey-Daten sind ebenfalls enthalten.

Programmdateien, config.php, SQL-Zugangsdaten, CA-Dateien und die SMTP-Konfiguration im privaten Speicher sind nicht Teil dieses Anwendungsbackups. Für eine vollständige Rückfallsicherung zusätzlich Programmstand, Konfiguration und privaten Speicher geschützt sichern. Den Installationsschlüssel für gespeicherte Geheimnisse erhalten.

## Backup und Wiederherstellung

### Vollständiges Backup erstellen

1. Unter „Mein Konto“ bzw. „Sicherheit“ die Identität bestätigen. Dann „Backup & Wiederherstellung“ öffnen, ein neues Backup-Passwort wählen und „Vollständiges Backup erstellen“ anklicken.

2. Die Seite geöffnet lassen. Die Verarbeitung erfolgt schrittweise; falls erforderlich „Nächsten Schritt ausführen“ anklicken. Während des Vorgangs sind normale Datenänderungen gesperrt.

3. Das fertige ZIP herunterladen. Archiv und Passwort getrennt außerhalb des Webservers aufbewahren. Automatische Sicherungszeitpläne sind nicht Bestandteil von MaStunden.

### Backup in Version 1.1.1 wiederherstellen

Zugelassen sind eigene, vertrauenswürdige Anwendungsbackups aus 1.0.0 bis 1.0.9 sowie 1.1.0 und 1.1.1 mit Schema 1 oder 2. Die Integritätsprüfung muss erfolgreich sein. Keine manuell zusammengemischten Tabellenbestände verwenden.

1. Identität bestätigen. Unter „Backup wiederherstellen“ das Archiv und sein Passwort auswählen. Ein zusätzliches Passwort für das automatisch erzeugte Sicherheitsbackup angeben und WIEDERHERSTELLEN eingeben.

2. Die schrittweise Sicherung und Prüfung bis zum bereitgestellten Datenbestand durchlaufen lassen. Das angebotene Sicherheitsbackup herunterladen.

3. Vor dem endgültigen Tabellentausch die Identität erneut bestätigen, zu „Backup & Wiederherstellung“ zurückkehren und mit DATEN ERSETZEN abschließen. Erst dann werden die vorhandenen Tabellen gemeinsam ersetzt.

4. Mit einem Konto aus dem Backup anmelden. Alle bisherigen Sitzungen, persönlichen Wiederherstellungscodes und vorbereiteten Neueinrichtungscodes werden ungültig. Neue Wiederherstellungscodes erzeugen. Bei einem alten Schema-1-Backup müssen Administratoren ein persönliches Verfahren neu einrichten.

TOTP wird für den Installationsschlüssel des Zielsystems umverschlüsselt. Passkeys bleiben an ihren bisherigen Domainnamen gebunden. SMTP muss am Zielsystem separat eingerichtet werden.

### Grenzen und Abbruch

Browser-Upload: höchstens 512 MB, zusätzlich gelten die oft kleineren Hostinglimits. Größere Archive als incoming-backup.zip in den privaten Speicher übertragen und die entsprechende Auswahl aktivieren. Maximal 2 GB Archiv bzw. entpackter Inhalt, höchstens 64 MB pro Bestandteil.

Bei Fehlern den angebotenen Abbruch bzw. die Bereinigung verwenden. maintenance.json oder andere Statusdateien nicht eigenmächtig löschen. Gespeicherte Archive bleiben bis zur ausdrücklichen Löschung erhalten.

## Updates und SQL-Zugang

### Den richtigen Updateweg wählen

Vor jedem Update ein verschlüsseltes Anwendungsbackup samt Passwort und eine geschützte Kopie der bisherigen Programmdateien, config.php sowie des privaten Speichers bereithalten. Laufende Sicherungen abschließen.

Von 1.1.0 auf 1.1.1: Das separat signierte Updatepaket im Update-Assistenten verwenden oder die Programmdateien per FTPS ersetzen. Schema 2 bleibt unverändert; upgrade.php nicht erneut ausführen. Das Installationspaket ist kein signiertes Browser-Updatepaket.

Von 1.0.9 auf 1.1.1: Einmaliger manueller Umstieg mit Schemaänderung. Während des Austauschs eine Wartungsseite anstelle der bisherigen index.php verwenden. Alle neuen Programmdateien außer index.php vollständig übertragen; config.php und privaten Speicher erhalten. Danach upgrade.php unter der eigenen Adresse öffnen, vorhandene Admin-Zugangsdaten und Sicherung bestätigen sowie die feste HTTPS-Adresse ohne Pfad eintragen. Nach erfolgreicher Migration die neue index.php übertragen. Administratoren richten bei der nächsten Anmeldung ihr persönliches Verfahren ein.

Für ältere 1.0.x-Ausgaben zuerst die versionsbezogenen Hinweise UPDATE-1.0.8.md und UPDATE-1.0.9.md aus dem Paket berücksichtigen. Keine Neuinstallation über einen vorhandenen Datenbestand ausführen.

### Update-Assistent ab 1.1.0

„Backup & Wiederherstellung → Update-Assistent öffnen“. Identität bestätigen, das passende signierte Updatepaket wählen und ein Passwort für die Sicherheitskopie vergeben. Die geprüfte Vorbereitung samt Backup vollständig durchlaufen lassen.

Vor der abschließenden Installation die Identität gegebenenfalls erneut bestätigen. Die Anzeige des Assistenten beachten. Unterbrochene Dateiaustausche werden beim nächsten Aufruf vor dem Laden der Anwendung zurückgenommen. Ein Rückfall nach einer manuellen Schemaänderung benötigt dagegen die passende vorherige Datenbank und Konfiguration.

### SQL-Zugangsdaten ändern

„Backup & Wiederherstellung → SQL-Verbindung verwalten“ öffnen. Identität bestätigen, SQL-Servername, Port und Benutzer prüfen. Ein leeres neues SQL-Passwort behält das bisherige Passwort bei; bei Bedarf das CA-Zertifikat im PEM-Format hochladen.

„Nur Verbindung prüfen“ speichert nichts. „Prüfen und speichern“ ersetzt die Konfiguration erst nach erfolgreicher Verbindungs- und Identitätsprüfung. Ein Wechsel zu einer anderen Datenbankinstanz ist hier nicht vorgesehen. Die geschützte Rücknahmekopie heißt sql-config-previous.php.

Bei bereits ungültigem SQL-Zugang ist diese Oberfläche nicht erreichbar. Dann muss der Betreiber die Zugangsdaten in der bestehenden config.php per FTPS korrigieren. Speicherpfad, Installationsschlüssel, Präfix und Schutzangaben erhalten.

## Hilfe und Serverumzug

### „Anmeldung fehlgeschlagen.“

Die Meldung entsteht bei der Prüfung von E-Mail und Passwort, bevor ein zweiter Faktor abgefragt wird. Die richtige Installationsadresse und Anmelde-E-Mail verwenden. Prüfen, ob der Passwortmanager einen älteren oder fremden Zugang einsetzt. Keine Passwörter oder Einmalcodes an den Support senden.

Ein Administrator kann unter „Mitarbeiter → Bearbeiten“ ein neues vorläufiges Passwort setzen. Es muss nach der Anmeldung geändert werden. Dies ersetzt oder entfernt keine eingerichteten Faktoren. Bei zu vielen Versuchen die angezeigte Wartezeit abwarten.

### Passkey oder Authenticator nicht verfügbar

Zunächst mit einem anderen bereits eingerichteten Verfahren anmelden. Ein persönlicher Wiederherstellungscode funktioniert einmal zusammen mit dem Passwort. Bei TOTP die automatische Gerätezeit und einen frischen Code verwenden; bereits verwendete Codes werden abgewiesen.

Ein anderer Administrator kann nach Identitätsprüfung unter „Anmeldesicherheit“ einen einmaligen Neueinrichtungscode erzeugen. Er gilt 30 Minuten und benötigt zusätzlich das Kontopasswort. Bestehende Faktoren werden erst beim Einlösen ersetzt. Für das eigene Konto ist dieser Admin-Reset nicht vorgesehen.

Ist kein Administratorzugang mehr möglich, muss der Betreiber die Wiederherstellung über seinen geschützten Hosting-/Datenbankzugang organisieren. Keinen öffentlichen Reset-Helfer installieren. Der frühere globale Notfallschlüssel stellt keinen Zugang mehr her.

### „Identität … erneut bestätigen“ oder „Sitzung … abgelaufen“

Für die Identitätsbestätigung „Mein Konto → Passkeys und Anmeldesicherheit“ öffnen, Passkey oder Passwort mit eingerichtetem Code bestätigen und zur gewünschten Aktion zurückkehren. Die Bestätigung gilt maximal fünf Minuten und kann nach einer Aktion verbraucht sein.

Bei einer abgelaufenen Sitzung die Seite neu laden und erneut anmelden. Nach einer Stunde ohne Aktivität endet die Anmeldung. Noch nicht gespeicherte Eingaben können verloren sein.

### Speicher-, SQL- oder Uploadfehler

Bei SQL-Fehlern Zugang, Servername und Zertifikat prüfen. Bei Speicherfehlern Schreibrechte, cURL, HTTPS-Prüfadresse und .htaccess-Sperre vom Hoster prüfen lassen. Den privaten Speicher nicht öffentlich freigeben.

Bei Uploadfehlern Dateiformat, angezeigtes Maximum, PHP-Limit und freien Platz vergleichen. Erlaubt sind PDF, JPG und PNG. Die Dateiformatprüfung ersetzt keinen Virenscanner.

### Server- oder Domainwechsel

Am Ziel neu installieren und das eigene Backup wiederherstellen; neue SQL-Zugangsdaten und Speicherpfade bleiben bestehen. Vor einem Domainwechsel ein alternatives Verfahren wie TOTP verfügbar machen. Neue Domain unter auth_origin hinterlegen und Passkeys dort neu registrieren. Die feste Speicherprüfadresse muss ebenfalls zum Ziel passen; eine Neuinstallation richtet den Schutz neu ein.

