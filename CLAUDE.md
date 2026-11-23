# CLAUDE.md

Swallows Mitfahrbörse: Monorepo mit `frontend/` (Vue 3, Vite, Tailwind, Vueform) und `backend/` (PHP, PDO/MySQL, PHPMailer, HTMLPurifier, ohne Composer).
Kommunikation mit dem User auf Deutsch.

## Befehle

- `npm install`: installiert Root- und Frontend-Abhängigkeiten
- `npm run dev`: PHP-Server (:8000) und Vite (:5173), Vite-Proxy `/mitfahrboerse/api` → PHP
- `npm run build`: erzeugt den Deploy-Ordner `dist/mitfahrboerse/` (Frontend + `api/`)

## Architektur

- Das Frontend läuft unter der Basis `/mitfahrboerse` und ruft die API immer unter `/mitfahrboerse/api/` auf (`frontend/src/store.js`).
- Die API ist eine einzige Datei als Einstieg (`backend/index.php`). `Controller.php` verteilt über `$_POST['formKey']`. Alle Anfragen sind POST.
- Die Authentifizierung läuft über E-Mail und Code: Jeder autorisierte Request schickt `email` und `code` mit.
- Konfiguration: `backend/config.php` lädt `backend/config.local.php` (gitignored, Vorlage `config.local.example.php`).
  Dort stehen DB, SMTP, `base_url`, `timeout_user_actions` und `closed`.
- Die jährlichen Zeitfenster stehen in `frontend/src/config.js`.

## Regeln

- **Keine Zugangsdaten in den Code oder ins Repo.** Alles Geheime gehört in `config.local.php`.
- Deploy-Ziel ist einfaches Shared Hosting (Apache/XAMPP): kein Node auf dem Server, kein Composer, keine Rewrite-Regeln nötig.
  Das Backend muss als reines PHP-Verzeichnis lauffähig bleiben.
- `backend/PHPMailer/`, `backend/HTMLPurifier.standalone.php`, `backend/standalone/` sind eingebundene Bibliotheken: nicht bearbeiten.
- Keine Änderungen auf GitHub (Repo anlegen, pushen) ohne ausdrückliche Zusage des Users.
