<?php

namespace App\Telegram\Middleware;

use SergiX44\Nutgram\Nutgram;

/**
 * Conversations are stored per private chat, so updates from groups and channels are ignored.
 */
class PrivateChatOnly
{
    public function __invoke(Nutgram $bot, callable $next): void
    {
        if ($bot->chat()?->isPrivate()) {
            $next($bot);
        }
    }
}
