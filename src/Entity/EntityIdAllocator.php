<?php

namespace SnapMine\Entity;

class EntityIdAllocator
{
    private int $nextId = 0;

    public function next(): int
    {
        return ++$this->nextId;
    }
}