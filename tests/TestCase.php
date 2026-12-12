<?php

namespace Tests;

use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;

abstract class TestCase extends BaseTestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        Artisan::call('migrate:fresh', ['--database' => 'mariadb', '--force' => true]);
        Artisan::call('migrate:fresh', [
            '--database' => 'private',
            '--path' => 'database/migrations/private',
            '--force' => true,
        ]);

        DB::connection('mariadb')->beginTransaction();
        DB::connection('private')->beginTransaction();
    }

    protected function tearDown(): void
    {
        DB::connection('mariadb')->rollBack();
        DB::connection('private')->rollBack();

        parent::tearDown();
    }
}
