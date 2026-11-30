<?php

declare(strict_types=1);

use SnapMine\Utils\BitSet;

it('starts empty and reads zero everywhere', function () {
    $bitSet = new BitSet(64);

    expect($bitSet->get(0))->toBeFalse()
        ->and($bitSet->get(31))->toBeFalse()
        ->and($bitSet->get(63))->toBeFalse()
        ->and($bitSet->getSize())->toBe(64);
});

it('sets and gets bits within the same byte', function () {
    $bitSet = new BitSet(8);

    $bitSet->set(0, true);
    $bitSet->set(7, true);

    expect($bitSet->get(0))->toBeTrue()
        ->and($bitSet->get(7))->toBeTrue()
        ->and($bitSet->get(1))->toBeFalse()
        ->and($bitSet->get(6))->toBeFalse();
});

it('sets and gets bits across byte boundaries', function () {
    $bitSet = new BitSet(24);

    $bitSet->set(7, true);
    $bitSet->set(8, true);
    $bitSet->set(15, true);
    $bitSet->set(16, true);

    foreach ([7, 8, 15, 16] as $index) {
        expect($bitSet->get($index))->toBeTrue("bit $index should be set");
    }

    foreach ([0, 6, 9, 14, 17, 23] as $index) {
        expect($bitSet->get($index))->toBeFalse("bit $index should be clear");
    }
});

it('grows automatically when setting an out-of-range bit', function () {
    $bitSet = new BitSet(8);
    expect($bitSet->getSize())->toBe(8);

    $bitSet->set(70, true);

    expect($bitSet->get(70))->toBeTrue()
        ->and($bitSet->getSize())->toBe(72);
});

it('clears a previously set bit', function () {
    $bitSet = new BitSet(8);

    $bitSet->set(3, true);
    expect($bitSet->get(3))->toBeTrue();

    $bitSet->set(3, false);
    expect($bitSet->get(3))->toBeFalse();
});

it('reads unset bytes beyond the buffer as false', function () {
    $bitSet = new BitSet();

    expect($bitSet->get(0))->toBeFalse()
        ->and($bitSet->get(1000))->toBeFalse()
        ->and($bitSet->getSize())->toBe(0);
});

it('round-trips through fromBinary and getRaw', function () {
    $bitSet = BitSet::fromBinary("\x01\x80");

    // Bits are stored least-significant-bit first within each byte
    expect($bitSet->get(0))->toBeTrue()
        ->and($bitSet->get(15))->toBeTrue()
        ->and($bitSet->get(8))->toBeFalse()
        ->and($bitSet->getRaw())->toBe("\x01\x80");
});

it('renders its bits as a string, least significant bit first', function () {
    $bitSet = new BitSet(8);
    $bitSet->set(0, true);
    $bitSet->set(2, true);

    expect((string)$bitSet)->toBe('10100000');
});
