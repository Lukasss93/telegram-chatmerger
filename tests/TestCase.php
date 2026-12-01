<?php

namespace Tests;

use Illuminate\Foundation\Testing\TestCase as BaseTestCase;

abstract class TestCase extends BaseTestCase
{
    public function createApplication()
    {
        $app = parent::createApplication();

        // Tests use a real Redis: a random prefix keeps each test away from other tests' and the local bot's keys.
        $app['config']->set('database.redis.options.prefix', 'chatmerger-test:'.bin2hex(random_bytes(8)).':');

        return $app;
    }
}
