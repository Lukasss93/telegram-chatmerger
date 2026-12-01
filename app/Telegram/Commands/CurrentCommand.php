<?php

namespace App\Telegram\Commands;

use App\Merger\ConversationRenderer;
use App\Merger\ConversationStore;
use LogicException;
use SergiX44\Nutgram\Handlers\Type\Command\Command;
use SergiX44\Nutgram\Nutgram;
use SergiX44\Nutgram\Telegram\Properties\ParseMode;
use SergiX44\Nutgram\Telegram\Types\Message\LinkPreviewOptions;

class CurrentCommand implements Command
{
    public function description(): string
    {
        return __('bot.commands.current');
    }

    public function __invoke(Nutgram $bot, ConversationStore $store, ConversationRenderer $renderer): void
    {
        $chatId = $bot->chatId() ?? throw new LogicException('Commands always come with a chat.');

        $chunks = $renderer->render($store->all($chatId));

        if ($chunks === []) {
            $bot->sendMessage(__('bot.empty'));

            return;
        }

        foreach ($chunks as $chunk) {
            $bot->sendMessage(
                text: $chunk,
                parse_mode: ParseMode::HTML,
                link_preview_options: new LinkPreviewOptions(is_disabled: true),
            );
        }
    }
}
