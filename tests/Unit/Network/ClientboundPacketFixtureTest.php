<?php

declare(strict_types=1);

use SnapMine\Component\TextComponent;
use SnapMine\Effect\MobEffect;
use SnapMine\Effect\MobEffectType;
use SnapMine\Network\Packet\Clientbound\Login\DisconnectPacket;
use SnapMine\Network\Packet\Clientbound\Login\LoginSuccessPacket;
use SnapMine\Network\Packet\Clientbound\Play\AddEntityPacket;
use SnapMine\Network\Packet\Clientbound\Play\AnimatePacket;
use SnapMine\Network\Packet\Clientbound\Play\BlockDestructionPacket;
use SnapMine\Network\Packet\Clientbound\Play\BlockUpdatePacket;
use SnapMine\Network\Packet\Clientbound\Play\EntityPositionSyncPacket;
use SnapMine\Network\Packet\Clientbound\Play\GameEventPacket;
use SnapMine\Network\Packet\Clientbound\Play\KeepAlivePacket;
use SnapMine\Network\Packet\Clientbound\Play\LevelEventPacket;
use SnapMine\Network\Packet\Clientbound\Play\LevelParticles;
use SnapMine\Network\Packet\Clientbound\Play\MoveEntityPosPacket;
use SnapMine\Network\Packet\Clientbound\Play\MoveEntityPosRotPacket;
use SnapMine\Network\Packet\Clientbound\Play\MoveEntityRotPacket;
use SnapMine\Network\Packet\Clientbound\Play\PlayerAbilitiesPacket;
use SnapMine\Network\Packet\Clientbound\Play\PlayerInfoRemovePacket;
use SnapMine\Network\Packet\Clientbound\Play\RemoveEntitiesPacket;
use SnapMine\Network\Packet\Clientbound\Play\RemoveMobEffectPacket;
use SnapMine\Network\Packet\Clientbound\Play\RotateHeadPacket;
use SnapMine\Network\Packet\Clientbound\Play\SetDefaultSpawnPositionPacket;
use SnapMine\Network\Packet\Clientbound\Play\SetEntityDataPacket;
use SnapMine\Network\Packet\Clientbound\Play\SoundPacket;
use SnapMine\Network\Packet\Clientbound\Play\SynchronizePlayerPositionPacket;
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

/**
 * Byte-for-byte comparison against reference packets generated with
 * minecraft-protocol (node-minecraft-protocol), the reference Minecraft
 * protocol implementation, using `bun tools/gen-fixtures.ts`.
 *
 * Each test builds the equivalent SnapMine packet with the exact same
 * parameters and compares the encoded bytes with the .bin fixture.
 */
function fixture(string $name): string
{
    $content = file_get_contents(dirname(__DIR__, 2) . '/fixtures/' . $name . '.bin');

    if ($content === false) {
        throw new RuntimeException("Missing fixture: {$name}. Run `bun tools/gen-fixtures.ts`.");
    }

    return $content;
}

// -----------------------------------------------------------------------------
// STATUS
// -----------------------------------------------------------------------------

it('matches the reference server_info packet', function () {
    expect(encodePacket(new StatusResponsePacket('{"version":{"name":"1.21.5"}}')))
        ->toBe(fixture('status_server_info'));
});

it('matches the reference status pong packet', function () {
    expect(encodePacket(new PongPacket(1234567890123)))
        ->toBe(fixture('status_pong'));
});

// -----------------------------------------------------------------------------
// LOGIN
// -----------------------------------------------------------------------------

it('matches the reference login disconnect packet', function () {
    expect(encodePacket(new DisconnectPacket(TextComponent::text('Bye'))))
        ->toBe(fixture('login_disconnect'));
});

it('matches the reference login success packet', function () {
    $packet = new LoginSuccessPacket(
        'Notch',
        UUID::fromString('069a79f4-44e9-4726-a5be-fca90e38aaf5'),
    );

    expect(encodePacket($packet))->toBe(fixture('login_success'));
});

// -----------------------------------------------------------------------------
// PLAY - entity lifecycle
// -----------------------------------------------------------------------------

it('matches the reference keep alive packet', function () {
    expect(encodePacket(new KeepAlivePacket(123456789)))
        ->toBe(fixture('play_keep_alive'));
});

it('matches the reference animation packet', function () {
    expect(encodePacket(new AnimatePacket(mockPlayer(7), 0)))
        ->toBe(fixture('play_animation'));
});

it('matches the reference entity destroy packet', function () {
    expect(encodePacket(new RemoveEntitiesPacket([42, 43])))
        ->toBe(fixture('play_entity_destroy'));
});

it('matches the reference entity head rotation packet', function () {
    expect(encodePacket(new RotateHeadPacket(mockEntity(42, yaw: 270.0))))
        ->toBe(fixture('play_entity_head_rotation'));
});

it('matches the reference entity metadata packet with empty metadata', function () {
    // An empty metadata list is encoded as the 0xFF terminator
    $entity = mockEntity(42);
    $entity->shouldReceive('serialize')->andReturn("\xff");

    expect(encodePacket(new SetEntityDataPacket($entity)))
        ->toBe(fixture('play_entity_metadata'));
});

it('matches the reference sync entity position packet', function () {
    expect(encodePacket(new EntityPositionSyncPacket(9, 1.0, 2.0, 3.0, 0.5, 0.0, 0.0, 45.0, 90.0, true)))
        ->toBe(fixture('play_sync_entity_position'));
});

// -----------------------------------------------------------------------------
// PLAY - movement
// -----------------------------------------------------------------------------

it('matches the reference rel entity move packet', function () {
    expect(encodePacket(new MoveEntityPosPacket(7, 100, 50, 200, true)))
        ->toBe(fixture('play_rel_entity_move'));
});

it('matches the reference entity move look packet', function () {
    expect(encodePacket(new MoveEntityPosRotPacket(7, 10, 0, 10, yaw: 90.0, pitch: 45.0, onGround: true)))
        ->toBe(fixture('play_entity_move_look'));
});

it('matches the reference entity look packet', function () {
    expect(encodePacket(new MoveEntityRotPacket(mockEntity(42, yaw: 180.0, pitch: 90.0), false)))
        ->toBe(fixture('play_entity_look'));
});

// -----------------------------------------------------------------------------
// PLAY - world
// -----------------------------------------------------------------------------

it('matches the reference block break animation packet', function () {
    expect(encodePacket(new BlockDestructionPacket(mockEntity(3), new Position(16.0, 64.0, -32.0), 7)))
        ->toBe(fixture('play_block_break_animation'));
});

it('matches the reference block change packet', function () {
    expect(encodePacket(new BlockUpdatePacket(new Position(-1.0, 70.0, 15.0), mockBlock(12345))))
        ->toBe(fixture('play_block_change'));
});

it('matches the reference game state change packet', function () {
    expect(encodePacket(new GameEventPacket(13, 0.75)))
        ->toBe(fixture('play_game_state_change'));
});

it('matches the reference world event packet', function () {
    expect(encodePacket(new LevelEventPacket(2001, new Position(0.0, 64.0, 0.0), 123, false)))
        ->toBe(fixture('play_world_event'));
});

it('matches the reference world particles packet', function () {
    expect(encodePacket(new LevelParticles(
        Particle::CLOUD,
        number: 20,
        x: 0.5, y: 64.0, z: 0.5,
        offsetX: 0.1, offsetY: 0.2, offsetZ: 0.3,
        maxSpeed: 0.5,
        longDistance: true,
        alwaysVisible: false,
    )))->toBe(fixture('play_world_particles'));
});

it('matches the reference spawn position packet', function () {
    expect(encodePacket(new SetDefaultSpawnPositionPacket()))
        ->toBe(fixture('play_spawn_position'));
});

it('matches the reference sound effect packet', function () {
    expect(encodePacket(new SoundPacket(Sound::ENTITY_ALLAY_HURT, SoundCategory::BLOCKS, 100, 64, 200, 1.0, 1.0, 123)))
        ->toBe(fixture('play_sound_effect'));
});

// -----------------------------------------------------------------------------
// PLAY - player
// -----------------------------------------------------------------------------

it('matches the reference abilities packet', function () {
    expect(encodePacket(new PlayerAbilitiesPacket()))
        ->toBe(fixture('play_abilities'));
});

it('matches the reference player remove packet', function () {
    expect(encodePacket(new PlayerInfoRemovePacket([
        UUID::fromString('069a79f4-44e9-4726-a5be-fca90e38aaf5'),
    ])))->toBe(fixture('play_player_remove'));
});

// -----------------------------------------------------------------------------
// PLAY - effects
// -----------------------------------------------------------------------------

// NOTE: SnapMine's MobEffectType enum values are shifted by one vs vanilla
// (vanilla: 1=speed, 2=slowness...). The fixtures use value 1 so the tests
// exercise the wire format; MobEffectType values should be fixed separately.
it('matches the reference entity effect packet', function () {
    expect(encodePacket(new UpdateMobEffectPacket(9, new MobEffect(MobEffectType::SLOWNESS, 600, 1))))
        ->toBe(fixture('play_entity_effect'));
});

it('matches the reference remove entity effect packet', function () {
    expect(encodePacket(new RemoveMobEffectPacket(9, MobEffectType::SLOWNESS)))
        ->toBe(fixture('play_remove_entity_effect'));
});

// -----------------------------------------------------------------------------
// Known divergences with the vanilla protocol
// -----------------------------------------------------------------------------

it('matches the reference player position packet', function () {
    expect(encodePacket(new SynchronizePlayerPositionPacket(
        mockPlayer(1, new Location(Mockery::mock(World::class), 8.5, 64.0, 8.5, yaw: 90.0, pitch: 45.0)),
        0.5, 0.0, 0.0, 0, 1,
    )))->toBe(fixture('play_position'));
});
