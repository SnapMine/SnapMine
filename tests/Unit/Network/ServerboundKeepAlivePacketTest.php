<?php

declare(strict_types=1);

use Mockery;
use SnapMine\Entity\Player;
use SnapMine\Network\Packet\Serverbound\Play\KeepAlivePacket;
use SnapMine\Network\Serializer\PacketSerializer;
use SnapMine\Session\Session;

describe('Serverbound KeepAlivePacket', function () {
    function readKeepAlive(int $id): KeepAlivePacket
    {
        $packet = new KeepAlivePacket();
        $packet->read((new PacketSerializer(''))->putLong($id));

        return $packet;
    }

    it('clears the pending keep alive id when it matches', function () {
        $player = Mockery::mock(Player::class);
        $player->lastKeepAliveId = 5;

        $session = Mockery::mock(Session::class);
        $session->shouldReceive('getPlayer')->andReturn($player);

        readKeepAlive(5)->handle($session);

        expect($player->lastKeepAliveId)->toBeNull();
    });

    it('keeps the pending keep alive id when it does not match', function () {
        $player = Mockery::mock(Player::class);
        $player->lastKeepAliveId = 9;

        $session = Mockery::mock(Session::class);
        $session->shouldReceive('getPlayer')->andReturn($player);

        readKeepAlive(5)->handle($session);

        expect($player->lastKeepAliveId)->toBe(9);
    });
});
