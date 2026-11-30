<?php

namespace SnapMine\Registry;

use SnapMine\Entity\Variant\CatVariant;
use SnapMine\Entity\Variant\ChickenVariant;
use SnapMine\Entity\Variant\CowVariant;
use SnapMine\Entity\Variant\FrogVariant;
use SnapMine\Entity\Variant\PaintingVariant;
use SnapMine\Entity\Variant\PigVariant;
use SnapMine\Entity\Variant\WolfSoundVariant;
use SnapMine\Entity\Variant\WolfVariant;
use SnapMine\World\Biome;
use SnapMine\World\DimensionType;

final class Registries
{
    /**
     * @return RegistryKey<DamageType>
     */
    public static function damageType(): RegistryKey
    {
        static $k;

        return $k ??= RegistryKey::of('damage_type', DamageType::codec(...));
    }

    /**
     * @return RegistryKey<Biome>
     */
    public static function biome(): RegistryKey
    {
        static $k;

        return $k ??= RegistryKey::of('worldgen/biome', Biome::codec(...));
    }

    /**
     * @return RegistryKey<ChatType>
     */
    public static function chatType(): RegistryKey
    {
        static $k;

        return $k ??= RegistryKey::of('chat_type', ChatType::codec(...));
    }

    /**
     * @return RegistryKey<CatVariant>
     */
    public static function catVariant(): RegistryKey
    {
        static $k;

        return $k ??= RegistryKey::of('cat_variant', CatVariant::codec(...));
    }

    /**
     * @return RegistryKey<ChickenVariant>
     */
    public static function chickenVariant(): RegistryKey
    {
        static $k;

        return $k ??= RegistryKey::of('chicken_variant', ChickenVariant::codec(...));
    }

    /**
     * @return RegistryKey<CowVariant>
     */
    public static function cowVariant(): RegistryKey
    {
        static $k;

        return $k ??= RegistryKey::of('cow_variant', CowVariant::codec(...));
    }

    /**
     * @return RegistryKey<FrogVariant>
     */
    public static function frogVariant(): RegistryKey
    {
        static $k;

        return $k ??= RegistryKey::of('frog_variant', FrogVariant::codec(...));
    }

    /**
     * @return RegistryKey<PaintingVariant>
     */
    public static function paintingVariant(): RegistryKey
    {
        static $k;

        return $k ??= RegistryKey::of('painting_variant', PaintingVariant::codec(...));
    }

    /**
     * @return RegistryKey<TrimMaterial>
     */
    public static function trimMaterial(): RegistryKey
    {
        static $k;

        return $k ??= RegistryKey::of('trim_material', TrimMaterial::codec(...));
    }

    /**
     * @return RegistryKey<TrimPattern>
     */
    public static function trimPattern(): RegistryKey
    {
        static $k;

        return $k ??= RegistryKey::of('trim_pattern', TrimPattern::codec(...));
    }

    /**
     * @return RegistryKey<WolfVariant>
     */
    public static function wolfVariant(): RegistryKey
    {
        static $k;

        return $k ??= RegistryKey::of('wolf_variant', WolfVariant::codec(...));
    }

    /**
     * @return RegistryKey<WolfSoundVariant>
     */
    public static function wolfSoundVariant(): RegistryKey
    {
        static $k;

        return $k ??= RegistryKey::of('wolf_sound_variant', WolfSoundVariant::codec(...));
    }

    /**
     * @return RegistryKey<PigVariant>
     */
    public static function pigVariant(): RegistryKey
    {
        static $k;

        return $k ??= RegistryKey::of('pig_variant', PigVariant::codec(...));
    }

    /**
     * @return RegistryKey<DimensionType>
     */
    public static function dimensionType(): RegistryKey
    {
        static $k;

        return $k ??= RegistryKey::of('dimension_type', DimensionType::codec(...));
    }

    /**
     * @return array<RegistryKey>
     */
    public static function synced(): array
    {
        return [
            self::biome(),
            self::chatType(),
            self::damageType(),
            self::catVariant(),
            self::chickenVariant(),
            self::cowVariant(),
            self::frogVariant(),
            self::paintingVariant(),
            self::trimMaterial(),
            self::trimPattern(),
            self::wolfVariant(),
            self::wolfSoundVariant(),
            self::pigVariant(),
            self::dimensionType(),
        ];
    }
}