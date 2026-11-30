<?php

declare(strict_types=1);

namespace SnapMine\Registry;

use SnapMine\Codec\Codec;
use SnapMine\Codec\CodecProvider;
use SnapMine\Codec\Field;
use SnapMine\Codec\RecordCodec;

final class ChatType implements CodecProvider
{
    public const CHAT = 'minecraft:chat';
    public const EMOTE_COMMAND = 'minecraft:emote_command';
    public const MSG_COMMAND_INCOMING = 'minecraft:msg_command_incoming';
    public const MSG_COMMAND_OUTGOING = 'minecraft:msg_command_outgoing';
    public const SAY_COMMAND = 'minecraft:say_command';
    public const TEAM_MSG_COMMAND_INCOMING = 'minecraft:team_msg_command_incoming';
    public const TEAM_MSG_COMMAND_OUTGOING = 'minecraft:team_msg_command_outgoing';
    public function __construct(
        private readonly ChatData $chat,
        private readonly ChatData $narration,
    ) {
    }

    /** @return Codec<self> */
    public static function codec(): Codec
    {
        static $codec;

        return $codec ??= RecordCodec::of(
            self::class,
            Field::required('chat', ChatData::codec(), fn (self $c) => $c->chat),
            Field::required('narration', ChatData::codec(), fn (self $c) => $c->narration),
        );
    }

    public function getChat(): ChatData
    {
        return $this->chat;
    }

    public function getNarration(): ChatData
    {
        return $this->narration;
    }
}
