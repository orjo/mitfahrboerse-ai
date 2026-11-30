# Datenbank

`schema.sql` enthält die Struktur der Datenbank, **ohne Daten**. Sie wurde am 2026-11-30 aus Produktion exportiert (MySQL 5.7).
`CREATE DATABASE`/`USE` sind entfernt, damit sich die Datei in jede leere Datenbank importieren lässt:

```bash
mariadb mitfahrboerse < db/schema.sql
```

Tabellen:

- `login`: registrierte E-Mail-Adressen mit Login-Code (`blocked` sperrt einen User)
- `offer_entries`: Angebote und Suchen (`type` = `offer`/`search`, `deleted` als Soft-Delete)
- `email_log`: Protokoll der über die Börse verschickten Anfragen
- `mfb_status`: eine Zeile (`id = 1`), steuert offen/geschlossen und den Text der Sperrseite

## Änderungen an der Struktur

Jede Änderung zweimal festhalten:

1. In `schema.sql`, damit neue Installationen gleich den aktuellen Stand haben.
2. Als eigene Datei in `migrations/` (`JJJJ-MM-TT_beschreibung.sql`), für bestehende Datenbanken. In Produktion einmalig über phpMyAdmin → SQL ausführen.

| Migration | In Produktion ausgeführt? |
|---|---|
| `2026-11-30_updated_default_now.sql`: `offer_entries.updated` bekommt den Standardwert „jetzt“ | ja, 2026-11-30 |
| `2026-11-30_mfb_status.sql`: neue Tabelle `mfb_status` für offen/geschlossen und Sperrtext (vor dem Deploy ausführen) | noch nicht |
