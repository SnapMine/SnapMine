<?php

namespace SnapMine\Network\PacketHandler\Play;

use Override;
use SnapMine\Entity\Player;
use SnapMine\Event\Player\PlayerJoinEvent;
use SnapMine\Network\Packet\Clientbound\Play\AddEntityPacket;
use SnapMine\Network\Packet\Clientbound\Play\CommandsPacket;
use SnapMine\Network\Packet\Clientbound\Play\PlayerInfoUpdatePacket;
use SnapMine\Network\Packet\Clientbound\Play\SetEntityDataPacket;
use SnapMine\Network\Packet\Serverbound\ServerboundPacket;
use SnapMine\Network\PacketHandler\PacketHandler;
use SnapMine\Session\Session;

class PlayerLoadedPacketHandler extends PacketHandler
{
    #[Override]
    public function handle(Session $session, ServerboundPacket $packet): void
    {
        $newPlayer = $session->getPlayer();

        $event = $this->server->dispatch(new PlayerJoinEvent($newPlayer));

        if ($event->isCancelled()) {
            // TODO: Disconnect player
            return;
        }

        $onlinePlayers = $this->server->getPlayers();

        $this->broadcastNewPlayer($newPlayer);
        $this->server->addPlayer($newPlayer);

        $this->sendOnlinePlayers($newPlayer, $onlinePlayers);
        $session->sendPacket(new CommandsPacket($this->server->getCommandManager()));
        $this->sendWorldEntities($newPlayer);
    }

    private function broadcastNewPlayer(Player $newPlayer): void
    {
        $this->server->broadcastPacket($this->createPlayerInfoPacket([$newPlayer]));
        $this->server->broadcastPacket(new AddEntityPacket($newPlayer, 0, 0, 0, 0));
    }

    /**
     * @param Player[] $onlinePlayers
     */
    private function sendOnlinePlayers(Player $newPlayer, array $onlinePlayers): void
    {
        if ($onlinePlayers === []) {
            return;
        }

        $newPlayer->sendPacket($this->createPlayerInfoPacket($onlinePlayers));

        foreach ($onlinePlayers as $player) {
            $newPlayer->sendPacket(new AddEntityPacket($player, 0, 0, 0, 0));
        }
    }

    private function sendWorldEntities(Player $newPlayer): void
    {
        foreach ($newPlayer->getLocation()->getWorld()->getEntities() as $entity) {
            $newPlayer->sendPacket(new AddEntityPacket($entity, 0, 0, 0, 0));
            $newPlayer->sendPacket(new SetEntityDataPacket($entity));
        }
    }

    /**
     * @param Player[] $players
     */
    private function createPlayerInfoPacket(array $players): PlayerInfoUpdatePacket
    {
        $infos = [];

        foreach ($players as $player) {
            $infos[$player->getUuid()->toString()] = [
                ['name' => $player->getName()],
            ];
        }

        return new PlayerInfoUpdatePacket(PlayerInfoUpdatePacket::ADD_PLAYER, $infos);
    }
}