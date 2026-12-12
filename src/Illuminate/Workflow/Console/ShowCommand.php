<?php

namespace Illuminate\Workflow\Console;

use Illuminate\Console\Command;
use Illuminate\Support\Str;
use Illuminate\Workflow\Entry;
use Illuminate\Workflow\Kind;
use Illuminate\Workflow\Status;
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
        $this->components->twoColumnDetail('Wakes At', $run->wakeAt?->format('Y-m-d H:i:s T') ?? '-');

        if ($run->error) {
            $this->components->twoColumnDetail($run->status === Status::Cancelled ? 'Reason' : 'Error', $run->error);
        }

        foreach ($found['entries'] as $entry) {
            if (in_array($entry->kind, [Kind::Wait, Kind::Inbox], true) && $entry->status === Status::Pending) {
                $this->components->twoColumnDetail('Waiting For', $entry->name);
            }
        }

        foreach ($run->attributes as $name => $value) {
            $this->components->twoColumnDetail("Attribute [{$name}]", $value);
        }

        $this->newLine();

        $this->table(
            ['Kind', 'Name', 'Status', 'Tries', 'Wakes At', 'Finished At', 'Error'],
            array_map(fn (Entry $entry) => [
                $entry->kind->value,
                $entry->name,
                $entry->status->value,
                $entry->tries,
                $entry->wakeAt?->format('Y-m-d H:i:s T'),
                $entry->finishedAt?->format('Y-m-d H:i:s T'),
                Str::limit(strtok((string) $entry->error, "\n") ?: '', 60),
            ], $found['entries']),
        );

        return self::SUCCESS;
    }
}
