<?php

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

require_once __DIR__.'/Support/Fixtures.php';
require_once __DIR__.'/Support/LiveSite.php';
require_once __DIR__.'/Support/Media.php';
require_once __DIR__.'/Support/Leads.php';
require_once __DIR__.'/Support/WorkerDatabase.php';
require_once __DIR__.'/Support/Settings.php';
require_once __DIR__.'/Support/Api.php';
require_once __DIR__.'/Support/Contract.php';

/*
| Feature, Contract and Browser tests boot the application and run against MySQL 8.4 locally,
| and against MySQL 8.4 and the pinned MariaDB in CI (NFR-12).
*/

pest()->extend(TestCase::class)
    ->use(RefreshDatabase::class)
    ->in('Feature', 'Contract', 'Browser');

/*
| Database tests change the schema itself (migrations down and up). DDL commits implicitly in MySQL
| and MariaDB, so they cannot run inside RefreshDatabase's transaction; each leaves the schema migrated.
*/
pest()->extend(TestCase::class)->beforeEach(fn () => useWorkerDatabase())->in('Database');
