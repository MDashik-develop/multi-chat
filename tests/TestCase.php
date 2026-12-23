<?php

namespace Tests;

use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use Illuminate\Support\Facades\Http;

abstract class TestCase extends BaseTestCase
{
    protected string $settingsKeyPath;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        Http::preventStrayRequests();
        config(['app.settings_key_path' => $this->settingsKeyPath = sys_get_temp_dir().'/multichat-test-'.uniqid('', true).'.key']);
    }

    protected function tearDown(): void
    {
        @unlink($this->settingsKeyPath);
        parent::tearDown();
    }
}
