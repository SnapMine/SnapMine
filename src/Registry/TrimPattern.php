<?php

declare(strict_types=1);

namespace SnapMine\Registry;

use SnapMine\Codec\Codec;
use SnapMine\Codec\CodecProvider;
use SnapMine\Codec\Codecs;
use SnapMine\Codec\Field;
use SnapMine\Codec\RecordCodec;
use SnapMine\Component\TextComponent;

final class TrimPattern implements CodecProvider
{
    public const BOLT = 'minecraft:bolt';
    public const COAST = 'minecraft:coast';
    public const DUNE = 'minecraft:dune';
    public const EYE = 'minecraft:eye';
    public const FLOW = 'minecraft:flow';
    public const HOST = 'minecraft:host';
    public const RAISER = 'minecraft:raiser';
    public const RIB = 'minecraft:rib';
    public const SENTRY = 'minecraft:sentry';
    public const SHAPER = 'minecraft:shaper';
    public const SILENCE = 'minecraft:silence';
    public const SNOUT = 'minecraft:snout';
    public const SPIRE = 'minecraft:spire';
    public const TIDE = 'minecraft:tide';
    public const VEX = 'minecraft:vex';
    public const WARD = 'minecraft:ward';
    public const WAYFINDER = 'minecraft:wayfinder';
    public const WILD = 'minecraft:wild';
    public function __construct(
        private readonly string $assetId,
        private readonly bool $decal,
        private readonly TextComponent $description,
    ) {
    }

    /** @return Codec<self> */
    public static function codec(): Codec
    {
        static $codec;

        return $codec ??= RecordCodec::of(
            self::class,
            Field::required('asset_id', Codecs::string(), fn (self $p) => $p->assetId),
            Field::required('decal', Codecs::bool(), fn (self $p) => $p->decal),
            Field::required('description', TextComponent::codec(), fn (self $p) => $p->description),
        );
    }

    public function getAssetId(): string
    {
        return $this->assetId;
    }

    public function getDecal(): bool
    {
        return $this->decal;
    }

    public function getDescription(): TextComponent
    {
        return $this->description;
    }
}
