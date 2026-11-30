<?php

use Api\Mail;

$base = 'https://fragmentsofanempire.at/mitfahrboerse';

test('Mail: e() escaped HTML-Sonderzeichen und Anführungszeichen', function () {
    assertSame('&lt;b&gt;&quot;x&quot; &amp; &#039;y&#039;&lt;/b&gt;', Mail::e('<b>"x" & \'y\'</b>'));
});

test('Mail: Login-Link kodiert E-Mail und Code', function () use ($base) {
    assertSame($base . '/?email=a%2Bb%40example.org&code=ab12cd', Mail::loginLink($base, 'a+b@example.org', 'ab12cd'));
});

test('Mail: Login-Mail enthält Code und escaped Link', function () use ($base) {
    $html = Mail::loginCodeHtml($base, 'a+b@example.org', 'ab12cd');
    assertContains('<b>ab12cd</b>', $html);
    assertContains('?email=a%2Bb%40example.org&amp;code=ab12cd', $html, 'Link im href muss &amp; enthalten');
});

test('Mail: Anfrage-Mail lässt kein HTML aus Eingaben durch', function () use ($base) {
    $html = Mail::requestHtml($base, 'mitfahrer@example.org', 'offer',
        '<b>Fett</b><script>alert(1)</script>',
        'Platz <i>frei</i>?',
        'Hallo <a href="https://boese.example">Link</a>');

    assertNotContains('<script', $html);
    assertNotContains('<b>Fett</b>', $html);
    assertNotContains('<i>frei</i>', $html);
    assertNotContains('href="https://boese.example"', $html);
    assertContains('&lt;script&gt;alert(1)&lt;/script&gt;', $html, 'Skript erscheint nur als Text');
});

test('Mail: Anfrage-Mail übernimmt Zeilenumbrüche', function () use ($base) {
    $html = Mail::requestHtml($base, 'x@example.org', 'offer', 'Name', 'Betreff', "Zeile 1\nZeile 2");
    assertContains("Zeile 1<br />\nZeile 2", $html);
});

test('Mail: Anfrage-Mail nennt Art des Eintrags und Absender*in', function () use ($base) {
    assertContains('Anfrage zu deinem Mitfahrangebot', Mail::requestHtml($base, 'x@example.org', 'offer', '', '', ''));
    assertContains('Anfrage zu deiner Suchanfrage', Mail::requestHtml($base, 'x@example.org', 'search', '', '', ''));
    assertContains('verwenden: x@example.org', Mail::requestHtml($base, 'x@example.org', 'offer', '', '', ''));
});
