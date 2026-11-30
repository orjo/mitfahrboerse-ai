<?php

namespace Api;

use PDO;

/**
 * Registrierung, Login-Code und Zeitsperre zwischen zwei Mail-Aktionen.
 */
class Users
{
    const TIME_OUT_MESSAGE = 'Zuviele Anfragen von deinem User. Bitte probiere es in zwei Minuten erneut!';

    private $pdo;
    private $mail;
    private $timeoutSeconds;

    public function __construct(PDO $pdo, Mail $mail, $timeoutSeconds)
    {
        $this->pdo = $pdo;
        $this->mail = $mail;
        $this->timeoutSeconds = (int) $timeoutSeconds;
    }

    /** Neuer Login-Code: 6 Zeichen 0-9/a-f aus einem sicheren Zufallsgenerator (früher: aus der Uhrzeit, erratbar) */
    public static function newCode()
    {
        return bin2hex(random_bytes(3));
    }

    public function isValidLogin($email, $code)
    {
        if ($email === '' || $code === '') {
            return false;
        }

        $stmt = $this->pdo->prepare('SELECT count(*) FROM login WHERE email = :email AND code = :code AND blocked <> 1 LIMIT 1');
        $stmt->execute([':email' => $email, ':code' => $code]);

        return (int) $stmt->fetchColumn() === 1;
    }

    public function isRegistered($email)
    {
        $stmt = $this->pdo->prepare('SELECT count(*) FROM login WHERE email = :email LIMIT 1');
        $stmt->execute([':email' => $email]);

        return (int) $stmt->fetchColumn() > 0;
    }

    public function register($email)
    {
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            Http::fail('Bitte eine gültige E-Mail-Adresse angeben.');
        }

        if ($this->isRegistered($email)) {
            Http::fail("Diese E-Mail ist bereits im System registriert. Wenn du deinen Code vergessen hast, verwende bitte den Button 'E-Mail erneut zusenden'!");
        }

        $code = self::newCode();

        $stmt = $this->pdo->prepare('INSERT INTO login (email, code) VALUES (:email, :code)');
        $stmt->execute([':email' => $email, ':code' => $code]);

        try {
            $this->mail->sendLoginCode($email, $code);
        } catch (\Exception $e) {
            Http::serverError('Registrierungs-Mail an ' . $email . ' fehlgeschlagen: ' . $e->getMessage(),
                "Du bist registriert, aber die E-Mail mit dem Code konnte nicht versendet werden. Bitte später 'E-Mail erneut zusenden' verwenden.");
        }

        Http::json(['success' => true, 'message' => 'E-Mail-Adresse erfolgreich registriert.']);
    }

    public function resendCode($email)
    {
        if (!$this->isRegistered($email)) {
            Http::fail('Diese E-Mail-Adresse ist nicht registriert');
        }

        $this->failIfTooSoon($email);
        $this->touch($email);

        $stmt = $this->pdo->prepare('SELECT code FROM login WHERE email = :email AND blocked <> 1 LIMIT 1');
        $stmt->execute([':email' => $email]);
        $code = $stmt->fetchColumn();

        if ($code === false) {
            Http::fail('Diese E-Mail-Adresse ist gesperrt.');
        }

        try {
            $this->mail->sendLoginCode($email, $code);
        } catch (\Exception $e) {
            Http::serverError('Code-Mail an ' . $email . ' fehlgeschlagen: ' . $e->getMessage(),
                'Die E-Mail konnte leider nicht versendet werden. Bitte später noch einmal probieren.');
        }

        Http::json(['success' => true, 'message' => '']);
    }

    /** Zeitpunkt der letzten Mail-Aktion merken */
    public function touch($email)
    {
        $stmt = $this->pdo->prepare('UPDATE login SET last_action = NOW() WHERE email = :email LIMIT 1');
        $stmt->execute([':email' => $email]);
    }

    /** Bricht mit "Zuviele Anfragen" ab, wenn die letzte Mail-Aktion zu kurz her ist */
    public function failIfTooSoon($email)
    {
        $stmt = $this->pdo->prepare('SELECT TIMESTAMPDIFF(SECOND, (SELECT last_action FROM login WHERE email = :email), NOW())');
        $stmt->execute([':email' => $email]);
        $seconds = $stmt->fetchColumn();

        if ($seconds === null || $seconds === false || (int) $seconds <= $this->timeoutSeconds) {
            Http::fail(self::TIME_OUT_MESSAGE);
        }
    }
}
