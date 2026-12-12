<?php

namespace Illuminate\Workflow\Console;

use Illuminate\Console\Command;
use Illuminate\Support\Collection;
use Illuminate\Workflow\Filter;
use Illuminate\Workflow\RunRecord;
use Illuminate\Workflow\Status;
use Illuminate\Workflow\WorkflowManager;
use Symfony\Component\Console\Attribute\AsCommand;

#[AsCommand(name: 'workflow:list')]
class ListCommand extends Command
{
    /**
     * The console command signature.
     *
     * @var string
     */
    protected $signature = 'workflow:list
                {--status= : Only show runs with the given status}
                {--workflow= : Only show runs of the given workflow}
                {--attribute=* : Only show runs with the given attribute, as name=value}
                {--limit=50 : The maximum number of runs to show}
                {--store= : The workflow store to list}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'List workflow runs';

    /**
     * Execute the console command.
     *
     * @return int
     */
    public function handle(WorkflowManager $workflows)
    {
        $attributes = [];

        foreach ($this->option('attribute') as $attribute) {
            if (! str_contains($attribute, '=')) {
                $this->components->error("Attribute [{$attribute}] must be given as name=value.");

                return self::FAILURE;
            }

            [$name, $value] = explode('=', $attribute, 2);

            $attributes[$name] = $value;
        }

        $runs = $workflows->store($this->option('store'))->list(new Filter(
            status: $this->option('status') ? Status::parse($this->option('status')) : null,
            workflow: $this->option('workflow'),
            attributes: $attributes,
            limit: (int) $this->option('limit'),
        ));

        if ($runs === []) {
            $this->components->info('No workflow runs found.');

            return self::SUCCESS;
        }

        $this->table(
            ['ID', 'Workflow', 'Status', 'Attributes', 'Wakes At', 'Created At', 'Finished At'],
            array_map(fn (RunRecord $run) => [
                $run->id,
                $run->workflow,
                $run->status->value,
                (new Collection($run->attributes))->map(fn ($value, $name) => "{$name}={$value}")->implode(', '),
                $run->wakeAt?->format('Y-m-d H:i:s T'),
                $run->createdAt?->format('Y-m-d H:i:s T'),
                $run->finishedAt?->format('Y-m-d H:i:s T'),
            ], $runs),
        );

        return self::SUCCESS;
    }
}
