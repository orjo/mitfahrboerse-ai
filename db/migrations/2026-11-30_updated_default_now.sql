-- offer_entries.updated: Standardwert "jetzt" statt 0000-00-00 00:00:00
-- Einmalig in Produktion ausführen (phpMyAdmin → Datenbank mitfahrboerse → SQL, alles auf einmal einfügen).
-- Läuft auf MySQL 5.7 und MariaDB.
--
-- Reihenfolge ist wichtig: MySQL 5.7 mit NO_ZERO_DATE/Strict-Modus lehnt das ALTER ab,
-- solange noch Zeilen mit 0000-00-00 existieren (Fehler #1292). Deshalb:
--   1. Strict-Modus nur für diese Sitzung aus, damit die alten Nullwerte gelesen/ersetzt werden können
--   2. Nullwerte ersetzen (updated = created)
--   3. Spalte ändern

SET SESSION sql_mode = '';

UPDATE `offer_entries`
  SET `updated` = `created`
  WHERE `updated` = '0000-00-00 00:00:00';

ALTER TABLE `offer_entries`
  MODIFY `updated` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP;
