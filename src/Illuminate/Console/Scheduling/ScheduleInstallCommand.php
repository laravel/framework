<?php

namespace Illuminate\Console\Scheduling;

use Illuminate\Console\Application;
use Illuminate\Console\Command;
use Illuminate\Support\ProcessUtils;
use Symfony\Component\Console\Attribute\AsCommand;

#[AsCommand(name: 'schedule:install')]
class ScheduleInstallCommand extends Command
{
    /**
     * The console command name.
     *
     * @var string
     */
    protected $signature = 'schedule:install {--path= : The path to append the line to}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Install the scheduler into Cron.';

    /**
     * Execute the console command.
     *
     * @return void
     */
    public function handle()
    {
        $path = $this->option('path') ?? '/var/spool/cron/crontabs/root';

        file_put_contents($path, $this->getLine().PHP_EOL, FILE_APPEND);
    }

    /**
     * Get the Cron line.
     *
     * @return string
     */
    protected function getLine()
    {
        $command = implode(' && ', [
            sprintf('cd %s', ProcessUtils::escapeArgument($this->laravel->basePath())),
            sprintf('%s > /dev/null', Application::formatCommandString('schedule:run')),
        ]);

        return implode("\t", ['*', '*', '*', '*', '*', $command]);
    }
}
