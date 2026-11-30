<?php

declare(strict_types=1);

use SnapMine\Inventory\InventoryType;

it('maps every inventory type to its vanilla slot count', function (InventoryType $type, int $size) {
    expect($type->getSize())->toBe($size);
})->with([
    'player' => [InventoryType::PLAYER, 46],
    '9x1' => [InventoryType::GENERIC_9X1, 9],
    '9x2' => [InventoryType::GENERIC_9X2, 18],
    '9x3' => [InventoryType::GENERIC_9X3, 27],
    '9x4' => [InventoryType::GENERIC_9X4, 36],
    '9x5' => [InventoryType::GENERIC_9X5, 45],
    '9x6' => [InventoryType::GENERIC_9X6, 54],
    'generic 3x3' => [InventoryType::GENERIC_3X3, 9],
    'crafter' => [InventoryType::CRAFTER_3X3, 9],
    'anvil' => [InventoryType::ANVIL, 3],
    'beacon' => [InventoryType::BEACON, 1],
    'blast furnace' => [InventoryType::BLAST_FURNACE, 3],
    'brewing stand' => [InventoryType::BREWING_STAND, 5],
    'crafting table' => [InventoryType::CRAFTING, 10],
    'enchanting' => [InventoryType::ENCHANTING, 2],
    'furnace' => [InventoryType::FURNACE, 3],
    'grindstone' => [InventoryType::GRINDSTONE, 3],
    'hopper' => [InventoryType::HOPPER, 5],
    'lectern' => [InventoryType::LECTERN, 1],
    'loom' => [InventoryType::LOOM, 4],
    'merchant' => [InventoryType::MERCHANT, 3],
    'shulker box' => [InventoryType::SHULKER_BOX, 27],
    'smithing' => [InventoryType::SMITHING, 4],
    'smoker' => [InventoryType::SMOKER, 3],
    'cartography' => [InventoryType::CARTOGRAPHY_TABLE, 3],
    'stonecutter' => [InventoryType::STONECUTTER, 2],
]);

it('uses distinct wire ids per inventory type', function () {
    $ids = array_map(fn (InventoryType $type) => $type->value, InventoryType::cases());

    expect(count($ids))->toBe(count(array_unique($ids)));
});
