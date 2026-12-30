<?php

namespace SnapMine\Network\PacketHandler;

use SnapMine\Server;
use Override;
use SnapMine\Event\Player\PlayerJoinEvent;
use SnapMine\Network\Packet\Clientbound\Play\AddEntityPacket;
use SnapMine\Network\Packet\Clientbound\Play\CommandsPacket;
use SnapMine\Network\Packet\Clientbound\Play\PlayerInfoUpdatePacket;
use SnapMine\Network\Packet\Clientbound\Play\SetEntityDataPacket;
use SnapMine\Session\Session;
use SnapMine\Network\Packet\Serverbound\ServerboundPacket;

class PlayerLoadedPacketHandler extends PacketHandler {
    #[Override]
    public function __construct(Server $server)
    {
        return parent::__construct($server);
    }

    #[Override]
    public function handle(Session $session, ServerboundPacket $packet)
    {
        $newPlayer = $session->getPlayer();

        $event = $this->server->dispatch(new PlayerJoinEvent($newPlayer));

        if ($event->isCancelled()) {
            // TODO: Disconnect player
            return;
        }

        foreach (server()->getPlayers() as $player) {
            $infos[$player->getUuid()->toString()] = [
                [
                    'name' => $player->getName(),
                ]
            ];
        }

        $session->getServer()->addPlayer($newPlayer);

        if (!empty($infos)) {
            $newPlayer->sendPacket(new PlayerInfoUpdatePacket(
                PlayerInfoUpdatePacket::ADD_PLAYER,
                $infos
            ));

            foreach (server()->getPlayers() as $player) {
                $packetAddEntity = new AddEntityPacket(
                    $player,
                    0,
                    0,
                    0,
                    0,
                );
                $newPlayer->sendPacket($packetAddEntity);
            }
        }

        $session->sendPacket(new CommandsPacket($session->getServer()->getCommandManager()));

        foreach ($newPlayer->getLocation()->getWorld()->getEntities() as $entity) {
            $newPlayer->sendPacket(new AddEntityPacket($entity, 0, 0, 0, 0));
            $newPlayer->sendPacket(new SetEntityDataPacket($entity));
        }
    }
}