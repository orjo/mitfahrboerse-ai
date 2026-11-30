<?php

namespace Api;

/**
 * Eingaben lesen und JSON-Antworten schicken.
 * Jede Antwort ist JSON, auch bei Fehlern (das Frontend wertet success/message bzw. loggedIn aus).
 */
class Http
{
    /** Wert aus $_POST als getrimmter Text ('' wenn nicht vorhanden) */
    public static function input($key)
    {
        $value = isset($_POST[$key]) ? $_POST[$key] : '';

        return is_string($value) ? trim($value) : '';
    }

    /** Antwort senden und die Anfrage beenden */
    public static function json(array $data, $status = 200)
    {
        http_response_code($status);
        echo json_encode($data);
        exit;
    }

    public static function success($data)
    {
        self::json(['success' => true, 'data' => $data]);
    }

    /** Fachlicher Fehler, den das Frontend so anzeigt (z.B. "Eintrag bereits vorhanden") */
    public static function fail($message, $status = 200)
    {
        self::json(['success' => false, 'message' => $message], $status);
    }

    /** Unerwarteter Fehler: Details nur ins Server-Log, nach außen ein allgemeiner Text */
    public static function serverError($logDetails, $message = 'Da ist leider etwas schiefgelaufen. Bitte versuche es später noch einmal.')
    {
        error_log('[Mitfahrbörse] ' . $logDetails);
        self::json(['success' => false, 'message' => $message, 'errorMessage' => $message], 500);
    }
}
