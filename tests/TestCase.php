<?php

namespace Tests;

use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use RuntimeException;

abstract class TestCase extends BaseTestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        if (! app()->environment('testing')) {
            throw new RuntimeException('Tests must run with APP_ENV=testing.');
        }

        $connection = (string) config('database.default');
        $database = (string) config("database.connections.{$connection}.database");
        $host = (string) config("database.connections.{$connection}.host");

        if (! str_ends_with($database, '_test') || ! in_array($host, ['127.0.0.1', 'localhost'], true)) {
            throw new RuntimeException("Refusing destructive test database: {$connection}@{$host}/{$database}");
        }
    }
}
