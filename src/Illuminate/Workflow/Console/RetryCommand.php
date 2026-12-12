<?php

namespace Illuminate\Workflow\Console;

use Illuminate\Console\Command;
use Illuminate\Workflow\Exceptions\WorkflowException;
use Illuminate\Workflow\WorkflowManager;
use Symfony\Component\Console\Attribute\AsCommand;

#[AsCommand(name: 'workflow:retry')]
class RetryCommand extends Command
{
    /**
     * The console command signature.
     *
     * @var string
     */
    protected $signature = 'workflow:retry
                {id* : The IDs of the failed workflow runs}
                {--store= : The workflow store holding the runs}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Retry failed workflow runs from their failed step';

    /**
     * Execute the console command.
     *
     * @return int
     */
    public function handle(WorkflowManager $workflows)
    {
        $store = $workflows->store($this->option('store'));

        foreach ($this->argument('id') as $id) {
            try {
                $retried = $store->retry($id);
            } catch (WorkflowException $e) {
                $this->components->error($e->getMessage());

                continue;
            }

            if ($retried) {
                $this->components->info("Workflow run [{$id}] has been pushed back onto the queue.");
            } else {
                $this->components->error("Unable to find a failed workflow run with ID [{$id}].");
            }
        }

        return self::SUCCESS;
    }
}
