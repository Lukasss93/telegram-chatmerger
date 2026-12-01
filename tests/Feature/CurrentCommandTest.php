<?php

function forwardFrom(int $userId, string $firstName, ?string $username, int $date): array
{
    return [
        'type' => 'user',
        'date' => $date,
        'sender_user' => ['id' => $userId, 'is_bot' => false, 'first_name' => $firstName, 'username' => $username],
    ];
}

it('says when the conversation is empty', function () {
    bot()->hearText('/current')
        ->reply()
        ->assertReplyText(__('bot.empty'));
});

it('shows messages in their original order, grouped by author', function () {
    // Forwarded out of order; the last two were sent in the same second.
    bot()->hearMessage(['message_id' => 1, 'text' => 'third', 'forward_origin' => forwardFrom(1, 'Anna', 'anna', 300)])->reply();
    bot()->hearMessage(['message_id' => 2, 'text' => 'first', 'forward_origin' => forwardFrom(2, 'Bruno', null, 100)])->reply();
    bot()->hearMessage(['message_id' => 3, 'text' => 'second', 'forward_origin' => forwardFrom(2, 'Bruno', null, 200)])->reply();
    bot()->hearMessage(['message_id' => 4, 'text' => 'fourth', 'forward_origin' => forwardFrom(1, 'Anna', 'anna', 400)])->reply();
    bot()->hearMessage(['message_id' => 5, 'text' => 'fifth', 'forward_origin' => forwardFrom(2, 'Bruno', null, 400)])->reply();

    bot()->hearText('/current')
        ->reply()
        ->assertReply('sendMessage', [
            'text' => implode("\n", [
                '🔸 <i>Bruno</i>: first',
                'second',
                '🔸 <a href="https://t.me/anna">Anna</a>: third',
                'fourth',
                '🔸 <i>Bruno</i>: fifth',
            ]),
            'parse_mode' => 'HTML',
            'link_preview_options' => ['is_disabled' => true],
        ]);
});

it('escapes HTML in names and text', function () {
    bot()->hearMessage(['text' => 'a < b & c', 'forward_origin' => forwardFrom(1, '<b>Eve</b> & co', null, 100)])->reply();

    bot()->hearText('/current')
        ->reply()
        ->assertReply('sendMessage', ['text' => '🔸 <i>&lt;b&gt;Eve&lt;/b&gt; &amp; co</i>: a &lt; b &amp; c']);
});

it('splits a long conversation over several messages', function () {
    foreach (range(1, 3) as $i) {
        bot()->hearMessage(['message_id' => $i, 'date' => $i, 'text' => str_repeat('x', 3000)])->reply();
    }

    bot()->hearText('/current')->reply();

    $texts = sentRequests('sendMessage')->pluck('text')->filter(fn (string $text) => str_contains($text, 'xxx'));

    expect($texts)->toHaveCount(3)
        ->each(fn ($text) => $text->toStartWith('🔸 ')->and(mb_strlen($text->value))->toBeLessThanOrEqual(4096));
});
