<?php

use GuzzleHttp\Psr7\Request;
use Illuminate\Support\Collection;
use SergiX44\Nutgram\Telegram\Properties\ChatType;
use SergiX44\Nutgram\Telegram\Types\Chat\Chat;
use SergiX44\Nutgram\Telegram\Types\User\User;
use SergiX44\Nutgram\Testing\FakeNutgram;
use Tests\TestCase;

const USER_ID = 4242;

pest()->extend(TestCase::class)->in('Feature', 'Unit');

// Every fake update comes from the same user, in their private chat with the bot.
pest()->beforeEach(function () {
    bot()
        ->setCommonUser(User::make(USER_ID, false, 'Mario', 'Rossi', 'mariorossi'))
        ->setCommonChat(Chat::make(USER_ID, ChatType::PRIVATE, first_name: 'Mario'));
})->in('Feature');

function bot(): FakeNutgram
{
    return app(FakeNutgram::class);
}

/**
 * Parameters of every call the bot made to a Bot API method, in order.
 *
 * @return Collection<int, array<string, mixed>>
 */
function sentRequests(string $method): Collection
{
    return collect(bot()->getRequestHistory())
        ->map(fn (array $call): Request => array_values($call)[0])
        ->filter(fn (Request $request) => $request->getUri()->getPath() === $method)
        ->map(fn (Request $request) => FakeNutgram::getActualData($request))
        ->values();
}
