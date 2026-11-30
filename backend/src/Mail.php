<?php

namespace Api;

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\SMTP;

/**
 * Versand der beiden Mails: Login-Code nach der Registrierung und Anfrage an eine*n Anbieter*in.
 * Alles, was Nutzer*innen eingeben, wird vor dem Einsetzen ins HTML escaped (keine fremden Links/Skripte in Mails).
 */
class Mail
{
    private $config;
    private $baseUrl;

    public function __construct(array $mailConfig, $baseUrl)
    {
        $this->config = $mailConfig;
        $this->baseUrl = $baseUrl;
    }

    /** Text sicher fürs HTML der Mail */
    public static function e($text)
    {
        return htmlspecialchars((string) $text, ENT_QUOTES, 'UTF-8');
    }

    private static function footer($baseUrl)
    {
        return '<hr><br><a href="https://whereswallowsflybackwards.wordpress.com/" target="_blank">https://whereswallowsflybackwards.wordpress.com/</a>'
            . '<br><br><a href="' . self::e($baseUrl) . '" target="_blank">Swallows Mitfahrbörse</a>';
    }

    /** Link zum direkten Einloggen (E-Mail und Code URL-kodiert) */
    public static function loginLink($baseUrl, $email, $code)
    {
        return $baseUrl . '/?email=' . rawurlencode($email) . '&code=' . rawurlencode($code);
    }

    /** HTML der Mail mit dem Login-Code (ohne Versand, damit es testbar ist) */
    public static function loginCodeHtml($baseUrl, $email, $code)
    {
        return 'Danke für deine Registrierung in der Swallows Mitfahrbörse! <br><br>'
            . 'Hier der Code für deinen Login: <b>' . self::e($code) . '</b><br><br>'
            . 'Entweder mit deiner E-Mail-Adresse und deinem Code auf <a href="' . self::e($baseUrl) . '" target="_blank">' . self::e($baseUrl) . '</a> manuell einloggen, <br>'
            . 'oder direkt folgenden Link verwenden:<br> <a href="' . self::e(self::loginLink($baseUrl, $email, $code)) . '" target="_blank">Login Mitfahrbörse</a><br><br><br>'
            . self::footer($baseUrl);
    }

    /** "deiner Suchanfrage" bzw. "deinem Mitfahrangebot" */
    public static function aboutText($entryType)
    {
        return $entryType === 'search' ? 'deiner Suchanfrage' : 'deinem Mitfahrangebot';
    }

    /** HTML der Anfrage-Mail. Alle Eingaben der Nutzer*innen werden escaped. */
    public static function requestHtml($baseUrl, $fromEmail, $entryType, $name, $subject, $text)
    {
        $replyInfo = 'Bitte mit der Antwortfunktion deines Mail-Programms direkt auf diese Mail antworten, oder diese E-Mail-Adresse verwenden: '
            . self::e($fromEmail)
            . '<br>So kannst du direkt mit der Person kommunizieren, die dir die Anfrage gestellt hat.';

        return 'Anfrage zu ' . self::aboutText($entryType) . " von: <b>'" . self::e($name) . "'</b><br>"
            . self::e($subject) . '<br>'
            . nl2br(self::e($text))
            . '<br><br><br><br><hr>' . $replyInfo . self::footer($baseUrl);
    }

    private function mailer()
    {
        $m = $this->config;
        $mail = new PHPMailer(true);

        $mail->CharSet = PHPMailer::CHARSET_UTF8;
        $mail->Encoding = PHPMailer::ENCODING_BASE64;
        $mail->SMTPDebug = empty($m['debug']) ? SMTP::DEBUG_OFF : SMTP::DEBUG_SERVER;

        $mail->isSMTP();
        $mail->Host = $m['host'];
        $mail->Port = (int) $m['port'];

        // Ohne User keine Anmeldung (z.B. lokaler Mail-Catcher wie Mailpit)
        if (!empty($m['user'])) {
            $mail->SMTPAuth = true;
            $mail->Username = $m['user'];
            $mail->Password = $m['pass'];
        }

        $secure = isset($m['secure']) ? $m['secure'] : 'tls';
        if ($secure === 'ssl') {
            $mail->SMTPSecure = PHPMailer::ENCRYPTION_SMTPS;
        } elseif ($secure === 'tls') {
            $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
        } else {
            // 'none': unverschlüsselt, nur für lokale Tests
            $mail->SMTPSecure = '';
            $mail->SMTPAutoTLS = false;
        }

        $mail->setFrom($m['from'], 'Swallows Mitfahrboerse NO-REPLY');
        $mail->isHTML(true);

        return $mail;
    }

    /** Wirft eine Exception, wenn der Versand scheitert */
    public function sendLoginCode($email, $code)
    {
        $mail = $this->mailer();
        $mail->addAddress($email);
        $mail->addReplyTo(isset($this->config['reply_to']) ? $this->config['reply_to'] : $this->config['from']);

        $mail->Subject = 'Swallows Mitfahrboerse: Registrierung';
        $mail->Body = self::loginCodeHtml($this->baseUrl, $email, $code);
        $mail->AltBody = "Danke für deine Registrierung in der Swallows Mitfahrbörse!\r\n\r\n"
            . "Dein Login-Code: {$code}\r\n\r\nDirekt einloggen: " . self::loginLink($this->baseUrl, $email, $code);

        $mail->send();
    }

    /** Anfrage einer Person ($fromEmail) an die Person hinter einem Eintrag ($toEmail). Wirft bei Fehlern. */
    public function sendRequest($toEmail, $fromEmail, $entryType, $name, $subject, $text)
    {
        $mail = $this->mailer();
        $mail->addAddress($toEmail);
        $mail->addReplyTo($fromEmail);

        $about = self::aboutText($entryType);

        $mail->Subject = 'Swallows Mitfahrboerse: Nachricht zu ' . $about;
        $mail->Body = self::requestHtml($this->baseUrl, $fromEmail, $entryType, $name, $subject, $text);
        $mail->AltBody = 'Anfrage zu ' . $about . " von: '" . $name . "'\r\n\r\n" . $subject . "\r\n\r\n" . $text
            . "\r\n\r\nAntworten an: " . $fromEmail;

        $mail->send();
    }
}
