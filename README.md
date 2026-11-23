# Swallows Mitfahrbörse

Monorepo aus Frontend (Vue 3 + Vite + Tailwind + Vueform) und Backend (PHP + MySQL, ohne Framework).
Läuft live unter `/mitfahrboerse/`, die API unter `/mitfahrboerse/api/`.

```
frontend/   Vue-App (vorher Repo mfb_fe)
backend/    PHP-API (vorher Repo mfb_api), wird beim Deploy zu api/
db/         Datenbankschema
scripts/    Build-Skript für den Deploy-Ordner
```

## Voraussetzungen

- Node.js (für Frontend und Build)
- PHP 8 mit `pdo_mysql` (lokal: `brew install php`, oder XAMPP)
- MySQL/MariaDB mit Datenbank `mitfahrboerse` (Schema: siehe `db/`)

## Lokal starten

```bash
npm install
cp backend/config.local.example.php backend/config.local.php   # einmalig, dann anpassen
npm run dev
```

Dann <http://localhost:5173/mitfahrboerse/> öffnen.
`npm run dev` startet den PHP-Server auf Port 8000 und Vite auf 5173. Vite leitet `/mitfahrboerse/api/` an PHP weiter.

**Mit XAMPP statt PHP-Server:** `backend/` als `htdocs/mitfahrboerse/api` verlinken und nur `npm run dev:web` starten.
Dann in `frontend/vite.config.js` das Proxy-Ziel auf `http://localhost` setzen und das `rewrite` entfernen.

## Konfiguration

Alles, was sich zwischen lokal und live unterscheidet, steht in `backend/config.local.php` (nicht im Repo):
Datenbank, SMTP, Basis-URL für E-Mail-Links, Timeout und der Schalter `closed` (Börse gesperrt/offen).

Die Zeitfenster für Hin- und Rückfahrt stehen in `frontend/src/config.js`. Sie werden einmal pro Jahr angepasst.

## Deploy (Apache, XAMPP, einfacher Webspace)

```bash
npm run build
```

Das erzeugt `dist/mitfahrboerse/`:

```
dist/mitfahrboerse/
├── index.html, assets/   ← Frontend
└── api/                  ← Backend, ohne config.local.php
```

1. Den Ordner `mitfahrboerse/` per FTP in den Webroot laden (z.B. `htdocs/mitfahrboerse/`).
2. **Nur beim ersten Mal:** Auf dem Server `api/config.local.php` aus `api/config.local.example.php` anlegen und die Live-Zugangsdaten eintragen.
   Beim späteren Hochladen diese Datei nicht überschreiben oder löschen.

`backend/.htaccess` sperrt den direkten Zugriff auf Konfiguration und Controller.
