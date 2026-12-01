<?php

namespace SnapMine\Manager;

use Random\RandomException;
use SnapMine\Network\Packet\Clientbound\Play\KeepAlivePacket;
use SnapMine\Server;

class KeepAliveManager
{
    private const INTERVAL = 15 * 20;
    private const TIMEOUT  = 30 * 20;

    public function tick(Server $server, int $tick): void
    {
        foreach ($server->getPlayers() as $player) {
            if ($player->lastKeepAliveId !== null
                && $tick - $player->lastKeepAliveSentTick > self::TIMEOUT) {
                $player->kick("Timed out");
                continue;
            }

            // Don't send another keep alive while still waiting for the
            // response to the previous one, otherwise lastKeepAliveSentTick
            // is refreshed on every resend and the timeout can never fire.
            if ($player->lastKeepAliveId === null
                && $tick - $player->lastKeepAliveSentTick >= self::INTERVAL) {
                try {
                    $id = random_int(1, PHP_INT_MAX);
                    $player->sendPacket(new KeepAlivePacket($id));
                    $player->lastKeepAliveId = $id;
                    $player->lastKeepAliveSentTick = $tick;
                } catch (RandomException $e) {
                    // TODO: Log this error
                }
            }
        }
    }
}