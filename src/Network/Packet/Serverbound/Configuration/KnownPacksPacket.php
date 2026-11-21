<?php

namespace SnapMine\Network\Packet\Serverbound\Configuration;

use SnapMine\Codec\Io\NbtIO;
use SnapMine\Network\Packet\Clientbound\Configuration\FinishConfigurationPacket;
use SnapMine\Network\Packet\Clientbound\Configuration\RegistryDataPacket;
use SnapMine\Network\Packet\Serverbound\ServerboundPacket;
use SnapMine\Network\Serializer\PacketSerializer;
use SnapMine\Registry\Holder;
use SnapMine\Registry\Registries;
use SnapMine\Session\Session;

class KnownPacksPacket extends ServerboundPacket
{

    /** @phpstan-ignore property.onlyWritten */
    private array $packs;

    public function getId(): int
    {
        return 0x07;
    }

    public function read(PacketSerializer $serializer): void
    {
        $this->packs = [];
        $packCount = $serializer->getVarInt();

        for ($i = 0; $i < $packCount; $i++) {
            $namespace = $serializer->getString();
            $packName = $serializer->getString();
            $packVersion = $serializer->getString();
            $this->packs[$namespace] = [
                'name' => $packName,
                'version' => $packVersion,
            ];
        }
    }

    public function handle(Session $session): void
    {
        foreach (Registries::synced() as $key) {
            $entries = [];

            /** @var Holder $holder */
            foreach ($session->getServer()->getRegistry($key) as $holder) {
                $entries[] = [(string) $holder->key, NbtIO::toTag($key->codec(), $holder->value)];
            }
            $session->sendPacket(new RegistryDataPacket((string) $key->id, $entries));
        }

        $session->sendPacket(new FinishConfigurationPacket());
    }
}