<?php
// Unit-Tests für das PHP-Backend, ohne zusätzliche Abhängigkeiten (kein Composer/PHPUnit nötig).
// Aufruf: php tests/backend/run.php   (oder: npm run test:php)
//
// Jede Datei *Test.php in diesem Ordner registriert Tests mit test('Beschreibung', function () { ... }).
// Geprüft werden nur reine Funktionen (keine Datenbank, kein Mailversand). Für den Ablauf über die
// echte API mit Datenbank und Mailpit gibt es tests/api/api-test.php (npm run test:api).
//
// Liegt außerhalb von backend/ und kommt deshalb nie in den Deploy-Ordner.

error_reporting(E_ALL);
ini_set('display_errors', '1');

$backend = __DIR__ . '/../../backend';
require $backend . '/src/Http.php';
require $backend . '/src/Mail.php';
require $backend . '/src/Users.php';
require $backend . '/src/Entries.php';

$GLOBALS['tests'] = [];

function test($name, callable $fn)
{
    $GLOBALS['tests'][] = [$name, $fn];
}

class AssertionFailed extends Exception
{
}

function assertSame($expected, $actual, $message = '')
{
    if ($expected !== $actual) {
        throw new AssertionFailed(($message ? $message . ': ' : '') . 'erwartet ' . var_export($expected, true) . ', erhalten ' . var_export($actual, true));
    }
}

function assertTrue($condition, $message)
{
    if (!$condition) {
        throw new AssertionFailed($message);
    }
}

function assertContains($needle, $haystack, $message = '')
{
    assertTrue(strpos($haystack, $needle) !== false, ($message ? $message . ': ' : '') . "'" . $needle . "' fehlt");
}

function assertNotContains($needle, $haystack, $message = '')
{
    assertTrue(strpos($haystack, $needle) === false, ($message ? $message . ': ' : '') . "'" . $needle . "' sollte nicht enthalten sein");
}

foreach (glob(__DIR__ . '/*Test.php') as $file) {
    require $file;
}

$failed = 0;
foreach ($GLOBALS['tests'] as $t) {
    list($name, $fn) = $t;
    try {
        $fn();
        echo "  ✓ {$name}\n";
    } catch (Throwable $e) {
        $failed++;
        echo "  ✗ {$name}\n      " . $e->getMessage() . "\n";
    }
}

$total = count($GLOBALS['tests']);
echo "\n" . ($total - $failed) . " von {$total} Tests bestanden.\n";
exit($failed > 0 ? 1 : 0);
