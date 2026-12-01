<?php

/** @var Nutgram $bot */

use App\Telegram\Commands\CancelCommand;
use App\Telegram\Commands\CurrentCommand;
use App\Telegram\Commands\StartCommand;
use App\Telegram\Handlers\SaveTextHandler;
use App\Telegram\Handlers\UnsupportedMessageHandler;
use App\Telegram\Middleware\PrivateChatOnly;
use SergiX44\Nutgram\Nutgram;
use SergiX44\Nutgram\Telegram\Exceptions\TelegramException;
use SergiX44\Nutgram\Telegram\Properties\MessageType;

$bot->middleware(PrivateChatOnly::class);

$bot->onCommand('start', StartCommand::class);
$bot->onCommand('current', CurrentCommand::class);
$bot->onCommand('cancel', CancelCommand::class);

// Nutgram tries commands first, then message-type handlers, and calls onMessage only when nothing else matched.
$bot->onMessageType(MessageType::TEXT, SaveTextHandler::class);
$bot->onMessage(UnsupportedMessageHandler::class);

$bot->onException(fn (Nutgram $bot, Throwable $e) => report($e));
$bot->onApiError(fn (Nutgram $bot, TelegramException $e) => report($e));
