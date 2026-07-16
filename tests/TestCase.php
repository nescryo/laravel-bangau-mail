<?php

namespace Bangau\LaravelMail\Tests;

use Bangau\LaravelMail\BangauServiceProvider;
use Orchestra\Testbench\TestCase as Orchestra;

abstract class TestCase extends Orchestra
{
    protected function getPackageProviders($app): array
    {
        return [BangauServiceProvider::class];
    }
}
