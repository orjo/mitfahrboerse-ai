# CLAUDE.md

Swallows Mitfahrbörse: Monorepo mit `frontend/` (Vue 3, Vite, Tailwind, ohne Formular-Bibliothek) und `backend/` (PHP, PDO/MySQL, PHPMailer, HTMLPurifier, ohne Composer).
Kommunikation mit dem User auf Deutsch.

## Befehle

- `npm install`: installiert Root- und Frontend-Abhängigkeiten
- `npm run dev`: PHP-Server (:8000) und Vite (:5173), Vite-Proxy `/mitfahrboerse/api` → PHP
- `npm run build`: erzeugt den Deploy-Ordner `dist/mitfahrboerse/` (Frontend + `api/`)
- `npm run db:admin`: phpMyAdmin auf :8080 (Homebrew-Installation)
- `npm test`: alle Unit-Tests (`test:php` + `test:web`), ohne Datenbank und Mailserver. Nach jeder Änderung laufen lassen.
  - `npm run test:php`: Backend-Unit-Tests in `tests/backend/*Test.php`, eigener kleiner Runner `tests/backend/run.php` (kein Composer/PHPUnit).
    Getestet werden reine Funktionen (`Entries::validate`, `Mail::requestHtml`/`loginCodeHtml`, `Users::newCode`, `Http::input`).
  - `npm run test:web`: Frontend-Unit-Tests mit Vitest in `frontend/tests/*.test.js` (lib/ und components/ui/).
- `npm run test:api`: spielt alle API-Aktionen gegen den lokalen PHP-Server mit DB und Mailpit durch (`tests/api/api-test.php`,
  Testuser `*@api-test.example`, räumt selbst auf). Nach Backend-Änderungen laufen lassen, nie gegen Produktion.
- Tests liegen außerhalb von `backend/` bzw. werden nicht gebündelt, kommen also nie in den Deploy-Ordner.
- Lokale DB: MariaDB über Homebrew (`brew services start mariadb`), DB `mitfahrboerse`, User `mfb_dev` (Passwort in `config.local.php`), Schema `db/schema.sql`
- Lokale Mails: Mailpit (`brew services start mailpit`), SMTP :1025, Web-UI http://localhost:8025 (API: `/api/v1/messages`)

## Lokale Adressen

| Was | URL | läuft |
|---|---|---|
| App | http://localhost:5173/mitfahrboerse/ | mit `npm run dev` |
| API (PHP) | http://localhost:8000 (über Vite-Proxy `/mitfahrboerse/api/`) | mit `npm run dev` |
| phpMyAdmin | http://localhost:8080 (Login `mfb_dev`) | mit `npm run db:admin` |
| Mailpit | http://localhost:8025 | immer (Homebrew-Dienst) |
| MariaDB | `localhost:3306`, DB `mitfahrboerse` | immer (Homebrew-Dienst) |

Zum UI-Testen mit Login: Testuser direkt in `login` anlegen, über `/mitfahrboerse/?email=…&code=…` einloggen, danach wieder löschen.

## Architektur

- Das Frontend läuft unter der Basis `/mitfahrboerse` und ruft die API immer unter `/mitfahrboerse/api/` auf (`frontend/src/store.js`).
- API-Einstieg ist `backend/index.php` (lädt Config, Bibliotheken und `src/`, fängt alle Fehler als JSON ab). Alle Anfragen sind POST.
  `src/App.php` verteilt über `$_POST['formKey']`; Fachlogik in `src/Users.php` (Login, Registrierung, Zeitsperre), `src/Entries.php` (Einträge),
  `src/Mail.php` (Mails, Nutzereingaben werden HTML-escaped), `src/Status.php` (offen/geschlossen), `src/Http.php` (Eingaben, JSON-Antworten).
- Jede Antwort ist JSON. Fachliche Fehler: `Http::fail()`; Unerwartetes: `Http::serverError()` (Details nur ins Server-Log, HTTP 500).
- PHP-Fehler werden nur mit `'debug' => true` in der Config angezeigt (lokal), in Produktion nur geloggt.
- Produktion läuft auf **PHP 7.2**: keine neuere Syntax (keine typisierten Properties, `fn`, `match`, `?->`, `str_contains`, Trailing Commas in Aufrufen).
- Login-Codes: `Users::newCode()` = 6 Zeichen aus `random_bytes` (das Frontend erwartet genau 6 Zeichen).
- Eigene Einträge (`own_entries`) liefert `fetchOffers` nur bei gültigem Login (E-Mail + Code).
- Die Authentifizierung läuft über E-Mail und Code: Jeder autorisierte Request schickt `email` und `code` mit.
- Konfiguration: `backend/config.php` lädt immer `config.local.php` im eigenen Ordner (Vorlage `config.local.example.php`).
  Dort stehen `debug`, DB, SMTP, `base_url` und `timeout_user_actions`.
  - Lokal: `backend/config.local.php` (MariaDB `mfb_dev`, Mails an Mailpit `localhost:1025`, `secure => 'none'`).
  - Produktion: `backend/config.production.php`. `npm run build` kopiert sie nach `dist/mitfahrboerse/api/config.local.php`.
  - Beide Dateien sind gitignored. Inhalte nie ausgeben, committen oder in den Chat schreiben.
- Die jährlichen Zeitfenster stehen in `frontend/src/config.js`.
- Offen/geschlossen und der Sperrtext stehen in der DB-Tabelle `mfb_status` (eine Zeile, `id = 1`: `closed`, `closed_title`, `closed_message`).
  `Status::respondIfClosed()` antwortet bei geschlossen mit 503 `{closed, title, message}` (HTMLPurifier). Fehlt Tabelle/Zeile, gilt geschlossen.
  Das Frontend (`TableOffer.vue` → `store.setClosed()` → `App.vue`) rendert die Sperrseite in Vue.

## Design

- Nur Farben aus der Palette in `frontend/tailwind.config.js` verwenden (`turq`, `beige`, `redfont`). Dunkeltürkis `turq-600` mit weißer Schrift wie bei den Buttons.
- Feld-Labels: kleiner Reiter links oben am Feld (`.mfb-label-tab` in `frontend/src/index.css`: `turq-600`, weiße Schrift, 4px Radius nur oben),
  sichtbar sobald das Feld einen Wert hat. `.mfb-field` reserviert oben genau die Reiterhöhe (`--mfb-label-tab-height`).

## Formulare (ohne Formular-Bibliothek)

- Kein Vueform mehr: reines Vue 3 + Tailwind. Bausteine in `frontend/src/components/ui/`:
  `FormField` (Text, E-Mail, Passwort, mehrzeilig), `DateTimeField`, `BaseButton` (`primary`/`secondary`), `FormMessages`, `RangeSlider`, `SwitchToggle`.
- Prüfung: `frontend/src/lib/validate.js` (`required`, `email`, `maxLength`, `min`/`max` für Datum). Geprüft wird beim Absenden.
- API-Aufrufe: `postForm(formKey, fields)` in `frontend/src/lib/api.js` (POST mit FormData, setzt bei 503 die Sperrseite).
  Datumsfelder liefern `JJJJ-MM-TTTHH:MM`; `toDbDateTime`/`toInputDateTime` wandeln für die Datenbank um.
- `DateTimeField`: sichtbares Feld ist nur Anzeige ("14.08.2026, 15:30 Uhr"), gewählt wird nur über den nativen Picker
  (unsichtbares `datetime-local` darüber, `showPicker()`, Eintippen gesperrt). Nie "tt.mm.jjjj" anzeigen.
  Der Picker öffnet bei Klick/Tippen und beim Tastaturfokus (Tab); der Fokusrahmen liegt per `peer-focus-visible` auf der Anzeige.
- Neue Abhängigkeiten nur nach Rücksprache: das Bundle soll klein bleiben (aktuell ~85 kB JS, ~18 kB CSS).

## Barrierefreiheit (Grundregeln)

- Jedes Feld hat ein `<label for>`; Fehler sind per `aria-invalid` + `aria-describedby` mit dem Feld verknüpft.
- `FormMessages`: Fehler `role="alert"`, Erfolg `role="status"`. Rein dekorative Bilder/Zeichen: `alt=""` bzw. `aria-hidden`.
- Alles per Tastatur bedienbar und mit sichtbarem Fokus (`focus-visible`). Dialoge: Fokus ins erste Feld, Escape schließt.
- Login/Registrieren-Umschalter sind Buttons mit `aria-pressed` (keine Tabs, dafür bräuchte es Pfeiltasten-Steuerung).
- Kontraste: Text mindestens 4,5:1, Bedienelemente/Zustände mindestens 3:1. Keine `opacity` auf Text/Zeilen (drückt den Kontrast).
  Wo bisher unterschiedliche Textfarben verwendet werden, bleiben sie unterschiedlich (Wunsch des Users).
  - `redfont-100` = Überschriften/Labels `#F0A09E` (4,9:1 auf `beige-300`), `redfont-50` = Fehler `#FFCFCD` (7,2:1), bewusst unterschiedlich hell.
  - Tabelle (`TableOfferEntry.vue`): aktiv = `turq-300`, Werte weiß (5,4:1), Anmerkung `gray-100` (4,9:1), Label weiß fett;
    inaktiv (completed = 1) = ausgegraut: `.mfb-inactive` (Grau #646A69/#5E6463 diagonal gestreift, Text `gray-100` ≥ 5:1),
    Kopfzeilen `.mfb-inactive-head` (#3F4443), Balken links und Schild in `redfont-100` (Schild-Text `turq-600`, 5,5:1),
    Werte durchgestrichen. Kein Tailwind-`red-*` verwenden: zu gesättigt, passt nicht zu den gedämpften Rottönen der Seite.
  - Schalter: Spur aus `gray-300`, an weiß (nicht `turq-600`, das verschwindet auf dem Kasten), Kreis `turq-300`.
  - Tabellenzeilen haben `.mfb-row` (`will-change: opacity`), sonst zeigt Chrome feine Nähte zwischen den Zellen.
- Bekannter offener Punkt: Der Anfrage-Dialog hat keine Fokusfalle (Tab führt hinaus).

## Regeln

- **Keine Zugangsdaten in den Code oder ins Repo.** Alles Geheime gehört in `config.local.php` bzw. `config.production.php`.
- Deploy-Ziel ist einfaches Shared Hosting (Apache/XAMPP): kein Node auf dem Server, kein Composer, keine Rewrite-Regeln nötig.
  Das Backend muss als reines PHP-Verzeichnis lauffähig bleiben.
- `backend/PHPMailer/`, `backend/HTMLPurifier.standalone.php`, `backend/standalone/` sind eingebundene Bibliotheken: nicht bearbeiten.
- Keine Änderungen auf GitHub (Repo anlegen, pushen) ohne ausdrückliche Zusage des Users.
