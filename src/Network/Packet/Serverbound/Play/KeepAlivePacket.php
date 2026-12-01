<?php

namespace SnapMine\Network\Packet\Serverbound\Play;

use SnapMine\Network\Packet\Serverbound\ServerboundPacket;
use SnapMine\Network\Serializer\PacketSerializer;
use SnapMine\Session\Session;

class KeepAlivePacket extends ServerboundPacket {
    private int $keepAliveId;

    public function getId(): int {
        return 0x1A;
    }

    public function read(PacketSerializer $serializer): void
    {
        $this->keepAliveId = $serializer->getLong();
    }

    public function handle(Session $session): void
    {
        $player = $session->getPlayer();

        if ($this->keepAliveId == $player->lastKeepAliveId) {
            $player->lastKeepAliveId = null;
        }
    }

}