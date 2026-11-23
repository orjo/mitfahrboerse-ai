<?php
// Vorlage für die Konfiguration. Kopieren nach config.local.php und anpassen.
// config.local.php ist in .gitignore und wird beim Deploy NICHT mitkopiert:
// auf dem Server einmal von Hand anlegen.

return [
    // true = Börse gesperrt (API antwortet mit 503), false = offen
    'closed' => true,

    'db' => [
        'host' => 'localhost',
        'name' => 'mitfahrboerse',
        'user' => 'root',
        'pass' => '',
    ],

    // Öffentliche URL der Börse (für Links in E-Mails)
    // lokal: http://localhost:5173/mitfahrboerse
    'base_url' => 'http://localhost:5173/mitfahrboerse',

    // Sekunden zwischen zwei E-Mail-Aktionen desselben Users (live: 120)
    'timeout_user_actions' => 5,

    'mail' => [
        'from' => 'mail@example.org',
        'reply_to' => 'mail@example.org',
        'host' => 'smtp.example.org',
        'port' => 587,
        // 'tls' (STARTTLS, meist Port 587) oder 'ssl' (SMTPS, meist Port 465)
        'secure' => 'tls',
        'user' => '',
        'pass' => '',
        'debug' => false,
    ],
];
