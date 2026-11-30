-- Neue Tabelle mfb_status: steuert, ob die Mitfahrbörse offen oder geschlossen ist,
-- und welcher Text auf der Sperrseite erscheint. Genau eine Zeile (id = 1).
-- Einmalig in Produktion ausführen (phpMyAdmin → Datenbank mitfahrboerse → SQL), VOR dem Deploy der neuen Version.
-- Läuft auf MySQL 5.7 und MariaDB.
--
-- Bedienung danach in phpMyAdmin: Tabelle mfb_status → Zeile bearbeiten
--   closed         1 = geschlossen, 0 = offen
--   closed_title   Überschrift der Sperrseite (optional)
--   closed_message Text der Sperrseite, einfaches HTML erlaubt (<br>, <b>, <i>, <a href="…">)

-- Umlaute im Starttext korrekt übertragen, egal mit welchem Client importiert wird
SET NAMES utf8mb4;

CREATE TABLE IF NOT EXISTS `mfb_status` (
  `id` tinyint(1) NOT NULL DEFAULT '1',
  `closed` tinyint(1) NOT NULL DEFAULT '1',
  `closed_title` varchar(255) NOT NULL DEFAULT '',
  `closed_message` text NOT NULL,
  `updated` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Startzeile: geschlossen, mit dem bisherigen Text. Existiert sie schon, bleibt sie unverändert.
INSERT IGNORE INTO `mfb_status` (`id`, `closed`, `closed_title`, `closed_message`) VALUES
(1, 1, '', 'Die Mitfahrbörse hat geschlossen und wird im Sommer 2027 wieder geöffnet.<br><br>Vielen Dank fürs Mitmachen und bis nächstes Jahr!');
