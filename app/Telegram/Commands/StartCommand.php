<?php

namespace App\Telegram\Commands;

use SergiX44\Nutgram\Handlers\Type\Command\Command;
use SergiX44\Nutgram\Nutgram;

class StartCommand implements Command
{
    public function description(): string
    {
        return __('bot.commands.start');
    }

    public function __invoke(Nutgram $bot): void
    {
        $bot->sendMessage(__('bot.start'));
    }
}
