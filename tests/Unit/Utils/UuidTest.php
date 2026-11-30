<?php

declare(strict_types=1);

use SnapMine\Utils\UUID;

const NOTCH_UUID = '069a79f4-44e9-4726-a5be-fca90e38aaf5';

it('parses a canonical dashed uuid string', function () {
    $uuid = UUID::fromString(NOTCH_UUID);

    expect($uuid->toString())->toBe(NOTCH_UUID)
        ->and((string)$uuid)->toBe(NOTCH_UUID);
});

it('parses an undashed uuid string', function () {
    $uuid = UUID::fromString('069a79f444e94726a5befca90e38aaf5');

    expect($uuid->toString())->toBe(NOTCH_UUID);
});

it('parses a braced uuid string', function () {
    $uuid = UUID::fromString('{' . NOTCH_UUID . '}');

    expect($uuid->toString())->toBe(NOTCH_UUID);
});

it('rejects malformed uuid strings', function (string $input) {
    UUID::fromString($input);
})->throws(InvalidArgumentException::class)->with([
    'too short' => '069a79f4',
    'too long' => '069a79f444e94726a5befca90e38aaf5ff',
    'empty' => '',
    'garbage' => 'this-is-not-a-uuid-at-all!',
]);

it('generates valid random v4 uuids', function () {
    $pattern = '/^[0-9a-f]{8}-[0-9a-f]{4}-4[0-9a-f]{3}-[89ab][0-9a-f]{3}-[0-9a-f]{12}$/';

    for ($i = 0; $i < 25; $i++) {
        expect(UUID::generate()->toString())->toMatch($pattern);
    }
});

it('generates distinct random uuids', function () {
    expect(UUID::generate()->equals(UUID::generate()))->toBeFalse();
});

it('derives a deterministic offline uuid from the player name', function () {
    $notch = UUID::generateOffline('Notch');

    expect($notch->equals(UUID::generateOffline('Notch')))->toBeTrue()
        ->and($notch->equals(UUID::generateOffline('notch')))->toBeFalse()
        // Offline uuids use version 3 (md5) and the RFC 4122 variant
        ->and(substr($notch->toString(), 14, 1))->toBe('3')
        ->and(substr($notch->toString(), 19, 1))->toBe('a');
});

it('round-trips through its 16-byte binary representation', function () {
    $uuid = UUID::fromString(NOTCH_UUID);

    $binary = $uuid->toBinary();

    expect(strlen($binary))->toBe(16)
        ->and(UUID::fromBinary($binary)->toString())->toBe(NOTCH_UUID);
});

it('rejects binary payloads that are not 16 bytes', function (string $binary) {
    UUID::fromBinary($binary);
})->throws(InvalidArgumentException::class)->with([
    'empty' => '',
    'too short' => "\x01\x02\x03",
    'too long' => str_repeat("\x00", 17),
]);

it('compares uuids by value, accepting both objects and strings', function () {
    $uuid = UUID::fromString(NOTCH_UUID);

    expect($uuid->equals(UUID::fromString(NOTCH_UUID)))->toBeTrue()
        ->and($uuid->equals(NOTCH_UUID))->toBeTrue()
        ->and($uuid->equals('00000000-0000-0000-0000-000000000000'))->toBeFalse();
});
