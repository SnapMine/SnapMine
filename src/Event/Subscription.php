<?php

namespace SnapMine\Event;

final class Subscription
{
    public function __construct(
        public readonly string $eventClass,
        public readonly \Closure $handler,
        public readonly EventPriority $priority,
        public readonly bool $ignoreCancelled,
    ) {}
}