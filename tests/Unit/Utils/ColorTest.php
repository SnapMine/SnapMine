<?php

declare(strict_types=1);

use SnapMine\Utils\Color;
use SnapMine\Utils\DyeColor;

it('builds a color from rgb components', function () {
    expect(Color::fromRGB(255, 0, 0)->getColor())->toBe(0xFF0000)
        ->and(Color::fromRGB(0, 255, 0)->getColor())->toBe(0x00FF00)
        ->and(Color::fromRGB(0, 0, 255)->getColor())->toBe(0x0000FF)
        ->and(Color::fromRGB(249, 255, 254)->getColor())->toBe(0xF9FFFE);
});

it('builds a color from a 6-digit hex string', function () {
    expect(Color::fromHex('F9FFFE')->getColor())->toBe(0xF9FFFE)
        ->and(Color::fromHex('b02e26')->getColor())->toBe(0xB02E26);
});

it('builds a color from a hex string with a leading hash', function () {
    expect(Color::fromHex('#F9FFFE')->getColor())->toBe(0xF9FFFE)
        ->and(Color::fromHex('#b02e26')->getColor())->toBe(0xB02E26);
});

it('rejects malformed hex colors', function (string $hex) {
    Color::fromHex($hex);
})->throws(Error::class)->with([
    'too short' => '#F9F',
    'missing digits' => 'F9FF',
    'not hexadecimal' => 'zz0000',
    'empty' => '',
]);

it('exposes its hex representation', function () {
    expect(Color::fromRGB(255, 0, 0)->getHexColor())->toBe('ff0000')
        ->and(Color::fromHex('#F9FFFE')->getHexColor())->toBe('f9fffe');
});

it('every dye color resolves to its own hex value', function (DyeColor $dye) {
    $color = $dye->getColor();

    expect($color)->toBeInstanceOf(Color::class)
        ->and($color->getColor())->toBe(hexdec(substr($dye->value, 1)));
})->with(DyeColor::cases());
