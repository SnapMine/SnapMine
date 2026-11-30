<?php

declare(strict_types=1);

use Mockery;
use SnapMine\Entity\EntityType;
use SnapMine\Entity\GameMode;
use SnapMine\Effect\MobEffect;
use SnapMine\Effect\MobEffectType;
use SnapMine\Network\Packet\Clientbound\Configuration\FinishConfigurationPacket;
use SnapMine\Network\Packet\Clientbound\Configuration\KnownPacksPacket;
use SnapMine\Network\Packet\Clientbound\Configuration\PluginMessagePacket;
use SnapMine\Network\Packet\Clientbound\Configuration\TransferPacket;
use SnapMine\Network\Packet\Clientbound\Login\LoginSuccessPacket;
use SnapMine\Network\Packet\Clientbound\Play\AddEntityPacket;
use SnapMine\Network\Packet\Clientbound\Play\AnimatePacket;
use SnapMine\Network\Packet\Clientbound\Play\BlockChangedAckPacket;
use SnapMine\Network\Packet\Clientbound\Play\BlockDestructionPacket;
use SnapMine\Network\Packet\Clientbound\Play\BlockUpdatePacket;
use SnapMine\Network\Packet\Clientbound\Play\EntityPositionSyncPacket;
use SnapMine\Network\Packet\Clientbound\Play\GameEventPacket;
use SnapMine\Network\Packet\Clientbound\Play\JoinGamePacket;
use SnapMine\Network\Packet\Clientbound\Play\KeepAlivePacket;
use SnapMine\Network\Packet\Clientbound\Play\LevelEventPacket;
use SnapMine\Network\Packet\Clientbound\Play\LevelParticles;
use SnapMine\Network\Packet\Clientbound\Play\MoveEntityPosPacket;
use SnapMine\Network\Packet\Clientbound\Play\MoveEntityPosRotPacket;
use SnapMine\Network\Packet\Clientbound\Play\MoveEntityRotPacket;
use SnapMine\Network\Packet\Clientbound\Play\PlayerAbilitiesPacket;
use SnapMine\Network\Packet\Clientbound\Play\PlayerInfoRemovePacket;
use SnapMine\Network\Packet\Clientbound\Play\PlayerInfoUpdatePacket;
use SnapMine\Network\Packet\Clientbound\Play\RemoveEntitiesPacket;
use SnapMine\Network\Packet\Clientbound\Play\RemoveMobEffectPacket;
use SnapMine\Network\Packet\Clientbound\Play\RotateHeadPacket;
use SnapMine\Network\Packet\Clientbound\Play\SetCenterChunk;
use SnapMine\Network\Packet\Clientbound\Play\SetDefaultSpawnPositionPacket;
use SnapMine\Network\Packet\Clientbound\Play\SetEntityDataPacket;
use SnapMine\Network\Packet\Clientbound\Play\SoundPacket;
use SnapMine\Network\Packet\Clientbound\Play\SynchronizePlayerPositionPacket;
use SnapMine\Network\Packet\Clientbound\Play\TransferPacket as PlayTransferPacket;
use SnapMine\Network\Packet\Clientbound\Play\UpdateMobEffectPacket;
use SnapMine\Network\Packet\Clientbound\Status\PongPacket;
use SnapMine\Network\Packet\Clientbound\Status\StatusResponsePacket;
use SnapMine\Particle\Particle;
use SnapMine\Sound\Sound;
use SnapMine\Sound\SoundCategory;
use SnapMine\Utils\UUID;
use SnapMine\World\Location;
use SnapMine\World\Position;
use SnapMine\World\World;

// -----------------------------------------------------------------------------
// STATUS
// -----------------------------------------------------------------------------

it('encodes the status response with its JSON payload', function () {
    $payload = encodePacket(new StatusResponsePacket('{"version":{"name":"1.21.5"}}'));

    $client = decodePacket($payload);

    expect($client->getString())->toBe('{"version":{"name":"1.21.5"}}');
    expectFullyConsumed($client, $payload);
});

it('uses the status response packet id 0x00', function () {
    expect((new StatusResponsePacket('{}'))->getId())->toBe(0x00);
});

it('encodes the pong response with the echoed timestamp', function () {
    $payload = encodePacket(new PongPacket(1234567890123));

    $client = decodePacket($payload);

    expect($client->getLong())->toBe(1234567890123);
    expectFullyConsumed($client, $payload);
});

// -----------------------------------------------------------------------------
// LOGIN
// -----------------------------------------------------------------------------

it('encodes login success with uuid, username and no properties', function () {
    $uuid = UUID::fromString('069a79f4-44e9-4726-a5be-fca90e38aaf5');
    $packet = new LoginSuccessPacket('Notch', $uuid);

    $payload = encodePacket($packet);
    $client = decodePacket($payload);

    expect($packet->getId())->toBe(0x02)
        ->and($client->getUUID()->toString())->toBe('069a79f4-44e9-4726-a5be-fca90e38aaf5')
        ->and($client->getString())->toBe('Notch')
        ->and($client->getVarInt())->toBe(0); // empty property list
    expectFullyConsumed($client, $payload);
});

// -----------------------------------------------------------------------------
// CONFIGURATION
// -----------------------------------------------------------------------------

it('encodes finish configuration with no body', function () {
    $payload = encodePacket(new FinishConfigurationPacket());

    expect((new FinishConfigurationPacket())->getId())->toBe(0x03)
        ->and($payload)->toBe("\x03");
});

it('encodes known packs with the hardcoded minecraft core pack', function () {
    $payload = encodePacket(new KnownPacksPacket());

    $client = decodePacket($payload);

    expect((new KnownPacksPacket())->getId())->toBe(0x0E)
        ->and($client->getVarInt())->toBe(1)        // one pack
        ->and($client->getString())->toBe('minecraft')
        ->and($client->getString())->toBe('core')
        ->and($client->getString())->toBe('1.21.5');
    expectFullyConsumed($client, $payload);
});

it('encodes a plugin message channel and byte array', function () {
    $payload = encodePacket(new PluginMessagePacket('minecraft:brand', [72, 101, 108, 108, 111]));

    $client = decodePacket($payload);

    expect((new PluginMessagePacket('a', [1]))->getId())->toBe(0x01)
        ->and($client->getString())->toBe('minecraft:brand')
        ->and($client->getByteArray())->toBe([72, 101, 108, 108, 111]);
    expectFullyConsumed($client, $payload);
});

it('encodes a configuration transfer with host and port', function () {
    $payload = encodePacket(new TransferPacket('mc.example.com', 25565));

    $client = decodePacket($payload);

    expect((new TransferPacket('a', 1))->getId())->toBe(0x0B)
        ->and($client->getString())->toBe('mc.example.com')
        ->and($client->getVarInt())->toBe(25565);
    expectFullyConsumed($client, $payload);
});

// -----------------------------------------------------------------------------
// PLAY - entities
// -----------------------------------------------------------------------------

it('encodes add entity with id, uuid, type, location, data and velocity', function () {
    $packet = new AddEntityPacket(mockEntity(42, yaw: 90.0), 0, 100, 50, 0);

    $payload = encodePacket($packet);
    $client = decodePacket($payload);

    expect($packet->getId())->toBe(0x01)
        ->and($client->getVarInt())->toBe(42)                                   // entity id
        ->and($client->getUUID()->toString())->toBe('069a79f4-44e9-4726-a5be-fca90e38aaf5')
        ->and($client->getVarInt())->toBe(EntityType::ALLAY->value)             // type
        ->and($client->getDouble())->toBe(1.5)
        ->and($client->getDouble())->toBe(64.0)
        ->and($client->getDouble())->toBe(-3.5)
        ->and($client->getByte())->toBe(0)                                      // pitch 0° → 0
        ->and($client->getByte())->toBe(64)                                     // yaw 90° → 64
        ->and($client->getByte())->toBe(64)                                     // head yaw duplicates yaw
        ->and($client->getVarInt())->toBe(0)                                    // data
        ->and($client->getShort())->toBe(100)
        ->and($client->getShort())->toBe(50)
        ->and($client->getShort())->toBe(0);
    expectFullyConsumed($client, $payload);
});

it('encodes animate with player id and animation id', function () {
    $packet = new AnimatePacket(mockPlayer(7), 0);

    $payload = encodePacket($packet);
    $client = decodePacket($payload);

    expect($client->getVarInt())->toBe(7)
        ->and($client->getUnsignedByte())->toBe(0);
    expectFullyConsumed($client, $payload);
});

it('encodes block destruction with entity, position and stage', function () {
    $packet = new BlockDestructionPacket(mockEntity(3), new Position(16.0, 64.0, -32.0), 7);

    $payload = encodePacket($packet);
    $client = decodePacket($payload);

    expect($client->getVarInt())->toBe(3);
    $position = $client->getPosition();

    expect($position->getX())->toBe(16.0)
        ->and($position->getY())->toBe(64.0)
        ->and($position->getZ())->toBe(-32.0)
        ->and($client->getUnsignedByte())->toBe(7);
    expectFullyConsumed($client, $payload);
});

it('encodes move entity pos with deltas and on ground flag', function () {
    $packet = new MoveEntityPosPacket(7, 100, 50, 200, true);

    $payload = encodePacket($packet);
    $client = decodePacket($payload);

    expect($client->getVarInt())->toBe(7)
        ->and($client->getShort())->toBe(100)
        ->and($client->getShort())->toBe(50)
        ->and($client->getShort())->toBe(200)
        ->and($client->getBool())->toBeTrue();
    expectFullyConsumed($client, $payload);
});

it('encodes negative position deltas as two-byte wrapping shorts', function () {
    // putShort uses pack('n') so negatives wrap like a C unsigned short cast
    $payload = encodePacket(new MoveEntityPosPacket(7, -50, 0, 0, false));

    $client = decodePacket($payload);

    expect($client->getVarInt())->toBe(7)
        ->and($client->getShort())->toBe(65536 - 50);
});

it('encodes move entity pos rot with angles', function () {
    $packet = new MoveEntityPosRotPacket(7, 10, 0, 10, yaw: 90.0, pitch: 45.0, onGround: true);

    $payload = encodePacket($packet);
    $client = decodePacket($payload);

    expect($client->getVarInt())->toBe(7)
        ->and($client->getShort())->toBe(10)
        ->and($client->getShort())->toBe(0)
        ->and($client->getShort())->toBe(10)
        ->and($client->getByte())->toBe(64)   // yaw 90° → 64
        ->and($client->getByte())->toBe(32)   // pitch 45° → 32
        ->and($client->getBool())->toBeTrue();
    expectFullyConsumed($client, $payload);
});

it('encodes move entity rot from the entity location', function () {
    $packet = new MoveEntityRotPacket(mockEntity(42, yaw: 180.0, pitch: 90.0), false);

    $payload = encodePacket($packet);
    $client = decodePacket($payload);

    expect($client->getVarInt())->toBe(42)
        ->and($client->getByte())->toBe(128)  // yaw 180° → 128
        ->and($client->getByte())->toBe(64)   // pitch 90° → 64
        ->and($client->getBool())->toBeFalse();
    expectFullyConsumed($client, $payload);
});

it('encodes rotate head from the entity yaw', function () {
    $payload = encodePacket(new RotateHeadPacket(mockEntity(42, yaw: 270.0)));

    $client = decodePacket($payload);

    expect($client->getVarInt())->toBe(42)
        ->and($client->getByte())->toBe(192); // yaw 270° → 192
    expectFullyConsumed($client, $payload);
});

it('encodes entity position sync with coordinates, velocity, rotation and ground flag', function () {
    $packet = new EntityPositionSyncPacket(9, 1.0, 2.0, 3.0, 0.5, 0.0, 0.0, 45.0, 90.0, true);

    $payload = encodePacket($packet);
    $client = decodePacket($payload);

    expect($packet->getId())->toBe(0x1F)
        ->and($client->getVarInt())->toBe(9)
        ->and($client->getDouble())->toBe(1.0)
        ->and($client->getDouble())->toBe(2.0)
        ->and($client->getDouble())->toBe(3.0)
        ->and($client->getDouble())->toBe(0.5)
        ->and($client->getDouble())->toBe(0.0)
        ->and($client->getDouble())->toBe(0.0)
        ->and($client->getFloat())->toBe(45.0)
        ->and($client->getFloat())->toBe(90.0)
        ->and($client->getBool())->toBeTrue();
    expectFullyConsumed($client, $payload);
});

it('encodes remove entities with one varint per entity', function () {
    $packet = new RemoveEntitiesPacket([42, 43]);

    $payload = encodePacket($packet);
    $client = decodePacket($payload);

    expect($client->getVarInt())->toBe(2)
        ->and($client->getVarInt())->toBe(42)
        ->and($client->getVarInt())->toBe(43);
    expectFullyConsumed($client, $payload);
});

it('encodes remove entities from entity instances', function () {
    $packet = new RemoveEntitiesPacket([mockEntity(42)]);

    $client = decodePacket(encodePacket($packet));

    expect($client->getVarInt())->toBe(1)
        ->and($client->getVarInt())->toBe(42);
});

it('encodes set entity data with the serialized metadata blob', function () {
    $entity = mockEntity(42);
    $entity->shouldReceive('serialize')->andReturn("\x7f");

    $payload = encodePacket(new SetEntityDataPacket($entity));
    $client = decodePacket($payload);

    expect($client->getVarInt())->toBe(42)
        ->and(substr($payload, $client->getOffset()))->toBe("\x7f");
});

it('encodes synchronize player position from the player location', function () {
    $world = Mockery::mock(World::class);
    $location = new Location($world, 8.5, 64.0, 8.5, yaw: 90.0, pitch: 45.0);
    $packet = new SynchronizePlayerPositionPacket(mockPlayer(1, $location), 0.5, 0.0, 0.0, 0, teleportId: 42);

    $payload = encodePacket($packet);
    $client = decodePacket($payload);

    expect($packet->getId())->toBe(0x41)
        ->and($client->getVarInt())->toBe(42)   // teleport id
        ->and($client->getDouble())->toBe(8.5)
        ->and($client->getDouble())->toBe(64.0)
        ->and($client->getDouble())->toBe(8.5)
        ->and($client->getDouble())->toBe(0.5)
        ->and($client->getDouble())->toBe(0.0)
        ->and($client->getDouble())->toBe(0.0)
        ->and($client->getFloat())->toBe(90.0)
        ->and($client->getFloat())->toBe(45.0)
        ->and($client->getInt())->toBe(0);
    expectFullyConsumed($client, $payload);
});

// -----------------------------------------------------------------------------
// PLAY - world
// -----------------------------------------------------------------------------

it('encodes block update with position and block state id', function () {
    $packet = new BlockUpdatePacket(new Position(-1.0, 70.0, 15.0), mockBlock(12345));

    $payload = encodePacket($packet);
    $client = decodePacket($payload);
    $position = $client->getPosition();

    expect($packet->getId())->toBe(0x08)
        ->and($position->getX())->toBe(-1.0)
        ->and($position->getY())->toBe(70.0)
        ->and($position->getZ())->toBe(15.0)
        ->and($client->getVarInt())->toBe(12345);
    expectFullyConsumed($client, $payload);
});

it('encodes block changed ack with the sequence id', function () {
    $packet = new BlockChangedAckPacket(5);

    $client = decodePacket(encodePacket($packet));

    expect($packet->getId())->toBe(0x04)
        ->and($client->getVarInt())->toBe(5);
    expectFullyConsumed($client, encodePacket($packet));
});

it('encodes a game event with id and value', function () {
    $packet = new GameEventPacket(13, 0.75);

    $payload = encodePacket($packet);
    $client = decodePacket($payload);

    expect($packet->getId())->toBe(0x22)
        ->and($client->getUnsignedByte())->toBe(13)
        ->and($client->getFloat())->toBe(0.75);
    expectFullyConsumed($client, $payload);
});

it('encodes level event with event id, position, data and relative volume flag', function () {
    $packet = new LevelEventPacket(2001, new Position(0.0, 64.0, 0.0), 123, false);

    $payload = encodePacket($packet);
    $client = decodePacket($payload);

    expect($packet->getId())->toBe(0x28)
        ->and($client->getInt())->toBe(2001);
    $position = $client->getPosition();

    expect($position->getY())->toBe(64.0)
        ->and($client->getInt())->toBe(123)
        ->and($client->getBool())->toBeFalse();
    expectFullyConsumed($client, $payload);
});

it('encodes level particles without extra data for data-less particles', function () {
    $packet = new LevelParticles(
        Particle::CLOUD,
        number: 20,
        x: 0.5, y: 64.0, z: 0.5,
        offsetX: 0.1, offsetY: 0.2, offsetZ: 0.3,
        maxSpeed: 0.5,
        longDistance: true,
        alwaysVisible: false,
    );

    $payload = encodePacket($packet);
    $client = decodePacket($payload);

    expect($packet->getId())->toBe(0x29)
        ->and($client->getBool())->toBeTrue()      // long distance
        ->and($client->getBool())->toBeFalse()     // always visible
        ->and($client->getDouble())->toBe(0.5)
        ->and($client->getDouble())->toBe(64.0)
        ->and($client->getDouble())->toBe(0.5)
        ->and($client->getFloat())->toEqualWithDelta(0.1, 0.000001)
        ->and($client->getFloat())->toEqualWithDelta(0.2, 0.000001)
        ->and($client->getFloat())->toEqualWithDelta(0.3, 0.000001)
        ->and($client->getFloat())->toEqualWithDelta(0.5, 0.000001)
        ->and($client->getInt())->toBe(20)
        ->and($client->getVarInt())->toBe(Particle::CLOUD->value);
    expectFullyConsumed($client, $payload);
});

it('encodes level particles with a varint extra data for varint particles', function () {
    $packet = new LevelParticles(
        Particle::SHRIEK,
        number: 1, x: 0.0, y: 0.0, z: 0.0,
        offsetX: 0.0, offsetY: 0.0, offsetZ: 0.0, maxSpeed: 0.0,
        longDistance: false, alwaysVisible: false,
        data: 4,
    );

    $client = decodePacket(encodePacket($packet));

    // consume header fields up to particle id
    $client->getBool(); $client->getBool();
    $client->getDouble(); $client->getDouble(); $client->getDouble();
    $client->getFloat(); $client->getFloat(); $client->getFloat(); $client->getFloat();
    $client->getInt();

    expect($client->getVarInt())->toBe(Particle::SHRIEK->value)
        ->and($client->getVarInt())->toBe(4);
});

it('writes a fixed center chunk at 0,0', function () {
    $packet = new SetCenterChunk();

    $payload = encodePacket($packet);

    expect($packet->getId())->toBe(0x57)
        ->and($payload)->toBe("\x57\x00\x00");
});

it('encodes the default spawn position at 0,64,0', function () {
    $packet = new SetDefaultSpawnPositionPacket();

    $payload = encodePacket($packet);
    $client = decodePacket($payload);
    $position = $client->getPosition();

    expect($packet->getId())->toBe(0x5A)
        ->and($position->getX())->toBe(0.0)
        ->and($position->getY())->toBe(64.0)
        ->and($position->getZ())->toBe(0.0)
        ->and($client->getFloat())->toBe(0.0);
    expectFullyConsumed($client, $payload);
});

it('encodes a sound with id, category, coordinates, volume, pitch and seed', function () {
    $packet = new SoundPacket(Sound::ENTITY_ALLAY_HURT, SoundCategory::BLOCKS, 100, 64, 200, 1.0, 1.0, 123);

    $payload = encodePacket($packet);
    $client = decodePacket($payload);

    expect($packet->getId())->toBe(0x6E)
        ->and($client->getVarInt())->toBe(Sound::ENTITY_ALLAY_HURT->value + 1) // direct sound: holder id + 1
        ->and($client->getVarInt())->toBe(SoundCategory::BLOCKS->value)
        ->and($client->getInt())->toBe(100)
        ->and($client->getInt())->toBe(64)
        ->and($client->getInt())->toBe(200)
        ->and($client->getFloat())->toBe(1.0)
        ->and($client->getFloat())->toBe(1.0)
        ->and($client->getLong())->toBe(123);
    expectFullyConsumed($client, $payload);
});

it('encodes a play transfer with the parent configuration body', function () {
    $packet = new PlayTransferPacket('mc.example.com', 25566);

    $payload = encodePacket($packet);
    $client = decodePacket($payload);

    expect($packet->getId())->toBe(0x7A)
        ->and($client->getString())->toBe('mc.example.com')
        ->and($client->getVarInt())->toBe(25566);
    expectFullyConsumed($client, $payload);
});

// -----------------------------------------------------------------------------
// PLAY - player
// -----------------------------------------------------------------------------

it('encodes join game with the full player state', function () {
    $player = mockPlayer(42, gameMode: GameMode::SURVIVAL, previous: null);
    $packet = new JoinGamePacket($player);

    $payload = encodePacket($packet);
    $client = decodePacket($payload);

    expect($packet->getId())->toBe(0x2B)
        ->and($client->getInt())->toBe(42)                          // entity id
        ->and($client->getBool())->toBeFalse()                      // hardcore
        ->and($client->getVarInt())->toBe(1)                        // dimension names count
        ->and($client->getString())->toBe('minecraft:overworld')
        ->and($client->getVarInt())->toBe(100)                      // max players
        ->and($client->getVarInt())->toBe(8)                        // view distance
        ->and($client->getVarInt())->toBe(8)                        // simulation distance
        ->and($client->getBool())->toBeFalse()                      // reduced debug info
        ->and($client->getBool())->toBeTrue()                       // respawn screen
        ->and($client->getBool())->toBeFalse()                      // do limit crafting
        ->and($client->getVarInt())->toBe(0)                        // dimension id
        ->and($client->getString())->toBe('minecraft:overworld')
        ->and($client->getLong())->toBe(234345456)                  // hashed seed
        ->and($client->getUnsignedByte())->toBe(GameMode::SURVIVAL->value)
        ->and($client->getByte())->toBe(255)                        // previous game mode -1 → 0xFF
        ->and($client->getBool())->toBeFalse()                      // is debug
        ->and($client->getBool())->toBeTrue()                       // is flat
        ->and($client->getBool())->toBeFalse()                      // has death location
        ->and($client->getVarInt())->toBe(0)                        // portal cooldown
        ->and($client->getVarInt())->toBe(63)                       // sea level
        ->and($client->getBool())->toBeFalse();                     // enforces secure chat
    expectFullyConsumed($client, $payload);
});

it('writes fixed player abilities', function () {
    $packet = new PlayerAbilitiesPacket();

    $payload = encodePacket($packet);
    $client = decodePacket($payload);

    expect($packet->getId())->toBe(0x39)
        ->and($client->getByte())->toBe(0x0F)
        ->and($client->getFloat())->toEqualWithDelta(0.05, 0.000001)
        ->and($client->getFloat())->toEqualWithDelta(0.1, 0.000001);
    expectFullyConsumed($client, $payload);
});

it('encodes player info remove with the uuid list', function () {
    $packet = new PlayerInfoRemovePacket([
        UUID::fromString('069a79f4-44e9-4726-a5be-fca90e38aaf5'),
        UUID::fromString('e9283f9a-1b8d-4f7e-a1a2-0c6f6e3b4b6d'),
    ]);

    $payload = encodePacket($packet);
    $client = decodePacket($payload);

    expect($client->getVarInt())->toBe(2)
        ->and($client->getUUID()->toString())->toBe('069a79f4-44e9-4726-a5be-fca90e38aaf5')
        ->and($client->getUUID()->toString())->toBe('e9283f9a-1b8d-4f7e-a1a2-0c6f6e3b4b6d');
    expectFullyConsumed($client, $payload);
});

it('encodes player info update with add, gamemode and latency actions', function () {
    $uuid = UUID::fromString('069a79f4-44e9-4726-a5be-fca90e38aaf5');
    $mask = PlayerInfoUpdatePacket::ADD_PLAYER | PlayerInfoUpdatePacket::UPDATE_GAMEMODE | PlayerInfoUpdatePacket::UPDATE_LATENCY;
    $packet = new PlayerInfoUpdatePacket($mask, [
        $uuid->toString() => [
            ['name' => 'Steve'],
        ],
    ]);

    $payload = encodePacket($packet);
    $client = decodePacket($payload);

    expect($client->getVarInt())->toBe($mask)
        ->and($client->getVarInt())->toBe(1)                    // one player
        ->and($client->getUUID()->toString())->toBe('069a79f4-44e9-4726-a5be-fca90e38aaf5')
        ->and($client->getString())->toBe('Steve')
        ->and($client->getVarInt())->toBe(1)                    // property count
        ->and($client->getString())->toBe('textures')
        ->and($client->getString())->toBe('skin-value')
        ->and($client->getBool())->toBeFalse()                  // property signed
        ->and($client->getVarInt())->toBe(1)                    // gamemode: creative
        ->and($client->getVarInt())->toBe(42);                  // latency: 42ms
    expectFullyConsumed($client, $payload);
});

it('encodes keep alive with the echoed id', function () {
    $packet = new KeepAlivePacket(1234567890123);

    $payload = encodePacket($packet);
    $client = decodePacket($payload);

    expect($packet->getId())->toBe(0x26)
        ->and($client->getLong())->toBe(1234567890123);
    expectFullyConsumed($client, $payload);
});

// -----------------------------------------------------------------------------
// PLAY - effects
// -----------------------------------------------------------------------------

it('encodes remove mob effect with entity id and effect type', function () {
    $packet = new RemoveMobEffectPacket(9, MobEffectType::SPEED);

    $payload = encodePacket($packet);
    $client = decodePacket($payload);

    expect($packet->getId())->toBe(0x47)
        ->and($client->getVarInt())->toBe(9)
        ->and($client->getVarInt())->toBe(MobEffectType::SPEED->value);
    expectFullyConsumed($client, $payload);
});

it('encodes update mob effect with duration, amplifier and default flags', function () {
    $effect = (new MobEffect(MobEffectType::SPEED, 600, 1));
    $packet = new UpdateMobEffectPacket(9, $effect);

    $payload = encodePacket($packet);
    $client = decodePacket($payload);

    expect($packet->getId())->toBe(0x7D)
        ->and($client->getVarInt())->toBe(9)
        ->and($client->getVarInt())->toBe(MobEffectType::SPEED->value)
        ->and($client->getVarInt())->toBe(1)      // amplifier
        ->and($client->getVarInt())->toBe(600)    // duration
        ->and($client->getByte())->toBe(0x07);    // ambient | particles | icon
    expectFullyConsumed($client, $payload);
});
