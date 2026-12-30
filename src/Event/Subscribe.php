<?php

namespace SnapMine\Event;

#[\Attribute(\Attribute::TARGET_METHOD)]
final class Subscribe
{
    public function __construct(
        public readonly EventPriority $priority = EventPriority::NORMAL,
        public readonly bool $ignoreCancelled = false,
    ) {}
}