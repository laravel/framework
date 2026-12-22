<?php

namespace Illuminate\Tests\Console\Fixtures;

use function count;

class FakeSignalsRegistry
{
    protected $signalHandlers = [
        'my-signal' => [],
    ];

    public function register($signal, $signalHandler): void
    {
        $this->signalHandlers[$signal][] = $signalHandler;
    }

    public function handle($signal): void
    {
        $count = count($this->signalHandlers[$signal]);

        foreach ($this->signalHandlers[$signal] as $i => $signalHandler) {
            $hasNext = $i !== $count - 1;
            $signalHandler($signal, $hasNext);
        }
    }
}
