<?php

use App\Merger\Author;
use App\Merger\ConversationRenderer;
use App\Merger\MergedMessage;

function message(int $id, string $text, ?Author $author = null): MergedMessage
{
    return new MergedMessage($id, $id, $author ?? new Author('user:1', 'Anna'), $text);
}

it('renders nothing for an empty conversation', function () {
    expect(new ConversationRenderer()->render([]))->toBe([]);
});

it('repeats the author header when their run continues in a new message', function () {
    $chunks = new ConversationRenderer()->render([message(1, 'aaaa'), message(2, 'bbbb')], limit: 20);

    expect($chunks)->toBe(['🔸 <i>Anna</i>: aaaa', '🔸 <i>Anna</i>: bbbb']);
});

it('groups consecutive messages from the same author under one header', function () {
    $bruno = new Author('user:2', 'Bruno');

    $chunks = new ConversationRenderer()->render([message(1, 'one', $bruno), message(2, 'two', $bruno), message(3, 'three')], limit: 30);

    expect($chunks)->toBe([
        "🔸 <i>Bruno</i>: one\ntwo",
        '🔸 <i>Anna</i>: three',
    ]);
});

it('splits a long message at spaces', function () {
    $chunks = new ConversationRenderer()->render([message(1, 'lorem ipsum dolor sit amet')], limit: 30);

    expect($chunks)->toBe([
        '🔸 <i>Anna</i>: lorem ipsum',
        '🔸 <i>Anna</i>: dolor sit amet',
    ]);
});

it('never cuts an HTML entity in half', function () {
    $chunks = new ConversationRenderer()->render([message(1, str_repeat('&', 10))], limit: 30);

    expect(implode('', $chunks))->toContain('&amp;')
        ->and(collect($chunks)->every(fn (string $chunk) => preg_match('/&(?!amp;)/', $chunk) === 0))->toBeTrue()
        ->and(substr_count(implode('', $chunks), '&amp;'))->toBe(10);
});

it('keeps every message within the limit, counting UTF-16 units like Telegram', function () {
    $chunks = new ConversationRenderer()->render([message(1, str_repeat('😀', 50))], limit: 40);

    foreach ($chunks as $chunk) {
        expect(strlen(mb_convert_encoding($chunk, 'UTF-16LE', 'UTF-8')) / 2)->toBeLessThanOrEqual(40);
    }

    expect(mb_substr_count(implode('', $chunks), '😀'))->toBe(50);
});
