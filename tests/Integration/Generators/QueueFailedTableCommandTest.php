<?php

namespace Illuminate\Tests\Integration\Generators;

use Illuminate\Queue\Console\FailedTableCommand;

final class QueueFailedTableCommandTest extends TestCase
{
    public function testCreateMakesMigration(): void
    {
        $this->artisan(FailedTableCommand::class)->assertExitCode(0);

        $this->assertMigrationFileContains([
            'use Illuminate\Database\Migrations\Migration;',
            'return new class extends Migration',
            'Schema::create(\'failed_jobs\', function (Blueprint $table) {',
            '$table->string(\'connection\');',
            '$table->string(\'queue\');',
            '$table->index([\'connection\', \'queue\', \'failed_at\']);',
            'Schema::dropIfExists(\'failed_jobs\');',
        ], 'create_failed_jobs_table.php');
    }
}
