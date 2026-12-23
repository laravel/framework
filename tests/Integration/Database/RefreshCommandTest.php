<?php

namespace Illuminate\Tests\Integration\Database;

use Illuminate\Support\Facades\DB;
use Orchestra\Testbench\TestCase;

final class RefreshCommandTest extends TestCase
{
    public function testRefreshWithoutRealpath(): void
    {
        $this->app->setBasePath(__DIR__);

        $options = [
            '--path' => 'Fixtures/',
        ];

        $this->migrateRefreshWith($options);
    }

    public function testRefreshWithRealpath(): void
    {
        $options = [
            '--path' => realpath(__DIR__.'/Fixtures/'),
            '--realpath' => true,
        ];

        $this->migrateRefreshWith($options);
    }

    private function migrateRefreshWith(array $options): void
    {
        if ($this->app['config']->get('database.default') !== 'testing') {
            $this->artisan('db:wipe', ['--drop-views' => true]);
        }

        $this->beforeApplicationDestroyed(function () use ($options): void {
            $this->artisan('migrate:rollback', $options);
        });

        $this->artisan('migrate:refresh', $options);
        DB::table('members')->insert(['name' => 'foo', 'email' => 'foo@bar', 'password' => 'secret']);
        $this->assertEquals(1, DB::table('members')->count());

        $this->artisan('migrate:refresh', $options);
        $this->assertEquals(0, DB::table('members')->count());
    }
}
