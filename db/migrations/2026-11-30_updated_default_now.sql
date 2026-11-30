-- offer_entries.updated: Standardwert "jetzt" statt 0000-00-00 00:00:00
-- Einmalig in Produktion ausführen (phpMyAdmin → Datenbank mitfahrboerse → SQL).
-- Läuft auf MySQL 5.7 und MariaDB.

ALTER TABLE `offer_entries`
  MODIFY `updated` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP;

-- Bestehende Einträge, die nie bearbeitet wurden: updated = created
UPDATE `offer_entries`
  SET `updated` = `created`
  WHERE `updated` = '0000-00-00 00:00:00';
