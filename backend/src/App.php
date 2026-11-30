<?php

namespace Api;

use PDO;

/**
 * Verteilt eine Anfrage anhand von $_POST['formKey'] auf die passende Aktion.
 * Jede Aktion antwortet selbst mit JSON (Http::json beendet die Anfrage).
 */
class App
{
    private $config;

    public function __construct(array $config)
    {
        $this->config = $config;
    }

    public function run()
    {
        $pdo = new PDO(
            "mysql:host={$this->config['db']['host']};dbname={$this->config['db']['name']};charset=utf8mb4",
            $this->config['db']['user'],
            $this->config['db']['pass']
        );
        $pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
        $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

        $purifier = new \HTMLPurifier(\HTMLPurifier_Config::createDefault());

        // Börse geschlossen? Dann endet die Anfrage hier mit 503 und dem Sperrtext.
        Status::respondIfClosed($pdo, $purifier);

        $mail = new Mail($this->config['mail'], $this->config['base_url']);
        $users = new Users($pdo, $mail, isset($this->config['timeout_user_actions']) ? $this->config['timeout_user_actions'] : 120);
        $entries = new Entries($pdo, $purifier);

        $formKey = Http::input('formKey');
        $email = Http::input('email');
        $code = Http::input('code');

        // Ohne Login
        switch ($formKey) {
            case 'fetchOffers':
                // Eigene Einträge nur markieren, wenn E-Mail + Code stimmen
                // (früher reichte die E-Mail allein, um zu sehen, welche Einträge zu einer Adresse gehören)
                $entries->listAll($users->isValidLogin($email, $code) ? $email : '');
                return;

            case 'register':
                $users->register($email);
                return;

            case 'resendRegisterEmail':
                $users->resendCode($email);
                return;
        }

        // Ab hier nur mit gültigem Login (E-Mail + Code)
        if (!$users->isValidLogin($email, $code)) {
            Http::json([
                'loggedIn' => false,
                'errorMessage' => 'Login fehlgeschlagen. Bitte E-Mail und Code überprüfen und neu versuchen!',
            ]);
        }

        switch ($formKey) {
            case 'login':
                Http::json(['loggedIn' => true]);
                return;

            case 'entryForm':
                $this->entryForm($entries, $email);
                return;

            case 'fetchSingleEntry':
                $entries->getOwn(Http::input('id'), $email);
                return;

            case 'sendRequestMail':
                $this->sendRequestMail($users, $entries, $mail, $email);
                return;
        }

        Http::fail('Unbekannte Aktion.', 400);
    }

    private function entryForm(Entries $entries, $email)
    {
        $type = Http::input('type');

        switch ($type) {
            case 'search':
            case 'offer':
                $entries->create($type, $email);
                return;

            case 'edit_search':
            case 'edit_offer':
                $entries->update($type === 'edit_search' ? 'search' : 'offer', $email);
                return;
        }

        Http::fail('Unbekannte Art von Eintrag.', 400);
    }

    private function sendRequestMail(Users $users, Entries $entries, Mail $mail, $email)
    {
        $users->failIfTooSoon($email);

        $id = Http::input('id');
        $to = $entries->ownerEmail($id);

        if ($to === null) {
            Http::fail('Diesen Eintrag gibt es nicht mehr.');
        }

        $type = Http::input('type');
        $name = Http::input('name');
        $subject = Http::input('subject');
        $text = Http::input('text');

        try {
            $mail->sendRequest($to, $email, $type, $name, $subject, $text);
        } catch (\Exception $e) {
            Http::serverError('Anfrage-Mail zu Eintrag ' . $id . ' fehlgeschlagen: ' . $e->getMessage(),
                'Die E-Mail konnte leider nicht versendet werden. Bitte später noch einmal probieren.');
        }

        $entries->logRequest($id, $type, $to, $email, $name, $subject, $text);
        $users->touch($email);

        Http::success('Danke, deine E-Mail wurde erfolgreich versandt!');
    }
}
