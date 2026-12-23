<?php

namespace Illuminate\Tests\Integration\Database;

use Illuminate\Database\Migrations\Migrator;

final class MigrationServiceProviderTest extends DatabaseTestCase
{
    public function testContainerCanBuildMigrator(): void
    {
        $fromString = $this->app->make('migrator');
        $fromClass = $this->app->make(Migrator::class);

        $this->assertSame($fromString, $fromClass);
    }
}
