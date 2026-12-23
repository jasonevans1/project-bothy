<?php

namespace Tests;

use App\Support\SafeFetch;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use Illuminate\Support\Facades\Http;

abstract class TestCase extends BaseTestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();

        // No test reaches the network. DNS happens before Guzzle and SafeFetch swallows
        // StrayRequestException, so every hostname also resolves to nothing by default.
        Http::preventStrayRequests();
        $this->app->instance(SafeFetch::class, new SafeFetch(fn (string $host): array => []));
    }
}
