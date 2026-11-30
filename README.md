# Swallows Mitfahrbörse

Monorepo aus Frontend (Vue 3 + Vite + Tailwind) und Backend (PHP + MySQL, ohne Framework).
Läuft live unter `/mitfahrboerse/`, die API unter `/mitfahrboerse/api/`.

```
frontend/   Vue-App (vorher Repo mfb_fe)
backend/    PHP-API (vorher Repo mfb_api), wird beim Deploy zu api/
db/         Datenbankschema
scripts/    Build-Skript für den Deploy-Ordner
```

## Voraussetzungen

- Node.js (für Frontend und Build)
- PHP 8 mit `pdo_mysql`
- MySQL/MariaDB mit Datenbank `mitfahrboerse` (Schema: siehe `db/`)

Auf dem Mac am einfachsten mit Homebrew:

```bash
brew install php mariadb phpmyadmin mailpit
brew services start mariadb
brew services start mailpit
```

Dann die Datenbank und einen Dev-User anlegen (Passwort selbst wählen und in `backend/config.local.php` eintragen) und das Schema importieren:

```bash
mariadb -e "CREATE DATABASE mitfahrboerse CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
CREATE USER 'mfb_dev'@'localhost' IDENTIFIED BY 'PASSWORT';
GRANT ALL PRIVILEGES ON mitfahrboerse.* TO 'mfb_dev'@'localhost';"
mariadb mitfahrboerse < db/schema.sql
```

### Mailpit

Lokal gehen alle Mails an Mailpit (SMTP `localhost:1025`) statt an echte Empfänger.
Ansehen unter <http://localhost:8025>. Nur für die Entwicklung, auf dem Server nicht nötig.

### phpMyAdmin

```bash
npm run db:admin
```

Öffnet phpMyAdmin auf <http://localhost:8080>. Login mit `mfb_dev` und dem Passwort aus `config.local.php`.
In `/opt/homebrew/etc/phpmyadmin.config.inc.php` muss `blowfish_secret` gesetzt sein (32 zufällige Zeichen).

## Lokal starten

```bash
npm install
cp backend/config.local.example.php backend/config.local.php        # einmalig, dann anpassen
cp backend/config.local.example.php backend/config.production.php   # einmalig, Produktionswerte eintragen
npm run dev
```

Dann <http://localhost:5173/mitfahrboerse/> öffnen.
`npm run dev` startet den PHP-Server auf Port 8000 und Vite auf 5173. Vite leitet `/mitfahrboerse/api/` an PHP weiter.

**Mit XAMPP statt PHP-Server:** `backend/` als `htdocs/mitfahrboerse/api` verlinken und nur `npm run dev:web` starten.
Dann in `frontend/vite.config.js` das Proxy-Ziel auf `http://localhost` setzen und das `rewrite` entfernen.

## Konfiguration

Alles, was sich zwischen lokal und Produktion unterscheidet, steht in zwei PHP-Dateien in `backend/`.
Beide sind in `.gitignore` und kommen nie ins Repo. Die Vorlage für beide ist `config.local.example.php`.

| Datei | Wofür | DB | Mail | `base_url` |
|---|---|---|---|---|
| `config.local.php` | lokale Entwicklung (`npm run dev`) | lokale MariaDB, User `mfb_dev` | Mailpit auf `localhost:1025`, nichts geht raus | `http://localhost:5173/mitfahrboerse` |
| `config.production.php` | Server (fragmentsofanempire.at) | Produktions-DB | echter SMTP-Server | `https://fragmentsofanempire.at/mitfahrboerse` |

Felder: `db`, `base_url` (Links in E-Mails), `timeout_user_actions`, `mail` (SMTP; `secure` = `tls`, `ssl` oder `none`; ohne `user` keine Anmeldung).

Die API liest immer `config.local.php` im eigenen Ordner. Lokal ist das deine Dev-Config, auf dem Server die Produktions-Config (siehe Deploy).

**Mails lokal ansehen:** <http://localhost:8025> (Mailpit läuft als Homebrew-Dienst). Alle Mails der lokalen API landen dort.

Die Zeitfenster für Hin- und Rückfahrt stehen in `frontend/src/config.js`. Sie werden einmal pro Jahr angepasst.

## Börse öffnen oder schließen

Das steuert die Datenbank-Tabelle `mfb_status` mit genau einer Zeile (`id = 1`). In phpMyAdmin die Zeile bearbeiten, kein Deploy nötig:

| Spalte | Bedeutung |
|---|---|
| `closed` | `1` = geschlossen, `0` = offen |
| `closed_title` | Überschrift der Sperrseite (optional) |
| `closed_message` | Text der Sperrseite, einfaches HTML erlaubt: `<br>`, `<b>`, `<i>`, `<a href="…">` |

Ist die Börse geschlossen, antwortet die API mit 503 und schickt Titel und Text mit (gefiltert durch HTMLPurifier). Vue zeigt damit die Sperrseite.
Fehlt die Tabelle oder die Zeile, gilt die Börse als geschlossen.

## Tests

```bash
npm test
```

führt alle Unit-Tests aus, ohne Datenbank oder Mailserver:

| Befehl | Was | Wo |
|---|---|---|
| `npm run test:php` | Backend: Prüfung der Einträge, Mail-Inhalte (kein HTML aus Eingaben), Login-Codes | `tests/backend/` (eigener kleiner Runner, kein Composer) |
| `npm run test:web` | Frontend: Prüfregeln, API-Aufrufe, Formular-Bausteine | `frontend/tests/` (Vitest) |
| `npm run test:api` | Ganzer Ablauf über die echte lokale API mit Datenbank und Mailpit | `tests/api/api-test.php` (nur lokal!) |

Die Tests kommen nicht in den Deploy-Ordner: `tests/` liegt außerhalb von `backend/`, und die Frontend-Tests werden nicht gebündelt.

## Deploy (Apache, XAMPP, einfacher Webspace)

```bash
npm run build
```

Das erzeugt `dist/mitfahrboerse/`:

```
dist/mitfahrboerse/
├── index.html, assets/        ← Frontend
└── api/                       ← Backend
    └── config.local.php       ← Kopie von backend/config.production.php
```

Den Ordner `mitfahrboerse/` per FTP in den Webroot laden (z.B. `htdocs/mitfahrboerse/`). Fertig: Die Produktions-Config ist schon drin.

- Die lokale `config.local.php` landet nie im Deploy-Ordner. Das Build-Skript bricht ab, falls beide Dateien identisch sind.
- Fehlt `config.production.php`, baut das Skript ohne Config und warnt. Dann bleibt die vorhandene `api/config.local.php` auf dem Server maßgeblich. Beim Hochladen nicht löschen.
- **Börse öffnen/schließen:** in phpMyAdmin über die Tabelle `mfb_status`, ohne Deploy (siehe oben).
- **Passwort geändert?** In `config.production.php` eintragen, neu bauen und hochladen.
- `dist/` ist in `.gitignore`, enthält aber nach dem Build Zugangsdaten. Den Ordner nicht weitergeben.

`backend/.htaccess` sperrt auf Apache den direkten Aufruf der Konfiguration, `backend/src/.htaccess` den Programmcode in `src/`. Gedacht ist von außen nur `api/index.php`.
