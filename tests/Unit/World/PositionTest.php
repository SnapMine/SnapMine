<?php

declare(strict_types=1);

use SnapMine\Block\Direction;
use SnapMine\World\Location;
use SnapMine\World\Position;
use SnapMine\World\World;

function emptyWorld(): World
{
    return new World(sys_get_temp_dir() . '/snapmine-tests/no-such-world/');
}

it('stores and exposes its coordinates', function () {
    $position = new Position(1.5, 64.0, -3.25);

    expect($position->getX())->toBe(1.5)
        ->and($position->getY())->toBe(64.0)
        ->and($position->getZ())->toBe(-3.25);
});

it('allows coordinate mutation through setters', function () {
    $position = new Position(0.0, 0.0, 0.0);

    $position->setX(10.0);
    $position->setY(20.0);
    $position->setZ(30.0);

    expect($position->getX())->toBe(10.0)
        ->and($position->getY())->toBe(20.0)
        ->and($position->getZ())->toBe(30.0);
});

it('maps every direction to its unit vector', function (Direction $direction, array $vec3) {
    expect($direction->getVec3())->toBe($vec3);
})->with([
    'up' => [Direction::UP, [0, 1, 0]],
    'down' => [Direction::DOWN, [0, -1, 0]],
    'north' => [Direction::NORTH, [0, 0, -1]],
    'south' => [Direction::SOUTH, [0, 0, 1]],
    'east' => [Direction::EAST, [1, 0, 0]],
    'west' => [Direction::WEST, [-1, 0, 0]],
]);

it('offsets a position along a direction without mutating the original', function () {
    $position = new Position(5.0, 64.0, 5.0);

    $up = $position->addDirection(Direction::UP);
    $north = $position->addDirection(Direction::NORTH);

    expect($up->getY())->toBe(65.0)
        ->and($north->getZ())->toBe(4.0)
        ->and($position->getX())->toBe(5.0)
        ->and($position->getY())->toBe(64.0)
        ->and($position->getZ())->toBe(5.0);
});

it('adds another position component-wise as a new instance', function () {
    $a = new Position(1.0, 2.0, 3.0);
    $b = new Position(10.0, 20.0, 30.0);

    $sum = $a->add($b);

    expect($sum)->not->toBe($a)
        ->and($sum->getX())->toBe(11.0)
        ->and($sum->getY())->toBe(22.0)
        ->and($sum->getZ())->toBe(33.0)
        ->and($a->getX())->toBe(1.0);
});

it('builds a location from a bare position', function () {
    $world = emptyWorld();
    $location = Location::fromPosition($world, new Position(1.0, 2.0, 3.0));

    expect($location)->toBeInstanceOf(Location::class)
        ->and($location->getWorld())->toBe($world)
        ->and($location->getX())->toBe(1.0)
        ->and($location->getY())->toBe(2.0)
        ->and($location->getZ())->toBe(3.0)
        ->and($location->getYaw())->toBe(0.0)
        ->and($location->getPitch())->toBe(0.0);
});

it('carries yaw and pitch through world positions', function () {
    $world = emptyWorld();
    $worldPosition = new \SnapMine\World\WorldPosition($world, 1.0, 2.0, 3.0);

    $location = Location::fromWorldPosition($worldPosition, 90.0, -45.0);

    expect($location->getYaw())->toBe(90.0)
        ->and($location->getPitch())->toBe(-45.0);

    $location->setYaw(180.0);
    $location->setPitch(45.0);

    expect($location->getYaw())->toBe(180.0)
        ->and($location->getPitch())->toBe(45.0);
});
