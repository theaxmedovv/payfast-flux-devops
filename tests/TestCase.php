<?php

namespace Tests;

use Illuminate\Foundation\Testing\TestCase as BaseTestCase;

abstract class TestCase extends BaseTestCase
{
    /**
     * To'g'ri Bearer token bilan so'rov yuboradigan test yordamchisi.
     */
    protected function api(): static
    {
        return $this->withToken((string) config('library.api_token'));
    }
}
