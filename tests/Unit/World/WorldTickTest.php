<?php

declare(strict_types=1);

use Mockery;
use SnapMine\Entity\Entity;
use SnapMine\Server;
use SnapMine\World\Location;
use SnapMine\World\World;

describe('World::tick', function () {
    /** @var Mockery\MockInterface $server */
    $server = null;

    beforeEach(function () use (&$server) {
        $server = Mockery::mock(Server::class);
        $server->shouldReceive('nextEntityId')->andReturn(1);
        $server->shouldReceive('broadcastPacket');
    });

    function makeWorld(): World
    {
        return new World(sys_get_temp_dir() . '/snapmine-test-world');
    }

    function injectEntities(World $world, array $entities): void
    {
        $prop = new ReflectionProperty(World::class, 'entities');
        $prop->setValue($world, $entities);
    }

    it('ticks every entity', function () use (&$server) {
        $world = makeWorld();

        $a = makeTickableEntity($server, new Location(Mockery::mock(World::class), 0, 0, 0));
        $b = makeTickableEntity($server, new Location(Mockery::mock(World::class), 0, 0, 0));

        injectEntities($world, [1 => $a, 2 => $b]);

        $world->tick(1);

        expect($world->getEntities())->toHaveCount(2)
            ->and($a->lastOnTickTick)->toBe(1)
            ->and($b->lastOnTickTick)->toBe(1);
    });

    it('removes entities flagged as removed', function () use (&$server) {
        $world = makeWorld();

        $removed = makeTickableEntity($server, new Location(Mockery::mock(World::class), 0, 0, 0));
        $removed->remove();

        $alive = makeTickableEntity($server, new Location(Mockery::mock(World::class), 0, 0, 0));

        injectEntities($world, [1 => $removed, 2 => $alive]);

        $world->tick(1);

        expect($world->getEntities())->toHaveCount(1)
            ->and(array_key_exists(2, $world->getEntities()))->toBeTrue();
    });

    it('removes an entity whose tick threw instead of crashing the tick loop', function () use (&$server) {
        $world = makeWorld();

        $broken = makeTickableEntity($server, new Location(Mockery::mock(World::class), 0, 0, 0));
        $broken->onTickHook = function () {
            throw new RuntimeException('boom');
        };

        $alive = makeTickableEntity($server, new Location(Mockery::mock(World::class), 0, 0, 0));

        injectEntities($world, [1 => $broken, 2 => $alive]);

        $world->tick(1);

        expect($world->getEntities())->toHaveCount(1)
            ->and(array_key_exists(2, $world->getEntities()))->toBeTrue()
            ->and($broken->isRemoved())->toBeTrue();
    });
});
