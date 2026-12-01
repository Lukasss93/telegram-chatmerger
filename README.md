# Chat Merger

A Telegram bot that turns a bunch of messages into one readable conversation. Send it text messages or forward them from any chat, then ask for `/current`: the bot answers with all of them in the order they were originally sent, grouped by who wrote them.

```
🔸 Anna Bianchi: are we still on for tonight?
see you at 8
🔸 News (Luca): Tonight's event is moved to 9 pm.
```

## Commands

| Command    | What it does                                   |
|------------|------------------------------------------------|
| `/start`   | Explains how to use the bot                    |
| `/current` | Shows the merged conversation                  |
| `/cancel`  | Deletes the conversation and starts a new one  |

Any text message is saved. Other messages (photos, stickers, …) get a "text only" reply. The bot works in private chats only and ignores groups.

## How it works

- **Authors.** A forwarded message is credited to its original author, as Telegram reports it in `forward_origin`:
  - a user, linked when they have a username
  - a user who hides their account (shown by name only)
  - an anonymous group admin
  - a channel, with the post's signature when there is one

  Messages you type yourself are credited to you.
- **Order.** Messages are sorted by when they were originally sent. Messages from the same second keep the order you sent them in.
- **Storage.** Each conversation is a Redis list under `conversation:{chat id}`. There is no SQL database. A conversation expires `CHATMERGER_TTL` seconds after its last saved message.
- **Long conversations.** If the output is longer than Telegram's 4096-character limit, `/current` sends it as several messages. It splits between messages when possible and never inside an HTML tag.

| Path | Role |
|------|------|
| `routes/telegram.php` | Bot handlers |
| `app/Telegram/` | Commands, message handlers, the private-chat middleware |
| `app/Merger/` | Author resolution, Redis store, HTML rendering |
| `lang/en/bot.php` | Every text the bot sends |

## Requirements

- PHP 8.4+ with the `redis` (phpredis) and `mbstring` extensions
- Redis

## Local development

Locally the bot uses long polling, so it needs no public URL. Use a separate test bot: Telegram refuses long polling for a bot that has a webhook set.

```bash
composer setup                      # install, create .env, generate APP_KEY
# in .env: set TELEGRAM_TOKEN (from @BotFather) and the REDIS_* connection
php artisan nutgram:run             # start the bot
```

Checks:

```bash
vendor/bin/pest                     # tests (need Redis: they use a random key prefix per test)
vendor/bin/pint                     # code style
vendor/bin/phpstan analyse          # static analysis (Larastan, level 8)
```

## Configuration

| Variable | Default | Meaning |
|----------|---------|---------|
| `TELEGRAM_TOKEN` | – | Bot token from @BotFather |
| `TELEGRAM_LOG_CHANNEL` | `null` | Laravel log channel for Nutgram's API logs |
| `CHATMERGER_TTL` | `604800` (7 days) | Seconds a conversation is kept after its last saved message |
| `REDIS_HOST`, `REDIS_PORT`, `REDIS_PASSWORD`, `REDIS_PREFIX` | Laravel defaults | Redis connection |

## Deploy

Telegram calls the bot through a webhook at `POST /hook`.

```bash
composer install --no-dev --optimize-autoloader
php artisan optimize
php artisan nutgram:hook:set https://<your-domain>/hook
php artisan nutgram:register-commands
```

With `APP_ENV=production`, Nutgram's safe mode is on:
- `nutgram:hook:set` registers a secret token derived from `APP_KEY`.
- The webhook rejects requests that don't carry that token.
- If you change `APP_KEY`, run `nutgram:hook:set` again.

`nutgram:register-commands` publishes the command list and descriptions shown in Telegram's command menu.

## License

Chat Merger is free software, released under the [GNU Affero General Public License v3.0](LICENSE). If you run a modified version as a public bot, the AGPL requires you to offer its source code to the bot's users.
