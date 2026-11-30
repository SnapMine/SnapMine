<?php

namespace SnapMine\Registry;

final class RegistryAccess
{
    /**
     * @var array<string, Registry<object>>
     */
    private array $registries = [];

    /**
     * @template T of object
     * @param RegistryKey<T> $key
     * @return Registry<T>
     */
    public function registry(RegistryKey $key): Registry
    {
        /** @var Registry<T> $registry */
        $registry = $this->registries[(string)$key->id] ??= new Registry($key);

        return $registry;
    }

    public function freeze(): void
    {
        foreach ($this->registries as $r) $r->freeze();
    }
}