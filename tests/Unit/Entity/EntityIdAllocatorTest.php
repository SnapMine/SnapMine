<?php

use SnapMine\Entity\EntityIdAllocator;

describe('EntityIdAllocator test', function () {
    it('Starts at 1', function () {
        $allocator = new EntityIdAllocator();

        expect($allocator->next())->toBe(1);
    });

    it('Returns sequential ids', function () {
        $allocator = new EntityIdAllocator();

        expect($allocator->next())->toBe(1);
        expect($allocator->next())->toBe(2);
        expect($allocator->next())->toBe(3);
    });

    it('Returns unique ids across many calls', function () {
        $allocator = new EntityIdAllocator();
        $ids = [];

        for ($i = 0; $i < 100; $i++) {
            $ids[] = $allocator->next();
        }

        expect($ids)->each(fn ($id) => $id->toBeInt());
        expect(array_unique($ids))->toHaveCount(100);
    });

    it('Each instance has its own counter', function () {
        $first = new EntityIdAllocator();
        $second = new EntityIdAllocator();

        expect($first->next())->toBe(1);
        expect($second->next())->toBe(1);
    });
});
