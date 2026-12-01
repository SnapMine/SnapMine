<?php

namespace SnapMine\Manager;

use React\EventLoop\Loop;
use React\EventLoop\TimerInterface;
use SnapMine\Server;

final class TickManager
{
    public const TPS = 20;
    private const TICK_NS = 1_000_000_000 / self::TPS; // 50 ms
    private const MAX_CATCH_UP = 5;

    private int $currentTick = 0;
    private int $nextTickAt;
    private float $lastMspt = 0.0;
    private ?TimerInterface $timer = null;

    public function __construct(private readonly Server $server) {}

    public function start(): void
    {
        $this->nextTickAt = hrtime(true);
        $this->timer = Loop::addPeriodicTimer(0.005, fn() => $this->update());
    }

    public function stop(): void
    {
        if ($this->timer) Loop::cancelTimer($this->timer);
    }

    private function update(): void
    {
        $caught = 0;
        while (hrtime(true) >= $this->nextTickAt && $caught++ < self::MAX_CATCH_UP) {
            $start = hrtime(true);
            $this->currentTick++;

            try {
                $this->server->tick($this->currentTick);
            } catch (\Throwable $e) {
                Server::getLogger()->error("Tick {$this->currentTick} : " . $e->getMessage());
            }

            $this->lastMspt = (hrtime(true) - $start) / 1e6;
            $this->nextTickAt += self::TICK_NS;
        }

        // Lag énorme : on réaligne au lieu de rattraper à l'infini
        if (hrtime(true) - $this->nextTickAt > self::TICK_NS * 20) {
            Server::getLogger()->warning("Le serveur est en retard, des ticks sont sautés.");
            $this->nextTickAt = hrtime(true);
        }
    }

    public function getCurrentTick(): int { return $this->currentTick; }
    public function getMspt(): float { return $this->lastMspt; }
}