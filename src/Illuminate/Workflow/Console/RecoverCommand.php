<?php

namespace Illuminate\Workflow\Console;

use Illuminate\Console\Command;
use Illuminate\Support\Str;
use Illuminate\Workflow\WorkflowManager;
use Symfony\Component\Console\Attribute\AsCommand;

#[AsCommand(name: 'workflow:recover')]
class RecoverCommand extends Command
{
    /**
     * The console command signature.
     *
     * @var string
     */
    protected $signature = 'workflow:recover
                {--store= : The workflow store to recover}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Schedule an advance for every overdue workflow run';

    /**
     * Execute the console command.
     *
     * @return int
     */
    public function handle(WorkflowManager $workflows)
    {
        $count = $workflows->store($this->option('store'))->recover();

        $this->components->info("Scheduled {$count} overdue workflow ".Str::plural('run', $count).'.');

        return self::SUCCESS;
    }
}
