<?php

namespace Illuminate\Workflow\Console;

use Illuminate\Console\Command;
use Illuminate\Workflow\Entry;
use Illuminate\Workflow\WorkflowManager;
use Symfony\Component\Console\Attribute\AsCommand;

#[AsCommand(name: 'workflow:show')]
class ShowCommand extends Command
{
    /**
     * The console command signature.
     *
     * @var string
     */
    protected $signature = 'workflow:show
                {id : The ID of the workflow run}
                {--store= : The workflow store holding the run}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Display a workflow run and its journal';

    /**
     * Execute the console command.
     *
     * @return int
     */
    public function handle(WorkflowManager $workflows)
    {
        $id = $this->argument('id');

        if (($found = $workflows->store($this->option('store'))->find($id)) === null) {
            $this->components->error("Unable to find a workflow run with ID [{$id}].");

            return self::FAILURE;
        }

        $run = $found['record'];

        $this->components->twoColumnDetail('<fg=green;options=bold>Run</>', $run->id);
        $this->components->twoColumnDetail('Workflow', $run->workflow);
        $this->components->twoColumnDetail('Status', $run->status->value);
        $this->components->twoColumnDetail('Wakes At', $run->wakeAt?->format('Y-m-d H:i:s') ?? '-');

        if ($run->error) {
            $this->components->twoColumnDetail('Error', $run->error);
        }

        foreach ($run->attributes as $name => $value) {
            $this->components->twoColumnDetail("Attribute [{$name}]", $value);
        }

        $this->newLine();

        $this->table(
            ['Kind', 'Name', 'Status', 'Tries', 'Wakes At', 'Finished At'],
            array_map(fn (Entry $entry) => [
                $entry->kind->value,
                $entry->name,
                $entry->status->value,
                $entry->tries,
                $entry->wakeAt?->format('Y-m-d H:i:s'),
                $entry->finishedAt?->format('Y-m-d H:i:s'),
            ], $found['entries']),
        );

        return self::SUCCESS;
    }
}
