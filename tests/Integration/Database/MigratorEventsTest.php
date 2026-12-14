<?php

namespace Illuminate\Tests\Integration\Database;

use Illuminate\Database\Events\MigrationEnded;
use Illuminate\Database\Events\MigrationFailed;
use Illuminate\Database\Events\MigrationsEnded;
use Illuminate\Database\Events\MigrationSkipped;
use Illuminate\Database\Events\MigrationsStarted;
use Illuminate\Database\Events\MigrationStarted;
use Illuminate\Database\Events\NoPendingMigrations;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Event;
use Orchestra\Testbench\TestCase;
use RuntimeException;

class MigratorEventsTest extends TestCase
{
    protected function migrateOptions(): array
    {
        return [
            '--path' => realpath(__DIR__.'/Fixtures/'),
            '--realpath' => true,
        ];
    }

    public function testMigrationEventsAreFired()
    {
        Event::fake();

        $this->artisan('migrate', $this->migrateOptions());
        $this->artisan('migrate:rollback', $this->migrateOptions());

        Event::assertDispatched(MigrationsStarted::class, 2);
        Event::assertDispatched(MigrationsEnded::class, 2);
        Event::assertDispatched(MigrationStarted::class, 2);
        Event::assertDispatched(MigrationEnded::class, 2);
        Event::assertDispatched(MigrationSkipped::class, 1);
    }

    public function testMigrationEventsContainTheOptionsAndPretendFalse()
    {
        Event::fake();

        $this->artisan('migrate', $this->migrateOptions());
        $this->artisan('migrate:rollback', $this->migrateOptions());

        Event::assertDispatched(MigrationsStarted::class, function ($event): bool {
            return $event->method === 'up'
                && is_array($event->options)
                && isset($event->options['pretend'])
                && $event->options['pretend'] === false;
        });
        Event::assertDispatched(MigrationsStarted::class, function ($event): bool {
            return $event->method === 'down'
                && is_array($event->options)
                && isset($event->options['pretend'])
                && $event->options['pretend'] === false;
        });
        Event::assertDispatched(MigrationsEnded::class, function ($event): bool {
            return $event->method === 'up'
                && is_array($event->options)
                && isset($event->options['pretend'])
                && $event->options['pretend'] === false;
        });
        Event::assertDispatched(MigrationsEnded::class, function ($event): bool {
            return $event->method === 'down'
                && is_array($event->options)
                && isset($event->options['pretend'])
                && $event->options['pretend'] === false;
        });
    }

    public function testMigrationEventsContainTheOptionsAndPretendTrue()
    {
        Event::fake();

        $this->artisan('migrate', $this->migrateOptions() + ['--pretend' => true]);
        $this->artisan('migrate:rollback', $this->migrateOptions()); // doesn't support pretend

        Event::assertDispatched(MigrationsStarted::class, function ($event): bool {
            return $event->method === 'up'
                && is_array($event->options)
                && isset($event->options['pretend'])
                && $event->options['pretend'] === true;
        });

        Event::assertDispatched(MigrationsEnded::class, function ($event): bool {
            return $event->method === 'up'
                && is_array($event->options)
                && isset($event->options['pretend'])
                && $event->options['pretend'] === true;
        });
    }

    public function testMigrationEventsContainTheMigrationAndMethod()
    {
        Event::fake();

        $this->artisan('migrate', $this->migrateOptions());
        $this->artisan('migrate:rollback', $this->migrateOptions());

        Event::assertDispatched(MigrationsStarted::class, function ($event): bool {
            return $event->method === 'up';
        });
        Event::assertDispatched(MigrationsStarted::class, function ($event): bool {
            return $event->method === 'down';
        });
        Event::assertDispatched(MigrationsEnded::class, function ($event): bool {
            return $event->method === 'up';
        });
        Event::assertDispatched(MigrationsEnded::class, function ($event): bool {
            return $event->method === 'down';
        });

        Event::assertDispatched(MigrationStarted::class, function ($event): bool {
            return $event->method === 'up'
                && $event->migration instanceof Migration
                && $event->name === '2014_10_12_000000_create_members_table';
        });
        Event::assertDispatched(MigrationStarted::class, function ($event): bool {
            return $event->method === 'down'
                && $event->migration instanceof Migration
                && $event->name === '2014_10_12_000000_create_members_table';
        });
        Event::assertDispatched(MigrationEnded::class, function ($event): bool {
            return $event->method === 'up'
                && $event->migration instanceof Migration
                && $event->name === '2014_10_12_000000_create_members_table';
        });
        Event::assertDispatched(MigrationEnded::class, function ($event): bool {
            return $event->method === 'down'
                && $event->migration instanceof Migration
                && $event->name === '2014_10_12_000000_create_members_table';
        });
    }

    public function testMigrationEndedEventContainsTheDuration()
    {
        Event::fake();

        $this->artisan('migrate', $this->migrateOptions());
        $this->artisan('migrate:rollback', $this->migrateOptions());

        Event::assertDispatched(MigrationEnded::class, function ($event): bool {
            return $event->method === 'up'
                && is_float($event->duration)
                && $event->duration >= 0;
        });
        Event::assertDispatched(MigrationEnded::class, function ($event): bool {
            return $event->method === 'down'
                && is_float($event->duration)
                && $event->duration >= 0;
        });
    }

    public function testMigrationsEndedEventContainsTheDuration()
    {
        Event::fake();

        $this->artisan('migrate', $this->migrateOptions());
        $this->artisan('migrate:rollback', $this->migrateOptions());

        Event::assertDispatched(MigrationsEnded::class, function ($event): bool {
            return $event->method === 'up'
                && is_float($event->duration)
                && $event->duration >= 0;
        });
        Event::assertDispatched(MigrationsEnded::class, function ($event): bool {
            return $event->method === 'down'
                && is_float($event->duration)
                && $event->duration >= 0;
        });
    }

    public function testTheNoMigrationEventIsFiredWhenNothingToMigrate()
    {
        Event::fake();

        $this->artisan('migrate');
        $this->artisan('migrate:rollback');

        Event::assertDispatched(NoPendingMigrations::class, function ($event): bool {
            return $event->method === 'up';
        });
        Event::assertDispatched(NoPendingMigrations::class, function ($event): bool {
            return $event->method === 'down';
        });
    }

    public function testMigrationSkippedEventIsFired()
    {
        Event::fake();

        $this->artisan('migrate', [
            '--path' => realpath(__DIR__.'/Fixtures/2014_10_13_000000_skipped_migration.php'),
            '--realpath' => true,
        ]);

        Event::assertDispatched(MigrationSkipped::class, function ($event): bool {
            return $event->migrationName === '2014_10_13_000000_skipped_migration';
        });
    }

    public function testMigrationFailedEventIsFired()
    {
        Event::fake();

        try {
            $this->artisan('migrate', [
                '--path' => realpath(__DIR__.'/Fixtures/FailingMigrations'),
                '--realpath' => true,
            ]);

            $this->fail('The migration exception was not rethrown.');
        } catch (RuntimeException $e) {
            $this->assertSame('Jack ruined this migration', $e->getMessage());
        }

        Event::assertDispatched(MigrationStarted::class, 1);
        Event::assertNotDispatched(MigrationEnded::class);
        Event::assertNotDispatched(MigrationsEnded::class);

        Event::assertDispatched(MigrationFailed::class, function ($event) use ($e): bool {
            return $event->method === 'up'
                && $event->migration instanceof Migration
                && $event->name === '2014_10_14_000000_failing_migration'
                && $event->exception === $e;
        });
    }
}
