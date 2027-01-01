<?php

namespace Illuminate\Workflow\Console;

use Illuminate\Console\MigrationGeneratorCommand;
use Symfony\Component\Console\Attribute\AsCommand;

#[AsCommand(name: 'make:workflow-table', aliases: ['workflow:table'])]
class TableCommand extends MigrationGeneratorCommand
{
    /**
     * The console command name.
     *
     * @var string
     */
    protected $name = 'make:workflow-table';

    /**
     * The console command name aliases.
     *
     * @var string[]
     */
    protected $aliases = ['workflow:table'];

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Create a migration for the workflow database tables';

    /**
     * Get the migration table name.
     *
     * @return string
     */
    protected function migrationTableName()
    {
        return 'workflows';
    }

    /**
     * Get the path to the migration stub file.
     *
     * @return string
     */
    protected function migrationStubFile()
    {
        return __DIR__.'/stubs/workflows.stub';
    }
}
