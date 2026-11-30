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
    private static function e($text)
    {
        return htmlspecialchars((string) $text, ENT_QUOTES, 'UTF-8');
    }

    private function footer()
    {
        return '<hr><br><a href="https://whereswallowsflybackwards.wordpress.com/" target="_blank">https://whereswallowsflybackwards.wordpress.com/</a>'
            . '<br><br><a href="' . self::e($this->baseUrl) . '" target="_blank">Swallows Mitfahrbörse</a>';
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

        $loginLink = $this->baseUrl . '/?email=' . rawurlencode($email) . '&code=' . rawurlencode($code);

        $mail->Subject = 'Swallows Mitfahrboerse: Registrierung';
        $mail->Body = 'Danke für deine Registrierung in der Swallows Mitfahrbörse! <br><br>'
            . 'Hier der Code für deinen Login: <b>' . self::e($code) . '</b><br><br>'
            . 'Entweder mit deiner E-Mail-Adresse und deinem Code auf <a href="' . self::e($this->baseUrl) . '" target="_blank">' . self::e($this->baseUrl) . '</a> manuell einloggen, <br>'
            . 'oder direkt folgenden Link verwenden:<br> <a href="' . self::e($loginLink) . '" target="_blank">Login Mitfahrbörse</a><br><br><br>'
            . $this->footer();
        $mail->AltBody = "Danke für deine Registrierung in der Swallows Mitfahrbörse!\r\n\r\n"
            . "Dein Login-Code: {$code}\r\n\r\nDirekt einloggen: {$loginLink}";

        $mail->send();
    }

    /** Anfrage einer Person ($fromEmail) an die Person hinter einem Eintrag ($toEmail). Wirft bei Fehlern. */
    public function sendRequest($toEmail, $fromEmail, $entryType, $name, $subject, $text)
    {
        $mail = $this->mailer();
        $mail->addAddress($toEmail);
        $mail->addReplyTo($fromEmail);

        $about = $entryType === 'search' ? 'deiner Suchanfrage' : 'deinem Mitfahrangebot';

        $replyInfo = 'Bitte mit der Antwortfunktion deines Mail-Programms direkt auf diese Mail antworten, oder diese E-Mail-Adresse verwenden: '
            . self::e($fromEmail)
            . '<br>So kannst du direkt mit der Person kommunizieren, die dir die Anfrage gestellt hat.';

        $mail->Subject = 'Swallows Mitfahrboerse: Nachricht zu ' . $about;
        $mail->Body = 'Anfrage zu ' . $about . " von: <b>'" . self::e($name) . "'</b><br>"
            . self::e($subject) . '<br>'
            . nl2br(self::e($text))
            . '<br><br><br><br><hr>' . $replyInfo . $this->footer();
        $mail->AltBody = 'Anfrage zu ' . $about . " von: '" . $name . "'\r\n\r\n" . $subject . "\r\n\r\n" . $text
            . "\r\n\r\nAntworten an: " . $fromEmail;

        $mail->send();
    }
}
