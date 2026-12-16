<?php

namespace Tests;

use Illuminate\Contracts\Console\Kernel;
use RuntimeException;

trait CreatesApplication
{
    public function createApplication()
    {
        $app = require __DIR__ . '/../bootstrap/app.php';

        $app->make(Kernel::class)->bootstrap();

        // RefreshDatabase wipes its database. Stop before that can ever be a
        // real one, e.g. when a cached config hides phpunit.xml's settings.
        $connection = $app['config']['database.connections.' . $app['config']['database.default']];

        if ($connection['driver'] !== 'sqlite' || $connection['database'] !== ':memory:') {
            throw new RuntimeException('Tests must run on in-memory SQLite. Run `php artisan config:clear`.');
        }

        return $app;
    }
}
