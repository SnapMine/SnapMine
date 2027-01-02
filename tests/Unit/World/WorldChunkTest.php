<?php

declare(strict_types=1);

use Mockery;
use SnapMine\Entity\Entity;
use SnapMine\Entity\Player;
use SnapMine\World\Position;
use SnapMine\World\World;

describe('World chunk and region lookups', function () {
    function createWorldWithRegions(array $regionFiles): World
    {
        $folder = sys_get_temp_dir() . '/snapmine-tests/' . uniqid() . '/';
        mkdir($folder . 'region', 0777, true);

        foreach ($regionFiles as $file) {
            file_put_contents($folder . 'region/' . $file, str_repeat("\x00", 4096));
        }

        $world = new World('test');
        foreach (glob($folder . 'region/*.mca') as $file) {
            $world->addRegion(new SnapMine\World\Region($world, $file));
        }

        return $world;
    }

    it('has a chunk when its region file is loaded', function () {
        $world = createWorldWithRegions(['r.0.0.mca']);

        expect($world->hasChunk(0, 0))->toBeTrue()
            ->and($world->hasChunk(15, 15))->toBeTrue()
            ->and($world->hasChunk(32, 0))->toBeFalse();
    });

    it('maps chunk coordinates to the right region, including negatives', function () {
        $world = createWorldWithRegions(['r.0.0.mca', 'r.1.0.mca', 'r.-1.0.mca']);

        expect($world->hasChunk(33, 0))->toBeTrue()   // region r.1.0
            ->and($world->hasChunk(-1, 0))->toBeTrue()  // region r.-1.0
            ->and($world->hasChunk(64, 64))->toBeFalse();
    });

    it('returns null when no region is loaded for the chunk', function () {
        $world = createWorldWithRegions(['r.0.0.mca']);

        expect($world->getChunk(64, 0))->toBeNull()
            ->and($world->getChunkAsync(64, 0))->toBeNull()
            ->and($world->getBlock(new Position(1024.0, 64.0, 0.0)))->toBeNull();
    });

    it('resolves chunk loads for chunk coordinates outside the first region', function () {
        // r.0.0.mca is an empty region: every chunk resolves to null, but the
        // lookup for chunk (33, 0) must hit region r.1.0 with LOCAL coordinates
        // (1, 0) instead of throwing "Invalid local coordinates".
        $world = createWorldWithRegions(['r.0.0.mca', 'r.1.0.mca']);

        expect($world->getChunkAsync(33, 0)?->await())->toBeNull()
            ->and($world->getChunk(33, 0))->toBeNull();
    });

    it('does not throw for block access on an unloaded chunk', function () {
        $world = createWorldWithRegions(['r.0.0.mca']);

        expect(fn () => $world->setBlock(new Position(1024.0, 64.0, 0.0), Mockery::mock(SnapMine\Block\Block::class)))
            ->not->toThrow(Throwable::class)
            ->and($world->getBlock(new Position(1024.0, 64.0, 0.0)))->toBeNull();
    });

    it('lists the players among the entities', function () {
        $world = new World('test');

        $player = Mockery::mock(Player::class);
        $entity = Mockery::mock(Entity::class);

        $entities = new ReflectionProperty(World::class, 'entities');
        $entities->setValue($world, [1 => $entity, 2 => $player]);

        expect($world->getPlayers())->toBe([$player])
            ->and($world->getEntities())->toHaveCount(2);
    });
});
