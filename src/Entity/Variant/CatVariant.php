<?php

declare(strict_types=1);

namespace SnapMine\Entity\Variant;

use SnapMine\Codec\Codec;
use SnapMine\Codec\CodecProvider;
use SnapMine\Codec\Codecs;
use SnapMine\Codec\Field;
use SnapMine\Codec\RecordCodec;

final class CatVariant implements CodecProvider
{
    public const ALL_BLACK = 'minecraft:all_black';
    public const BLACK = 'minecraft:black';
    public const BRITISH_SHORTHAIR = 'minecraft:british_shorthair';
    public const CALICO = 'minecraft:calico';
    public const JELLIE = 'minecraft:jellie';
    public const PERSIAN = 'minecraft:persian';
    public const RAGDOLL = 'minecraft:ragdoll';
    public const RED = 'minecraft:red';
    public const SIAMESE = 'minecraft:siamese';
    public const TABBY = 'minecraft:tabby';
    public const WHITE = 'minecraft:white';

    public function __construct(
        private readonly string $assetId,
        private readonly array $spawnConditions,
    ) {
    }

    /** @return Codec<self> */
    public static function codec(): Codec
    {
        static $codec;

        return $codec ??= RecordCodec::of(
            self::class,
            Field::required('asset_id', Codecs::string(), fn (self $v) => $v->assetId),
            Field::required('spawn_conditions', Codecs::listOf(SpawnConditions::codec()), fn (self $v) => $v->spawnConditions),
        );
    }

    public function getAssetId(): string
    {
        return $this->assetId;
    }

    /**
     * @return SpawnConditions[]
     */
    public function getSpawnConditions(): array
    {
        return $this->spawnConditions;
    }
}
