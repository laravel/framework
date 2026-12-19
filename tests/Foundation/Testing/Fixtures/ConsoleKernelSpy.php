<?php

namespace Illuminate\Tests\Foundation\Testing\Fixtures;

use Illuminate\Contracts\Console\Kernel;

class ConsoleKernelSpy implements Kernel
{
    public array $calls = [];

    public function bootstrap(): void
    {
        //
    }

    public function handle($input, $output = null): int
    {
        return 0;
    }

    public function call($command, array $parameters = [], $outputBuffer = null)
    {
        $this->calls[] = [$command, $parameters];

        return 0;
    }

    public function queue($command, array $parameters = []): void
    {
        //
    }

    public function all(): array
    {
        return [];
    }

    public function output(): string
    {
        return '';
    }

    public function terminate($input, $status): void
    {
        //
    }

    public function setArtisan($artisan): void
    {
        //
    }
}
