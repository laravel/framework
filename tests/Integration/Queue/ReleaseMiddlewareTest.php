<?php

namespace Illuminate\Tests\Integration\Queue;

use Illuminate\Bus\Dispatcher;
use Illuminate\Bus\Queueable;
use Illuminate\Queue\CallQueuedHandler;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\Jobs\FakeJob;
use Illuminate\Queue\Middleware\Release;
use Laravel\SerializableClosure\SerializableClosure;
use Orchestra\Testbench\TestCase;

final class ReleaseMiddlewareTest extends TestCase
{
    public function testJobIsReleasedWhenConditionIsTrue(): void
    {
        $job = new ReleaseTestJob(release: true, releaseAfter: 60);

        $this->assertJobWasReleased($job, releaseAfter: 60);
    }

    public function testJobIsReleasedWhenConditionIsTrueUsingClosure(): void
    {
        $job = new ReleaseTestJob(release: new SerializableClosure(fn (): bool => true), releaseAfter: 60);

        $this->assertJobWasReleased($job, releaseAfter: 60);
    }

    public function testJobRunsWhenConditionIsFalse(): void
    {
        $job = new ReleaseTestJob(release: false);

        $this->assertJobRanSuccessfully($job);
    }

    public function testJobRunsWhenConditionIsFalseUsingClosure(): void
    {
        $job = new ReleaseTestJob(release: new SerializableClosure(fn (): bool => false));

        $this->assertJobRanSuccessfully($job);
    }

    public function testJobIsReleasedWithoutDelayByDefault(): void
    {
        $job = new ReleaseTestJob(release: true);

        $this->assertJobWasReleased($job, releaseAfter: 0);
    }

    public function testJobRunsWhenConditionIsTrueWithUnless(): void
    {
        $job = new ReleaseTestJob(release: true, useUnless: true);

        $this->assertJobRanSuccessfully($job);
    }

    public function testJobRunsWhenConditionIsTrueWithUnlessUsingClosure(): void
    {
        $job = new ReleaseTestJob(release: new SerializableClosure(fn (): bool => true), useUnless: true);

        $this->assertJobRanSuccessfully($job);
    }

    public function testJobIsReleasedWhenConditionIsFalseWithUnless(): void
    {
        $job = new ReleaseTestJob(release: false, useUnless: true, releaseAfter: 60);

        $this->assertJobWasReleased($job, releaseAfter: 60);
    }

    public function testJobIsReleasedWhenConditionIsFalseWithUnlessUsingClosure(): void
    {
        $job = new ReleaseTestJob(release: new SerializableClosure(fn (): bool => false), useUnless: true, releaseAfter: 60);

        $this->assertJobWasReleased($job, releaseAfter: 60);
    }

    protected function assertJobRanSuccessfully(ReleaseTestJob $class): void
    {
        $class::$handled = false;
        $instance = new CallQueuedHandler(new Dispatcher($this->app), $this->app);

        $job = new FakeJob;

        $instance->call($job, [
            'command' => serialize($class),
        ]);

        $this->assertTrue($job->isDeleted());
        $this->assertFalse($job->isReleased());

        $this->assertTrue($class::$handled);
    }

    protected function assertJobWasReleased(ReleaseTestJob $class, int $releaseAfter = 0): void
    {
        $class::$handled = false;
        $instance = new CallQueuedHandler(new Dispatcher($this->app), $this->app);

        $job = new FakeJob;

        $instance->call($job, [
            'command' => serialize($class),
        ]);

        $this->assertTrue($job->isReleased());
        $this->assertSame($releaseAfter, $job->releaseDelay);
        $this->assertFalse($job->isDeleted());

        $this->assertFalse($class::$handled);
    }
}

class ReleaseTestJob
{
    use InteractsWithQueue, Queueable;

    public static $handled = false;

    public function __construct(
        protected bool|SerializableClosure $release,
        protected bool $useUnless = false,
        protected int $releaseAfter = 0,
    ) {
    }

    public function handle(): void
    {
        static::$handled = true;
    }

    public function middleware(): array
    {
        $release = $this->release instanceof SerializableClosure
            ? $this->release->getClosure()
            : $this->release;

        if ($this->useUnless) {
            return [Release::unless($release, $this->releaseAfter)];
        }

        return [Release::when($release, $this->releaseAfter)];
    }
}
