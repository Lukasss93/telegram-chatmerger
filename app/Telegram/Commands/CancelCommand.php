<?php

namespace App\Telegram\Commands;

use App\Merger\ConversationStore;
use LogicException;
use SergiX44\Nutgram\Handlers\Type\Command\Command;
use SergiX44\Nutgram\Nutgram;

class CancelCommand implements Command
{
    public function description(): string
    {
        return __('bot.commands.cancel');
    }

    public function __invoke(Nutgram $bot, ConversationStore $store): void
    {
        $store->clear($bot->chatId() ?? throw new LogicException('Commands always come with a chat.'));

        $bot->sendMessage(__('bot.cancelled'));
    }
}
