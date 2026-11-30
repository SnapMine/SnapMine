<?php

declare(strict_types=1);

use Mockery;
use SnapMine\Entity\Entity;
use SnapMine\Network\Packet\Clientbound\Play\EntityPositionSyncPacket;
use SnapMine\Network\Packet\Clientbound\Play\SetEntityDataPacket;
use SnapMine\Server;
use SnapMine\World\Location;
use SnapMine\World\World;

/**
 * Anonymous entity exposing a hook on onTick() for testing Entity::tick().
 */
function makeTickableEntity(Server $server, Location $location): Entity
{
    return new class($server, $location) extends Entity {
        public ?Closure $onTickHook = null;
        public int $lastOnTickTick = -1;

        public function getType(): \SnapMine\Entity\EntityType
        {
            return \SnapMine\Entity\EntityType::ALLAY;
        }

        protected function onTick(int $tick): void
        {
            $this->lastOnTickTick = $tick;

            if ($this->onTickHook !== null) {
                ($this->onTickHook)($this);
            }
        }
    };
}

describe('Entity::tick', function () {
    /** @var Entity $entity */
    $entity = null;
    /** @var Mockery\MockInterface $server */
    $server = null;
    /** @var array<int, object> $broadcasts */
    $broadcasts = [];

    beforeEach(function () use (&$entity, &$server, &$broadcasts) {
        $broadcasts = [];

        $server = Mockery::mock(Server::class);
        $server->shouldReceive('nextEntityId')->andReturn(1);
        $server->shouldReceive('broadcastPacket')->andReturnUsing(
            function (object $packet) use (&$broadcasts) {
                $broadcasts[] = $packet;
            }
        );

        $world = Mockery::mock(World::class);
        $entity = makeTickableEntity($server, new Location($world, 0, 0, 0));
    });

    it('increments ticksLived on every tick', function () use (&$entity) {
        $ticksLived = new ReflectionProperty(Entity::class, 'ticksLived');

        $entity->tick(1);
        $entity->tick(2);
        $entity->tick(3);

        expect($ticksLived->getValue($entity))->toBe(3);
    });

    it('calls onTick with the current tick', function () use (&$entity) {
        $entity->tick(42);

        expect($entity->lastOnTickTick)->toBe(42);
    });

    it('does not tick a removed entity', function () use (&$entity) {
        $ticksLived = new ReflectionProperty(Entity::class, 'ticksLived');

        $entity->remove();
        $entity->tick(1);

        expect($entity->isRemoved())->toBeTrue()
            ->and($ticksLived->getValue($entity))->toBe(0)
            ->and($entity->lastOnTickTick)->toBe(-1);
    });

    it('applies gravity when in the air and moves the entity', function () use (&$entity, &$broadcasts) {
        $entity->setGravity(true);

        // A gravity tick with no velocity must still fall: velY = (0 - 0.08) * 0.98
        $entity->tick(1);

        expect($entity->getLocation()->getY())->toEqualWithDelta(-0.0784, 0.0001)
            ->and(count(array_filter($broadcasts, fn ($p) => $p instanceof EntityPositionSyncPacket)))->toBe(1);
    });

    it('moves by the full velocity on the first tick then drags it', function () use (&$entity) {
        $entity->setVelocity(10.0, 0.0, 10.0);

        $entity->tick(1);
        expect($entity->getLocation()->getX())->toEqualWithDelta(10.0, 0.0001)
            ->and($entity->getLocation()->getZ())->toEqualWithDelta(10.0, 0.0001);

        // After one tick, horizontal velocity is multiplied by 0.91
        $entity->tick(2);
        expect($entity->getLocation()->getX())->toEqualWithDelta(10.0 + 9.1, 0.0001)
            ->and($entity->getLocation()->getZ())->toEqualWithDelta(10.0 + 9.1, 0.0001);
    });

    it('broadcasts a position sync packet when it moves', function () use (&$entity, &$broadcasts) {
        $entity->setVelocity(1.0, 0.0, 0.0);
        $entity->tick(1);

        expect(count(array_filter($broadcasts, fn ($p) => $p instanceof EntityPositionSyncPacket)))->toBe(1);
    });

    it('flushes dirty metadata during the tick', function () use (&$entity, &$broadcasts) {
        $metadataDirty = new ReflectionProperty(Entity::class, 'metadataDirty');
        $metadataDirty->setValue($entity, true);

        $entity->tick(1);

        expect(count(array_filter($broadcasts, fn ($p) => $p instanceof SetEntityDataPacket)))->toBe(1)
            ->and($metadataDirty->getValue($entity))->toBeFalse();
    });

    it('does not broadcast when velocity is zero and metadata is clean', function () use (&$entity, &$broadcasts) {
        $entity->tick(1);

        expect($broadcasts)->toBeEmpty();
    });

    it('stores velocity components', function () use (&$entity) {
        $velX = new ReflectionProperty(Entity::class, 'velX');
        $velY = new ReflectionProperty(Entity::class, 'velY');
        $velZ = new ReflectionProperty(Entity::class, 'velZ');

        $entity->setVelocity(1.5, -2.0, 3.0);

        expect($velX->getValue($entity))->toBe(1.5)
            ->and($velY->getValue($entity))->toBe(-2.0)
            ->and($velZ->getValue($entity))->toBe(3.0);
    });

    it('teleport updates the location and broadcasts the sync packet', function () use (&$entity, &$server, &$broadcasts) {
        $world = Mockery::mock(World::class);

        $entity->teleport(new Location($world, 10.0, 64.0, 20.0));

        expect($entity->getLocation()->getX())->toBe(10.0)
            ->and($entity->getLocation()->getY())->toBe(64.0)
            ->and($entity->getLocation()->getZ())->toBe(20.0)
            ->and(count(array_filter($broadcasts, fn ($p) => $p instanceof EntityPositionSyncPacket)))->toBe(1);
    });
});
