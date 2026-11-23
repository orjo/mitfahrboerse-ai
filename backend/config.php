<?php
// Lädt config.local.php (nicht im Repo). Fehlt sie, bricht die API mit einer klaren Meldung ab.

$configFile = __DIR__ . '/config.local.php';

if (!is_file($configFile)) {
    http_response_code(500);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode([
        'success' => false,
        'message' => 'config.local.php fehlt. Bitte aus config.local.example.php anlegen.',
    ]);
    exit;
}

return require $configFile;
