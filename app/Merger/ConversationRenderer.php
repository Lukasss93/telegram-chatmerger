<?php

namespace App\Merger;

use SergiX44\Nutgram\Telegram\Limits;

final readonly class ConversationRenderer
{
    /**
     * Renders the conversation as Telegram HTML, split into messages that fit Telegram's length limit.
     *
     * @param  list<MergedMessage>  $messages
     * @return list<string>
     */
    public function render(array $messages, int $limit = Limits::TEXT_LENGTH): array
    {
        $chunks = [];
        $current = '';
        $previousKey = null;

        foreach ($messages as $message) {
            $header = $this->header($message->author);
            $startsGroup = $message->author->key !== $previousKey;
            $previousKey = $message->author->key;

            foreach ($this->split($message->text, $limit - $this->length($header)) as $index => $piece) {
                $line = $startsGroup && $index === 0 ? $header.$piece : $piece;

                if ($current !== '' && $this->length("{$current}\n{$line}") <= $limit) {
                    $current .= "\n{$line}";

                    continue;
                }

                if ($current !== '') {
                    $chunks[] = $current;
                }

                // A message that starts in the middle of an author's run repeats the author's header.
                $current = $header.$piece;
            }
        }

        if ($current !== '') {
            $chunks[] = $current;
        }

        return $chunks;
    }

    private function header(Author $author): string
    {
        $name = $author->username === null
            ? '<i>'.e($author->name).'</i>'
            : '<a href="https://t.me/'.e($author->username).'">'.e($author->name).'</a>';

        return "🔸 {$name}: ";
    }

    /**
     * Splits the raw text before escaping it, so no HTML entity is cut in half.
     *
     * @return list<string> escaped pieces, each at most $capacity long
     */
    private function split(string $text, int $capacity): array
    {
        $pieces = [];

        do {
            $length = mb_strlen($text);
            $take = $this->longestFittingPrefix($text, min($length, $capacity), $capacity);
            $cut = $take;
            $skip = 0;

            if ($take < $length) {
                $head = mb_substr($text, 0, $take);
                $space = max((int) mb_strrpos($head, ' '), (int) mb_strrpos($head, "\n"));

                if ($space > intdiv($take, 2)) {
                    $cut = $space;
                    $skip = 1;
                }
            }

            $pieces[] = e(mb_substr($text, 0, $cut));
            $text = mb_substr($text, $cut + $skip);
        } while ($text !== '');

        return $pieces;
    }

    /**
     * Number of characters (at least one) whose escaped form fits $capacity, found by binary search:
     * escaping makes a character from 1 unit (a letter) up to 6 (an apostrophe) long.
     */
    private function longestFittingPrefix(string $text, int $max, int $capacity): int
    {
        $low = 1;
        $high = max(1, $max);

        while ($low < $high) {
            $middle = intdiv($low + $high + 1, 2);

            if ($this->length(e(mb_substr($text, 0, $middle))) <= $capacity) {
                $low = $middle;
            } else {
                $high = $middle - 1;
            }
        }

        return $low;
    }

    /**
     * Length in UTF-16 code units, as Telegram counts it. Tags and entities only add to
     * the HTML source, so this is never shorter than the text Telegram measures.
     */
    private function length(string $html): int
    {
        return intdiv(strlen(mb_convert_encoding($html, 'UTF-16LE', 'UTF-8')), 2);
    }
}
