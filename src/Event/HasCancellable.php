<?php

namespace SnapMine\Event;

trait HasCancellable {
    private bool $cancelled = false;

    public function isCancelled(): bool
    {
        return $this->cancelled;
    }

    public function setCancelled(bool $cancel): void
    {
        $this->cancelled = $cancel;
    }
}