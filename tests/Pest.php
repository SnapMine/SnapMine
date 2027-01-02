<?php

/*
|--------------------------------------------------------------------------
| Test Case
|--------------------------------------------------------------------------
|
| The closure you provide to your test functions is always bound to a specific PHPUnit test
| case class. By default, that class is "PHPUnit\Framework\TestCase". Of course, you may
| need to change it using the "pest()" function to bind a different classes or traits.
|
*/

pest()->extend(Tests\TestCase::class)->in('Feature');

/*
|--------------------------------------------------------------------------
| Expectations
|--------------------------------------------------------------------------
|
| When you're writing tests, you often need to check that values meet certain conditions. The
| "expect()" function gives you access to a set of "expectations" methods that you can use
| to assert different things. Of course, you may extend the Expectation API at any time.
|
*/

expect()->extend('toBeOne', function () {
    return $this->toBe(1);
});

/*
|--------------------------------------------------------------------------
| Functions
|--------------------------------------------------------------------------
|
| While Pest is very powerful out-of-the-box, you may have some testing code specific to your
| project that you don't want to repeat in every file. Here you can also expose helpers as
| global functions to help you to reduce the number of lines of code in your test files.
|
*/

function something()
{
    // ..
}

// -----------------------------------------------------------------------------
// Network packet test helpers (shared by packet unit + fixture tests)
// -----------------------------------------------------------------------------

use Mockery;
use SnapMine\Block\Block;
use SnapMine\Block\Data\BlockData;
use SnapMine\Entity\Entity;
use SnapMine\Entity\EntityType;
use SnapMine\Entity\GameMode;
use SnapMine\Entity\Player;
use SnapMine\Network\Packet\Clientbound\ClientboundPacket;
use SnapMine\Network\Serializer\PacketSerializer;
use SnapMine\Server;
use SnapMine\Utils\UUID;
use SnapMine\World\Location;
use SnapMine\World\Position;
use SnapMine\World\World;

if (!function_exists('encodePacket')) {
    /**
     * Builds the full packet payload exactly like Session::sendPacket() does:
     * VarInt packet id, then the packet body.
     */
    function encodePacket(ClientboundPacket $packet): string
    {
        $serializer = new PacketSerializer('', 0);

        $serializer->putVarInt($packet->getId());
        $packet->write($serializer);

        return $serializer->get();
    }
}

if (!function_exists('decodePacket')) {
    function decodePacket(string $payload): PacketSerializer
    {
        $serializer = new PacketSerializer($payload);
        $serializer->getVarInt(); // consume packet id

        return $serializer;
    }
}

if (!function_exists('expectFullyConsumed')) {
    function expectFullyConsumed(PacketSerializer $serializer, string $payload): void
    {
        expect($serializer->getOffset())->toBe(strlen($payload));
    }
}

function mockBlock(int $computedId): Block
{
    $blockData = Mockery::mock(BlockData::class);
    $blockData->shouldReceive('computedId')->andReturn($computedId);

    $block = Mockery::mock(Block::class);
    $block->shouldReceive('getBlockData')->andReturn($blockData);

    return $block;
}

if (!function_exists('mockEntity')) {
    function mockEntity(int $id, float $yaw = 0.0, float $pitch = 0.0): Entity
    {
        $world = Mockery::mock(World::class);

        $entity = Mockery::mock(Entity::class);
        $entity->shouldReceive('getId')->andReturn($id);
        $entity->shouldReceive('getUuid')->andReturn(UUID::fromString('069a79f4-44e9-4726-a5be-fca90e38aaf5'));
        $entity->shouldReceive('getType')->andReturn(EntityType::ALLAY);
        $entity->shouldReceive('getLocation')->andReturn(new Location($world, 1.5, 64.0, -3.5, $yaw, $pitch));

        return $entity;
    }
}

if (!function_exists('mockPlayer')) {
    function mockPlayer(int $id, ?Location $location = null, GameMode $gameMode = GameMode::SURVIVAL, ?GameMode $previous = null): Player
    {
        $world = Mockery::mock(World::class);
        $server = Mockery::mock(Server::class);
        $server->shouldReceive('getMaxPlayer')->andReturn(100);

        $player = Mockery::mock(Player::class);
        $player->shouldReceive('getId')->andReturn($id);
        $player->shouldReceive('getLocation')->andReturn($location ?? new Location($world, 8.5, 64.0, 8.5));
        $player->shouldReceive('getGameMode')->andReturn($gameMode);
        $player->shouldReceive('getPreviousGameMode')->andReturn($previous);
        $player->shouldReceive('getServer')->andReturn($server);

        return $player;
    }
}

if (!function_exists('packetState')) {
    /**
     * Reads a private/protected property of a packet (promoted constructor properties
     * have no getter), useful to assert what a handler actually built.
     */
    function packetState(object $packet, string $property): mixed
    {
        $reflection = new ReflectionProperty($packet, $property);

        return $reflection->getValue($packet);
    }
}

if (!function_exists('makeTickableEntity')) {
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
}
