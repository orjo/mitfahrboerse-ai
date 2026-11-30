<?php

use Api\Entries;

function validEntry(array $overrides = [])
{
    return array_merge([
        'name' => 'Lorenz',
        'location' => 'Graz',
        'departure_time_towards' => '2026-08-14 14:00',
        'departure_time_return' => '2026-08-16 12:00',
        'seats' => '3',
        'remarks' => '',
    ], $overrides);
}

test('Entries: gültiger Eintrag wird ohne Fehler übernommen', function () {
    list($fields, $error) = Entries::validate(validEntry());
    assertSame(null, $error);
    assertSame(3, $fields['seats']);
    assertSame('Graz', $fields['location']);
});

test('Entries: Leerzeichen am Rand werden entfernt', function () {
    list($fields) = Entries::validate(validEntry(['location' => '  Graz  ', 'name' => ' Lorenz ']));
    assertSame('Graz', $fields['location']);
    assertSame('Lorenz', $fields['name']);
});

test('Entries: Datum mit T (aus dem Datumsfeld) wird für MySQL umgewandelt', function () {
    list($fields, $error) = Entries::validate(validEntry(['departure_time_towards' => '2026-08-14T14:00']));
    assertSame(null, $error);
    assertSame('2026-08-14 14:00', $fields['departure_time_towards']);
});

test('Entries: Ort ist Pflicht', function () {
    list(, $error) = Entries::validate(validEntry(['location' => '   ']));
    assertSame('Ort muss ausgefüllt werden.', $error);
});

test('Entries: Zeiten sind Pflicht und brauchen das richtige Format', function () {
    list(, $error) = Entries::validate(validEntry(['departure_time_return' => '']));
    assertSame('Bitte Abfahrts- und Rückfahrzeit angeben.', $error);

    list(, $error) = Entries::validate(validEntry(['departure_time_towards' => '14.08.2026 14:00']));
    assertSame('Bitte Abfahrts- und Rückfahrzeit angeben.', $error);
});

test('Entries: Plätze nur von 1 bis 10', function () {
    foreach (['0', '11', '', 'abc'] as $seats) {
        list(, $error) = Entries::validate(validEntry(['seats' => $seats]));
        assertSame('Die Zahl der Plätze muss zwischen 1 und 10 liegen.', $error, "seats='{$seats}'");
    }
    foreach (['1', '10'] as $seats) {
        list(, $error) = Entries::validate(validEntry(['seats' => $seats]));
        assertSame(null, $error, "seats='{$seats}'");
    }
});

test('Entries: Texte höchstens 255 Zeichen (Umlaute zählen als ein Zeichen)', function () {
    list(, $error) = Entries::validate(validEntry(['remarks' => str_repeat('ä', 255)]));
    assertSame(null, $error);

    list(, $error) = Entries::validate(validEntry(['remarks' => str_repeat('a', 256)]));
    assertSame('Eingaben dürfen maximal 255 Zeichen haben.', $error);
});

test('Entries: Felder, die keine Texte sind (z.B. Arrays), werden ignoriert', function () {
    list($fields, $error) = Entries::validate(validEntry(['name' => ['x']]));
    assertSame(null, $error);
    assertSame('', $fields['name']);
});
