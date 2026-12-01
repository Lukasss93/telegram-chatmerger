<?php

use App\Merger\ConversationStore;

it('explains itself on /start', function () {
    bot()->hearText('/start')
        ->reply()
        ->assertReplyText(__('bot.start'));
});

it('deletes the conversation on /cancel', function () {
    bot()->hearText('hello')->reply();

    bot()->hearText('/cancel')
        ->reply()
        ->assertReplyText(__('bot.cancelled'));

    expect(app(ConversationStore::class)->all(USER_ID))->toBe([]);
});

it('publishes every command with its description', function () {
    bot()->registerMyCommands();

    $commands = sentRequests('setMyCommands')
        ->pluck('commands')
        ->flatMap(fn (string $json) => json_decode($json, true, flags: JSON_THROW_ON_ERROR));

    expect($commands->all())->toEqualCanonicalizing([
        ['command' => 'start', 'description' => __('bot.commands.start')],
        ['command' => 'current', 'description' => __('bot.commands.current')],
        ['command' => 'cancel', 'description' => __('bot.commands.cancel')],
    ]);
});
