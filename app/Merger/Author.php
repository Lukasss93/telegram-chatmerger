<?php

namespace App\Merger;

use SergiX44\Nutgram\Telegram\Types\Chat\Chat;
use SergiX44\Nutgram\Telegram\Types\User\User;

final readonly class Author
{
    /**
     * @param  string  $key  Groups consecutive messages: two messages with the same key are shown under one header.
     */
    public function __construct(
        public string $key,
        public string $name,
        public ?string $username = null,
    ) {}

    public static function fromUser(User $user): self
    {
        return new self(
            key: "user:{$user->id}",
            name: trim("{$user->first_name} {$user->last_name}"),
            username: $user->username,
        );
    }

    /**
     * A group or channel. Posts signed by different admins are kept apart.
     */
    public static function fromChat(Chat $chat, ?string $signature): self
    {
        $title = $chat->title ?? __('bot.unknown_author');

        return new self(
            key: "chat:{$chat->id}:{$signature}",
            name: $signature === null ? $title : "{$title} ({$signature})",
            username: $chat->username,
        );
    }

    /**
     * A user who hides their account in forwards: Telegram only gives their name.
     */
    public static function hiddenUser(string $name): self
    {
        return new self(key: "hidden:{$name}", name: $name);
    }

    public static function unknown(): self
    {
        return new self(key: 'unknown', name: __('bot.unknown_author'));
    }
}
