<?php

namespace App\Telegram\Handlers;

use SergiX44\Nutgram\Nutgram;

class UnsupportedMessageHandler
{
    public function __invoke(Nutgram $bot): void
    {
        $bot->sendMessage(__('bot.unsupported'));
    }
}
