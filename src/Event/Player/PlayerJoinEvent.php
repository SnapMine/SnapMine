<?php

namespace SnapMine\Event\Player;

use SnapMine\Entity\Player;
use SnapMine\Event\Cancellable;
use SnapMine\Event\Event;
use SnapMine\Event\HasCancellable;

class PlayerJoinEvent extends Event implements Cancellable
{
    use HasCancellable;

    public function __construct(
        private readonly Player $player
    )
    {
    }

    /**
     * @return Player
     */
    public function getPlayer(): Player
    {
        return $this->player;
    }
}