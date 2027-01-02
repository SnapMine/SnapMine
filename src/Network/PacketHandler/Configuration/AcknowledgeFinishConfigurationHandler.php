<?php

namespace SnapMine\Network\PacketHandler\Configuration;

use SnapMine\Network\Packet\Serverbound\ServerboundPacket;
use Override;
use SnapMine\Manager\ChunkManager\ChunkManager;
use SnapMine\Network\Packet\Clientbound\Play\ChunkDataAndUpdateLightPacket;
use SnapMine\Network\Packet\Clientbound\Play\GameEventPacket;
use SnapMine\Network\Packet\Clientbound\Play\JoinGamePacket;
use SnapMine\Network\Packet\Clientbound\Play\SetCenterChunk;
use SnapMine\Network\Packet\Clientbound\Play\SetDefaultSpawnPositionPacket;
use SnapMine\Network\Packet\Clientbound\Play\SynchronizePlayerPositionPacket;
use SnapMine\Network\PacketHandler\PacketHandler;
use SnapMine\Network\ServerState;
use SnapMine\Session\Session;

class AcknowledgeFinishConfigurationHandler extends PacketHandler {
    #[Override]
    public function handle(Session $session, ServerboundPacket $packet)
    {
        $session->setState(ServerState::PLAY);

        $player = $session->getPlayer();

        $session->sendPacket(new JoinGamePacket($player));

        // Load and send the center chunk lazily via ChunkManager
        $world = $player->getWorld();

        $session->sendPacket(new SetDefaultSpawnPositionPacket());

        $session->sendPacket(
            new GameEventPacket(13, 0.0)
        );
        $session->sendPacket(
            new SetCenterChunk()
        );

        $player->sendPacket(new ChunkDataAndUpdateLightPacket($world->getChunk(0, 0)));

        $cm = new ChunkManager();

        $cm->loadRadius($world, 0, 0, 15, $player);

        $player->sendPacket(new SynchronizePlayerPositionPacket($player, 0, 0, 0));
    }
}