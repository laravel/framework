<?php

namespace Illuminate\Console\Scheduling;

use Illuminate\Console\Command;
use Illuminate\Contracts\Cache\Repository as Cache;
use Illuminate\Support\Facades\Date;
use Symfony\Component\Console\Attribute\AsCommand;

#[AsCommand(name: 'schedule:interrupt')]
class ScheduleInterruptCommand extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'schedule:interrupt';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Interrupt the current schedule run';

    /**
     * Execute the console command.
     *
     * @return int
     */
    public function handle(Cache $cache)
    {
        if (! Schedule::$interruptible) {
            $this->components->error('Schedule interrupting is currently disabled.');

            return self::FAILURE;
        }

        $cache->forever('illuminate:schedule:interrupt', Date::now()->getTimestampMs());

        $this->components->info('Broadcasting schedule interrupt signal.');

        return self::SUCCESS;
    }
}
