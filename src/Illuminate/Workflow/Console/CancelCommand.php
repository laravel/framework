<?php

namespace Illuminate\Workflow\Console;

use Illuminate\Console\Command;
use Illuminate\Workflow\WorkflowManager;
use Symfony\Component\Console\Attribute\AsCommand;

#[AsCommand(name: 'workflow:cancel')]
class CancelCommand extends Command
{
    /**
     * The console command signature.
     *
     * @var string
     */
    protected $signature = 'workflow:cancel
                {id : The ID of the workflow run}
                {--reason= : The reason the run was cancelled}
                {--store= : The workflow store holding the run}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Cancel an unfinished workflow run';

    /**
     * Execute the console command.
     *
     * @return int
     */
    public function handle(WorkflowManager $workflows)
    {
        $id = $this->argument('id');

        if (! $workflows->store($this->option('store'))->cancel($id, (string) $this->option('reason'))) {
            $this->components->error("Unable to find an unfinished workflow run with ID [{$id}].");

            return self::FAILURE;
        }

        $this->components->info("Workflow run [{$id}] has been cancelled.");

        return self::SUCCESS;
    }
}
