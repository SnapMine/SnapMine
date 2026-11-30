<?php

declare(strict_types=1);

use Mockery;
use SnapMine\Entity\Player;
use SnapMine\Manager\KeepAliveManager;
use SnapMine\Network\Packet\Clientbound\Play\KeepAlivePacket;
use SnapMine\Server;

describe('KeepAliveManager', function () {
    function makePlayer(): Mockery\MockInterface
    {
        /** @var Player $player */
        $player = Mockery::mock(Player::class);
        $player->lastKeepAliveId = null;
        $player->lastKeepAliveSentTick = 0;

        return $player;
    }

    it('sends a keep alive after the 15s interval and stores the pending id', function () {
        $player = makePlayer();

        $sent = null;
        $player->shouldReceive('sendPacket')->once()->andReturnUsing(function (KeepAlivePacket $packet) use (&$sent) {
            $sent = $packet;
        });

        $server = Mockery::mock(Server::class);
        $server->shouldReceive('getPlayers')->andReturn([$player]);

        (new KeepAliveManager())->tick($server, 15 * 20);

        expect($sent)->toBeInstanceOf(KeepAlivePacket::class)
            ->and($player->lastKeepAliveId)->not->toBeNull()
            ->and($player->lastKeepAliveId)->toBeGreaterThan(0)
            ->and($player->lastKeepAliveSentTick)->toBe(15 * 20);
    });

    it('does not send a keep alive before the interval', function () {
        $player = makePlayer();
        $player->shouldReceive('sendPacket')->never();

        $server = Mockery::mock(Server::class);
        $server->shouldReceive('getPlayers')->andReturn([$player]);

        (new KeepAliveManager())->tick($server, 15 * 20 - 1);
    });

    it('does not kick or resend a player still within the 30s timeout', function () {
        $player = makePlayer();
        $player->lastKeepAliveId = 123;
        $player->lastKeepAliveSentTick = 15 * 20; // answered recently enough

        $player->shouldReceive('kick')->never();
        $player->shouldReceive('sendPacket')->never();

        $server = Mockery::mock(Server::class);
        $server->shouldReceive('getPlayers')->andReturn([$player]);

        (new KeepAliveManager())->tick($server, 30 * 20);
    });

    it('kicks a player whose keep alive was never acknowledged', function () {
        $player = makePlayer();
        $player->lastKeepAliveId = 123;
        $player->lastKeepAliveSentTick = 0;

        $player->shouldReceive('kick')->once()->with('Timed out');
        $player->shouldReceive('sendPacket')->never();

        $server = Mockery::mock(Server::class);
        $server->shouldReceive('getPlayers')->andReturn([$player]);

        (new KeepAliveManager())->tick($server, 30 * 20 + 1);
    });
});
