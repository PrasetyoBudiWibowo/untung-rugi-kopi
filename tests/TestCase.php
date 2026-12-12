<?php

namespace Tests;

use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use RuntimeException;

abstract class TestCase extends BaseTestCase
{
    public function createApplication()
    {
        $app = parent::createApplication();

        $connection = $app['config']->get('database.default');
        $database = (string) $app['config']->get("database.connections.{$connection}.database");

        if (! str_ends_with($database, '_test')) {
            throw new RuntimeException(
                "Test dihentikan: database '{$database}' bukan database test (nama harus berakhiran _test)."
            );
        }

        return $app;
    }

    protected function testCode(string $prefix): string
    {
        static $sequence = 0;
        $sequence++;

        return sprintf('%s-TEST-%04d', $prefix, $sequence);
    }
}
