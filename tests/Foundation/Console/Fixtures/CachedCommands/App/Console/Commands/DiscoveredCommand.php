<?php

namespace Illuminate\Tests\Foundation\Console\Fixtures\CachedCommands\App\Console\Commands;

use Illuminate\Console\Command;

class DiscoveredCommand extends Command
{
    protected $signature = 'discovered-command';

    public function handle(): void
    {
        //
    }
}
