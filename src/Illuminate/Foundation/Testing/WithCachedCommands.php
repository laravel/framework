<?php

namespace Illuminate\Foundation\Testing;

use Illuminate\Contracts\Console\Kernel;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Console\Kernel as ConsoleKernel;

use function is_null;

trait WithCachedCommands
{
    /**
     * After discovering the commands once, we can cache them for the remaining tests.
     */
    protected function setUpWithCachedCommands(): void
    {
        if ((CachedState::$cachedCommands ?? null) === null) {
            $kernel = $this->app->make(Kernel::class);

            if (! $kernel instanceof ConsoleKernel || is_null($commands = $kernel->discoveredCommands())) {
                return;
            }

            CachedState::$cachedCommands = $commands;
        }

        $this->markCommandsCached($this->app);
    }

    /**
     * Reset the console kernel so it's not defaulting to the cached commands.
     *
     * This is helpful if some of the tests in the suite apply this trait while others do not.
     */
    protected function tearDownWithCachedCommands(): void
    {
        ConsoleKernel::alwaysUseDiscoveredCommands(null);
    }

    /**
     * Inform the console kernel to use the cached commands instead of discovering them.
     */
    protected function markCommandsCached(Application $app): void
    {
        ConsoleKernel::alwaysUseDiscoveredCommands(static fn () => CachedState::$cachedCommands);
    }
}
