<?php

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/*
| Feature, Contract and Browser tests boot the application and run against MySQL 8.4 locally,
| and against MySQL 8.4 and the pinned MariaDB in CI (NFR-12).
*/

pest()->extend(TestCase::class)
    ->use(RefreshDatabase::class)
    ->in('Feature', 'Contract', 'Browser');
