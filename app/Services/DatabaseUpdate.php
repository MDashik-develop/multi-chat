<?php

namespace App\Services;

use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Cache;

/** Lets an admin finish an update from the browser, for hosts where a terminal is hard to use. */
class DatabaseUpdate
{
    public function isPending(): bool
    {
        $migrator = app('migrator');
        $files = array_keys($migrator->getMigrationFiles(database_path('migrations')));

        return array_diff($files, $migrator->getRepository()->getRan()) !== [];
    }

    public function run(): void
    {
        Cache::lock('database-update', 300)->get(fn () => Artisan::call('migrate', ['--force' => true]));
    }
}
