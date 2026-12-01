<?php

declare(strict_types=1);

use Mockery;
use SnapMine\Entity\GameProfile;
use SnapMine\Entity\Player;
use SnapMine\Network\Packet\Clientbound\Play\EntityPositionSyncPacket;
use SnapMine\Network\Packet\Clientbound\Play\SynchronizePlayerPositionPacket;
use SnapMine\Server;
use SnapMine\Session\Session;
use SnapMine\World\Location;
use SnapMine\World\World;

describe('Player teleport', function () {
    it('broadcasts the entity sync and sends the player position packet to its own session', function () {
        $server = Mockery::mock(Server::class);
        $server->shouldReceive('nextEntityId')->andReturn(1);
        $server->shouldReceive('broadcastPacket')->once()->with(Mockery::type(EntityPositionSyncPacket::class));

        $session = Mockery::mock(Session::class);
        $session->shouldReceive('getServer')->andReturn($server);
        $session->shouldReceive('sendPacket')->once()->with(Mockery::type(SynchronizePlayerPositionPacket::class));

        $world = Mockery::mock(World::class);
        $profile = Mockery::mock(GameProfile::class);

        $player = new Player($session, $profile, new Location($world, 0, 0, 0));

        $player->teleport(new Location($world, 10.0, 64.0, 20.0));

        expect($player->getLocation()->getX())->toBe(10.0)
            ->and($player->getLocation()->getY())->toBe(64.0)
            ->and($player->getLocation()->getZ())->toBe(20.0);
    });
});
