<?php

declare(strict_types=1);

namespace SnapMine\Entity\Variant;

use SnapMine\Codec\Codec;
use SnapMine\Codec\CodecProvider;
use SnapMine\Codec\Codecs;
use SnapMine\Codec\Field;
use SnapMine\Codec\RecordCodec;
use SnapMine\Component\TextComponent;

final class PaintingVariant implements CodecProvider
{
    public const ALBAN = 'minecraft:alban';
    public const AZTEC = 'minecraft:aztec';
    public const AZTEC2 = 'minecraft:aztec2';
    public const BACKYARD = 'minecraft:backyard';
    public const BAROQUE = 'minecraft:baroque';
    public const BOMB = 'minecraft:bomb';
    public const BOUQUET = 'minecraft:bouquet';
    public const BURNING_SKULL = 'minecraft:burning_skull';
    public const BUST = 'minecraft:bust';
    public const CAVEBIRD = 'minecraft:cavebird';
    public const CHANGING = 'minecraft:changing';
    public const COTAN = 'minecraft:cotan';
    public const COURBET = 'minecraft:courbet';
    public const CREEBET = 'minecraft:creebet';
    public const DONKEY_KONG = 'minecraft:donkey_kong';
    public const EARTH = 'minecraft:earth';
    public const ENDBOSS = 'minecraft:endboss';
    public const FERN = 'minecraft:fern';
    public const FIGHTERS = 'minecraft:fighters';
    public const FINDING = 'minecraft:finding';
    public const FIRE = 'minecraft:fire';
    public const GRAHAM = 'minecraft:graham';
    public const HUMBLE = 'minecraft:humble';
    public const KEBAB = 'minecraft:kebab';
    public const LOWMIST = 'minecraft:lowmist';
    public const MATCH = 'minecraft:match';
    public const MEDITATIVE = 'minecraft:meditative';
    public const ORB = 'minecraft:orb';
    public const OWLEMONS = 'minecraft:owlemons';
    public const PASSAGE = 'minecraft:passage';
    public const PIGSCENE = 'minecraft:pigscene';
    public const PLANT = 'minecraft:plant';
    public const POINTER = 'minecraft:pointer';
    public const POND = 'minecraft:pond';
    public const POOL = 'minecraft:pool';
    public const PRAIRIE_RIDE = 'minecraft:prairie_ride';
    public const SEA = 'minecraft:sea';
    public const SKELETON = 'minecraft:skeleton';
    public const SKULL_AND_ROSES = 'minecraft:skull_and_roses';
    public const STAGE = 'minecraft:stage';
    public const SUNFLOWERS = 'minecraft:sunflowers';
    public const SUNSET = 'minecraft:sunset';
    public const TIDES = 'minecraft:tides';
    public const UNPACKED = 'minecraft:unpacked';
    public const VOID = 'minecraft:void';
    public const WANDERER = 'minecraft:wanderer';
    public const WASTELAND = 'minecraft:wasteland';
    public const WATER = 'minecraft:water';
    public const WIND = 'minecraft:wind';
    public const WITHER = 'minecraft:wither';
    public function __construct(
        private readonly string $assetId,
        private readonly int $height,
        private readonly int $width,
        private readonly TextComponent $title,
        private readonly ?TextComponent $author = null,
    ) {
    }

    /** @return Codec<self> */
    public static function codec(): Codec
    {
        static $codec;

        return $codec ??= RecordCodec::of(
            self::class,
            Field::required('asset_id', Codecs::string(), fn (self $v) => $v->assetId),
            Field::required('height', Codecs::int(), fn (self $v) => $v->height),
            Field::required('width', Codecs::int(), fn (self $v) => $v->width),
            Field::required('title', TextComponent::codec(), fn (self $v) => $v->title),
            Field::optional('author', TextComponent::codec(), fn (self $v) => $v->author),
        );
    }

    public function getAssetId(): string
    {
        return $this->assetId;
    }

    public function getHeight(): int
    {
        return $this->height;
    }

    public function getWidth(): int
    {
        return $this->width;
    }

    public function getTitle(): TextComponent
    {
        return $this->title;
    }

    public function getAuthor(): ?TextComponent
    {
        return $this->author;
    }
}
