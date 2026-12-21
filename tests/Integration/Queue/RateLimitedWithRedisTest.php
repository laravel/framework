<?php

namespace Illuminate\Tests\Integration\Queue;

use Illuminate\Bus\Dispatcher;
use Illuminate\Bus\Queueable;
use Illuminate\Cache\RateLimiter;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Foundation\Testing\Concerns\InteractsWithRedis;
use Illuminate\Queue\CallQueuedHandler;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\Jobs\FakeJob;
use Illuminate\Queue\Middleware\RateLimitedWithRedis;
use Illuminate\Support\Str;
use Orchestra\Testbench\Attributes\RequiresEnv;
use Orchestra\Testbench\TestCase;
use PHPUnit\Framework\Attributes\RequiresPhpExtension;

#[RequiresEnv('REDIS_CLIENT')]
#[RequiresPhpExtension('redis')]
final class RateLimitedWithRedisTest extends TestCase
{
    use InteractsWithRedis;

    protected function setUp(): void
    {
        parent::setUp();

        $this->setUpRedis();
    }

    protected function tearDown(): void
    {
        $this->tearDownRedis();

        parent::tearDown();
    }

    public function testUnlimitedJobsAreExecuted(): void
    {
        $rateLimiter = $this->app->make(RateLimiter::class);

        $testJob = new RedisRateLimitedTestJob;

        $rateLimiter->for($testJob->key, function ($job) {
            return Limit::none();
        });

        $this->assertJobRanSuccessfully($testJob);
        $this->assertJobRanSuccessfully($testJob);
    }

    public function testRateLimitedJobsAreNotExecutedOnLimitReached(): void
    {
        $rateLimiter = $this->app->make(RateLimiter::class);

        $testJob = new RedisRateLimitedTestJob;

        $rateLimiter->for($testJob->key, function ($job) {
            return Limit::perMinute(1);
        });

        $this->assertJobRanSuccessfully($testJob);
        $this->assertJobWasReleased($testJob);
    }

    public function testRateLimitedJobsCanBeSkippedOnLimitReached(): void
    {
        $rateLimiter = $this->app->make(RateLimiter::class);

        $testJob = new RedisRateLimitedDontReleaseTestJob;

        $rateLimiter->for($testJob->key, function ($job) {
            return Limit::perMinute(1);
        });

        $this->assertJobRanSuccessfully($testJob);
        $this->assertJobWasSkipped($testJob);
    }

    public function testJobsCanHaveConditionalRateLimits(): void
    {
        $rateLimiter = $this->app->make(RateLimiter::class);

        $adminJob = new RedisAdminTestJob;

        $rateLimiter->for($adminJob->key, function ($job) {
            if ($job->isAdmin()) {
                return Limit::none();
            }

            return Limit::perMinute(1);
        });

        $this->assertJobRanSuccessfully($adminJob);
        $this->assertJobRanSuccessfully($adminJob);

        $nonAdminJob = new RedisNonAdminTestJob;

        $rateLimiter->for($nonAdminJob->key, function ($job) {
            if ($job->isAdmin()) {
                return Limit::none();
            }

            return Limit::perMinute(1);
        });

        $this->assertJobRanSuccessfully($nonAdminJob);
        $this->assertJobWasReleased($nonAdminJob);
    }

    public function testLimitsAreNotHitWhenAnotherLimitIsReached(): void
    {
        $rateLimiter = $this->app->make(RateLimiter::class);
        $testJob = new RedisRateLimitedTestJob;

        $rateLimiter->for($testJob->key, function (): array {
            return [
                Limit::perHour(10)->by('global'),
                Limit::perHour(1)->by('tenant'),
            ];
        });

        $this->assertJobRanSuccessfully($testJob);
        $this->assertJobWasReleased($testJob);
        $this->assertJobWasReleased($testJob);

        $redis = $this->app->make('redis')->connection();

        $this->assertSame(1, (int) $redis->hget(md5($testJob->key.'global'), 'count'));
        $this->assertSame(1, (int) $redis->hget(md5($testJob->key.'tenant'), 'count'));
    }

    public function testLimitsAreNotHitWhenAnotherLimitIsReachedAndJobIsSkipped(): void
    {
        $rateLimiter = $this->app->make(RateLimiter::class);
        $testJob = new RedisRateLimitedDontReleaseTestJob;

        $rateLimiter->for($testJob->key, function (): array {
            return [
                Limit::perHour(10)->by('global'),
                Limit::perHour(1)->by('tenant'),
            ];
        });

        $this->assertJobRanSuccessfully($testJob);
        $this->assertJobWasSkipped($testJob);
        $this->assertJobWasSkipped($testJob);

        $redis = $this->app->make('redis')->connection();

        $this->assertSame(1, (int) $redis->hget(md5($testJob->key.'global'), 'count'));
        $this->assertSame(1, (int) $redis->hget(md5($testJob->key.'tenant'), 'count'));
    }

    public function testMiddlewareSerialization(): void
    {
        $rateLimited = new RateLimitedWithRedis('limiterName', 'default');
        $rateLimited->shouldRelease = false;

        $restoredRateLimited = unserialize(serialize($rateLimited));

        $fetch = (function (string $name) {
            return $this->{$name};
        })->bindTo($restoredRateLimited, RateLimitedWithRedis::class);

        $this->assertFalse($restoredRateLimited->shouldRelease);
        $this->assertSame('limiterName', $fetch('limiterName'));
        $this->assertSame('default', $fetch('connectionName'));
        $this->assertInstanceOf(RateLimiter::class, $fetch('limiter'));
        // $this->assertInstanceOf(Connection::class, $fetch('redis'));
    }

    protected function assertJobRanSuccessfully($testJob): void
    {
        $testJob::$handled = false;
        $instance = new CallQueuedHandler(new Dispatcher($this->app), $this->app);

        $job = new FakeJob;

        $instance->call($job, [
            'command' => serialize($testJob),
        ]);

        $this->assertTrue($job->isDeleted());

        $this->assertTrue($testJob::$handled);
    }

    protected function assertJobWasReleased($testJob): void
    {
        $testJob::$handled = false;
        $instance = new CallQueuedHandler(new Dispatcher($this->app), $this->app);

        $job = new FakeJob;

        $instance->call($job, [
            'command' => serialize($testJob),
        ]);

        $this->assertTrue($job->isReleased());

        $this->assertFalse($testJob::$handled);
    }

    protected function assertJobWasSkipped($testJob): void
    {
        $testJob::$handled = false;
        $instance = new CallQueuedHandler(new Dispatcher($this->app), $this->app);

        $job = new FakeJob;

        $instance->call($job, [
            'command' => serialize($testJob),
        ]);

        $this->assertTrue($job->isDeleted());

        $this->assertFalse($testJob::$handled);
    }
}

class RedisRateLimitedTestJob
{
    use InteractsWithQueue, Queueable;

    public $key;

    public static $handled = false;

    public function __construct()
    {
        $this->key = Str::random(10);
    }

    public function handle(): void
    {
        static::$handled = true;
    }

    /**
     * @return RateLimitedWithRedis[]
     */
    public function middleware(): array
    {
        return [new RateLimitedWithRedis($this->key)];
    }
}

class RedisAdminTestJob extends RedisRateLimitedTestJob
{
    public function isAdmin(): bool
    {
        return true;
    }
}

class RedisNonAdminTestJob extends RedisRateLimitedTestJob
{
    public function isAdmin(): bool
    {
        return false;
    }
}

class RedisRateLimitedDontReleaseTestJob extends RedisRateLimitedTestJob
{
    public function middleware(): array
    {
        return [(new RateLimitedWithRedis($this->key))->dontRelease()];
    }
}
