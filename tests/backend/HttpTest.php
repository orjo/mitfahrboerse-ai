<?php

use Api\Http;

test('Http: input() liefert getrimmten Text aus $_POST', function () {
    $_POST = ['email' => '  a@example.org  '];
    assertSame('a@example.org', Http::input('email'));
});

test('Http: input() liefert leeren Text für fehlende Felder und Arrays', function () {
    $_POST = ['liste' => ['a', 'b']];
    assertSame('', Http::input('fehlt'));
    assertSame('', Http::input('liste'));
    $_POST = [];
});
