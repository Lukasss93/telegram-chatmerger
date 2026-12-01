<?php

it('handles updates posted to the webhook', function () {
    bot()->hearText('/start');

    $this->post('/hook')->assertOk();

    bot()->assertReplyText(__('bot.start'));
});
