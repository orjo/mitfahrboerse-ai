<?php

namespace Api;

use PDO;
use PDOException;

/**
 * Offen/geschlossen aus der Tabelle mfb_status (eine Zeile, id = 1).
 * Geschlossen: 503 mit Titel und Text für die Sperrseite im Frontend.
 * Fehlt die Tabelle oder die Zeile, gilt die Börse als geschlossen (sicherer Standard).
 */
class Status
{
    public static function respondIfClosed(PDO $pdo, \HTMLPurifier $purifier)
    {
        try {
            $status = $pdo->query('SELECT closed, closed_title, closed_message FROM mfb_status WHERE id = 1 LIMIT 1')->fetch();
        } catch (PDOException $e) {
            error_log('[Mitfahrbörse] mfb_status nicht lesbar: ' . $e->getMessage());
            $status = false;
        }

        if ($status && (int) $status['closed'] === 0) {
            return;
        }

        Http::json([
            'success' => false,
            'closed' => true,
            'title' => $status ? $purifier->purify($status['closed_title']) : '',
            'message' => $status ? $purifier->purify($status['closed_message']) : '',
        ], 503);
    }
}
