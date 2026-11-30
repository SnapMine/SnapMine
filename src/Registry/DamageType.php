<?php

declare(strict_types=1);

namespace SnapMine\Registry;

use SnapMine\Codec\Codec;
use SnapMine\Codec\CodecProvider;
use SnapMine\Codec\Codecs;
use SnapMine\Codec\Field;
use SnapMine\Codec\RecordCodec;

final class DamageType implements CodecProvider
{
    public const ARROW = 'minecraft:arrow';
    public const BAD_RESPAWN_POINT = 'minecraft:bad_respawn_point';
    public const CACTUS = 'minecraft:cactus';
    public const CAMPFIRE = 'minecraft:campfire';
    public const CRAMMING = 'minecraft:cramming';
    public const DRAGON_BREATH = 'minecraft:dragon_breath';
    public const DROWN = 'minecraft:drown';
    public const DRY_OUT = 'minecraft:dry_out';
    public const ENDER_PEARL = 'minecraft:ender_pearl';
    public const EXPLOSION = 'minecraft:explosion';
    public const FALL = 'minecraft:fall';
    public const FALLING_ANVIL = 'minecraft:falling_anvil';
    public const FALLING_BLOCK = 'minecraft:falling_block';
    public const FALLING_STALACTITE = 'minecraft:falling_stalactite';
    public const FIREBALL = 'minecraft:fireball';
    public const FIREWORKS = 'minecraft:fireworks';
    public const FLY_INTO_WALL = 'minecraft:fly_into_wall';
    public const FREEZE = 'minecraft:freeze';
    public const GENERIC = 'minecraft:generic';
    public const GENERIC_KILL = 'minecraft:generic_kill';
    public const HOT_FLOOR = 'minecraft:hot_floor';
    public const IN_FIRE = 'minecraft:in_fire';
    public const IN_WALL = 'minecraft:in_wall';
    public const INDIRECT_MAGIC = 'minecraft:indirect_magic';
    public const LAVA = 'minecraft:lava';
    public const LIGHTNING_BOLT = 'minecraft:lightning_bolt';
    public const MACE_SMASH = 'minecraft:mace_smash';
    public const MAGIC = 'minecraft:magic';
    public const MOB_ATTACK = 'minecraft:mob_attack';
    public const MOB_ATTACK_NO_AGGRO = 'minecraft:mob_attack_no_aggro';
    public const MOB_PROJECTILE = 'minecraft:mob_projectile';
    public const ON_FIRE = 'minecraft:on_fire';
    public const OUT_OF_WORLD = 'minecraft:out_of_world';
    public const OUTSIDE_BORDER = 'minecraft:outside_border';
    public const PLAYER_ATTACK = 'minecraft:player_attack';
    public const PLAYER_EXPLOSION = 'minecraft:player_explosion';
    public const SONIC_BOOM = 'minecraft:sonic_boom';
    public const SPIT = 'minecraft:spit';
    public const STALAGMITE = 'minecraft:stalagmite';
    public const STARVE = 'minecraft:starve';
    public const STING = 'minecraft:sting';
    public const SWEET_BERRY_BUSH = 'minecraft:sweet_berry_bush';
    public const THORNS = 'minecraft:thorns';
    public const THROWN = 'minecraft:thrown';
    public const TRIDENT = 'minecraft:trident';
    public const UNATTRIBUTED_FIREBALL = 'minecraft:unattributed_fireball';
    public const WIND_CHARGE = 'minecraft:wind_charge';
    public const WITHER = 'minecraft:wither';
    public const WITHER_SKULL = 'minecraft:wither_skull';

    public function __construct(
        private readonly float   $exhaustion = 0.0,
        private readonly string  $messageId = '',
        private readonly string  $scaling = '',
        private readonly ?string $effects = null,
        private readonly ?string $deathMessageType = null,
    )
    {
    }

    /**
     * The single declaration used to decode AND encode a DamageType,
     * whatever the format (registry JSON, NBT of the Registry Data packet...).
     *
     * The field order is the constructor argument order.
     *
     * @return Codec<self>
     */
    public static function codec(): Codec
    {
        static $codec;

        return $codec ??= RecordCodec::of(
            self::class,
            Field::withDefault('exhaustion', Codecs::float(), 0.0, fn(self $d) => $d->exhaustion),
            Field::required('message_id', Codecs::string(), fn(self $d) => $d->messageId),
            Field::required('scaling', Codecs::string(), fn(self $d) => $d->scaling),
            Field::optional('effects', Codecs::string(), fn(self $d) => $d->effects),
            Field::optional('death_message_type', Codecs::string(), fn(self $d) => $d->deathMessageType),
        );
    }

    public function getExhaustion(): float
    {
        return $this->exhaustion;
    }

    public function getMessageId(): string
    {
        return $this->messageId;
    }

    public function getScaling(): string
    {
        return $this->scaling;
    }

    public function getEffects(): ?string
    {
        return $this->effects;
    }

    public function getDeathMessageType(): ?string
    {
        return $this->deathMessageType;
    }
}
