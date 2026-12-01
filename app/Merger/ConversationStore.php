<?php

namespace App\Merger;

use Illuminate\Container\Attributes\Config;
use Illuminate\Support\Facades\Redis;

/**
 * Each user's conversation is a Redis list of JSON entries.
 *
 * A list rather than one cached array: forwarding a batch makes Telegram deliver
 * many updates at once, and RPUSH appends atomically where a read-modify-write
 * of an array would drop messages.
 */
final readonly class ConversationStore
{
    public function __construct(
        #[Config('chatmerger.ttl')]
        private int $ttl,
    ) {}

    public function append(int $userId, MergedMessage $message): void
    {
        $key = $this->key($userId);
        $entry = json_encode($message->toArray(), JSON_THROW_ON_ERROR);

        Redis::transaction(function ($redis) use ($key, $entry) {
            $redis->rpush($key, $entry);
            $redis->expire($key, $this->ttl);
        });
    }

    /**
     * Messages in the order they were originally sent.
     *
     * @return list<MergedMessage>
     */
    public function all(int $userId): array
    {
        /** @var list<string> $entries */
        $entries = Redis::lrange($this->key($userId), 0, -1);

        $messages = array_map(
            fn (string $entry) => MergedMessage::fromArray(json_decode($entry, true, flags: JSON_THROW_ON_ERROR)),
            $entries,
        );

        usort($messages, fn (MergedMessage $a, MergedMessage $b) => [$a->date, $a->messageId] <=> [$b->date, $b->messageId]);

        return $messages;
    }

    public function clear(int $userId): void
    {
        Redis::del($this->key($userId));
    }

    public function key(int $userId): string
    {
        return "conversation:{$userId}";
    }
}
