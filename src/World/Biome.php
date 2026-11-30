<?php

declare(strict_types=1);

namespace SnapMine\World;

use SnapMine\Codec\Codec;
use SnapMine\Codec\CodecProvider;
use SnapMine\Codec\Codecs;
use SnapMine\Codec\Field;
use SnapMine\Codec\RecordCodec;

final class Biome implements CodecProvider
{
    public const BADLANDS = 'minecraft:badlands';
    public const BAMBOO_JUNGLE = 'minecraft:bamboo_jungle';
    public const BASALT_DELTAS = 'minecraft:basalt_deltas';
    public const BEACH = 'minecraft:beach';
    public const BIRCH_FOREST = 'minecraft:birch_forest';
    public const CHERRY_GROVE = 'minecraft:cherry_grove';
    public const COLD_OCEAN = 'minecraft:cold_ocean';
    public const CRIMSON_FOREST = 'minecraft:crimson_forest';
    public const DARK_FOREST = 'minecraft:dark_forest';
    public const DEEP_COLD_OCEAN = 'minecraft:deep_cold_ocean';
    public const DEEP_DARK = 'minecraft:deep_dark';
    public const DEEP_FROZEN_OCEAN = 'minecraft:deep_frozen_ocean';
    public const DEEP_LUKEWARM_OCEAN = 'minecraft:deep_lukewarm_ocean';
    public const DEEP_OCEAN = 'minecraft:deep_ocean';
    public const DESERT = 'minecraft:desert';
    public const DRIPSTONE_CAVES = 'minecraft:dripstone_caves';
    public const END_BARRENS = 'minecraft:end_barrens';
    public const END_HIGHLANDS = 'minecraft:end_highlands';
    public const END_MIDLANDS = 'minecraft:end_midlands';
    public const ERODED_BADLANDS = 'minecraft:eroded_badlands';
    public const FLOWER_FOREST = 'minecraft:flower_forest';
    public const FOREST = 'minecraft:forest';
    public const FROZEN_OCEAN = 'minecraft:frozen_ocean';
    public const FROZEN_PEAKS = 'minecraft:frozen_peaks';
    public const FROZEN_RIVER = 'minecraft:frozen_river';
    public const GROVE = 'minecraft:grove';
    public const ICE_SPIKES = 'minecraft:ice_spikes';
    public const JAGGED_PEAKS = 'minecraft:jagged_peaks';
    public const JUNGLE = 'minecraft:jungle';
    public const LUKEWARM_OCEAN = 'minecraft:lukewarm_ocean';
    public const LUSH_CAVES = 'minecraft:lush_caves';
    public const MANGROVE_SWAMP = 'minecraft:mangrove_swamp';
    public const MEADOW = 'minecraft:meadow';
    public const MUSHROOM_FIELDS = 'minecraft:mushroom_fields';
    public const NETHER_WASTES = 'minecraft:nether_wastes';
    public const OCEAN = 'minecraft:ocean';
    public const OLD_GROWTH_BIRCH_FOREST = 'minecraft:old_growth_birch_forest';
    public const OLD_GROWTH_PINE_TAIGA = 'minecraft:old_growth_pine_taiga';
    public const OLD_GROWTH_SPRUCE_TAIGA = 'minecraft:old_growth_spruce_taiga';
    public const PALE_GARDEN = 'minecraft:pale_garden';
    public const PLAINS = 'minecraft:plains';
    public const RIVER = 'minecraft:river';
    public const SAVANNA = 'minecraft:savanna';
    public const SAVANNA_PLATEAU = 'minecraft:savanna_plateau';
    public const SMALL_END_ISLANDS = 'minecraft:small_end_islands';
    public const SNOWY_BEACH = 'minecraft:snowy_beach';
    public const SNOWY_PLAINS = 'minecraft:snowy_plains';
    public const SNOWY_SLOPES = 'minecraft:snowy_slopes';
    public const SNOWY_TAIGA = 'minecraft:snowy_taiga';
    public const SOUL_SAND_VALLEY = 'minecraft:soul_sand_valley';
    public const SPARSE_JUNGLE = 'minecraft:sparse_jungle';
    public const STONY_PEAKS = 'minecraft:stony_peaks';
    public const STONY_SHORE = 'minecraft:stony_shore';
    public const SUNFLOWER_PLAINS = 'minecraft:sunflower_plains';
    public const SWAMP = 'minecraft:swamp';
    public const TAIGA = 'minecraft:taiga';
    public const THE_END = 'minecraft:the_end';
    public const THE_VOID = 'minecraft:the_void';
    public const WARM_OCEAN = 'minecraft:warm_ocean';
    public const WARPED_FOREST = 'minecraft:warped_forest';
    public const WINDSWEPT_FOREST = 'minecraft:windswept_forest';
    public const WINDSWEPT_GRAVELLY_HILLS = 'minecraft:windswept_gravelly_hills';
    public const WINDSWEPT_HILLS = 'minecraft:windswept_hills';
    public const WINDSWEPT_SAVANNA = 'minecraft:windswept_savanna';
    public const WOODED_BADLANDS = 'minecraft:wooded_badlands';

    public function __construct(
        private readonly bool $hasPrecipitation,
        private readonly float $temperature,
        private readonly float $downfall,
        private readonly BiomeEffects $effects,
        private readonly string|array $carvers,
        private readonly array $features,
        private readonly array $spawners,
        private readonly array $spawnCosts,
        private readonly ?float $creatureSpawnProbability = null,
        private readonly ?string $temperatureModifier = null,
    ) {
    }

    /** @return Codec<self> */
    public static function codec(): Codec
    {
        static $codec;

        return $codec ??= RecordCodec::of(
            self::class,
            Field::required('has_precipitation', Codecs::bool(), fn (self $b) => $b->hasPrecipitation),
            Field::required('temperature', Codecs::float(), fn (self $b) => $b->temperature),
            Field::required('downfall', Codecs::float(), fn (self $b) => $b->downfall),
            Field::required('effects', BiomeEffects::codec(), fn (self $b) => $b->effects),
            Field::required(
                'carvers',
                Codecs::either(Codecs::string(), Codecs::listOf(Codecs::string())),
                fn (self $b) => $b->carvers,
            ),
            Field::required('features', Codecs::listOf(Codecs::listOf(Codecs::string())), fn (self $b) => $b->features),
            Field::required('spawners', Codecs::mapOf(Codecs::listOf(SpawnerEntry::codec())), fn (self $b) => $b->spawners),
            Field::required('spawn_costs', Codecs::mapOf(SpawnCost::codec()), fn (self $b) => $b->spawnCosts),
            Field::optional('creature_spawn_probability', Codecs::float(), fn (self $b) => $b->creatureSpawnProbability),
            Field::optional('temperature_modifier', Codecs::string(), fn (self $b) => $b->temperatureModifier),
        );
    }

    public function isHasPrecipitation(): bool
    {
        return $this->hasPrecipitation;
    }

    public function getTemperature(): float
    {
        return $this->temperature;
    }

    public function getDownfall(): float
    {
        return $this->downfall;
    }

    public function getEffects(): BiomeEffects
    {
        return $this->effects;
    }

    public function getCarvers(): string|array
    {
        return $this->carvers;
    }

    /**
     * @return string[][]
     */
    public function getFeatures(): array
    {
        return $this->features;
    }

    /**
     * @return array<string, SpawnerEntry[]>
     */
    public function getSpawners(): array
    {
        return $this->spawners;
    }

    /**
     * @return array<string, SpawnCost>
     */
    public function getSpawnCosts(): array
    {
        return $this->spawnCosts;
    }

    public function getCreatureSpawnProbability(): ?float
    {
        return $this->creatureSpawnProbability;
    }

    public function getTemperatureModifier(): ?string
    {
        return $this->temperatureModifier;
    }
}
