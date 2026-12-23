<?php

namespace Illuminate\Tests\Integration\Generators;

use Illuminate\Queue\Console\TableCommand;

final class QueueTableCommandTest extends TestCase
{
    public function testCreateMakesMigration(): void
    {
        $this->artisan(TableCommand::class)->assertExitCode(0);

        $this->assertMigrationFileContains([
            'use Illuminate\Database\Migrations\Migration;',
            'return new class extends Migration',
            'Schema::create(\'jobs\', function (Blueprint $table) {',
            'Schema::dropIfExists(\'jobs\');',
        ], 'create_jobs_table.php');
    }
}
