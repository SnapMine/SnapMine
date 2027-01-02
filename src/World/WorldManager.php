<?php

namespace SnapMine\World;

use RuntimeException;
use SnapMine\Entity\Player;

class WorldManager
{
    private array $worlds = [];

    public function loadWorld(string $folder): World
    {
        $name = basename($folder);

        if (isset($this->worlds[$name])) {
            throw new RuntimeException("World '$name' is already loaded");
        }

        $world = new World($name);
        foreach (glob($folder . 'region/*.mca') as $file) {
            $world->addRegion(new Region($world, $file));
        }

        return $this->worlds[$name] = $world;
    }

    public function getWorld(string $name): ?World
    {
        return $this->worlds[$name] ?? null;
    }

    /**
     * @return array<string, World>
     */
    public function getWorlds(): array
    {
        return $this->worlds;
    }

    public function isWorldLoaded(string $name): bool
    {
        return isset($this->worlds[$name]);
    }

    public function unloadWorld(string $name): void
    {
        $world = $this->worlds[$name] ?? null;
        if ($world === null) {
            return;
        }

        foreach ($world->getPlayers() as $player) {
            $fallback = $player->getServer()->getFallbackWorld($name);
            if ($fallback !== null) {
                $player->teleport(new Location($fallback, 0, 64, 0));
            }
        }

        foreach ($world->getEntities() as $entity) {
            if ($entity instanceof Player) {
                continue;
            }

            $world->removeEntity($entity);
        }

        // TODO (issue #74)

        unset($this->worlds[$name]);
    }
}
