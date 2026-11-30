<?php

use App\utils\Regex;

it('acepta nombres con espacios, tildes y separadores repetidos', function (string $name) {
    expect(preg_match(Regex::PERSON_NAME, $name))->toBe(1);
})->with([
    'Jefferson',
    'Gepeto',
    'Chapulín Co lo rado',
    'Chapulín  Co',
    'Juan - Perez',
]);

it('rechaza nombres con caracteres inválidos', function (string $name) {
    expect(preg_match(Regex::PERSON_NAME, $name))->toBe(0);
})->with([
    'Jefferson1',
    'Gepeto@',
    ' ',
]);

it('acepta teléfonos con formato internacional', function (string $phone) {
    expect(preg_match(Regex::PHONE, $phone))->toBe(1);
})->with([
    '+51 (999) 888-777',
    '999-888-777',
    '(01) 456-7890',
    '+51 999 888 777',
    '999.888.777',
]);

it('rechaza teléfonos inválidos', function (string $phone) {
    expect(preg_match(Regex::PHONE, $phone))->toBe(0);
})->with([
    '12345',
    'abc',
    '+51 999 888 777 ext 12',
]);
