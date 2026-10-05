<?php

namespace Tests;

use Illuminate\Foundation\Testing\TestCase as BaseTestCase;

abstract class TestCase extends BaseTestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        // Sessions in tests use the cache-backed `apc` session driver (phpunit.xml) over an in-memory
        // array store. Unlike the `array` driver they really persist between requests (cookie ->
        // handler), and unlike `file` they expire on the test clock, so travel() works.
        config(['cache.stores.apc' => ['driver' => 'array', 'serialize' => true]]);
    }
}
