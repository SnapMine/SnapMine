<?php

declare(strict_types=1);

use SnapMine\Entity\Player;
use SnapMine\Network\Packet\Clientbound\Play\ChunkDataAndUpdateLightPacket;
use SnapMine\Network\Packet\Clientbound\Play\GameEventPacket;
use SnapMine\Network\Packet\Clientbound\Play\JoinGamePacket;
use SnapMine\Network\Packet\Clientbound\Play\SetCenterChunk;
use SnapMine\Network\Packet\Clientbound\Play\SetDefaultSpawnPositionPacket;
use SnapMine\Network\Packet\Clientbound\Play\SynchronizePlayerPositionPacket;
use SnapMine\Network\Packet\Clientbound\ClientboundPacket;
use SnapMine\Network\Packet\Serverbound\Configuration\AcknowledgeFinishConfigurationPacket;
use SnapMine\Network\PacketHandler\Configuration\AcknowledgeFinishConfigurationHandler;
use SnapMine\Network\ServerState;
use SnapMine\Server;
use SnapMine\Session\Session;
use SnapMine\World\Chunk\Chunk;
use SnapMine\World\World;

describe('AcknowledgeFinishConfigurationHandler', function () {
    /**
     * @return array{0: AcknowledgeFinishConfigurationHandler, 1: Session&Mockery\MockInterface, 2: Player&Mockery\MockInterface, 3: World&Mockery\MockInterface, 4: ArrayObject<int, ClientboundPacket>, 5: Chunk&Mockery\MockInterface}
     */
    function makeAcknowledgeContext(): array
    {
        $server = Mockery::mock(Server::class);

        $session = Mockery::mock(Session::class);
        $session->shouldReceive('getServer')->andReturn($server);

        $player = Mockery::mock(Player::class);

        $chunk = Mockery::mock(Chunk::class);
        $world = Mockery::mock(World::class);
        $player->shouldReceive('getWorld')->andReturn($world);

        // ArrayObject keeps working as a shared collector across the helper return.
        $sent = new ArrayObject();
        $session->shouldReceive('sendPacket')->andReturnUsing(
            function (ClientboundPacket $packet) use ($sent): bool {
                $sent[] = $packet;

                return true;
            }
        );
        $player->shouldReceive('sendPacket')->andReturnUsing(
            function (ClientboundPacket $packet) use ($sent): void {
                $sent[] = $packet;
            }
        );

        return [new AcknowledgeFinishConfigurationHandler($server), $session, $player, $world, $sent, $chunk];
    }

    it('switches the session to PLAY and sends the full join sequence in order', function () {
        [$handler, $session, $player, $world, $sent, $chunk] = makeAcknowledgeContext();

        $session->shouldReceive('setState')->once()->with(ServerState::PLAY);
        $session->shouldReceive('getPlayer')->andReturn($player);
        $world->shouldReceive('getChunk')->andReturn($chunk);

        $handler->handle($session, new AcknowledgeFinishConfigurationPacket());

        expect(array_map(fn ($packet) => $packet::class, $sent->getArrayCopy()))->toBe([
            JoinGamePacket::class,
            SetDefaultSpawnPositionPacket::class,
            GameEventPacket::class,
            SetCenterChunk::class,
            ChunkDataAndUpdateLightPacket::class,
            SynchronizePlayerPositionPacket::class,
        ]);
    });

    it('sends the game start demo event and the chunk of the spawn position', function () {
        [$handler, $session, $player, $world, $sent, $chunk] = makeAcknowledgeContext();

        $session->shouldReceive('setState')->with(ServerState::PLAY);
        $session->shouldReceive('getPlayer')->andReturn($player);

        $world->shouldReceive('getChunk')->once()->with(0, 0)->andReturn($chunk);

        $handler->handle($session, new AcknowledgeFinishConfigurationPacket());

        $packets = $sent->getArrayCopy();

        expect($packets[2])->toBeInstanceOf(GameEventPacket::class)
            ->and(packetState($packets[2], 'eventId'))->toBe(13)
            ->and(packetState($packets[2], 'value'))->toBe(0.0)
            ->and($packets[4])->toBeInstanceOf(ChunkDataAndUpdateLightPacket::class)
            ->and(packetState($packets[4], 'chunk'))->toBe($chunk);
    });

    it('synchronizes the position of the joining player', function () {
        [$handler, $session, $player, $world, $sent, $chunk] = makeAcknowledgeContext();

        $session->shouldReceive('setState')->with(ServerState::PLAY);
        $session->shouldReceive('getPlayer')->andReturn($player);
        $world->shouldReceive('getChunk')->andReturn($chunk);

        $handler->handle($session, new AcknowledgeFinishConfigurationPacket());

        $sync = $sent->getArrayCopy()[5];

        expect($sync)->toBeInstanceOf(SynchronizePlayerPositionPacket::class)
            ->and(packetState($sync, 'player'))->toBe($player)
            ->and(packetState($sync, 'velocityX'))->toBe(0.0)
            ->and(packetState($sync, 'velocityY'))->toBe(0.0)
            ->and(packetState($sync, 'velocityZ'))->toBe(0.0);
    });
});
