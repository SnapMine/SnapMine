<?php

namespace SnapMine\World;

use Amp\Future;
use Amp\Parallel\Worker\Worker;
use Aternos\Nbt\IO\Reader\ZLibCompressedStringReader;
use Aternos\Nbt\NbtFormat;
use Aternos\Nbt\Tag\CompoundTag;
use Aternos\Nbt\Tag\Tag;
use Error;
use SnapMine\Manager\ChunkManager\ChunkTask;
use SnapMine\World\Chunk\Chunk;
use function Amp\Parallel\Worker\createWorker;

class Region
{
    /** @var array<int, array<int, Chunk>> */
    private array $chunks = [];
    private Worker $worker;

    private readonly int $x;
    private readonly int $y;

    public function __construct(private readonly World $world, private readonly string $file)
    {
        $this->worker = createWorker();
        $fileName = basename($this->file, '.mca');

        [, $x, $y] = explode('.', $fileName);
        $this->x = (int)$x;
        $this->y = (int)$y;
    }

    public function hasChunk(int $x, int $z): bool
    {
        if (isset($this->chunks[$x][$z])) {
            return true;
        }

        return false;
    }

    /**
     * @return Chunk[]
     */
    public function getLoadedChunks(): array
    {
        $chunks = [];
        for ($x = 0; $x < 32; $x++) {
            for ($z = 0; $z < 32; $z++) {
                if($this->hasChunk($x, $z)) {
                    $chunks[] = $this->getChunk($x, $z);
                }
            }
        }
        return $chunks;
    }

    public function getChunkAsync(int $x, int $z): Future
    {
        if ($x < 0 || $x >= 32 || $z < 0 || $z >= 32) {
            throw new Error("Invalid local coordinates ($x, $z)");
        }

        if ($this->hasChunk($x, $z)) {
            return Future::complete($this->chunks[$x][$z]);
        }

        return $this->worker->submit(new ChunkTask($this->file, $x, $z))
            ->getFuture()
            ->map(function (?string $data) use ($x, $z) {
                if ($data === null) {
                    return null;
                }

                $reader = new ZLibCompressedStringReader($data, NbtFormat::JAVA_EDITION);
                $tag = Tag::load($reader);

                if (! $tag instanceof CompoundTag) {
                    return null;
                }

                $chunk = Chunk::loadFromNbt($this->world, $tag);

                $this->chunks[$x][$z] = $chunk;

                return $chunk;
            });
    }

    public function getChunk(int $x, int $z): ?Chunk
    {
        if ($this->hasChunk($x, $z)) {
            return $this->chunks[$x][$z];
        }

        return $this->getChunkAsync($x, $z)->await();
    }

    public function getX(): int
    {
        return $this->x;
    }

    public function getY(): int
    {
        return $this->y;
    }

}