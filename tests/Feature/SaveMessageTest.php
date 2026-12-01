<?php

use App\Merger\Author;
use App\Merger\ConversationStore;
use Illuminate\Support\Facades\Redis;
use SergiX44\Nutgram\Telegram\Properties\ChatType;
use SergiX44\Nutgram\Telegram\Types\Chat\Chat;

it('saves a text message and confirms it', function () {
    bot()->hearMessage(['message_id' => 7, 'date' => 1000, 'text' => 'hello'])
        ->reply()
        ->assertReply('sendMessage', [
            'text' => __('bot.saved'),
            'parse_mode' => 'HTML',
            'reply_parameters' => ['message_id' => 7],
        ]);

    $saved = app(ConversationStore::class)->all(USER_ID);

    expect($saved)->toHaveCount(1)
        ->and($saved[0]->messageId)->toBe(7)
        ->and($saved[0]->date)->toBe(1000)
        ->and($saved[0]->text)->toBe('hello')
        ->and($saved[0]->author)->toEqual(new Author('user:'.USER_ID, 'Mario Rossi', 'mariorossi'));
});

it('credits a forwarded message to its original author', function (array $origin, Author $author) {
    bot()->hearMessage(['message_id' => 8, 'date' => 5000, 'text' => 'forwarded', 'forward_origin' => $origin])
        ->reply()
        ->assertReplyText(__('bot.saved'));

    $saved = app(ConversationStore::class)->all(USER_ID);

    expect($saved)->toHaveCount(1)
        ->and($saved[0]->author)->toEqual($author)
        ->and($saved[0]->date)->toBe(100);
})->with([
    'user' => [
        ['type' => 'user', 'date' => 100, 'sender_user' => ['id' => 1, 'is_bot' => false, 'first_name' => 'Anna', 'last_name' => 'Bianchi', 'username' => 'anna']],
        new Author('user:1', 'Anna Bianchi', 'anna'),
    ],
    'user who hides their account' => [
        ['type' => 'hidden_user', 'date' => 100, 'sender_user_name' => 'Ghost'],
        new Author('hidden:Ghost', 'Ghost'),
    ],
    'anonymous group admin' => [
        ['type' => 'chat', 'date' => 100, 'sender_chat' => ['id' => -1001, 'type' => 'supergroup', 'title' => 'Group']],
        new Author('chat:-1001:', 'Group'),
    ],
    'signed channel post' => [
        ['type' => 'channel', 'date' => 100, 'message_id' => 5, 'author_signature' => 'Luca', 'chat' => ['id' => -1002, 'type' => 'channel', 'title' => 'News', 'username' => 'news']],
        new Author('chat:-1002:Luca', 'News (Luca)', 'news'),
    ],
]);

it('expires the conversation after the configured time', function () {
    bot()->hearText('hello')->reply();

    $ttl = Redis::ttl(app(ConversationStore::class)->key(USER_ID));

    expect($ttl)->toBeGreaterThan(0)->toBeLessThanOrEqual(config('chatmerger.ttl'));
});

it('rejects messages that are not text', function () {
    bot()->hearMessage(['photo' => [['file_id' => 'a', 'file_unique_id' => 'b', 'width' => 1, 'height' => 1]]])
        ->reply()
        ->assertReplyText(__('bot.unsupported'));

    expect(app(ConversationStore::class)->all(USER_ID))->toBe([]);
});

it('ignores group chats', function () {
    bot()->setCommonChat(Chat::make(-100, ChatType::GROUP, title: 'Some group'))
        ->hearText('hello')
        ->reply()
        ->assertNoReply();

    expect(app(ConversationStore::class)->all(USER_ID))->toBe([])
        ->and(app(ConversationStore::class)->all(-100))->toBe([]);
});
