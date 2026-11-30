<?php

declare(strict_types=1);

use SnapMine\Codec\Codec;
use SnapMine\Codec\Codecs;
use SnapMine\Registry\Holder;
use SnapMine\Registry\Identifier;
use SnapMine\Registry\Registry;
use SnapMine\Registry\RegistryAccess;
use SnapMine\Registry\RegistryKey;

function makeRegistry(): Registry
{
    return new Registry(RegistryKey::of('test_thing', fn () => Codecs::int()));
}

function entry(string $label): object
{
    return (object)['label' => $label];
}

it('assigns incremental ids on registration', function () {
    $registry = makeRegistry();

    $first = $registry->register(Identifier::of('first'), entry('first'));
    $second = $registry->register(Identifier::of('second'), entry('second'));

    expect($first)->toBeInstanceOf(Holder::class)
        ->and($first->id)->toBe(0)
        ->and($first->key)->toEqual(Identifier::of('minecraft:first'))
        ->and($second->id)->toBe(1);
});

it('resolves holders by string and by identifier', function () {
    $registry = makeRegistry();
    $value = entry('first');
    $registry->register(Identifier::of('first'), $value);

    expect($registry->get('minecraft:first')->value)->toBe($value)
        ->and($registry->get(Identifier::of('first'))->value)->toBe($value);
});

it('throws when resolving an unknown key', function () {
    makeRegistry()->get('minecraft:missing');
})->throws(OutOfBoundsException::class);

it('throws on duplicate registration', function () {
    $registry = makeRegistry();
    $registry->register(Identifier::of('first'), entry('first'));

    $registry->register(Identifier::of('first'), entry('copy'));
})->throws(LogicException::class);

it('looks up a holder by numeric id', function () {
    $registry = makeRegistry();
    $registry->register(Identifier::of('first'), entry('first'));

    expect($registry->byId(0)?->key)->toEqual(Identifier::of('minecraft:first'))
        ->and($registry->byId(1))->toBeNull()
        ->and($registry->byId(-1))->toBeNull();
});

it('counts and iterates over its holders', function () {
    $registry = makeRegistry();
    $registry->register(Identifier::of('first'), entry('first'));
    $registry->register(Identifier::of('second'), entry('second'));

    expect(count($registry))->toBe(2);

    $keys = [];
    foreach ($registry as $holder) {
        expect($holder)->toBeInstanceOf(Holder::class);
        $keys[] = (string)$holder->key;
    }

    expect($keys)->toBe(['minecraft:first', 'minecraft:second']);
});

it('finds the holder of a registered value by identity', function () {
    $registry = makeRegistry();
    $value = entry('first');
    $registry->register(Identifier::of('first'), $value);

    expect($registry->of($value)->value)->toBe($value);
});

it('throws when a value is not registered', function () {
    $registry = makeRegistry();
    $registry->register(Identifier::of('first'), entry('first'));

    $registry->of(entry('unregistered'));
})->throws(OutOfBoundsException::class);

it('refuses registration once frozen', function () {
    $registry = makeRegistry();
    $registry->register(Identifier::of('first'), entry('first'));
    $registry->freeze();

    $registry->register(Identifier::of('second'), entry('second'));
})->throws(LogicException::class);

it('exposes its registry key id and codec', function () {
    $key = RegistryKey::of('test_thing', fn () => Codecs::int());

    expect($key->id)->toEqual(Identifier::of('minecraft:test_thing'))
        ->and($key->directory())->toBe('test_thing')
        ->and($key->codec())->toBeInstanceOf(Codec::class);
});

it('reuses the same registry instance for a given key', function () {
    $access = new RegistryAccess();
    $key = RegistryKey::of('test_thing', fn () => Codecs::int());

    $first = $access->registry($key);
    $second = $access->registry($key);

    expect($first)->toBe($second);
});

it('freezes every registry it holds', function () {
    $access = new RegistryAccess();
    $keyA = RegistryKey::of('thing_a', fn () => Codecs::int());
    $keyB = RegistryKey::of('thing_b', fn () => Codecs::int());

    $access->registry($keyA)->register(Identifier::of('x'), entry('x'));
    $access->registry($keyB)->register(Identifier::of('y'), entry('y'));

    $access->freeze();

    $access->registry($keyA)->register(Identifier::of('x2'), entry('x2'));
})->throws(LogicException::class);
