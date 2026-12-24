<?php

declare(strict_types=1);

use SnapMine\World\Chunk\Chunk;
use SnapMine\World\Region;
use SnapMine\World\World;

describe('Region', function () {
    /**
     * Creates an empty (all zeros) region file — 4096 bytes of offset table
     * where every chunk entry points to nothing.
     */
    function createEmptyRegionFile(string $name): string
    {
        $file = sys_get_temp_dir() . '/snapmine-tests/' . uniqid() . '/' . $name;
        mkdir(dirname($file), 0777, true);
        file_put_contents($file, str_repeat("\x00", 4096));

        return $file;
    }

    function makeRegion(string $fileName): Region
    {
        $world = new World('test');

        return new Region($world, createEmptyRegionFile($fileName));
    }

    it('parses the region coordinates from the file name', function (string $file, int $x, int $y) {
        $region = makeRegion($file);

        expect($region->getX())->toBe($x)
            ->and($region->getY())->toBe($y);
    })->with([
        'positive coordinates' => ['r.3.5.mca', 3, 5],
        'negative coordinates' => ['r.-1.-2.mca', -1, -2],
        'origin' => ['r.0.0.mca', 0, 0],
        'large coordinates' => ['r.12.-7.mca', 12, -7],
    ]);

    it('reports no loaded chunk before any load', function () {
        $region = makeRegion('r.0.0.mca');

        expect($region->hasChunk(0, 0))->toBeFalse();
    });

    it('rejects chunk coordinates outside a region', function (int $x, int $z) {
        $region = makeRegion('r.0.0.mca');

        expect(fn () => $region->getChunkAsync($x, $z))
            ->toThrow(Error::class, "Invalid local coordinates ($x, $z)");
    })->with([
        'x too large' => [32, 0],
        'z too large' => [0, 32],
        'x negative' => [-1, 0],
        'z negative' => [0, -1],
    ]);

    it('resolves to null for an absent chunk and does not cache it', function () {
        $region = makeRegion('r.0.0.mca');

        $chunk = $region->getChunkAsync(0, 0)->await();

        expect($chunk)->toBeNull()
            ->and($region->hasChunk(0, 0))->toBeFalse()
            ->and($region->getChunk(0, 0))->toBeNull();
    });

    it('returns an already loaded chunk without going through the worker', function () {
        $region = makeRegion('r.0.0.mca');
        $world = new World('test');
        $cached = new Chunk($world, 0, 0);

        $chunks = new ReflectionProperty(Region::class, 'chunks');
        $chunks->setValue($region, [0 => [0 => $cached]]);

        expect($region->hasChunk(0, 0))->toBeTrue()
            ->and($region->getChunk(0, 0))->toBe($cached)
            ->and($region->getChunkAsync(0, 0)->await())->toBe($cached);
    });
});
