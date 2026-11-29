<?php

use App\Support\Duration;

test('a duration is written the French way', function (int $minutes, string $expected) {
    expect(Duration::format($minutes))->toBe($expected);
})->with([
    'minutes only' => [20, '20 min'],
    'whole hours' => [60, '1 h'],
    'hours and minutes' => [90, '1 h 30'],
    'minutes padded' => [65, '1 h 05'],
]);

test('a typed duration is read into minutes', function (string $typed, int $expected) {
    expect(Duration::parse($typed))->toBe($expected);
})->with([
    'bare number' => ['45', 45],
    'with min' => ['30 min', 30],
    'hours' => ['1 h', 60],
    'hours and minutes glued' => ['1h30', 90],
    'hours and minutes spaced' => ['2 h 15 min', 135],
    'spelled hours' => ['2 heures', 120],
    'capitals' => ['1 H', 60],
]);

test('an unreadable duration is rejected', function (string $typed) {
    expect(Duration::parse($typed))->toBeNull();
})->with([
    'words' => ['un moment'],
    'empty' => [''],
]);
