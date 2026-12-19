<?php

namespace Tests;

use Illuminate\Foundation\Testing\TestCase as BaseTestCase;

abstract class TestCase extends BaseTestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        // The tests write nothing in storage/logs/refresh.log: that file is for the real runs.
        config(['logging.channels.refresh' => config('logging.channels.null')]);
    }
}
