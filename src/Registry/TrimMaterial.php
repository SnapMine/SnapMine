<?php

declare(strict_types=1);

namespace SnapMine\Registry;

use SnapMine\Codec\Codec;
use SnapMine\Codec\CodecProvider;
use SnapMine\Codec\Codecs;
use SnapMine\Codec\Field;
use SnapMine\Codec\RecordCodec;
use SnapMine\Component\TextComponent;

final class TrimMaterial implements CodecProvider
{
    public const AMETHYST = 'minecraft:amethyst';
    public const COPPER = 'minecraft:copper';
    public const DIAMOND = 'minecraft:diamond';
    public const EMERALD = 'minecraft:emerald';
    public const GOLD = 'minecraft:gold';
    public const IRON = 'minecraft:iron';
    public const LAPIS = 'minecraft:lapis';
    public const NETHERITE = 'minecraft:netherite';
    public const QUARTZ = 'minecraft:quartz';
    public const REDSTONE = 'minecraft:redstone';
    public const RESIN = 'minecraft:resin';
    public function __construct(
        private readonly string $assetName,
        private readonly TextComponent $description,
        private readonly ?array $overrideArmorAssets = null,
    ) {
    }

    /** @return Codec<self> */
    public static function codec(): Codec
    {
        static $codec;

        return $codec ??= RecordCodec::of(
            self::class,
            Field::required('asset_name', Codecs::string(), fn (self $m) => $m->assetName),
            Field::required('description', TextComponent::codec(), fn (self $m) => $m->description),
            Field::optional('override_armor_assets', Codecs::mapOf(Codecs::string()), fn (self $m) => $m->overrideArmorAssets),
        );
    }

    public function getAssetName(): string
    {
        return $this->assetName;
    }

    public function getDescription(): TextComponent
    {
        return $this->description;
    }

    /**
     * @return array<string, string>|null
     */
    public function getOverrideArmorAssets(): ?array
    {
        return $this->overrideArmorAssets;
    }
}
