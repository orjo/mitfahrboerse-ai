<?php
// Vorlage für die Konfiguration.
//
// Lokal:      kopieren nach backend/config.local.php       (Entwicklung auf deinem Rechner)
// Produktion: kopieren nach backend/config.production.php  (`npm run build` legt sie als api/config.local.php in den Deploy-Ordner)
//
// Beide Dateien sind in .gitignore und kommen nie ins Repo.

return [
    // true = PHP-Fehler direkt in der Antwort anzeigen (nur lokal!), false = nur ins Server-Log
    'debug' => false,

    'db' => [
        'host' => 'localhost',
        'name' => 'mitfahrboerse',
        'user' => 'mfb_dev',
        'pass' => '',
    ],

    // Öffentliche URL der Börse (für Links in E-Mails)
    // lokal: http://localhost:5173/mitfahrboerse
    'base_url' => 'http://localhost:5173/mitfahrboerse',

    // Sekunden zwischen zwei E-Mail-Aktionen desselben Users (Produktion: 120)
    'timeout_user_actions' => 5,

    // Lokal: Mailpit fängt alle Mails ab (http://localhost:8025), nichts geht wirklich raus.
    // Produktion: echter SMTP-Server mit user/pass und 'tls' oder 'ssl'.
    'mail' => [
        'from' => 'mail@fragmentsofanempire.at',
        'reply_to' => 'offbeat_ranch@gmx.at',
        'host' => 'localhost',
        'port' => 1025,
        // 'tls' (STARTTLS, meist Port 587), 'ssl' (SMTPS, meist Port 465) oder 'none' (nur lokal)
        'secure' => 'none',
        // leer = ohne Anmeldung
        'user' => '',
        'pass' => '',
        'debug' => false,
    ],
];
