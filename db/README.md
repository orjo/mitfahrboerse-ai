# Datenbank

Hier kommt `schema.sql` hin: die Struktur der Datenbank `mitfahrboerse`, **ohne Daten**.

Export z.B. über phpMyAdmin → Datenbank `mitfahrboerse` → Exportieren → Benutzerdefiniert → nur „Struktur“.

Verwendete Tabellen (laut `backend/Controller.php`):

- `login`: email, code, blocked, last_action
- `offer_entries`: id, type, email, name, location, departure_time_towards, departure_time_return, seats, completed, remarks, deleted, created, updated
- `email_log`: offer_id, type, email_to, email_from, name_field, subject_field, text_field
