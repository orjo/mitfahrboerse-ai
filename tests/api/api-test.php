<?php
// Lokaler Durchlauf aller API-Aktionen gegen http://localhost:8000 (php -S, siehe "npm run dev:api").
// Legt Testuser *@api-test.example an, schickt Mails an Mailpit und räumt am Ende wieder auf.
// Aufruf:  php tests/api/api-test.php (oder: npm run test:api)        (nur lokal verwenden, nie gegen Produktion!)
//
// Ausgabe: pro Schritt HTTP-Status und JSON (IDs/Zeiten neutralisiert), damit sich zwei Läufe vergleichen lassen.

$api = getenv('MFB_API') ?: 'http://localhost:8000/';
$config = require __DIR__ . '/../../backend/config.local.php';
$db = $config['db'];
$pdo = new PDO("mysql:host={$db['host']};dbname={$db['name']};charset=utf8mb4", $db['user'], $db['pass']);
$pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

$A = 'anbieter@api-test.example';
$B = 'mitfahrer@api-test.example';

function cleanup($pdo)
{
    $pdo->exec("DELETE FROM email_log WHERE email_from LIKE '%@api-test.example'");
    $pdo->exec("DELETE FROM offer_entries WHERE email LIKE '%@api-test.example'");
    $pdo->exec("DELETE FROM login WHERE email LIKE '%@api-test.example'");
}

function post($api, array $fields)
{
    $ctx = stream_context_create(['http' => [
        'method' => 'POST',
        'header' => "Content-Type: application/x-www-form-urlencoded\r\n",
        'content' => http_build_query($fields),
        'ignore_errors' => true,
    ]]);
    $body = file_get_contents($api, false, $ctx);
    $headers = http_get_last_response_headers();
    preg_match('/HTTP\/\S+ (\d+)/', $headers[0], $m);

    return [(int) $m[1], $body];
}

function show($label, array $res)
{
    list($status, $body) = $res;
    $json = json_decode($body, true);
    $out = $json === null ? 'KEIN JSON: ' . substr(trim(strip_tags($body)), 0, 150) : json_encode($json, JSON_UNESCAPED_UNICODE);
    // IDs und Zeitstempel neutralisieren
    $out = preg_replace('/"(id|data)":"?\d+"?/', '"$1":<id>', $out);
    $out = preg_replace('/\d{4}-\d{2}-\d{2} \d{2}:\d{2}(:\d{2})?/', '<zeit>', $out);
    printf("%-40s [%d] %s\n", $label, $status, $out);
}

function code($pdo, $email)
{
    $stmt = $pdo->prepare('SELECT code FROM login WHERE email = ?');
    $stmt->execute([$email]);

    return $stmt->fetchColumn();
}

cleanup($pdo);

show('fetchOffers ohne Login', post($api, ['formKey' => 'fetchOffers']));
show('register A', post($api, ['formKey' => 'register', 'email' => $A]));
show('register A nochmal', post($api, ['formKey' => 'register', 'email' => $A]));
show('resend unbekannt', post($api, ['formKey' => 'resendRegisterEmail', 'email' => 'nix@api-test.example']));
show('resend A sofort (Timeout)', post($api, ['formKey' => 'resendRegisterEmail', 'email' => $A]));

$codeA = code($pdo, $A);
echo 'Code A: ' . strlen($codeA) . ' Zeichen, nur [0-9a-f]: ' . (preg_match('/^[0-9a-f]{6}$/', $codeA) ? 'ja' : 'nein') . "\n";

show('login falsch', post($api, ['formKey' => 'login', 'email' => $A, 'code' => '000000']));
show('login richtig', post($api, ['formKey' => 'login', 'email' => $A, 'code' => $codeA]));
show('unbekannter formKey ohne Login', post($api, ['formKey' => 'gibtsnicht']));

$entry = [
    'formKey' => 'entryForm', 'email' => $A, 'code' => $codeA, 'type' => 'offer', 'id' => '',
    'name' => 'Anbieter', 'location' => 'Graz', 'departure_time_towards' => '2026-08-14 14:00',
    'departure_time_return' => '2026-08-16 12:00', 'seats' => '3', 'remarks' => 'Test',
];
show('Angebot anlegen', post($api, $entry));
show('Angebot nochmal anlegen', post($api, $entry));

$id = $pdo->query("SELECT id FROM offer_entries WHERE email = '$A'")->fetchColumn();
show('fetchSingleEntry', post($api, ['formKey' => 'fetchSingleEntry', 'email' => $A, 'code' => $codeA, 'id' => $id]));
show('fetchSingleEntry fremde ID', post($api, ['formKey' => 'fetchSingleEntry', 'email' => $A, 'code' => $codeA, 'id' => '999999']));
show('Angebot bearbeiten', post($api, array_merge($entry, ['type' => 'edit_offer', 'id' => $id, 'seats' => '4', 'completed' => '1'])));
show('fetchOffers als A (mit Code)', post($api, ['formKey' => 'fetchOffers', 'email' => $A, 'code' => $codeA]));
show('fetchOffers nur E-Mail, ohne Code', post($api, ['formKey' => 'fetchOffers', 'email' => $A]));

post($api, ['formKey' => 'register', 'email' => $B]);
$codeB = code($pdo, $B);
$pdo->exec("UPDATE login SET last_action = NOW() - INTERVAL 1 HOUR WHERE email = '$B'");

$request = [
    'formKey' => 'sendRequestMail', 'email' => $B, 'code' => $codeB, 'id' => $id, 'type' => 'offer',
    'name' => '<b>Fett</b><script>alert(1)</script>', 'subject' => 'Platz <i>frei</i>?', 'text' => "Zeile 1\nZeile 2 <a href=\"https://boese.example\">Link</a>",
];
show('Anfrage senden', post($api, $request));
show('Anfrage sofort nochmal (Timeout)', post($api, $request));

$pdo->exec("UPDATE login SET last_action = NOW() - INTERVAL 1 HOUR WHERE email = '$B'");
show('Anfrage an fremde ID', post($api, array_merge($request, ['id' => '999999'])));

// Inhalt der Anfrage-Mail aus Mailpit
$search = json_decode(file_get_contents('http://localhost:8025/api/v1/search?query=' . urlencode('to:' . $A . ' subject:Nachricht')), true);
if (!empty($search['messages'])) {
    $msg = json_decode(file_get_contents('http://localhost:8025/api/v1/message/' . $search['messages'][0]['ID']), true);
    $html = $msg['HTML'];
    echo 'Mail-HTML enthält <script>: ' . (stripos($html, '<script') !== false ? 'JA' : 'nein') . "\n";
    echo 'Mail-HTML enthält fremden Link: ' . (stripos($html, 'href="https://boese.example') !== false ? 'JA' : 'nein') . "\n";
    echo 'Mail-HTML enthält <b>Fett</b> als HTML: ' . (strpos($html, '<b>Fett</b>') !== false ? 'JA' : 'nein') . "\n";
}

cleanup($pdo);
echo "Testdaten gelöscht.\n";
