<?php

use App\Enums\StorageType;
use App\Support\ValueMasker;

it('masks values partially', function (mixed $value, ?StorageType $type, ?string $expected) {
    expect(ValueMasker::mask($value, $type))->toBe($expected);
})->with([
    'null' => [null, null, null],
    'empty string' => ['', null, null],
    'blank string' => ['   ', null, null],
    'one character' => ['a', null, '•'],
    'two characters' => ['ab', null, '••'],
    'three characters' => ['abc', null, '•••'],
    'four characters' => ['abcd', null, 'a•••'],
    'name' => ['Avery Jansen', StorageType::STRING, 'Av••••••n'],
    'accented name' => ['Zoë van Dijk', StorageType::STRING, 'Zo••••••k'],
    'long value' => ['abcdefghijklmnopqrstuvwxyz', StorageType::STRING, 'ab••••••yz'],
    'number' => [12345678, StorageType::INTEGER, '1••••••8'],
    'date' => ['2026-12-08', StorageType::DATE, '2026-••-••'],
    'date and time' => ['2026-12-08T10:30', StorageType::DATETIME, '2026-••-•• ••:••'],
    'boolean true' => [true, StorageType::BOOLEAN, '••••'],
    'boolean false' => [false, StorageType::BOOLEAN, '••••'],
]);

it('never reveals more than a quarter of a value and hides its real length', function () {
    $value = str_repeat('x', 40);
    $masked = ValueMasker::mask($value, StorageType::STRING);

    expect(mb_strlen($masked))->toBeLessThan(mb_strlen($value))
        ->and(substr_count($masked, 'x'))->toBeLessThanOrEqual(4);
});
