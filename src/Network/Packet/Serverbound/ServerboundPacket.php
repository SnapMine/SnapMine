<?php

namespace SnapMine\Network\Packet\Serverbound;

use SnapMine\Network\Packet\Packet;
use SnapMine\Network\Serializer\PacketSerializer;

abstract class ServerboundPacket implements Packet
{
    protected ?string $handler = null;

    abstract public function read(PacketSerializer $serializer): void;

    public function getHandler(): ?string
    {
        return $this->handler;
    }
}