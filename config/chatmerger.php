<?php

return [
    // Seconds a conversation is kept after its last saved message.
    'ttl' => (int) env('CHATMERGER_TTL', 60 * 60 * 24 * 7),
];
