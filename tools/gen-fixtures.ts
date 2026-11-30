import { mkdirSync, writeFileSync } from 'node:fs';
import { join } from 'node:path';
import { createSerializer, states } from 'minecraft-protocol';

const VERSION = '1.21.5';

type State = (typeof states)[keyof typeof states];

interface Fixture {
    state: State;
    name: string;
    params: Record<string, unknown>;
    file: string;
}

const fixtures: Fixture[] = [
    // Status
    { state: states.STATUS, name: 'server_info', params: { response: '{"version":{"name":"1.21.5"}}' }, file: 'status_server_info' },
    { state: states.STATUS, name: 'ping', params: { time: 1234567890123n }, file: 'status_pong' },
    // Login
    { state: states.LOGIN, name: 'disconnect', params: { reason: '{"text":"Bye"}' }, file: 'login_disconnect' },
    { state: states.LOGIN, name: 'success', params: { uuid: '069a79f4-44e9-4726-a5be-fca90e38aaf5', username: 'Notch', properties: [] }, file: 'login_success' },
    // Play - entity lifecycle
    { state: states.PLAY,  name: 'keep_alive', params: { keepAliveId: 123456789n }, file: 'play_keep_alive' },
    { state: states.PLAY,  name: 'animation', params: { entityId: 7, animation: 0 }, file: 'play_animation' },
    { state: states.PLAY,  name: 'entity_destroy', params: { entityIds: [42, 43] }, file: 'play_entity_destroy' },
    { state: states.PLAY,  name: 'entity_head_rotation', params: { entityId: 42, headYaw: -64 }, file: 'play_entity_head_rotation' }, // angle 270° → byte 0xC0
    { state: states.PLAY,  name: 'entity_metadata', params: { entityId: 42, metadata: [] }, file: 'play_entity_metadata' },
    { state: states.PLAY,  name: 'sync_entity_position', params: { entityId: 9, x: 1, y: 2, z: 3, dx: 0.5, dy: 0, dz: 0, yaw: 45, pitch: 90, onGround: true }, file: 'play_sync_entity_position' },
    // Play - movement
    { state: states.PLAY,  name: 'rel_entity_move', params: { entityId: 7, dX: 100, dY: 50, dZ: 200, onGround: true }, file: 'play_rel_entity_move' },
    { state: states.PLAY,  name: 'entity_move_look', params: { entityId: 7, dX: 10, dY: 0, dZ: 10, yaw: 64, pitch: 32, onGround: true }, file: 'play_entity_move_look' },
    { state: states.PLAY,  name: 'entity_look', params: { entityId: 42, yaw: -128, pitch: 64, onGround: false }, file: 'play_entity_look' }, // angles 180°/90°
    // Play - world
    { state: states.PLAY,  name: 'block_break_animation', params: { entityId: 3, location: { x: 16, y: 64, z: -32 }, destroyStage: 7 }, file: 'play_block_break_animation' },
    { state: states.PLAY,  name: 'block_change', params: { location: { x: -1, y: 70, z: 15 }, type: 12345 }, file: 'play_block_change' },
    { state: states.PLAY,  name: 'game_state_change', params: { reason: 13, gameMode: 0.75 }, file: 'play_game_state_change' },
    { state: states.PLAY,  name: 'world_event', params: { effectId: 2001, location: { x: 0, y: 64, z: 0 }, data: 123, global: false }, file: 'play_world_event' },
    { state: states.PLAY,  name: 'world_particles', params: { longDistance: true, alwaysShow: false, x: 0.5, y: 64, z: 0.5, offsetX: 0.1, offsetY: 0.2, offsetZ: 0.3, velocityOffset: 0.5, amount: 20, particle: { type: 'cloud' } }, file: 'play_world_particles' },
    { state: states.PLAY,  name: 'spawn_position', params: { location: { x: 0, y: 64, z: 0 }, angle: 0 }, file: 'play_spawn_position' },
    { state: states.PLAY,  name: 'sound_effect', params: { sound: { soundId: 3 }, soundCategory: 4, x: 100, y: 64, z: 200, volume: 1, pitch: 1, seed: 123n }, file: 'play_sound_effect' },
    // Play - player
    { state: states.PLAY,  name: 'abilities', params: { flags: 0x0F, flyingSpeed: 0.05, walkingSpeed: 0.1 }, file: 'play_abilities' },
    { state: states.PLAY,  name: 'player_remove', params: { players: ['069a79f4-44e9-4726-a5be-fca90e38aaf5'] }, file: 'play_player_remove' },
    // Vanilla 1.21.2+ "player position": teleportId first, no entityId.
    // SnapMine's SynchronizePlayerPositionPacket writes entityId instead of
    // teleportId — see ClientboundPacketFixtureTest (skipped, to fix).
    { state: states.PLAY,  name: 'position', params: { teleportId: 1, x: 8.5, y: 64, z: 8.5, dx: 0.5, dy: 0, dz: 0, yaw: 90, pitch: 45, flags: 0 }, file: 'play_position' },
    // Play - effects
    // NOTE: SnapMine MobEffectType values are shifted by one vs vanilla
    // (vanilla: 1=speed, 2=slowness). 1 is used here to stay comparable.
    { state: states.PLAY,  name: 'entity_effect', params: { entityId: 9, effectId: 1, amplifier: 1, duration: 600, flags: 0x07 }, file: 'play_entity_effect' },
    { state: states.PLAY,  name: 'remove_entity_effect', params: { entityId: 9, effectId: 1 }, file: 'play_remove_entity_effect' },
];

const outDir = join(__dirname, '..', 'tests', 'fixtures');
mkdirSync(outDir, { recursive: true });

for (const { state, name, params, file } of fixtures) {
    const ser = createSerializer({ state, isServer: true, version: VERSION, customPackets: null });
    const buf: Buffer = ser.createPacketBuffer({ name, params });
    writeFileSync(join(outDir, `${file}.bin`), buf);
    console.log(file, buf.toString('hex'));
}