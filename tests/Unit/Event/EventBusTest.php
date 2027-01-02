<?php

declare(strict_types=1);

use SnapMine\Event\Cancellable;
use SnapMine\Event\Event;
use SnapMine\Event\EventBus;
use SnapMine\Event\EventPriority;
use SnapMine\Event\HasCancellable;
use SnapMine\Event\Listener;
use SnapMine\Event\Subscribe;

describe('EventBus', function () {
    function makeBus(array &$errors = []): EventBus
    {
        return new EventBus(function (Throwable $exception, Event $event) use (&$errors) {
            $errors[] = [$exception, $event];
        });
    }

    function makeEvent(): Event
    {
        return new class extends Event {};
    }

    function makeCancellableEvent(): Event & Cancellable
    {
        return new class extends Event implements Cancellable {
            use HasCancellable;
        };
    }

    it('dispatches the event to the subscribed handler and returns the same instance', function () {
        $bus = makeBus();
        $received = [];
        $bus->subscribe(makeEvent()::class, function (Event $event) use (&$received) {
            $received[] = $event;
        });

        $event = makeEvent();
        $returned = $bus->dispatch($event);

        expect($received)->toHaveCount(1)
            ->and($returned)->toBe($event)
            ->and($received[0])->toBe($event);
    });

    it('does nothing when no listener is subscribed', function () {
        $bus = makeBus();

        $event = makeEvent();
        $returned = $bus->dispatch($event);

        expect($returned)->toBe($event);
    });

    it('calls handlers ordered by priority from LOWEST to MONITOR', function () {
        $bus = makeBus();
        $order = [];

        $bus->subscribe(makeEvent()::class, function () use (&$order) {
            $order[] = 'HIGHEST';
        }, EventPriority::HIGHEST);
        $bus->subscribe(makeEvent()::class, function () use (&$order) {
            $order[] = 'LOWEST';
        }, EventPriority::LOWEST);
        $bus->subscribe(makeEvent()::class, function () use (&$order) {
            $order[] = 'NORMAL';
        }, EventPriority::NORMAL);

        $bus->dispatch(makeEvent());

        expect($order)->toBe(['LOWEST', 'NORMAL', 'HIGHEST']);
    });

    it('defaults the priority to NORMAL and ignoreCancelled to false', function () {
        $bus = makeBus();

        $sub = $bus->subscribe(makeEvent()::class, fn () => null);

        expect($sub->priority)->toBe(EventPriority::NORMAL)
            ->and($sub->ignoreCancelled)->toBeFalse()
            ->and($sub->eventClass)->toBe(makeEvent()::class);
    });

    it('delivers child events to a handler subscribed on a parent event class', function () {
        $bus = makeBus();
        $parent = new class extends Event {};
        $child = new class extends Event {};

        $received = [];
        $bus->subscribe(Event::class, function (Event $event) use (&$received) {
            $received[] = $event;
        });

        $bus->dispatch($child);

        expect($received)->toHaveCount(1)
            ->and($received[0])->toBe($child)
            ->and($parent)->not->toBe($child);
    });

    it('skips handlers with ignoreCancelled when the event is cancelled', function () {
        $bus = makeBus();
        $called = [];

        $bus->subscribe(makeCancellableEvent()::class, function () use (&$called) {
            $called[] = 'ignores-cancelled';
        }, EventPriority::NORMAL, ignoreCancelled: true);
        $bus->subscribe(makeCancellableEvent()::class, function () use (&$called) {
            $called[] = 'always-runs';
        }, EventPriority::NORMAL, ignoreCancelled: false);

        $event = makeCancellableEvent();
        $event->setCancelled(true);
        $bus->dispatch($event);

        expect($called)->toBe(['always-runs']);
    });

    it('runs every handler when the event is not cancelled', function () {
        $bus = makeBus();
        $called = [];

        $bus->subscribe(makeCancellableEvent()::class, function () use (&$called) {
            $called[] = 'ignores-cancelled';
        }, EventPriority::NORMAL, ignoreCancelled: true);
        $bus->subscribe(makeCancellableEvent()::class, function () use (&$called) {
            $called[] = 'always-runs';
        });

        $event = makeCancellableEvent();
        $bus->dispatch($event);

        expect($event->isCancelled())->toBeFalse()
            ->and($called)->toBe(['ignores-cancelled', 'always-runs']);
    });

    it('reports handler exceptions to onError and keeps dispatching the remaining handlers', function () {
        $errors = [];
        $bus = makeBus($errors);
        $called = [];

        $bus->subscribe(makeEvent()::class, function () {
            throw new RuntimeException('boom');
        }, EventPriority::LOWEST);
        $bus->subscribe(makeEvent()::class, function (Event $event) use (&$called) {
            $called[] = $event;
        }, EventPriority::HIGHEST);

        $event = makeEvent();
        $bus->dispatch($event);

        expect($called)->toHaveCount(1)
            ->and($errors)->toHaveCount(1)
            ->and($errors[0][0])->toBeInstanceOf(RuntimeException::class)
            ->and($errors[0][0]->getMessage())->toBe('boom')
            ->and($errors[0][1])->toBe($event);
    });

    it('unsubscribes a handler so it is no longer called', function () {
        $bus = makeBus();
        $count = 0;

        $sub = $bus->subscribe(makeEvent()::class, function () use (&$count) {
            $count++;
        });

        $bus->dispatch(makeEvent());
        expect($count)->toBe(1);

        $bus->unsubscribe($sub);
        $bus->dispatch(makeEvent());

        expect($count)->toBe(1);
    });

    it('picks up subscriptions added after a previous dispatch', function () {
        $bus = makeBus();
        $called = [];

        $bus->subscribe(makeEvent()::class, function () use (&$called) {
            $called[] = 'first';
        });

        $bus->dispatch(makeEvent());
        expect($called)->toBe(['first']);

        // The resolved list is cached: subscribing must invalidate it.
        $bus->subscribe(makeEvent()::class, function () use (&$called) {
            $called[] = 'second';
        });

        $bus->dispatch(makeEvent());
        expect($called)->toBe(['first', 'first', 'second']);
    });

    it('reports whether an event class has listeners', function () {
        $bus = makeBus();
        $child = makeEvent()::class;

        expect($bus->hasListeners($child))->toBeFalse();

        $bus->subscribe(Event::class, fn () => null);

        expect($bus->hasListeners($child))->toBeTrue();
    });

    it('registers listener methods carrying the Subscribe attribute', function () {
        $bus = makeBus();
        $listener = new class implements Listener {
            #[Subscribe(priority: EventPriority::HIGH, ignoreCancelled: true)]
            public function onEvent(Event $event): void
            {
            }

            public function notSubscribed(): void
            {
            }
        };

        $subs = $bus->register($listener);

        expect($subs)->toHaveCount(1)
            ->and($subs[0]->eventClass)->toBe(Event::class)
            ->and($subs[0]->priority)->toBe(EventPriority::HIGH)
            ->and($subs[0]->ignoreCancelled)->toBeTrue()
            ->and($bus->hasListeners(Event::class))->toBeTrue();
    });

    it('rejects a Subscribe method without exactly one Event parameter', function () {
        $invalidListeners = [
            'no parameter' => new class implements Listener {
                #[Subscribe]
                public function onEvent(): void
                {
                }
            },
            'two parameters' => new class implements Listener {
                #[Subscribe]
                public function onEvent(Event $event, int $extra): void
                {
                }
            },
            'parameter is not an Event' => new class implements Listener {
                #[Subscribe]
                public function onEvent(string $name): void
                {
                }
            },
        ];

        foreach ($invalidListeners as $label => $listener) {
            $bus = makeBus();
            $thrown = null;

            try {
                $bus->register($listener);
            } catch (LogicException $exception) {
                $thrown = $exception;
            }

            expect($thrown)->not->toBeNull("un listener avec {$label} doit être rejeté");
            expect($thrown->getMessage())->toContain('doit recevoir un seul Event');
        }
    });

    it('ignores methods without the Subscribe attribute even with an invalid signature', function () {
        $bus = makeBus();
        $listener = new class implements Listener {
            public function notAnHandler(): void
            {
            }
        };

        expect($bus->register($listener))->toBe([])
            ->and($bus->hasListeners(Event::class))->toBeFalse();
    });
});
