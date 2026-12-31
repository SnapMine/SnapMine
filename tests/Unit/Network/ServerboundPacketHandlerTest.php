<?php

declare(strict_types=1);

use SnapMine\Network\Packet\Serverbound\Configuration\AcknowledgeFinishConfigurationPacket;
use SnapMine\Network\Packet\Serverbound\Play\KeepAlivePacket;
use SnapMine\Network\Packet\Serverbound\Play\PlayerLoadedPacket;
use SnapMine\Network\Packet\Serverbound\ServerboundPacket;
use SnapMine\Network\PacketHandler\Configuration\AcknowledgeFinishConfigurationHandler;
use SnapMine\Network\PacketHandler\PacketHandler;
use SnapMine\Network\PacketHandler\Play\PlayerLoadedPacketHandler;

describe('Serverbound packet handler resolution', function () {
    it('resolves the handler class declared by the packet', function () {
        expect((new PlayerLoadedPacket())->getHandler())->toBe(PlayerLoadedPacketHandler::class)
            ->and((new AcknowledgeFinishConfigurationPacket())->getHandler())
                ->toBe(AcknowledgeFinishConfigurationHandler::class);
    });

    it('resolves no handler for packets handled without a dedicated handler', function () {
        expect((new KeepAlivePacket())->getHandler())->toBeNull();
    });

    it('only points to instantiable PacketHandler classes', function () {
        $packets = [
            new PlayerLoadedPacket(),
            new AcknowledgeFinishConfigurationPacket(),
        ];

        foreach ($packets as $packet) {
            /** @var class-string<ServerboundPacket> $handler */
            $handler = $packet->getHandler();

            expect($handler)->not->toBeNull()
                ->and($handler)->toContain('Handler')
                ->and(is_a($handler, PacketHandler::class, true))->toBeTrue();
        }
    });
});
