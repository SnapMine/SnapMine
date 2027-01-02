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
    /** @var Entity[] */
    private array $entities = [];

    public function __construct(private readonly string $name, array $regions = [])
    {
        foreach ($regions as $region) {
            $this->addRegion($region);
        }
    }

    public function addRegion(Region $region): void
    {
        $this->regions[$this->regionKey($region->getX(), $region->getY())] = $region;
    }

    /**
     * @return string
     */
    public function getName(): string
    {
        return $this->name;
    }

    private function regionKey(int $regX, int $regZ): string
    {
        return "r.$regX.$regZ";
    }

    private function getRegion(int $chunkX, int $chunkZ): ?Region
    {
        $key = $this->regionKey($chunkX >> 5, $chunkZ >> 5);

        return $this->regions[$key] ?? null;
    }

    public function hasChunk(int $x, int $z): bool
    {
        return !is_null($this->getRegion($x, $z));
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
        if ($this->hasChunk($x, $z)) {
            return $this->getRegion($x, $z)->getChunk($x & 0x1F, $z & 0x1F);
        }

        return null;
    }

    public function getChunkAsync(int $x, int $z): ?Future
    {
        if ($this->hasChunk($x, $z)) {
            return $this->getRegion($x, $z)->getChunkAsync($x & 0x1F, $z & 0x1F);
        }

        return null;
    }

    public function getBlock(Position $position): ?Block
    {
        $chunk = $this->getChunk((int)$position->getX() >> 4, (int)$position->getZ() >> 4);
        return $chunk?->getBlock($position);
    }

    public function setBlock(Position $position, Block $newBlock): void
    {
        $chunk = $this->getChunk((int)$position->getX() >> 4, (int)$position->getZ() >> 4);
        $chunk?->setBlock($position, $newBlock);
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

    /**
     * @return Player[]
     */
    public function getPlayers(): array
    {
        return array_values(array_filter(
            $this->entities,
            fn (Entity $entity) => $entity instanceof Player,
        ));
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