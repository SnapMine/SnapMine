<?php

declare(strict_types=1);

use SnapMine\Entity\Variant\CatVariant;
use SnapMine\Registry\DamageType;
use SnapMine\Registry\RegistryAccess;
use SnapMine\Registry\RegistryLoader;
use SnapMine\Registry\Registries;

function resourcesDir(): string
{
    return dirname(__DIR__, 3) . '/resources/registries';
}

function loadedAccess(): RegistryAccess
{
    $access = new RegistryAccess();
    (new RegistryLoader(resourcesDir()))->load($access, Registries::synced());

    return $access;
}

it('exposes a synced registry key for every data-driven registry', function () {
    $directories = array_map(fn ($key) => $key->directory(), Registries::synced());

    expect(Registries::synced())->toHaveCount(14)
        ->and($directories)->toContain('damage_type')
        ->and($directories)->toContain('worldgen/biome')
        ->and($directories)->toContain('cat_variant')
        ->and($directories)->toContain('dimension_type');
});

it('loads every json file of every synced registry', function () {
    $access = loadedAccess();

    foreach (Registries::synced() as $key) {
        $files = glob(resourcesDir() . '/minecraft/' . $key->directory() . '/*.json') ?: [];

        expect($files)->not->toBeEmpty("registry {$key->directory()} should have data files")
            ->and($access->registry($key)->count())->toBe(count($files), "registry {$key->directory()} should load all its files");
    }
});

it('decodes cat variants into CatVariant objects', function () {
    $registry = loadedAccess()->registry(Registries::catVariant());

    $allBlack = $registry->get('minecraft:all_black');

    expect($allBlack->value)->toBeInstanceOf(CatVariant::class)
        ->and($allBlack->value->getAssetId())->toBe('minecraft:entity/cat/all_black')
        ->and($allBlack->value->getSpawnConditions())->toHaveCount(2);
});

it('decodes damage types into DamageType objects', function () {
    $registry = loadedAccess()->registry(Registries::damageType());

    $arrow = $registry->get('minecraft:arrow');

    expect($arrow->value)->toBeInstanceOf(DamageType::class)
        ->and($arrow->value->getMessageId())->toBe('arrow');
});

it('assigns stable numeric ids following the sorted file order', function () {
    $registry = loadedAccess()->registry(Registries::damageType());

    $files = glob(resourcesDir() . '/minecraft/damage_type/*.json') ?: [];
    sort($files);

    $first = basename($files[0], '.json');

    expect($registry->byId(0)?->key)->toEqual(\SnapMine\Registry\Identifier::of('minecraft:' . $first));
});

it('leaves unsynced registries unloaded', function () {
    $directories = array_map(fn ($key) => $key->directory(), Registries::synced());

    // banner_pattern and jukebox_song data exist on disk but have no codec
    // implementation yet: they are intentionally absent from synced()
    expect($directories)->not->toContain('banner_pattern')
        ->and($directories)->not->toContain('jukebox_song')
        ->and(glob(resourcesDir() . '/minecraft/banner_pattern/*.json'))->not->toBeEmpty()
        ->and(glob(resourcesDir() . '/minecraft/jukebox_song/*.json'))->not->toBeEmpty();
});
