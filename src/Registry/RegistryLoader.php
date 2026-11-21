<?php

namespace SnapMine\Registry;

use JsonException;
use SnapMine\Codec\Io\JsonIO;

final readonly class RegistryLoader
{
    public function __construct(private string $dataDir)
    {
    }

    /**
     * @param list<RegistryKey<object>> $keys
     * @throws JsonException
     */
    public function load(RegistryAccess $access, array $keys, string $namespace = 'minecraft'): void
    {
        foreach ($keys as $key) {
            $registry = $access->registry($key);
            $files = glob("$this->dataDir/$namespace/{$key->directory()}/*.json") ?: [];
            sort($files); // ordre déterministe et explicite => IDs stables

            foreach ($files as $file) {
                $data = json_decode(file_get_contents($file), true, flags: JSON_THROW_ON_ERROR);
                $registry->register(
                    Identifier::of($namespace . ':' . basename($file, '.json')),
                    JsonIO::decode($key->codec(), $data),
                );
            }
        }
    }
}