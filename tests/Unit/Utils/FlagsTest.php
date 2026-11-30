<?php

declare(strict_types=1);

use SnapMine\Utils\Flags;

final class FlaggedThing
{
    use Flags;

    public const VISIBLE = 1;
    public const ACTIVE = 2;
    public const ENABLED = 4;

    public function set(int $flag, bool $value): void
    {
        $this->setFlag($flag, $value);
    }

    public function has(int $flag): bool
    {
        return $this->hasFlag($flag);
    }
}

it('starts with no flags set', function () {
    $thing = new FlaggedThing();

    expect($thing->has(FlaggedThing::VISIBLE))->toBeFalse()
        ->and($thing->has(FlaggedThing::ACTIVE))->toBeFalse()
        ->and($thing->has(FlaggedThing::ENABLED))->toBeFalse();
});

it('sets and checks individual flags independently', function () {
    $thing = new FlaggedThing();

    $thing->set(FlaggedThing::VISIBLE, true);
    $thing->set(FlaggedThing::ENABLED, true);

    expect($thing->has(FlaggedThing::VISIBLE))->toBeTrue()
        ->and($thing->has(FlaggedThing::ENABLED))->toBeTrue()
        ->and($thing->has(FlaggedThing::ACTIVE))->toBeFalse();
});

it('unsets a flag without touching the others', function () {
    $thing = new FlaggedThing();

    $thing->set(FlaggedThing::VISIBLE, true);
    $thing->set(FlaggedThing::ACTIVE, true);

    $thing->set(FlaggedThing::VISIBLE, false);

    expect($thing->has(FlaggedThing::VISIBLE))->toBeFalse()
        ->and($thing->has(FlaggedThing::ACTIVE))->toBeTrue();
});

it('toggles the same flag repeatedly', function () {
    $thing = new FlaggedThing();

    $thing->set(FlaggedThing::ACTIVE, true);
    $thing->set(FlaggedThing::ACTIVE, true);
    expect($thing->has(FlaggedThing::ACTIVE))->toBeTrue();

    $thing->set(FlaggedThing::ACTIVE, false);
    $thing->set(FlaggedThing::ACTIVE, false);
    expect($thing->has(FlaggedThing::ACTIVE))->toBeFalse();
});

it('requires every bit of a composite flag to be set', function () {
    $thing = new FlaggedThing();

    // 3 = VISIBLE | ACTIVE: hasFlag is an exact-mask comparison
    $thing->set(FlaggedThing::VISIBLE, true);
    expect($thing->has(3))->toBeFalse();

    $thing->set(FlaggedThing::ACTIVE, true);
    expect($thing->has(3))->toBeTrue();
});
