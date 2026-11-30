<?php

namespace SnapMine\Network\Packet\Clientbound\Configuration;

use Aternos\Nbt\Tag\Tag;
use SnapMine\Network\Packet\Clientbound\ClientboundPacket;
use SnapMine\Network\Serializer\PacketSerializer;

class RegistryDataPacket extends ClientboundPacket
{
    /**
     * @param string $registryId
     * @param list<array{string, Tag}> $entries
     */
    public function __construct(
        private readonly string $registryId,
        private readonly array $entries
    )
    {
    }

    public function getId(): int
    {
        return 0x07;
    }

    public function write(PacketSerializer $serializer): void
    {
        $serializer->putString($this->registryId)
            ->putVarInt(count($this->entries));

        foreach ($this->entries as $entry) {

            $serializer->putString($entry[0])
                ->putBool(true)
                ->putNBT($entry[1]);
        }
    }
}
