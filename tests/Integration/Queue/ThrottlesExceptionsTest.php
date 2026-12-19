<?php

namespace Illuminate\Tests\Integration\Queue;

use Exception;
use Illuminate\Bus\Dispatcher;
use Illuminate\Bus\Queueable;
use Illuminate\Cache\RateLimiter;
use Illuminate\Queue\CallQueuedHandler;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\Jobs\FakeJob;
use Illuminate\Queue\Middleware\ThrottlesExceptions;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Exceptions;
use InvalidArgumentException;
use Orchestra\Testbench\TestCase;
use RuntimeException;
use Throwable;

class ThrottlesExceptionsTest extends TestCase
{
    public function testCircuitIsOpenedForJobErrors(): void
    {
        $this->assertJobWasReleasedImmediately(CircuitBreakerTestJob::class);
        $this->assertJobWasReleasedImmediately(CircuitBreakerTestJob::class);
        $this->assertJobWasReleasedWithDelay(CircuitBreakerTestJob::class);
    }

    public function testCircuitStaysClosedForSuccessfulJobs(): void
    {
        $this->assertJobRanSuccessfully(CircuitBreakerSuccessfulJob::class);
        $this->assertJobRanSuccessfully(CircuitBreakerSuccessfulJob::class);
        $this->assertJobRanSuccessfully(CircuitBreakerSuccessfulJob::class);
    }

    public function testCircuitResetsAfterSuccess(): void
    {
        $this->assertJobWasReleasedImmediately(CircuitBreakerTestJob::class);
        $this->assertJobRanSuccessfully(CircuitBreakerSuccessfulJob::class);
        $this->assertJobWasReleasedImmediately(CircuitBreakerTestJob::class);
        $this->assertJobWasReleasedImmediately(CircuitBreakerTestJob::class);
        $this->assertJobWasReleasedWithDelay(CircuitBreakerTestJob::class);
    }

    public function testCircuitCanSkipJob(): void
    {
        $this->assertJobWasDeleted(CircuitBreakerSkipJob::class);
    }

    public function testCircuitCanFailJob(): void
    {
        $this->assertJobWasFailed(CircuitBreakerFailedJob::class);
    }

    protected function assertJobWasReleasedImmediately($class): void
    {
        $class::$handled = false;
        $instance = new CallQueuedHandler(new Dispatcher($this->app), $this->app);

        $job = new FakeJob;

        $instance->call($job, [
            'command' => serialize($command = new $class),
        ]);

        $this->assertTrue($job->isReleased());
        $this->assertSame(0, $job->releaseDelay);

        $this->assertTrue($class::$handled);
    }

    protected function assertJobWasReleasedWithDelay($class): void
    {
        $class::$handled = false;
        $instance = new CallQueuedHandler(new Dispatcher($this->app), $this->app);

        $job = new FakeJob;

        $instance->call($job, [
            'command' => serialize($command = new $class),
        ]);

        $this->assertTrue($job->isReleased());
        $this->assertGreaterThanOrEqual(590, $job->releaseDelay);
        $this->assertLessThanOrEqual(610, $job->releaseDelay);

        $this->assertFalse($class::$handled);
    }

    protected function assertJobWasDeleted($class): void
    {
        $class::$handled = false;
        $instance = new CallQueuedHandler(new Dispatcher($this->app), $this->app);

        $job = new FakeJob;

        $instance->call($job, [
            'command' => serialize($command = new $class),
        ]);

        $this->assertTrue($job->isDeleted());

        $this->assertTrue($class::$handled);
    }

    protected function assertJobWasFailed($class): void
    {
        $class::$handled = false;
        $instance = new CallQueuedHandler(new Dispatcher($this->app), $this->app);

        $job = new FakeJob;

        $instance->call($job, [
            'command' => serialize($command = new $class),
        ]);

        $this->assertTrue($job->hasFailed());
        $this->assertFalse($job->isReleased());

        $this->assertTrue($class::$handled);
    }

    protected function assertJobRanSuccessfully($class): void
    {
        $class::$handled = false;
        $instance = new CallQueuedHandler(new Dispatcher($this->app), $this->app);

        $job = new FakeJob;

        $instance->call($job, [
            'command' => serialize($command = new $class),
        ]);

        $this->assertTrue($job->isDeleted());

        $this->assertTrue($class::$handled);
    }

    public function testItCanLimitPerMinute(): void
    {
        $jobFactory = fn (): object => new class
        {
            public $released = false;

            public $handled = false;

            public function release(): self
            {
                $this->released = true;

                return $this;
            }
        };
        $next = function ($job): void {
            $job->handled = true;

            throw new RuntimeException('Whoops!');
        };

        $middleware = new ThrottlesExceptions(3, 60);

        Carbon::setTestNow('2000-00-00 00:00:00.000');

        for ($i = 0; $i < 3; $i++) {
            $result = $middleware->handle($job = $jobFactory(), $next);
            $this->assertSame($job, $result);
            $this->assertTrue($job->released);
            $this->assertTrue($job->handled);

            Carbon::setTestNow(Carbon::now()->addSecond());
        }

        $result = $middleware->handle($job = $jobFactory(), $next);
        $this->assertSame($job, $result);
        $this->assertTrue($job->released);
        $this->assertFalse($job->handled);

        Carbon::setTestNow('2000-00-00 00:00:59.999');

        $result = $middleware->handle($job = $jobFactory(), $next);
        $this->assertSame($job, $result);
        $this->assertTrue($job->released);
        $this->assertFalse($job->handled);

        Carbon::setTestNow('2000-00-00 00:01:00.000');

        $result = $middleware->handle($job = $jobFactory(), $next);
        $this->assertSame($job, $result);
        $this->assertTrue($job->released);
        $this->assertTrue($job->handled);
    }

    public function testItCanLimitPerSecond(): void
    {
        $jobFactory = fn (): object => new class
        {
            public $released = false;

            public $handled = false;

            public function release(): self
            {
                $this->released = true;

                return $this;
            }
        };
        $next = function ($job): void {
            $job->handled = true;

            throw new RuntimeException('Whoops!');
        };

        $middleware = new ThrottlesExceptions(3, 1);

        Carbon::setTestNow('2000-00-00 00:00:00.000');

        for ($i = 0; $i < 3; $i++) {
            $result = $middleware->handle($job = $jobFactory(), $next);
            $this->assertSame($job, $result);
            $this->assertTrue($job->released);
            $this->assertTrue($job->handled);

            Carbon::setTestNow(Carbon::now()->addMilliseconds(100));
        }

        $result = $middleware->handle($job = $jobFactory(), $next);
        $this->assertSame($job, $result);
        $this->assertTrue($job->released);
        $this->assertFalse($job->handled);

        Carbon::setTestNow('2000-00-00 00:00:00.999');

        $result = $middleware->handle($job = $jobFactory(), $next);
        $this->assertSame($job, $result);
        $this->assertTrue($job->released);
        $this->assertFalse($job->handled);

        Carbon::setTestNow('2000-00-00 00:00:01.000');

        $result = $middleware->handle($job = $jobFactory(), $next);
        $this->assertSame($job, $result);
        $this->assertTrue($job->released);
        $this->assertTrue($job->handled);
    }

    public function testLimitingWithDefaultValues(): void
    {
        $jobFactory = fn (): object => new class
        {
            public $released = false;

            public $handled = false;

            public function release(): self
            {
                $this->released = true;

                return $this;
            }
        };
        $next = function ($job): void {
            $job->handled = true;

            throw new RuntimeException('Whoops!');
        };

        $middleware = new ThrottlesExceptions();

        Carbon::setTestNow('2000-00-00 00:00:00.000');

        for ($i = 0; $i < 10; $i++) {
            $result = $middleware->handle($job = $jobFactory(), $next);
            $this->assertSame($job, $result);
            $this->assertTrue($job->released);
            $this->assertTrue($job->handled);

            Carbon::setTestNow(Carbon::now()->addSecond());
        }

        $result = $middleware->handle($job = $jobFactory(), $next);
        $this->assertSame($job, $result);
        $this->assertTrue($job->released);
        $this->assertFalse($job->handled);

        Carbon::setTestNow('2000-00-00 00:09:59.999');

        $result = $middleware->handle($job = $jobFactory(), $next);
        $this->assertSame($job, $result);
        $this->assertTrue($job->released);
        $this->assertFalse($job->handled);

        Carbon::setTestNow('2000-00-00 00:10:00.000');

        $result = $middleware->handle($job = $jobFactory(), $next);
        $this->assertSame($job, $result);
        $this->assertTrue($job->released);
        $this->assertTrue($job->handled);
    }

    public function testItCanBackoffUsingException(): void
    {
        $job = new class
        {
            public $releasedAfter;

            public function release($delay): self
            {
                $this->releasedAfter = $delay;

                return $this;
            }
        };
        $expectedException = new RuntimeException('Whoops!');
        $receivedException = null;
        $next = function () use ($expectedException): void {
            throw $expectedException;
        };

        $middleware = (new ThrottlesExceptions())->backoff(function ($throwable) use (&$receivedException): int {
            $receivedException = $throwable;

            return 5;
        });

        $result = $middleware->handle($job, $next);

        $this->assertSame($job, $result);
        $this->assertSame($expectedException, $receivedException);
        $this->assertSame(300, $job->releasedAfter);
    }

    public function testCallbacksSurviveSerialization(): void
    {
        Exceptions::fake();

        $job = new class
        {
            public $releasedAfter;

            public function release($delay): self
            {
                $this->releasedAfter = $delay;

                return $this;
            }
        };

        $middleware = unserialize(serialize(
            (new ThrottlesExceptions)
                ->when(fn (Throwable $e): bool => $e instanceof RuntimeException)
                ->report()
                ->backoff(fn (): int => 5)
        ));

        $middleware->handle($job, function (): never {
            throw new RuntimeException('Whoops!');
        });

        Exceptions::assertReported(RuntimeException::class);
        $this->assertSame(300, $job->releasedAfter);
    }

    public function testExceptionClassConditionsSurviveSerialization(): void
    {
        $job = new class
        {
            public $failedWith;

            public function fail($e): self
            {
                $this->failedWith = $e;

                return $this;
            }
        };

        $middleware = unserialize(serialize(
            (new ThrottlesExceptions)
                ->deleteWhen(InvalidArgumentException::class)
                ->failWhen(RuntimeException::class)
        ));

        $middleware->handle($job, function (): never {
            throw new RuntimeException('Whoops!');
        });

        $this->assertInstanceOf(RuntimeException::class, $job->failedWith);
    }

    public function testReportingExceptions(): void
    {
        Exceptions::fake();

        $job = new class
        {
            public function release(): self
            {
                return $this;
            }
        };
        $next = function (): void {
            throw new RuntimeException('Whoops!');
        };

        $middleware = new ThrottlesExceptions();

        $middleware->report();
        $middleware->handle($job, $next);

        $middleware->report(fn (): bool => true);
        $middleware->handle($job, $next);

        $middleware->report(fn (): bool => false);
        $middleware->handle($job, $next);

        Exceptions::assertReported(RuntimeException::class);
        Exceptions::assertReportedCount(2);
    }

    public function testUsesJobClassNameForCacheKey(): void
    {
        $rateLimiter = $this->app->make(RateLimiter::class);

        $job = new class
        {
            public $released = false;

            public function release(): self
            {
                $this->released = true;

                return $this;
            }
        };

        $expectedKey = 'laravel_throttles_exceptions:'.hash('xxh128', $job::class);

        $next = function ($job): void {
            throw new RuntimeException('Whoops!');
        };

        $middleware = new ThrottlesExceptions();
        $middleware->handle($job, $next);

        $this->assertTrue($job->released);
        $this->assertSame(1, $rateLimiter->attempts($expectedKey));
    }

    public function testUsesDisplayNameForCacheKeyWhenAvailable(): void
    {
        $rateLimiter = $this->app->make(RateLimiter::class);

        $job = new class
        {
            public $released = false;

            public function release(): self
            {
                $this->released = true;

                return $this;
            }

            public function displayName(): string
            {
                return 'App\\Actions\\ThrottlesExceptionsTestAction';
            }
        };

        $expectedKey = 'laravel_throttles_exceptions:'.hash('xxh128', 'App\\Actions\\ThrottlesExceptionsTestAction');

        $next = function ($job): void {
            throw new RuntimeException('Whoops!');
        };

        $middleware = new ThrottlesExceptions();
        $middleware->handle($job, $next);

        $this->assertTrue($job->released);
        $this->assertSame(1, $rateLimiter->attempts($expectedKey));
    }
}

class CircuitBreakerTestJob
{
    use InteractsWithQueue, Queueable;

    public static $handled = false;

    public function handle(): never
    {
        static::$handled = true;

        throw new Exception;
    }

    public function middleware(): array
    {
        return [(new ThrottlesExceptions(2, 10 * 60))->by('test')];
    }
}

class CircuitBreakerSkipJob
{
    use InteractsWithQueue, Queueable;

    public static $handled = false;

    public function handle(): never
    {
        static::$handled = true;

        throw new Exception;
    }

    public function middleware(): array
    {
        return [(new ThrottlesExceptions(2, 10 * 60))->deleteWhen(Exception::class)];
    }
}

class CircuitBreakerFailedJob
{
    use InteractsWithQueue, Queueable;

    public static $handled = false;

    public function handle(): never
    {
        static::$handled = true;

        throw new Exception;
    }

    public function middleware(): array
    {
        return [(new ThrottlesExceptions(2, 10 * 60))->failWhen(Exception::class)];
    }
}

class CircuitBreakerSuccessfulJob
{
    use InteractsWithQueue, Queueable;

    public static $handled = false;

    public function handle(): void
    {
        static::$handled = true;
    }

    public function middleware(): array
    {
        return [(new ThrottlesExceptions(2, 10 * 60))->by('test')];
    }
}
