<?php

declare(strict_types=1);

use SnapMine\Registry\Identifier;

it('defaults to the minecraft namespace when none is given', function () {
    $id = Identifier::of('stone');

    expect($id->namespace)->toBe('minecraft')
        ->and($id->path)->toBe('stone');
});

it('splits namespace and path on the first colon', function () {
    $id = Identifier::of('custom:my/path');

    expect($id->namespace)->toBe('custom')
        ->and($id->path)->toBe('my/path');
});

it('keeps everything after the first colon as the path', function () {
    $id = Identifier::of('a:b:c');

    expect($id->namespace)->toBe('a')
        ->and($id->path)->toBe('b:c');
});

it('stringifies back to namespace:path', function () {
    expect((string)Identifier::of('stone'))->toBe('minecraft:stone')
        ->and((string)Identifier::of('custom:thing'))->toBe('custom:thing');
});

it('is usable as an array key through its string value', function () {
    $a = Identifier::of('minecraft:stone');
    $b = Identifier::of('stone');

    expect((string)$a)->toBe((string)$b);
});
