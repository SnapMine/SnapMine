<?php

namespace SnapMine\Network\Packet\Clientbound\Play;

use SnapMine\Network\Packet\Clientbound\ClientboundPacket;
use SnapMine\Network\Serializer\PacketSerializer;
use SnapMine\Sound\Sound;
use SnapMine\Sound\SoundCategory;

class SoundPacket extends ClientboundPacket
{
    public function __construct(
        private readonly Sound $sound,
        private readonly SoundCategory $category,
        private readonly int $x,
        private readonly int $y,
        private readonly int $z,
        private readonly float $volume,
        private readonly float $pitch,
        private readonly int $seed,
    )
    {

    }

    public function write(PacketSerializer $serializer): void
    {
        // Sound is a registry entry holder: a direct sound id is written as
        // id + 1 (0 would mean a custom sound follows).
        $serializer->putVarInt($this->sound->value + 1);
        $serializer->putVarInt($this->category->value);
        $serializer->putInt($this->x);
        $serializer->putInt($this->y);
        $serializer->putInt($this->z);
        $serializer->putFloat($this->volume);
        $serializer->putFloat($this->pitch);
        $serializer->putLong($this->seed);
    }

    public function getId(): int
    {
        return 0x6E;
    }
}