<?php

namespace Tests;

use Illuminate\Foundation\Testing\TestCase as BaseTestCase;

abstract class TestCase extends BaseTestCase
{
    use CreatesApplication;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();

        // Application tests must never send notifications to real providers
        // using credentials from the developer's local .env file.
        config([
            'services.telegram.bot_token' => null,
            'services.telegram.chat_id' => null,
        ]);
    }
}
