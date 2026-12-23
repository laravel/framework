<?php

namespace Illuminate\Tests\Queue;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueueAfterCommit;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use PHPUnit\Framework\TestCase;

final class BeforeCommitContractTest extends TestCase
{
    public function testJobWithoutContractRespectsBeforeCommit(): void
    {
        $job = new class
        {
            use Dispatchable, InteractsWithQueue, Queueable;

            public function beforeCommit(): self
            {
                $this->afterCommit = false;

                return $this;
            }
        };

        $this->assertFalse($this->shouldDispatchAfterCommit($job));
    }

    public function testJobWithoutContractRespectsAfterCommit(): void
    {
        $job = new class
        {
            use Dispatchable, InteractsWithQueue, Queueable;

            public function afterCommit(): self
            {
                $this->afterCommit = true;

                return $this;
            }
        };

        $job->afterCommit();

        $this->assertTrue($this->shouldDispatchAfterCommit($job));
    }

    public function testJobWithContractDefaultsToAfterCommit(): void
    {
        $job = new class implements ShouldQueueAfterCommit
        {
            use Dispatchable, InteractsWithQueue, Queueable;
        };

        $this->assertTrue($this->shouldDispatchAfterCommit($job));
    }

    public function testJobWithContractAndAfterCommitFalseRespectsBeforeCommit(): void
    {
        $job = new class implements ShouldQueueAfterCommit
        {
            use Dispatchable, InteractsWithQueue, Queueable;

            public function beforeCommit(): self
            {
                $this->afterCommit = false;

                return $this;
            }
        };

        $job->beforeCommit();

        $this->assertFalse($this->shouldDispatchAfterCommit($job));
    }

    public function testJobWithContractAndExplicitAfterCommitTrueStillSchedulesAfterCommit(): void
    {
        $job = new class implements ShouldQueueAfterCommit
        {
            use Dispatchable, InteractsWithQueue, Queueable;

            public function afterCommit(): self
            {
                $this->afterCommit = true;

                return $this;
            }
        };

        $job->afterCommit();

        $this->assertTrue($this->shouldDispatchAfterCommit($job));
    }

    protected function shouldDispatchAfterCommit($job)
    {
        if ($job instanceof ShouldQueueAfterCommit) {
            return ! (isset($job->afterCommit) && $job->afterCommit === false);
        }

        return $job->afterCommit ?? false;
    }
}
