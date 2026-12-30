<?php

namespace SnapMine\World;

use Amp\Future;
use Error;
use SnapMine\Block\Block;
use SnapMine\Entity\Entity;
use SnapMine\Entity\EntityType;
use SnapMine\Entity\Player;
use SnapMine\Network\Packet\Clientbound\Play\AddEntityPacket;
use SnapMine\Network\Packet\Clientbound\Play\RemoveEntitiesPacket;
use SnapMine\Server;
use SnapMine\World\Chunk\Chunk;
use Throwable;

class World
{
    /** @var array<string, Region> */
    private array $regions = [];
    private string $name;
    /** @var Entity[] */
    private array $entities = [];

    public function __construct(string $worldFolder)
    {
        $this->name = basename($worldFolder);

        foreach (glob($worldFolder . 'region/*.mca') as $file) {
            $this->regions[basename($file, '.mca')] = new Region($this, $file);
        }
    }

    /**
     * @return string
     */
    public function getName(): string
    {
        return $this->name;
    }

    public function hasChunk(int $x, int $z): bool
    {
        $regX = $x >> 5;
        $regZ = $z >> 5;
        $key = 'r.' . $regX . '.' . $regZ;

        if (isset($this->regions[$key])) {
            return $this->regions[$key]->hasChunk($x & 0x1F, $z & 0x1F);
        }
        return false;
    }

    public function getChunkFromPosition(Position $position): ?Chunk
    {
        return $this->getChunk((int)$position->getX() >> 4, (int)$position->getZ() >> 4);
    }

    /**
     * @return Chunk[]
     */
    public function getLoadedChunks(): array
    {
        $chunks = [];
        foreach ($this->regions as $region) {
            $chunks = array_merge($chunks, $region->getLoadedChunks());
        }
        return $chunks;
    }

    public function getChunk(int $x, int $z): ?Chunk
    {
        $regX = $x >> 5;
        $regZ = $z >> 5;
        $key = 'r.' . $regX . '.' . $regZ;

        if (isset($this->regions[$key])) {
            $region = $this->regions[$key];

            return $region->getChunk($x & 0x1F, $z & 0x1F);
        }

        return null;
    }

    public function getChunkAsync(int $x, int $z): ?Future
    {
        $regX = $x >> 5;
        $regZ = $z >> 5;
        $key = 'r.' . $regX . '.' . $regZ;

        if (isset($this->regions[$key])) {
            $region = $this->regions[$key];

            return $region->getChunkAsync($x & 0x1F, $z & 0x1F);
        }

        return null;
    }

    public function getBlock(Position $position): Block
    {
        return $this
            ->getChunk((int)$position->getX() >> 4, (int)$position->getZ() >> 4)
            ->getBlock($position);
    }

    public function setBlock(Position $position, Block $newBlock): void
    {
        $this
            ->getChunk((int)$position->getX() >> 4, (int)$position->getZ() >> 4)
            ->setBlock($position, $newBlock);
    }

    public function spawnEntity(EntityType $entityType, Location $location): Entity
    {
        $server = server();
        $class = $entityType->getClass();
        /** @var Entity $entity */
        $entity = new $class($server, clone $location);

        $this->entities[$entity->getId()] = $entity;

        $server->broadcastPacket(new AddEntityPacket($entity, 0, 0, 0, 0));

        return $entity;
    }

    /**
     * @return array
     */
    public function getEntities(): array
    {
        return $this->entities;
    }

    public function getEntitiesByType(EntityType $entityType): array
    {
        $entities = [];

        foreach ($this->entities as $entity) {
            if ($entity->getType() === $entityType) {
                $entities[] = $entity;
            }
        }

        return $entities;
    }

    public function removeEntity(Entity $entity): void
    {
        if ($entity instanceof Player) {
            throw new Error("Cannot remove Player entity");
        }

        $this->removeEntityById($entity->getId());
    }

    public function removeEntityById(int $id): void
    {
        if (isset($this->entities[$id])) {
            unset($this->entities[$id]);

            server()->broadcastPacket(new RemoveEntitiesPacket([$id]));
        }
    }

    public function tick(int $tick): void
    {
        foreach ($this->entities as $id => $entity) {
            try {
                $entity->tick($tick);
            } catch (Throwable $e) {
                Server::getLogger()->error("Entity $id : " . $e->getMessage());
                $entity->remove();
            }

            if ($entity->isRemoved()) {
                $this->removeEntityById($id);
            }
        }
    }

    /**
     * @return Chunk[]
     */
    public function getNearbyChunks(Player $player, int $radius = 8): array
    {
        $location = $player->getLocation();

        $centerX = ((int) floor($location->getX())) >> 4;
        $centerZ = ((int) floor($location->getZ())) >> 4;

        $offsets = [];

        for ($dx = -$radius; $dx <= $radius; $dx++) {
            for ($dz = -$radius; $dz <= $radius; $dz++) {
                $offsets[] = [$dx, $dz];
            }
        }

        // sort by player distance
        usort(
            $offsets,
            static fn (array $a, array $b): int =>
                ($a[0] ** 2 + $a[1] ** 2) <=> ($b[0] ** 2 + $b[1] ** 2)
        );

        $chunks = [];

        foreach ($offsets as [$dx, $dz]) {
            $chunk = $this->getChunk($centerX + $dx, $centerZ + $dz);

            if ($chunk !== null) {
                $chunks[] = $chunk;
            }
        }

        return $chunks;
    }

}