<?php

namespace Illuminate\Workflow\Console;

use Illuminate\Console\Command;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;
use Illuminate\Workflow\WorkflowManager;
use Symfony\Component\Console\Attribute\AsCommand;

#[AsCommand(name: 'workflow:prune')]
class PruneCommand extends Command
{
    /**
     * The console command signature.
     *
     * @var string
     */
    protected $signature = 'workflow:prune
                {--store= : The workflow store to prune}
                {--hours=24 : The number of hours to retain finished workflow runs}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Prune finished workflow runs';

    /**
     * Execute the console command.
     *
     * @return int
     */
    public function handle(WorkflowManager $workflows)
    {
        $count = $workflows->store($this->option('store'))->prune(
            Carbon::now()->subHours((int) $this->option('hours'))
        );

        $this->components->info("{$count} finished workflow ".Str::plural('run', $count).' deleted.');

        return self::SUCCESS;
    }
}
