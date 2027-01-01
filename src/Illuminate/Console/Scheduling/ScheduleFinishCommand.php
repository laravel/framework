<?php

namespace Illuminate\Console\Scheduling;

use Illuminate\Console\Command;
use Illuminate\Console\Events\ScheduledBackgroundTaskFinished;
use Illuminate\Contracts\Events\Dispatcher;
use Illuminate\Support\Collection;
use Illuminate\Support\Env;
use Symfony\Component\Console\Attribute\AsCommand;

use function is_null;

#[AsCommand(name: 'schedule:finish')]
class ScheduleFinishCommand extends Command
{
    /**
     * The console command name.
     *
     * @var string
     */
    protected $signature = 'schedule:finish {id} {code=0}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Handle the completion of a scheduled command';

    /**
     * Indicates whether the command should be shown in the Artisan command list.
     *
     * @var bool
     */
    protected $hidden = true;

    /**
     * Execute the console command.
     *
     * @return void
     */
    public function handle(Schedule $schedule)
    {
        (new Collection($schedule->events()))
            ->filter(fn ($value): bool => $value->mutexName() == $this->argument('id'))
            ->each(function ($event): void {
                $event->finish($this->laravel, $this->argument('code'));

                $this->laravel->make(Dispatcher::class)->dispatch(
                    new ScheduledBackgroundTaskFinished($event, $this->runtime())
                );
            });
    }

    /**
     * Get the runtime of the background task in seconds.
     *
     * @return float|null
     */
    protected function runtime()
    {
        $startedAt = Env::get('__LARAVEL_SCHEDULE_STARTED_AT');

        if (is_null($startedAt)) {
            return null;
        }

        return round(microtime(true) - $startedAt, 2);
    }
}
