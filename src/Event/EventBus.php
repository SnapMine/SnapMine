<?php

namespace SnapMine\Event;

final class EventBus
{
    /** @var array<class-string, array<int, Subscription>> */
    private array $subscriptions = [];

    /** @var array<class-string, list<Subscription>> */
    private array $resolved = [];

    /** @param \Closure(\Throwable, Event): void $onError */
    public function __construct(private readonly \Closure $onError) {}

    public function subscribe(
        string $eventClass,
        \Closure $handler,
        EventPriority $priority = EventPriority::NORMAL,
        bool $ignoreCancelled = false,
    ): Subscription {
        $sub = new Subscription($eventClass, $handler, $priority, $ignoreCancelled);
        $this->subscriptions[$eventClass][spl_object_id($sub)] = $sub;
        $this->resolved = [];

        return $sub;
    }

    public function unsubscribe(Subscription $sub): void
    {
        unset($this->subscriptions[$sub->eventClass][spl_object_id($sub)]);
        $this->resolved = [];
    }

    /** @return list<Subscription> */
    public function register(Listener $listener): array
    {
        $subs = [];

        foreach ((new \ReflectionObject($listener))->getMethods() as $method) {
            $attribute = $method->getAttributes(Subscribe::class)[0] ?? null;
            if ($attribute === null) {
                continue;
            }

            $type = ($method->getParameters()[0] ?? null)?->getType();
            if ($method->getNumberOfParameters() !== 1
                || !$type instanceof \ReflectionNamedType
                || !is_a($type->getName(), Event::class, true)) {
                throw new \LogicException(
                    "{$method->class}::{$method->name}() doit recevoir un seul Event"
                );
            }

            $config = $attribute->newInstance();
            $subs[] = $this->subscribe(
                $type->getName(),
                $method->getClosure($listener),
                $config->priority,
                $config->ignoreCancelled,
            );
        }

        return $subs;
    }

    /**
     * @template T of Event
     * @param T $event
     * @return T
     */
    public function dispatch(Event $event): Event
    {
        $handlers = $this->resolved[$event::class] ??= $this->resolve($event::class);

        foreach ($handlers as $sub) {
            if ($sub->ignoreCancelled
                && $event instanceof Cancellable
                && $event->isCancelled()) {
                continue;
            }

            try {
                ($sub->handler)($event);
            } catch (\Throwable $e) {
                ($this->onError)($e, $event);
            }
        }

        return $event;
    }

    public function hasListeners(string $eventClass): bool
    {
        return ($this->resolved[$eventClass] ??= $this->resolve($eventClass)) !== [];
    }

    /** @return list<Subscription> */
    private function resolve(string $class): array
    {
        $result = [];
        // Classe + parents : écouter PlayerEvent capte aussi PlayerMoveEvent
        foreach ([$class, ...array_values(class_parents($class))] as $type) {
            array_push($result, ...array_values($this->subscriptions[$type] ?? []));
        }
        usort($result, fn($a, $b) => $a->priority->value <=> $b->priority->value);

        return $result;
    }
}