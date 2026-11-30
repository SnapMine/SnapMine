<?php

namespace SnapMine\Registry;

use Closure;
use SnapMine\Codec\Codec;

/**
 * @template T of object
 */
final readonly class RegistryKey
{
    /**
     * @param Closure(): Codec<T> $codec
     */
    private function __construct(
        public Identifier $id,
        private Closure   $codec,
    )
    {}

    /**
     * @return Codec<T>
     */
    public function codec(): Codec
    {
        return ($this->codec)();
    }

    public function directory(): string
    {
        return $this->id->path;
    }

    /**
     * @template U of object
     *
     * @param string $id
     * @param Closure(): Codec<U> $codec
     * @return self<U>
     */
    public static function of(string $id, Closure $codec): self
    {
        return new self(Identifier::of($id), $codec);
    }
}