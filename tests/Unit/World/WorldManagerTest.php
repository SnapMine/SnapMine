<?php

declare(strict_types=1);

use Mockery;
use SnapMine\Entity\Entity;
use SnapMine\Entity\Player;
use SnapMine\Server;
use SnapMine\World\Location;
use SnapMine\World\World;
use SnapMine\World\WorldManager;

describe('WorldManager', function () {
    /**
     * Creates a fake world folder containing an empty (all zeros) region file
     * r.0.0.mca — 4096 bytes of offset table where every chunk is "absent".
     */
    function createWorldFolder(string $name): string
    {
        $folder = sys_get_temp_dir() . '/snapmine-tests/' . uniqid() . '/' . $name . '/';

        mkdir($folder . 'region', 0777, true);
        file_put_contents($folder . 'region/r.0.0.mca', str_repeat("\x00", 4096));

        return $folder;
    }

    it('loads a world and registers it by its folder name', function () {
        $manager = new WorldManager();
        $world = $manager->loadWorld(createWorldFolder('TestWorld'));

        expect($world->getName())->toBe('TestWorld')
            ->and($manager->getWorld('TestWorld'))->toBe($world)
            ->and($manager->isWorldLoaded('TestWorld'))->toBeTrue()
            ->and($manager->getWorld('Unknown'))->toBeNull()
            ->and($manager->isWorldLoaded('Unknown'))->toBeFalse();
    });

    it('throws when loading a world that is already loaded', function () {
        $manager = new WorldManager();
        $folder = createWorldFolder('TestWorld');

        $manager->loadWorld($folder);

        expect(fn () => $manager->loadWorld($folder))
            ->toThrow(RuntimeException::class, "World 'TestWorld' is already loaded");
    });

    it('loads the region files of the world folder', function () {
        $manager = new WorldManager();
        $world = $manager->loadWorld(createWorldFolder('TestWorld'));

        // hasChunk means "a region file is loaded for this chunk area"
        expect($world->hasChunk(0, 0))->toBeTrue()
            ->and($world->hasChunk(31, 31))->toBeTrue()
            ->and($world->hasChunk(32, 0))->toBeFalse()
            ->and($world->hasChunk(-1, 0))->toBeFalse();
    });

    it('unloads a world', function () {
        $manager = new WorldManager();
        $manager->loadWorld(createWorldFolder('TestWorld'));

        $manager->unloadWorld('TestWorld');

        expect($manager->getWorld('TestWorld'))->toBeNull()
            ->and($manager->isWorldLoaded('TestWorld'))->toBeFalse()
            ->and($manager->getWorlds())->toBeEmpty();
    });

    it('ignores unloading an unknown world', function () {
        $manager = new WorldManager();

        expect(fn () => $manager->unloadWorld('Unknown'))->not->toThrow(Throwable::class);
    });

    it('teleports players to the fallback world and removes the entities', function () {
        $manager = new WorldManager();
        $world = $manager->loadWorld(createWorldFolder('TestWorld'));
        $fallback = $manager->loadWorld(createWorldFolder('FallbackWorld'));

        $player = Mockery::mock(Player::class);
        $player->lastKeepAliveId = null;
        $server = Mockery::mock(Server::class);
        $server->shouldReceive('getFallbackWorld')->once()->with('TestWorld')->andReturn($fallback);
        $player->shouldReceive('getServer')->andReturn($server);
        $player->shouldReceive('teleport')->once()->with(
            Mockery::on(fn (Location $location) => $location->getWorld() === $fallback)
        );

        $entity = Mockery::mock(Entity::class);
        $entity->shouldReceive('getId')->andReturn(1);

        $entities = new ReflectionProperty(World::class, 'entities');
        $entities->setValue($world, [1 => $player, 2 => $entity]);

        $manager->unloadWorld('TestWorld');

        expect($manager->getWorlds())->toHaveKey('FallbackWorld');
    });

    it('does not teleport players when no fallback world is available', function () {
        $manager = new WorldManager();
        $world = $manager->loadWorld(createWorldFolder('TestWorld'));

        $player = Mockery::mock(Player::class);
        $player->lastKeepAliveId = null;
        $server = Mockery::mock(Server::class);
        $server->shouldReceive('getFallbackWorld')->once()->with('TestWorld')->andReturnNull();
        $player->shouldReceive('getServer')->andReturn($server);
        $player->shouldReceive('teleport')->never();

        $entities = new ReflectionProperty(World::class, 'entities');
        $entities->setValue($world, [1 => $player]);

        expect(fn () => $manager->unloadWorld('TestWorld'))->not->toThrow(Throwable::class);
    });
});
