<?php

declare(strict_types=1);

namespace Tests;

use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use Saloon\Config;

abstract class TestCase extends BaseTestCase
{
    /**
     * Every Saloon request in a test must be answered by a MockClient, so no test ever
     * calls DataCite or Microsoft Graph.
     */
    #[\Override]
    protected function setUp(): void
    {
        parent::setUp();

        Config::preventStrayRequests();
    }
}
