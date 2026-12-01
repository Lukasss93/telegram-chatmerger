<?php

namespace App\Telegram\Handlers;

use App\Merger\ConversationStore;
use App\Merger\MergedMessage;
use LogicException;
use SergiX44\Nutgram\Nutgram;
use SergiX44\Nutgram\Telegram\Properties\ParseMode;
use SergiX44\Nutgram\Telegram\Types\Message\ReplyParameters;

class SaveTextHandler
{
    public function __invoke(Nutgram $bot, ConversationStore $store): void
    {
        $message = $bot->message() ?? throw new LogicException('SaveTextHandler is registered for text messages only.');

        $store->append($message->chat->id, MergedMessage::fromMessage($message));

        $bot->sendMessage(
            text: __('bot.saved'),
            parse_mode: ParseMode::HTML,
            reply_parameters: new ReplyParameters(message_id: $message->message_id),
        );
    }
}
