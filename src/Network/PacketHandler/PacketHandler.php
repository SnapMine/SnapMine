<?php

namespace SnapMine\Network\PacketHandler;

use SnapMine\Network\Packet\Serverbound\ServerboundPacket;
use SnapMine\Server;
use SnapMine\Session\Session;

abstract class PacketHandler {
    public function __construct(protected readonly Server $server)
    {
    }

    public abstract function handle(Session $session, ServerboundPacket $packet);
}