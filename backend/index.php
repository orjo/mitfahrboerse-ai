<?php
// Einziger Einstieg der API. Alles Weitere liegt in src/ (vor direktem Aufruf durch .htaccess geschützt).

header('Access-Control-Allow-Origin: *');
header('Content-Type: application/json; charset=utf-8');

$config = require __DIR__ . '/config.php';

// Fehlermeldungen nie an Besucher*innen ausgeben (sie verraten Pfade und Details), sondern ins Server-Log.
// Nur lokal mit 'debug' => true in config.local.php direkt anzeigen.
error_reporting(E_ALL);
ini_set('display_errors', !empty($config['debug']) ? '1' : '0');
ini_set('log_errors', '1');

require __DIR__ . '/PHPMailer/src/Exception.php';
require __DIR__ . '/PHPMailer/src/PHPMailer.php';
require __DIR__ . '/PHPMailer/src/SMTP.php';
require __DIR__ . '/HTMLPurifier.standalone.php';

require __DIR__ . '/src/Http.php';
require __DIR__ . '/src/Status.php';
require __DIR__ . '/src/Mail.php';
require __DIR__ . '/src/Users.php';
require __DIR__ . '/src/Entries.php';
require __DIR__ . '/src/App.php';

try {
    (new Api\App($config))->run();
} catch (Throwable $e) {
    // Alles Unerwartete (z.B. Datenbank nicht erreichbar) als JSON-Fehler statt halber HTML-Ausgabe
    Api\Http::serverError(get_class($e) . ': ' . $e->getMessage() . ' in ' . $e->getFile() . ':' . $e->getLine());
}
