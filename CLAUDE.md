# CLAUDE.md

Swallows Mitfahrbörse: Monorepo mit `frontend/` (Vue 3, Vite, Tailwind, Vueform) und `backend/` (PHP, PDO/MySQL, PHPMailer, HTMLPurifier, ohne Composer).
Kommunikation mit dem User auf Deutsch.

## Befehle

- `npm install`: installiert Root- und Frontend-Abhängigkeiten
- `npm run dev`: PHP-Server (:8000) und Vite (:5173), Vite-Proxy `/mitfahrboerse/api` → PHP
- `npm run build`: erzeugt den Deploy-Ordner `dist/mitfahrboerse/` (Frontend + `api/`)
- `npm run db:admin`: phpMyAdmin auf :8080 (Homebrew-Installation)
- Lokale DB: MariaDB über Homebrew (`brew services start mariadb`), DB `mitfahrboerse`, User `mfb_dev` (Passwort in `config.local.php`), Schema `db/schema.sql`
- Lokale Mails: Mailpit (`brew services start mailpit`), SMTP :1025, Web-UI http://localhost:8025 (API: `/api/v1/messages`)

## Architektur

- Das Frontend läuft unter der Basis `/mitfahrboerse` und ruft die API immer unter `/mitfahrboerse/api/` auf (`frontend/src/store.js`).
- Die API ist eine einzige Datei als Einstieg (`backend/index.php`). `Controller.php` verteilt über `$_POST['formKey']`. Alle Anfragen sind POST.
- Die Authentifizierung läuft über E-Mail und Code: Jeder autorisierte Request schickt `email` und `code` mit.
- Konfiguration: `backend/config.php` lädt immer `config.local.php` im eigenen Ordner (Vorlage `config.local.example.php`).
  Dort stehen DB, SMTP, `base_url`, `timeout_user_actions` und `closed`.
  - Lokal: `backend/config.local.php` (MariaDB `mfb_dev`, Mails an Mailpit `localhost:1025`, `secure => 'none'`).
  - Produktion: `backend/config.production.php`. `npm run build` kopiert sie nach `dist/mitfahrboerse/api/config.local.php`.
  - Beide Dateien sind gitignored. Inhalte nie ausgeben, committen oder in den Chat schreiben.
- Die jährlichen Zeitfenster stehen in `frontend/src/config.js`.

## Regeln

- **Keine Zugangsdaten in den Code oder ins Repo.** Alles Geheime gehört in `config.local.php` bzw. `config.production.php`.
- Deploy-Ziel ist einfaches Shared Hosting (Apache/XAMPP): kein Node auf dem Server, kein Composer, keine Rewrite-Regeln nötig.
  Das Backend muss als reines PHP-Verzeichnis lauffähig bleiben.
- `backend/PHPMailer/`, `backend/HTMLPurifier.standalone.php`, `backend/standalone/` sind eingebundene Bibliotheken: nicht bearbeiten.
- Keine Änderungen auf GitHub (Repo anlegen, pushen) ohne ausdrückliche Zusage des Users.
