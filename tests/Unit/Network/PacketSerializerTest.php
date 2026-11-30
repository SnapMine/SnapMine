<?php

declare(strict_types=1);

use SnapMine\Network\Serializer\PacketSerializer;
use SnapMine\Utils\BitSet;
use SnapMine\Utils\UUID;
use SnapMine\World\Position;

function serializer(string $payload = ''): PacketSerializer
{
    return new PacketSerializer($payload);
}

function roundTrip(callable $write, callable $read): mixed
{
    $s = $write(serializer());

    return $read($s);
}

it('encodes varints with the minimum number of bytes', function (int $value, string $bytes) {
    expect(serializer()->putVarInt($value)->get())->toBe($bytes);
})->with([
    'zero' => [0, "\x00"],
    'one' => [1, "\x01"],
    'single byte max' => [127, "\x7F"],
    'two bytes min' => [128, "\x80\x01"],
    'protocol version 773' => [773, "\x85\x06"],
    'two bytes max' => [16383, "\xFF\x7F"],
    'three bytes min' => [16384, "\x80\x80\x01"],
    'int max' => [2147483647, "\xFF\xFF\xFF\xFF\x07"],
]);

it('decodes varints byte by byte', function (string $bytes, int $value) {
    expect(serializer($bytes)->getVarInt())->toBe($value);
})->with([
    'zero' => ["\x00", 0],
    'one' => ["\x01", 1],
    'single byte max' => ["\x7F", 127],
    'two bytes min' => ["\x80\x01", 128],
    'protocol version 773' => ["\x85\x06", 773],
    'two bytes max' => ["\xFF\x7F", 16383],
    'three bytes min' => ["\x80\x80\x01", 16384],
    'int max' => ["\xFF\xFF\xFF\xFF\x07", 2147483647],
]);

it('round-trips a wide range of varint values', function (int $value) {
    $s = serializer()->putVarInt($value);

    expect($s->getVarInt())->toBe($value);
})->with([
    0, 1, 63, 64, 127, 128, 129, 16383, 16384, 2097151, 2097152,
    268435455, 268435456, 2147483646, 2147483647,
]);

it('throws when the buffer ends in the middle of a varint', function () {
    serializer("\x80\x80")->getVarInt();
})->throws(Exception::class);

it('throws on an overlong varint', function () {
    serializer("\xFF\xFF\xFF\xFF\xFF\xFF\x01")->getVarInt();
})->throws(Exception::class);

it('round-trips length-prefixed strings, including multibyte utf-8', function () {
    foreach (['', 'minecraft:stone', 'SnapMine ✅', 'héllo wörld'] as $string) {
        $s = serializer()->putString($string);

        expect($s->getString())->toBe($string);
    }
});

it('encodes strings with a varint length prefix', function () {
    $s = serializer()->putString('AB');

    expect($s->get())->toBe("\x02AB");
});

it('round-trips shorts and ints in big endian', function () {
    $s = serializer();
    $s->putShort(300)->putShort(65535)->putInt(123456789);

    expect($s->getShort())->toBe(300)
        ->and($s->getShort())->toBe(65535)
        ->and($s->getInt())->toBe(123456789);
});

it('reads ints as unsigned 32-bit patterns and round-trips positives', function () {
    $s = serializer()->putInt(-100 & 0xFFFFFFFF)->putInt(42);

    expect($s->getInt())->toBe(4294967196)
        ->and($s->getInt())->toBe(42);
});

it('round-trips longs, including values beyond 32 bits', function () {
    foreach ([0, 1, -1, 9007199254740992, 9223372036854775807] as $value) {
        $s = serializer()->putLong($value);

        expect($s->getLong())->toBe($value);
    }
});

it('accepts longs as gmp-compatible strings', function () {
    $s = serializer()->putLong('9007199254740993');

    expect($s->getLong())->toBe(9007199254740993);
});

it('round-trips floats and doubles', function () {
    $s = serializer();
    $s->putFloat(0.5)->putFloat(2.25)->putDouble(3.141592653589793);

    expect($s->getFloat())->toBe(0.5)
        ->and($s->getFloat())->toBe(2.25)
        ->and($s->getDouble())->toBe(3.141592653589793);
});

it('round-trips booleans and bytes', function () {
    $s = serializer();
    $s->putBool(true)->putBool(false)->putByte(42)->putByte(-1);

    expect($s->getBool())->toBeTrue()
        ->and($s->getBool())->toBeFalse()
        ->and($s->getByte())->toBe(42)
        ->and($s->getByte())->toBe(255);
});

it('round-trips unsigned shorts and bytes', function () {
    $s = serializer();
    $s->putUnsignedShort(65535)->putUnsignedByte(200);

    expect($s->getUnsignedShort())->toBe(65535)
        ->and($s->getUnsignedByte())->toBe(200);
});

it('rejects unsigned shorts out of range', function (int $value) {
    serializer()->putUnsignedShort($value);
})->throws(Exception::class)->with([
    'negative' => -1,
    'too large' => 65536,
]);

it('round-trips byte arrays from strings and int lists', function () {
    $fromString = serializer()->putByteArray("\xDE\xAD\xBE\xEF");
    expect($fromString->getByteArray())->toBe([0xDE, 0xAD, 0xBE, 0xEF]);

    $fromArray = serializer()->putByteArray([1, 2, 3]);
    expect($fromArray->getByteArray())->toBe([1, 2, 3]);
});

it('round-trips uuids through their 16-byte wire format', function () {
    $uuid = UUID::fromString('069a79f4-44e9-4726-a5be-fca90e38aaf5');

    $s = serializer()->putUUID($uuid);

    expect($s->getUUID()->toString())->toBe('069a79f4-44e9-4726-a5be-fca90e38aaf5')
        ->and(strlen($s->get()))->toBe(16);
});

it('packs and unpacks block positions with negative coordinates', function (int $x, int $y, int $z) {
    $decoded = serializer()->putPosition($x, $y, $z)->getPosition();

    expect($decoded->getX())->toBe((float)$x)
        ->and($decoded->getY())->toBe((float)$y)
        ->and($decoded->getZ())->toBe((float)$z);
})->with([
    'origin' => [0, 0, 0],
    'positive' => [12345, 100, 67890],
    'negative' => [-1, -1, -1],
    'mixed' => [-33554432, -2048, 33554431],
    'extremes' => [33554431, 2047, -33554432],
]);

it('packs positions directly from a Position object', function () {
    $decoded = serializer()->putPosition(new Position(16.0, 64.0, -32.0))->getPosition();

    expect($decoded->getX())->toBe(16.0)
        ->and($decoded->getY())->toBe(64.0)
        ->and($decoded->getZ())->toBe(-32.0);
});

it('encodes angles onto a 0-255 circle', function (float $degrees, int $byte) {
    $s = serializer()->putAngle($degrees);

    expect($s->getByte())->toBe($byte);
})->with([
    'zero' => [0.0, 0],
    'east' => [90.0, 64],
    'south' => [180.0, 128],
    'west' => [270.0, 192],
    'negative wraps' => [-90.0, 192],
    'full turn wraps' => [360.0, 0],
]);

it('prefixes the payload with its varint length', function () {
    $s = serializer("\x01\x02\x03");

    expect($s->getLengthPrefixedData())->toBe("\x03\x01\x02\x03");
});

it('clears consumed bytes from the buffer', function () {
    $s = serializer("\x05hello");
    $s->getVarInt();
    $s->clear();

    expect($s->get())->toBe('hello')
        ->and($s->getOffset())->toBe(0);
});

it('serialises bit sets as a long count followed by packed longs', function () {
    $bitSet = new BitSet(64);
    $bitSet->set(0, true);
    $bitSet->set(5, true);

    $s = serializer()->putBitSet($bitSet);

    expect($s->getVarInt())->toBe(1)
        ->and($s->getNBytes(8))->toBe("\x00\x00\x00\x00\x00\x00\x00\x21");
});

it('spans bit sets over multiple longs', function () {
    $bitSet = new BitSet(66);
    $bitSet->set(64, true);
    $bitSet->set(65, true);

    $s = serializer()->putBitSet($bitSet);

    expect($s->getVarInt())->toBe(2)
        ->and($s->getNBytes(8))->toBe("\x00\x00\x00\x00\x00\x00\x00\x00")
        ->and($s->getNBytes(8))->toBe("\x00\x00\x00\x00\x00\x00\x00\x03");
});
