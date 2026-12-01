<?php

namespace App\Merger;

use SergiX44\Nutgram\Telegram\Types\Message\Message;
use SergiX44\Nutgram\Telegram\Types\Message\MessageOriginChannel;
use SergiX44\Nutgram\Telegram\Types\Message\MessageOriginChat;
use SergiX44\Nutgram\Telegram\Types\Message\MessageOriginHiddenUser;
use SergiX44\Nutgram\Telegram\Types\Message\MessageOriginUser;

/**
 * @phpstan-type MergedMessageArray array{message_id: int, date: int, author: array{key: string, name: string, username: ?string}, text: string}
 */
final readonly class MergedMessage
{
    /**
     * @param  int  $messageId  Id of the message in the chat with the bot: orders messages sent in the same second.
     * @param  int  $date  Unix time the original message was sent, not when it was forwarded.
     */
    public function __construct(
        public int $messageId,
        public int $date,
        public Author $author,
        public string $text,
    ) {}

    public static function fromMessage(Message $message): self
    {
        $origin = $message->forward_origin;

        [$author, $date] = match (true) {
            $origin === null => [$message->from === null ? Author::unknown() : Author::fromUser($message->from), $message->date],
            $origin instanceof MessageOriginUser => [Author::fromUser($origin->sender_user), $origin->date],
            $origin instanceof MessageOriginHiddenUser => [Author::hiddenUser($origin->sender_user_name), $origin->date],
            $origin instanceof MessageOriginChat => [Author::fromChat($origin->sender_chat, $origin->author_signature), $origin->date],
            $origin instanceof MessageOriginChannel => [Author::fromChat($origin->chat, $origin->author_signature), $origin->date],
            // An origin type added to the Bot API after this code was written.
            default => [Author::unknown(), $message->date],
        };

        return new self(
            messageId: $message->message_id,
            date: $date,
            author: $author,
            text: $message->text ?? '',
        );
    }

    /**
     * @return MergedMessageArray
     */
    public function toArray(): array
    {
        return [
            'message_id' => $this->messageId,
            'date' => $this->date,
            'author' => [
                'key' => $this->author->key,
                'name' => $this->author->name,
                'username' => $this->author->username,
            ],
            'text' => $this->text,
        ];
    }

    /**
     * @param  MergedMessageArray  $data
     */
    public static function fromArray(array $data): self
    {
        return new self(
            messageId: $data['message_id'],
            date: $data['date'],
            author: new Author($data['author']['key'], $data['author']['name'], $data['author']['username']),
            text: $data['text'],
        );
    }
}
