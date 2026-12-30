<?php

namespace SnapMine\Network\Packet\Serverbound\Play;

use SnapMine\Network\Packet\Serverbound\ServerboundPacket;
use SnapMine\Network\PacketHandler\PlayerLoadedPacketHandler;
use SnapMine\Network\Serializer\PacketSerializer;

class PlayerLoadedPacket extends ServerboundPacket {
    protected ?string $classHandler = PlayerLoadedPacketHandler::class;

    public function getId() : int {
        return 0x2A;
    }

    public function read(PacketSerializer $serializer): void {
    }
}