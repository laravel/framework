<?php

namespace Illuminate\Database\Console\Migrations;

use Illuminate\Console\Command;
use Illuminate\Database\Migrations\MigrationRepositoryInterface;
use Symfony\Component\Console\Attribute\AsCommand;

#[AsCommand(name: 'migrate:install')]
class InstallCommand extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'migrate:install {--database= : The database connection to use}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Create the migration repository';

    /**
     * Execute the console command.
     *
     * @return void
     */
    public function handle(MigrationRepositoryInterface $repository)
    {
        $repository->setSource($this->input->getOption('database'));

        if (! $repository->repositoryExists()) {
            $repository->createRepository();
        }

        $this->components->info('Migration table created successfully.');
    }
}
