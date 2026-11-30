<?php

use Api\Users;

test('Users: Login-Code hat 6 Zeichen aus 0-9 und a-f', function () {
    for ($i = 0; $i < 50; $i++) {
        $code = Users::newCode();
        assertTrue(preg_match('/^[0-9a-f]{6}$/', $code) === 1, "ungültiger Code '{$code}'");
    }
});

test('Users: Login-Codes sind zufällig (keine Wiederholung bei 200 Codes)', function () {
    $codes = [];
    for ($i = 0; $i < 200; $i++) {
        $codes[] = Users::newCode();
    }
    // 200 aus 16,7 Mio. Möglichkeiten: eine Dopplung wäre extrem unwahrscheinlich
    assertSame(200, count(array_unique($codes)));
});
