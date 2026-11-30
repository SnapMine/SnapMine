<?php

namespace SnapMine\Registry;

/**
 * @template T of object
 */
final readonly class Holder
{
    /** @param T $value */
    public function __construct(
        public Identifier $key,
        public int        $id,
        public object     $value,
    )
    {
    }
}