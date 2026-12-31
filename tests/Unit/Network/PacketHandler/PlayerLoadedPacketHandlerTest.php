<?php

declare(strict_types=1);

use Mockery\MockInterface;
use SnapMine\Command\CommandManager;
use SnapMine\Entity\Entity;
use SnapMine\Entity\Player;
use SnapMine\Event\Event;
use SnapMine\Event\EventBus;
use SnapMine\Event\Listener;
use SnapMine\Event\Player\PlayerJoinEvent;
use SnapMine\Event\Subscribe;
use SnapMine\Network\Packet\Clientbound\Play\AddEntityPacket;
use SnapMine\Network\Packet\Clientbound\Play\CommandsPacket;
use SnapMine\Network\Packet\Clientbound\Play\PlayerInfoUpdatePacket;
use SnapMine\Network\Packet\Clientbound\Play\SetEntityDataPacket;
use SnapMine\Network\Packet\Clientbound\ClientboundPacket;
use SnapMine\Network\Packet\Serverbound\Play\PlayerLoadedPacket;
use SnapMine\Network\PacketHandler\Play\PlayerLoadedPacketHandler;
use SnapMine\Server;
use SnapMine\Session\Session;
use SnapMine\Utils\UUID;
use SnapMine\World\Location;
use SnapMine\World\World;

describe('PlayerLoadedPacketHandler', function () {
    function makePlayerMock(string $name): Player&MockInterface
    {
        /** @var Player $player */
        $player = Mockery::mock(Player::class);
        $player->shouldReceive('getName')->andReturn($name);
        $player->shouldReceive('getUuid')->andReturn(UUID::generate());

        return $player;
    }

    function makeHandlerContext(EventBus $eventBus): array
    {
        $server = Mockery::mock(Server::class);
        // The real EventBus is wired behind the mocked Server::dispatch().
        $server->shouldReceive('dispatch')->andReturnUsing(fn (Event $event) => $eventBus->dispatch($event));

        $session = Mockery::mock(Session::class);
        $session->shouldReceive('getServer')->andReturn($server);

        $commandManager = Mockery::mock(CommandManager::class);
        $server->shouldReceive('getCommandManager')->andReturn($commandManager);

        $handler = new PlayerLoadedPacketHandler($server);

        return [$handler, $server, $session];
    }

    it('registers the new player and announces it to everyone already online', function () {
        [$handler, $server, $session] = makeHandlerContext(new EventBus(fn () => null));

        $newPlayer = makePlayerMock('Steve');
        $session->shouldReceive('getPlayer')->andReturn($newPlayer);

        $alice = makePlayerMock('Alice');
        $bob = makePlayerMock('Bob');
        $server->shouldReceive('getPlayers')->andReturn([$alice, $bob]);

        $broadcasted = [];
        $server->shouldReceive('broadcastPacket')->twice()->andReturnUsing(
            function (ClientboundPacket $packet) use (&$broadcasted) {
                $broadcasted[] = $packet;
            }
        );

        $added = [];
        $server->shouldReceive('addPlayer')->once()->andReturnUsing(function (Player $player) use (&$added) {
            $added[] = $player;
        });

        $sent = [];
        $newPlayer->shouldReceive('sendPacket')->times(3)->andReturnUsing(
            function (ClientboundPacket $packet) use (&$sent) {
                $sent[] = $packet;
            }
        );

        $world = Mockery::mock(World::class);
        $world->shouldReceive('getEntities')->andReturn([]);
        $newPlayer->shouldReceive('getLocation')->andReturn(new Location($world, 0.0, 64.0, 0.0));

        $session->shouldReceive('sendPacket')->once()->with(Mockery::type(CommandsPacket::class));

        $handler->handle($session, new PlayerLoadedPacket());

        // Broadcast: player info about the newcomer, then its entity spawn.
        expect($broadcasted)->toHaveCount(2)
            ->and($broadcasted[0])->toBeInstanceOf(PlayerInfoUpdatePacket::class)
            ->and(packetState($broadcasted[0], 'actionMask'))->toBe(PlayerInfoUpdatePacket::ADD_PLAYER)
            ->and(array_keys(packetState($broadcasted[0], 'players')))
                ->toBe([$newPlayer->getUuid()->toString()])
            ->and($broadcasted[1])->toBeInstanceOf(AddEntityPacket::class)
            ->and($added)->toBe([$newPlayer]);

        // The newcomer receives the online list, then one AddEntityPacket per online player.
        expect($sent)->toHaveCount(3)
            ->and($sent[0])->toBeInstanceOf(PlayerInfoUpdatePacket::class)
            ->and(array_keys(packetState($sent[0], 'players')))
                ->toBe([$alice->getUuid()->toString(), $bob->getUuid()->toString()])
            ->and($sent[1])->toBeInstanceOf(AddEntityPacket::class)
            ->and($sent[2])->toBeInstanceOf(AddEntityPacket::class);
    });

    it('does not send the online player list when nobody else is connected', function () {
        [$handler, $server, $session] = makeHandlerContext(new EventBus(fn () => null));

        $newPlayer = makePlayerMock('Steve');
        $session->shouldReceive('getPlayer')->andReturn($newPlayer);

        $server->shouldReceive('getPlayers')->andReturn([]);
        $server->shouldReceive('broadcastPacket')->twice();
        $server->shouldReceive('addPlayer')->once();

        $world = Mockery::mock(World::class);
        $world->shouldReceive('getEntities')->andReturn([]);
        $newPlayer->shouldReceive('getLocation')->andReturn(new Location($world, 0.0, 64.0, 0.0));

        $newPlayer->shouldReceive('sendPacket')->never();
        $session->shouldReceive('sendPacket')->once()->with(Mockery::type(CommandsPacket::class));

        $handler->handle($session, new PlayerLoadedPacket());
    });

    it('sends the world entities of the spawn location to the new player', function () {
        [$handler, $server, $session] = makeHandlerContext(new EventBus(fn () => null));

        $newPlayer = makePlayerMock('Steve');
        $session->shouldReceive('getPlayer')->andReturn($newPlayer);

        $worldEntity = Mockery::mock(Entity::class);

        $world = Mockery::mock(World::class);
        $world->shouldReceive('getEntities')->andReturn([$worldEntity]);
        $newPlayer->shouldReceive('getLocation')->andReturn(new Location($world, 0.0, 64.0, 0.0));

        $sent = [];
        $newPlayer->shouldReceive('sendPacket')->twice()->andReturnUsing(
            function (ClientboundPacket $packet) use (&$sent) {
                $sent[] = $packet;
            }
        );

        $server->shouldReceive('getPlayers')->andReturn([]);
        $server->shouldReceive('broadcastPacket')->twice();
        $server->shouldReceive('addPlayer')->once();
        $session->shouldReceive('sendPacket')->once()->with(Mockery::type(CommandsPacket::class));

        $handler->handle($session, new PlayerLoadedPacket());

        expect($sent)->toHaveCount(2)
            ->and($sent[0])->toBeInstanceOf(AddEntityPacket::class)
            ->and($sent[1])->toBeInstanceOf(SetEntityDataPacket::class);
    });

    it('stops right after dispatching the join event when a listener cancels it', function () {
        $eventBus = new EventBus(fn () => null);
        $eventBus->register(new class implements Listener {
            #[Subscribe]
            public function onJoin(PlayerJoinEvent $event): void
            {
                $event->setCancelled(true);
            }
        });

        [$handler, $server, $session] = makeHandlerContext($eventBus);

        $newPlayer = makePlayerMock('Steve');
        $session->shouldReceive('getPlayer')->andReturn($newPlayer);

        $server->shouldReceive('getPlayers')->never();
        $server->shouldReceive('broadcastPacket')->never();
        $server->shouldReceive('addPlayer')->never();
        $server->shouldReceive('getCommandManager')->never();
        $session->shouldReceive('sendPacket')->never();
        $newPlayer->shouldReceive('sendPacket')->never();

        $handler->handle($session, new PlayerLoadedPacket());
    });

    it('dispatches a PlayerJoinEvent carrying the joining player', function () {
        $eventBus = new EventBus(fn () => null);
        $captured = null;
        $eventBus->subscribe(PlayerJoinEvent::class, function (PlayerJoinEvent $event) use (&$captured) {
            $captured = $event;
        });

        [$handler, $server, $session] = makeHandlerContext($eventBus);

        $newPlayer = makePlayerMock('Steve');
        $session->shouldReceive('getPlayer')->andReturn($newPlayer);

        $server->shouldReceive('getPlayers')->andReturn([]);
        $server->shouldReceive('broadcastPacket')->twice();
        $server->shouldReceive('addPlayer')->once();

        $world = Mockery::mock(World::class);
        $world->shouldReceive('getEntities')->andReturn([]);
        $newPlayer->shouldReceive('getLocation')->andReturn(new Location($world, 0.0, 64.0, 0.0));

        $session->shouldReceive('sendPacket')->once();
        $newPlayer->shouldReceive('sendPacket')->never();

        $handler->handle($session, new PlayerLoadedPacket());

        expect($captured)->toBeInstanceOf(PlayerJoinEvent::class)
            ->and($captured->getPlayer())->toBe($newPlayer);
    });
});
