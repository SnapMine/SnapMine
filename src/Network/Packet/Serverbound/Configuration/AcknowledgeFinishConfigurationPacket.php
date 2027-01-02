<?php

namespace SnapMine\Network\Packet\Serverbound\Configuration;

use SnapMine\Manager\ChunkManager\ChunkManager;
use SnapMine\Network\Packet\Clientbound\Play\ChunkDataAndUpdateLightPacket;
use SnapMine\Network\Packet\Clientbound\Play\GameEventPacket;
use SnapMine\Network\Packet\Clientbound\Play\JoinGamePacket;
use SnapMine\Network\Packet\Clientbound\Play\SetCenterChunk;
use SnapMine\Network\Packet\Clientbound\Play\SetDefaultSpawnPositionPacket;
use SnapMine\Network\Packet\Clientbound\Play\SynchronizePlayerPositionPacket;
use SnapMine\Network\Packet\Serverbound\ServerboundPacket;
use SnapMine\Network\PacketHandler\Configuration\AcknowledgeFinishConfigurationHandler;
use SnapMine\Network\Serializer\PacketSerializer;
use SnapMine\Network\ServerState;
use SnapMine\Session\Session;

class AcknowledgeFinishConfigurationPacket extends ServerboundPacket
{
    protected ?string $handler = AcknowledgeFinishConfigurationHandler::class;

    public function getId(): int
    {
        return 0x03;
    }

    public function read(PacketSerializer $serializer): void
    {
    }
}
