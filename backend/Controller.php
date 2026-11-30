<?php

namespace Api;

$MFB_CONFIG = require __DIR__ . '/config.php';

use \PDO;
use \PDOException;
use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\SMTP;
use PHPMailer\PHPMailer\Exception;

use HTMLPurifier_Config;
use HTMLPurifier;

require 'PHPMailer/src/Exception.php';

require 'PHPMailer/src/PHPMailer.php';
require 'PHPMailer/src/SMTP.php';

require 'HTMLPurifier.standalone.php';

class Controller
{
    private $pdo;
    private $timeOutUserActions = 120;

    private $auth_email = "";
    private $auth_code = "";

    private $code;

    private $mfb_base_url = "";

    private $swallows_url = "https://whereswallowsflybackwards.wordpress.com";

    private $email_footer = "";

    private $mail_config = [];

    private $mail_from = "";

    private $mail_reply_to = "";

    private $purifier = null;

    public function __construct(array $config)
    {
        $this->mfb_base_url = $config['base_url'];
        $this->timeOutUserActions = (int) ($config['timeout_user_actions'] ?? 120);
        $this->mail_config = $config['mail'];
        $this->mail_from = $config['mail']['from'];
        $this->mail_reply_to = $config['mail']['reply_to'] ?? $config['mail']['from'];

        try {
            $db = $config['db'];
            $this->pdo = new PDO("mysql:host={$db['host']};dbname={$db['name']};charset=utf8mb4;", $db['user'], $db['pass']);

            $this->pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
            $this->pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        } catch (PDOException $e) {
            die("DB connection error: " . $e->getMessage());
        }

        $purifierConfig = HTMLPurifier_Config::createDefault();
        $this->purifier = new HTMLPurifier($purifierConfig);
        // $clean_html = $purifier->purify($dirty_html);

        // Börse geschlossen? Dann beendet respondIfClosed() die Anfrage mit 503.
        $this->respondIfClosed();

        $this->setEmailFooter();

        // UNAUTHORIZED REQUESTS
        switch ($_POST["formKey"]) {
            case "fetchOffers":
                $this->fetchOffers();
                die();

            case "register":
                $this->register($_POST['email']);
                die();

            case "resendRegisterEmail":
                $this->resendRegisterEmail($_POST['email']);
                die();
        }

        // AUTHORIZED REQUESTS
        if ($this->login($_POST["email"], $_POST["code"])) {

            $this->auth_email = $_POST["email"];
            $this->auth_code = $_POST["code"];

            switch ($_POST["formKey"]) {
                case "login":
                    $this->respond('LOGIN_SUCCESS');
                    break;

                case "entryForm":
                    switch($_POST["type"]) {
                        case "search":
                        case "offer":
                            $this->newEntry();
                        break;

                        case "edit_search":
                        case "edit_offer":
                            $this->updateEntry();
                        break;
                    }
                    break;

                case "fetchSingleEntry": 
                    $this->fetchSingleEntry();
                    break;

                case "sendRequestMail":
                    $this->sendRequestMail();
                    break;
            }
        } else {
            $this->respond('LOGIN_FAILED');
        }
    }

    /**
     * Offen/geschlossen wird in der Tabelle mfb_status gesteuert (eine Zeile, id = 1).
     * Geschlossen: 503 mit Titel und Text für die Sperrseite im Frontend.
     * Fehlt die Tabelle oder die Zeile, gilt die Börse als geschlossen (sicherer Standard).
     */
    private function respondIfClosed()
    {
        try {
            $status = $this->pdo->query('SELECT closed, closed_title, closed_message FROM mfb_status WHERE id = 1 LIMIT 1')->fetch();
        } catch (PDOException $e) {
            $status = false;
        }

        if ($status && (int) $status['closed'] === 0) {
            return;
        }

        http_response_code(503);
        echo json_encode([
            'success' => false,
            'closed' => true,
            'title' => $status ? $this->purifier->purify($status['closed_title']) : '',
            'message' => $status ? $this->purifier->purify($status['closed_message']) : '',
        ]);
        exit;
    }

    private function setEmailFooter() {
        $this->email_footer = '<hr><br><a href="https://whereswallowsflybackwards.wordpress.com/" target="_blank">https://whereswallowsflybackwards.wordpress.com/</a>';
        $this->email_footer.= '<br><br><a href="' . $this->mfb_base_url . '" target="_blank">Swallows Mitfahrbörse</a>';
    }

    private function login(string $email = "", string $code = "")
    {
        $sql = 'SELECT count(*) FROM login WHERE email = :email AND code = :code AND blocked <> 1 LIMIT 1';

        $stmt = $this->pdo->prepare($sql);

        $stmt->execute([':email' => $email, ':code' => $code]);

        $result = (int) $stmt->fetchColumn();

        return $result === 1;
    }

    private function register($email)
    {
        if ($this->checkIfAlreadyRegistered($email)) {
            $this->respond('REGISTER_FAILED');
        } else {
            $code = substr(md5(time()), 0, 6);

            $sql = 'INSERT INTO login (email, code) VALUES(:email, :code)';

            $stmt = $this->pdo->prepare($sql);

            $stmt->execute([':email' => $email, ':code' => $code]);

            $this->sendEmailWithCode($email, $code);

            $this->respond('REGISTER_SUCCESS', 'E-Mail-Adresse erfolgreich registriert.');
        }
    }

    private function respond(string $message, $info = '')
    {
        switch ($message) {
            case 'LOGIN_SUCCESS':
                echo json_encode(array("loggedIn" => true));
                break;

            case "LOGIN_FAILED":
                echo json_encode(array("loggedIn" => false, "errorMessage" => "Login fehlgeschlagen. Bitte E-Mail und Code überprüfen und neu versuchen!"));
                break;

            case "DB_ERROR":
                echo json_encode(array("success" => false, "errorMessage" => $info));
                break;

            case "DB_SUCCESS":
                echo json_encode(array("success" => true, "data" => $info));
                break;
            case "REGISTER_FAILED":
                echo json_encode(array("success" => false, "message" => "Diese E-Mail ist bereits im System registriert. Wenn du deinen Code vergessen hast, verwende bitte den Button 'E-Mail erneut zusenden'!"));
                break;
            case "REGISTER_SUCCESS":
                echo json_encode(array("success" => true, "message" => $info));
                break;
            case "RESEND_SUCCESS":
                echo json_encode(array("success" => true, "message" => $info));
                break;
            case "RESEND_FAILED":
                echo json_encode(array("success" => false, "message" => $info));
                break;
            case "TIME_OUT":
                echo json_encode(array("success" => false, "message" => "Zuviele Anfragen von deinem User. Bitte probiere es in zwei Minuten erneut!"));
                break;
            case "ENTRY_EXISTS":
                echo json_encode(["success" => false, "message" => "Eintrag bereits vorhanden. Bitte bestehenden Eintrag editieren!"]);
                break;
        }
    }

    private function newEntry()
    {
        if ($this->checkIfEntryFromUserExists($_POST['email'], $_POST['type'])) {
            $this->respond("ENTRY_EXISTS");

            return;
        }

        $sql = "INSERT INTO `offer_entries`(`type`, `email`, `name`, `location`, `departure_time_towards`, `departure_time_return`, `seats`, `completed`, `remarks`) 
            VALUES (:type, :email, :name, :location, :departure_time_towards, :departure_time_return, :seats, 0, :remarks)";

        try {
            $stmt = $this->pdo->prepare($sql);
            $stmt->execute([
                ':type' => $_POST['type'],
                ':email' => $_POST['email'],
                ':name' => $_POST['name'],
                ':location' => $_POST['location'],
                ':departure_time_towards' => $_POST['departure_time_towards'],
                ':departure_time_return' => $_POST['departure_time_return'],
                ':seats' => $_POST['seats'],
                // ':completed' => $_POST['completed'],
                ':remarks' => $_POST['remarks'],
            ]);
        } catch (PDOException $e) {
            $this->respond('DB_ERROR', $e->getMessage());
            die();
        }

        $this->respond('DB_SUCCESS', (int) $this->pdo->lastInsertId());
    }

    private function fetchSingleEntry() {
        $sql = "SELECT `id`, `type`, `email`, `name`, `location`,
             `departure_time_towards`, `departure_time_return`, `seats`, `completed`, `remarks`, `created`, `updated`
              FROM `offer_entries` WHERE id = :id AND email = :email AND deleted <> 1 LIMIT 1";

        try {
            $stmt = $this->pdo->prepare($sql);
            $stmt->execute([
                ":id" => $_POST["id"],
                ":email" => $this->auth_email,
            ]);

            $result = $stmt->fetch();

            $result['completed'] = (int) $result['completed'];
            $this->respond('DB_SUCCESS', $result);

        } catch (PDOException $e) {
            $this->respond('DB_ERROR', $e->getMessage());
            die();
        }
    }

    private function updateEntry() {
        $type = $_POST['type'] === "edit_search" ? "search" : "offer";

        $sql = "UPDATE offer_entries 
            SET 
                name = :name, 
                location = :location, 
                departure_time_towards = :departure_time_towards, 
                departure_time_return = :departure_time_return,
                seats = :seats,
                completed = :completed,
                remarks = :remarks
            WHERE 
                email = :email AND type = :type AND deleted <> 1
            LIMIT 1;
        ";

        $stmt = $this->pdo->prepare($sql);

        $stmt->execute([
            ':type' => $type,
            ':email' => $this->auth_email,
            ':name' => $_POST['name'],
            ':location' => $_POST['location'],
            ':departure_time_towards' => $_POST['departure_time_towards'],
            ':departure_time_return' => $_POST['departure_time_return'],
            ':seats' => $_POST['seats'],
            ':completed' => $_POST['completed'],
            ':remarks' => $_POST['remarks'],
        ]);

        $this->respond('DB_SUCCESS', (int) $_POST["id"]);
    }

    private function checkIfEntryFromUserExists($email, $type) {
        $sql = "SELECT count(*) FROM offer_entries WHERE email = :email AND type = :type AND deleted = 0";

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([':email' => $email, ':type' => $type]);

        $result = $stmt->fetchColumn();

        return $result > 0;
    }

    private function fetchOffers()
    {
        $email = $_POST['email'] ?? 'nothing';

        $sql = "SELECT `id`, `type`, `email`, CASE WHEN email = :email THEN 0 ELSE 1 END AS own, 
        `name`, `location`, `departure_time_towards`, `departure_time_return`, `seats`, `completed`, `remarks`, `created`, `updated` 
        FROM `offer_entries` WHERE deleted = 0 AND (SELECT blocked from login WHERE email = offer_entries.email LIMIT 1) <> 1 ORDER BY own ASC, created DESC";

        try {
            $stmt = $this->pdo->prepare($sql);

            $stmt->execute([':email' => $_POST['email']]);

            $result = $stmt->fetchAll();

        } catch (PDOException $e) {
            $this->respond('DB_ERROR', $e->getMessage());
            die();
        }

        $result = $this->formatResult($result);

        $this->respond('DB_SUCCESS', $result);
    }

    private function formatResult($result)
    {
        $ownEntry = [];
        $response = [];

        foreach ($result as $row => $entry) {
            foreach ($entry as $key => $value) {

                // avoid XSS
                $result[$row][$key] = $this->purifier->purify($result[$row][$key]);

                if (in_array($key, ["departure_time_towards", "departure_time_return"])) {
                    $result[$row][$key] = substr($value, 0, -3);
                }

                // remove email from response
                elseif ($key === "email"){
                    if ($_POST['email'] === $value) {
                        $result[$row]["own_entry"] = true;

                        $ownEntry[$result[$row]["type"]] = $result[$row]["id"];
                    }

                    unset($result[$row][$key]);
                } elseif($key === "completed") {
                    $result[$row][$key] = (int) $value;
                }

            }
        }

        $response["result"] = $result;
        $response["own_entries"] = $ownEntry;

        return $response;
    }

    private function sendEmailWithCode($email, $code)
    {
        $mail = $this->getMailer();

        $mail->setFrom($this->mail_from, 'Swallows Mitfahrboerse NO-REPLY');
        $mail->addAddress($email);
        $mail->addReplyTo($this->mail_reply_to);
    
        $body = "Danke für deine Registrierung in der Swallows Mitfahrbörse! <br><br>Hier der Code für deinen Login: <b>" . $code . "</b><br><br>";
        $body.= "Entweder mit deiner E-Mail-Adresse und deinem Code auf <a href='" . $this->mfb_base_url . "' target='_blank'>" . $this->mfb_base_url . "</a> manuell einloggen, <br>";
        $body.= "oder direkt folgenden Link verwenden:<br> <a href='" . $this->mfb_base_url . "/?email=" . $email . "&code=" . $code . "' target='_blank'>Login Mitfahrbörse</a><br><br><br>";
        $body.= $this->email_footer;

        // //Content
        $mail->isHTML(true);                     
        $mail->Subject = 'Swallows Mitfahrboerse: Registrierung';
        $mail->Body = $body;
        $mail->send(); 
    }

    private function checkIfAlreadyRegistered($email)
    {
        try {
            $sql = 'SELECT count(*) FROM login WHERE email = :email LIMIT 1';

            $stmt = $this->pdo->prepare($sql);
            $stmt->execute(array(':email' => $email));

            $result = $stmt->fetchColumn();
        } catch (PDOException $e) {
            $this->respond('REGISTER_FAILED', $e->getMessage());
        }

        return $result > 0;
    }

    private function resendRegisterEmail($email)
    {
        if ($this->checkIfAlreadyRegistered($email)) {
            if(!$this->inTime($email)) {
                return;
            }

            $this->touch($email);

            try {
                $sql = 'SELECT code FROM login WHERE email = :email AND blocked <> 1 LIMIT 1';

                $stmt = $this->pdo->prepare($sql);
                $stmt->execute(array(':email' => $email));

                $result = $stmt->fetchColumn();

                if ($stmt->rowCount() <= 0) {
                    $this->respond('RESEND_FAILED', 'Diese E-Mail-Adresse ist gesperrt.');
                    die();
                }
            } catch (PDOException $e) {
                $this->respond('REGISTER_FAILED', $e->getMessage());
            }

            $this->sendEmailWithCode($email, $result);

            $this->respond('RESEND_SUCCESS');
        } else {
            $this->respond('RESEND_FAILED', 'Diese E-Mail-Adresse ist nicht registriert');
        }
    }

    private function touch($email) {
        try {
            $sql = 'UPDATE login SET last_action=NOW() WHERE email = :email LIMIT 1';

            $stmt = $this->pdo->prepare($sql);
            $stmt->execute(array(':email' => $email));

        } catch (PDOException $e) {
            $this->respond('TOUCH_FAILED', $e->getMessage());
        }
    }

    private function lastTouched($email) {
        try {
            $sql = 'SELECT TIMESTAMPDIFF(SECOND, (SELECT last_action FROM login WHERE email = :email), NOW());';

            $stmt = $this->pdo->prepare($sql);
            $stmt->execute([':email' => $email]);

            return $stmt->fetchColumn();
        } catch (PDOException $e) {
            $this->respond('TOUCH_FAILED', $e->getMessage());
        }
    }

    private function inTime($email) {
        if ($this->lastTouched($email) > $this->timeOutUserActions) {
            return true;
        } else {
            $this->respond('TIME_OUT');
        }
    }

    private function getEmailFromOfferId($id) {
        try {
            $sql = 'SELECT email FROM offer_entries WHERE id = :id LIMIT 1;';

            $stmt = $this->pdo->prepare($sql);
            $stmt->execute([':id' => $id]);

            return $stmt->fetchColumn();
        } catch (PDOException $e) {
            $this->respond('DB_ERROR', $e->getMessage());
        }
    }

    private function logEmailRequest($emailTo) {
        $sql = "INSERT INTO `email_log` (`offer_id`, `type`, `email_to`, `email_from`, `name_field`, `subject_field`, `text_field`) 
        VALUES (:offer_id, :type, :email_to, :email_from, :name_field, :subject_field, :text_field)";

        try {
            $stmt = $this->pdo->prepare($sql);
            $stmt->execute([
                ':offer_id' => $_POST['id'],
                ':type' => $_POST['type'],
                ':email_to' => $emailTo,
                ':email_from' => $_POST['email'],
                ':name_field' => $_POST['name'],
                ':subject_field' => $_POST['subject'],
                ':text_field' => $_POST['text'],
            ]);
        } catch (PDOException $e) {
            $this->respond('DB_ERROR', $e->getMessage());
        }
    }


    private function getMailer() {
        $mail = new PHPMailer(true);

        $mail->CharSet = PHPMailer::CHARSET_UTF8;
        $mail->Encoding = PHPMailer::ENCODING_BASE64;
        $mail->SMTPDebug = SMTP::DEBUG_OFF;

        $m = $this->mail_config;

        $mail->isSMTP();
        $mail->Host       = $m['host'];
        $mail->Port       = (int) $m['port'];

        // Ohne User keine Anmeldung (z.B. lokaler Mail-Catcher wie Mailpit)
        if (!empty($m['user'])) {
            $mail->SMTPAuth = true;
            $mail->Username = $m['user'];
            $mail->Password = $m['pass'];
        }

        $secure = $m['secure'] ?? 'tls';
        if ($secure === 'ssl') {
            $mail->SMTPSecure = PHPMailer::ENCRYPTION_SMTPS;
        } elseif ($secure === 'tls') {
            $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
        } else {
            // 'none': unverschlüsselt, nur für lokale Tests
            $mail->SMTPSecure = '';
            $mail->SMTPAutoTLS = false;
        }

        if (!empty($m['debug'])) {
            $mail->SMTPDebug = SMTP::DEBUG_SERVER;
        }

        return $mail;
    }
    private function sendRequestMail() {
        if (!$this->inTime($_POST['email'])) {
            return;
        }

        $emailTo = $this->getEmailFromOfferId($_POST["id"]);

        $mail = $this->getMailer();

        $requestNameText = $_POST["type"] === "search" ? "deiner Suchanfrage" : "deinem Mitfahrangebot";

        $replyInformationText = "Bitte mit der Antwortfunktion deines Mail-Programms direkt auf diese Mail antworten, oder diese E-Mail-Adresse verwenden: " . $_POST["email"];
        $replyInformationText.= "<br>So kannst du direkt mit der Person kommunizieren, die dir die Anfrage gestellt hat.";

        try {
            //Recipients
            $mail->setFrom($this->mail_from, 'Swallows Mitfahrboerse NO-REPLY');
            $mail->addAddress($emailTo);
            $mail->addReplyTo($_POST["email"]);
        
            // //Content
            $mail->isHTML(true);                                  //Set email format to HTML
            $mail->Subject = 'Swallows Mitfahrboerse: Nachricht zu ' . $requestNameText;
            $mail->Body    = "Anfrage zu " . $requestNameText . " von: <b>'" . $_POST["name"] . "'</b><br>" . $_POST["subject"] . "<br>" . $_POST["text"] . "<br><br><br><br><hr>" . $replyInformationText . $this->email_footer;
            $mail->AltBody = "Anfrage zu deinem " . $requestNameText . " von: '" . $_POST["name"] . "'\r\n\r\n" . $_POST["subject"] . "\r\n\r\n" . $_POST["text"];
            $mail->send(); 

            $this->logEmailRequest($emailTo);
            $this->touch($_POST['email']);

            $this->respond("DB_SUCCESS", "Danke, deine E-Mail wurde erfolgreich versandt!");
        } catch (Exception $e) {
            die("Message could not be sent. Mailer Error: {$mail->ErrorInfo}");
        }
    }
}
