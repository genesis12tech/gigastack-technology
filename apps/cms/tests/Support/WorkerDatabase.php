<?php

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\ParallelTesting;
use Illuminate\Support\Facades\Schema;

/**
 * In a parallel run Laravel gives each worker its own database only for tests that use a database trait.
 * The Database suite uses none (it changes the schema itself), so without this every worker shares one
 * database and one worker's migrate:fresh breaks another's test half-way. Each worker gets its own,
 * created fresh once per run. A run that is not parallel keeps the configured database.
 */
function useWorkerDatabase(): void
{
    static $created = [];

    $token = ParallelTesting::token();
    if (! $token) {
        return;
    }

    $connection = (string) config('database.default');
    $name = config("database.connections.{$connection}.database").'_schema_'.$token;

    if (! isset($created[$name])) {
        Schema::dropDatabaseIfExists($name);
        Schema::createDatabase($name);
        $created[$name] = true;
    }

    config(["database.connections.{$connection}.database" => $name]);
    DB::purge($connection);
}
