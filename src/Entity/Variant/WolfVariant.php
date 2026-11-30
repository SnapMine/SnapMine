<?php

declare(strict_types=1);

namespace SnapMine\Entity\Variant;

use SnapMine\Codec\Codec;
use SnapMine\Codec\CodecProvider;
use SnapMine\Codec\Codecs;
use SnapMine\Codec\Field;
use SnapMine\Codec\RecordCodec;

final class WolfVariant implements CodecProvider
{
    public const ASHEN = 'minecraft:ashen';
    public const BLACK = 'minecraft:black';
    public const CHESTNUT = 'minecraft:chestnut';
    public const PALE = 'minecraft:pale';
    public const RUSTY = 'minecraft:rusty';
    public const SNOWY = 'minecraft:snowy';
    public const SPOTTED = 'minecraft:spotted';
    public const STRIPED = 'minecraft:striped';
    public const WOODS = 'minecraft:woods';
    public function __construct(
        private readonly WolfAssets $assets,
        private readonly array $spawnConditions,
    ) {
    }

    /** @return Codec<self> */
    public static function codec(): Codec
    {
        static $codec;

        return $codec ??= RecordCodec::of(
            self::class,
            Field::required('assets', WolfAssets::codec(), fn (self $v) => $v->assets),
            Field::required('spawn_conditions', Codecs::listOf(SpawnConditions::codec()), fn (self $v) => $v->spawnConditions),
        );
    }

    public function getAssets(): WolfAssets
    {
        return $this->assets;
    }

    /**
     * @return SpawnConditions[]
     */
    public function getSpawnConditions(): array
    {
        return $this->spawnConditions;
    }
}
