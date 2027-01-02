<?php

namespace SnapMine\Event\Network;

use SnapMine\Event\Event;
use SnapMine\Network\Packet\Serverbound\ServerboundPacket;

class PacketReceiveEvent extends Event {
    public function __construct(private readonly ServerboundPacket $packet)
    {}

    public function getPacket(): ServerboundPacket
    {
        return $this->packet;
    }

    public function getPacketName(): string
    {
        return get_class($this->packet);
    }
}