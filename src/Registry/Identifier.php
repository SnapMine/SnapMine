<?php

namespace SnapMine\Registry;

use Stringable;

final readonly class Identifier implements Stringable
{
    private function __construct(
        public string $namespace,
        public string $path,
    )
    {}

    public static function of(string $id): self
    {
        [$ns, $path] = str_contains($id, ':') ? explode(':', $id, 2) : ["minecraft", $id];

        return new self($ns, $path);
    }

    public function __toString(): string
    {
        return $this->namespace . ':' . $this->path;
    }
}