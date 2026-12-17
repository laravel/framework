<?php

namespace Illuminate\Tests\Support;

use BadMethodCallException;
use Illuminate\Bus\Queueable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Foundation\Application;
use Illuminate\Queue\Attributes\Delay;
use Illuminate\Queue\CallQueuedClosure;
use Illuminate\Queue\Jobs\InspectedJob;
use Illuminate\Queue\NullQueue;
use Illuminate\Support\Carbon;
use Illuminate\Support\Testing\Fakes\QueueFake;
use PHPUnit\Framework\ExpectationFailedException;
use PHPUnit\Framework\TestCase;

use function is_object;
use function sprintf;

class SupportTestingQueueFakeTest extends TestCase
{
    /**
     * @var \Illuminate\Support\Testing\Fakes\QueueFake
     */
    private $fake;

    /**
     * @var \Illuminate\Tests\Support\JobStub
     */
    private $job;

    protected function setUp(): void
    {
        $this->fake = new QueueFake(new Application);
        $this->job = new JobStub;
    }

    public function testAssertPushed(): void
    {
        try {
            $this->fake->assertPushed(JobStub::class);
            $this->fail();
        } catch (ExpectationFailedException $e) {
            $this->assertStringContainsString('The expected [Illuminate\Tests\Support\JobStub] job was not pushed.', $e->getMessage());
        }

        $this->fake->push($this->job);

        $this->fake->assertPushed(JobStub::class);
    }

    public function testItCanAssertAgainstDataWithPush(): void
    {
        $data = null;
        $this->fake->push(JobStub::class, ['foo' => 'bar'], 'redis');

        $this->fake->assertPushed(JobStub::class, function ($job, $queue, $jobData) use (&$data): bool {
            $data = $jobData;

            return true;
        });

        $this->assertSame(['foo' => 'bar'], $data);
    }

    public function testAssertPushedWithIgnore(): void
    {
        $job = new JobStub;

        $queue = new QueueFakeTestRecordingQueue;

        $fake = new QueueFake(new Application, JobToFakeStub::class, $queue);

        $fake->push($job);
        $fake->push(new JobToFakeStub());

        $this->assertSame([[$job, '', null]], $queue->pushed);

        $fake->assertNotPushed(JobStub::class);
        $fake->assertPushed(JobToFakeStub::class);
    }

    public function testAssertPushedWithClosure(): void
    {
        $this->fake->push($this->job);

        $this->fake->assertPushed(function (JobStub $job): bool {
            return true;
        });
    }

    public function testAssertPushedWithArrayOfProperties(): void
    {
        $this->fake->pushOn('high', new JobWithPropertiesStub('pending', new ModelForQueueFakeStub(['id' => 1])));

        $this->fake->assertPushed(JobWithPropertiesStub::class, ['status' => 'pending', 'model' => new ModelForQueueFakeStub(['id' => 1])]);
        $this->fake->assertPushedOn('high', JobWithPropertiesStub::class, ['status' => 'pending']);
        $this->fake->assertNotPushed(JobWithPropertiesStub::class, ['status' => 'complete']);
        $this->fake->assertNotPushed(JobWithPropertiesStub::class, ['model' => new ModelForQueueFakeStub(['id' => 2])]);
    }

    public function testAssertPushedWithArrayOfPropertiesDoesNotMatchMissingOrMismatchedProperties(): void
    {
        $this->fake->push(new JobWithPropertiesStub('pending'));

        $this->fake->assertNotPushed(JobWithPropertiesStub::class, ['status' => new ModelForQueueFakeStub(['id' => 1])]);
        $this->fake->assertNotPushed(JobWithPropertiesStub::class, ['model' => new ModelForQueueFakeStub(['id' => 1])]);
        $this->fake->assertNotPushed(JobWithPropertiesStub::class, ['missing' => null]);
        $this->fake->assertPushed(JobWithPropertiesStub::class, ['model' => null]);
    }

    public function testQueueSize(): void
    {
        $this->assertEquals(0, $this->fake->size());

        $this->fake->push($this->job);

        $this->assertEquals(1, $this->fake->size());
    }

    public function testQueueSizeAcceptsUnitEnums(): void
    {
        $this->fake->push($this->job, '', QueueNameEnumStub::Foo);

        $this->assertEquals(1, $this->fake->size('foo'));
        $this->assertEquals(1, $this->fake->size(QueueNameEnumStub::Foo));
        $this->assertEquals(0, $this->fake->size(QueueNameEnumStub::Bar));
    }

    public function testAssertNotPushed(): void
    {
        $this->fake->push($this->job);

        try {
            $this->fake->assertNotPushed(JobStub::class);
            $this->fail();
        } catch (ExpectationFailedException $e) {
            $this->assertStringContainsString('The unexpected [Illuminate\Tests\Support\JobStub] job was pushed.', $e->getMessage());
        }
    }

    public function testAssertNotPushedWithClosure(): void
    {
        $this->fake->assertNotPushed(JobStub::class);

        $this->fake->push($this->job);

        try {
            $this->fake->assertNotPushed(function (JobStub $job): bool {
                return true;
            });
            $this->fail();
        } catch (ExpectationFailedException $e) {
            $this->assertStringContainsString('The unexpected [Illuminate\Tests\Support\JobStub] job was pushed.', $e->getMessage());
        }
    }

    public function testAssertPushedOn(): void
    {
        $this->fake->push($this->job, '', 'foo');

        try {
            $this->fake->assertPushedOn('bar', JobStub::class);
            $this->fake->assertPushedOn(QueueNameEnumStub::Bar, JobStub::class);
            $this->fail();
        } catch (ExpectationFailedException $e) {
            $this->assertStringContainsString('The expected [Illuminate\Tests\Support\JobStub] job was not pushed.', $e->getMessage());
        }

        $this->fake->assertPushedOn('foo', JobStub::class);
        $this->fake->assertPushedOn(QueueNameEnumStub::Foo, JobStub::class);
    }

    public function testAssertPushedOnWithClosure(): void
    {
        $this->fake->push($this->job, '', 'foo');

        try {
            $this->fake->assertPushedOn('bar', function (JobStub $job): bool {
                return true;
            });
            $this->fail();
        } catch (ExpectationFailedException $e) {
            $this->assertStringContainsString('The expected [Illuminate\Tests\Support\JobStub] job was not pushed.', $e->getMessage());
        }

        $this->fake->assertPushedOn('foo', function (JobStub $job): bool {
            return true;
        });
    }

    public function testAssertPushedTimes(): void
    {
        $this->fake->push($this->job);
        $this->fake->push($this->job);

        try {
            $this->fake->assertPushed(JobStub::class, 1);
            $this->fail();
        } catch (ExpectationFailedException $e) {
            $this->assertStringContainsString('The expected [Illuminate\Tests\Support\JobStub] job was pushed 2 times instead of 1 time.', $e->getMessage());
        }

        $this->fake->assertPushed(JobStub::class, 2);
    }

    public function testAssertCount(): void
    {
        $this->fake->push(function (): void {
            // Do nothing
        });

        $this->fake->push($this->job);
        $this->fake->push($this->job);

        $this->fake->assertCount(3);
    }

    public function testAssertNothingPushed(): void
    {
        $this->fake->assertNothingPushed();

        $this->fake->push($this->job);

        $this->fake->push(function (): void {
            //
        });

        try {
            $this->fake->assertNothingPushed();
            $this->fail();
        } catch (ExpectationFailedException $e) {
            $this->assertStringContainsString('The following jobs were pushed unexpectedly', $e->getMessage());
            $this->assertStringContainsString($this->job::class, $e->getMessage());
            $this->assertStringContainsString(CallQueuedClosure::class, $e->getMessage());
        }
    }

    public function testAssertPushedUsingBulk(): void
    {
        $this->fake->assertNothingPushed();

        $queue = QueueNameEnumStub::Foo;
        $this->fake->bulk([
            $this->job,
            new JobStub,
        ], null, $queue);

        $this->fake->assertPushedOn('foo', JobStub::class);
        $this->fake->assertPushedOn($queue, JobStub::class);
        $this->fake->assertPushed(JobStub::class, 2);
    }

    public function testBulkRespectsDelayAttribute(): void
    {
        $this->fake->bulk([
            new JobWithDelayAttributeStub,
            new JobStub,
        ], ['foo' => 'bar'], 'redis');

        $this->assertSame(1, $this->fake->delayedSize('redis'));
        $this->fake->assertPushedOn('redis', JobWithDelayAttributeStub::class);
        $this->fake->assertPushed(JobWithDelayAttributeStub::class, function ($job, $queue, $data): bool {
            return $queue === 'redis' && $data === ['foo' => 'bar'];
        });
        $this->fake->assertPushedOn('redis', JobStub::class);
    }

    public function testBulkRespectsRuntimeDelay(): void
    {
        $job = (new JobWithRuntimeDelayStub)->delay(30);

        $this->fake->bulk([$job], '', 'redis');

        $this->assertSame(1, $this->fake->delayedSize('redis'));
        $this->fake->assertPushedOn('redis', JobWithRuntimeDelayStub::class);
    }

    public function testPushOnAndLaterOnAcceptUnitEnums(): void
    {
        $this->fake->pushOn(QueueNameEnumStub::Foo, $this->job);
        $this->fake->laterOn(QueueNameEnumStub::Bar, 10, new JobToFakeStub);

        $this->fake->assertPushedOn('foo', JobStub::class);
        $this->fake->assertPushedOn('bar', JobToFakeStub::class);
    }

    public function testAssertPushedWithChainUsingClassesOrObjectsArray(): void
    {
        $this->fake->push(new JobWithChainStub([
            new JobStub,
        ]));

        $this->fake->assertPushedWithChain(JobWithChainStub::class, [
            JobStub::class,
        ]);

        $this->fake->assertPushedWithChain(JobWithChainStub::class, [
            new JobStub,
        ]);
    }

    public function testAssertPushedWithoutChain(): void
    {
        $this->fake->push(new JobWithChainStub([]));

        $this->fake->assertPushedWithoutChain(JobWithChainStub::class);
    }

    public function testAssertPushedWithChainSameJobDifferentChains(): void
    {
        $this->fake->push(new JobWithChainStub([
            new JobStub,
        ]));
        $this->fake->push(new JobWithChainStub([
            new JobStub,
            new JobStub,
        ]));

        $this->fake->assertPushedWithChain(JobWithChainStub::class, [
            JobStub::class,
        ]);

        $this->fake->assertPushedWithChain(JobWithChainStub::class, [
            JobStub::class,
            JobStub::class,
        ]);
    }

    public function testAssertPushedWithChainUsingCallback(): void
    {
        $this->fake->push(new JobWithChainAndParameterStub('first', [
            new JobStub,
            new JobStub,
        ]));

        $this->fake->push(new JobWithChainAndParameterStub('second', [
            new JobStub,
        ]));

        $this->fake->assertPushedWithChain(JobWithChainAndParameterStub::class, [
            JobStub::class,
        ], function ($job): bool {
            return $job->parameter === 'second';
        });

        try {
            $this->fake->assertPushedWithChain(JobWithChainAndParameterStub::class, [
                JobStub::class,
                JobStub::class,
            ], function ($job): bool {
                return $job->parameter === 'second';
            });
            $this->fail();
        } catch (ExpectationFailedException $e) {
            $this->assertStringContainsString('The expected chain was not pushed.', $e->getMessage());
        }
    }

    public function testAssertPushedWithChainErrorHandling(): void
    {
        try {
            $this->fake->assertPushedWithChain(JobWithChainStub::class, []);
            $this->fail();
        } catch (ExpectationFailedException $e) {
            $this->assertStringContainsString('The expected [Illuminate\Tests\Support\JobWithChainStub] job was not pushed.', $e->getMessage());
        }

        $this->fake->push(new JobWithChainStub([
            new JobStub,
        ]));

        try {
            $this->fake->assertPushedWithChain(JobWithChainStub::class, []);
            $this->fail();
        } catch (ExpectationFailedException $e) {
            $this->assertStringContainsString('The expected chain can not be empty.', $e->getMessage());
        }

        try {
            $this->fake->assertPushedWithChain(JobWithChainStub::class, [
                new JobStub,
                new JobStub,
            ]);
            $this->fail();
        } catch (ExpectationFailedException $e) {
            $this->assertStringContainsString('The expected chain was not pushed.', $e->getMessage());
        }

        try {
            $this->fake->assertPushedWithChain(JobWithChainStub::class, [
                JobStub::class,
                JobStub::class,
            ]);
            $this->fail();
        } catch (ExpectationFailedException $e) {
            $this->assertStringContainsString('The expected chain was not pushed.', $e->getMessage());
        }
    }

    public function testCallUndefinedMethodErrorHandling(): void
    {
        try {
            $this->fake->undefinedMethod();
        } catch (BadMethodCallException $e) {
            $this->assertSame(sprintf(
                'Call to undefined method %s::%s()', $this->fake::class, 'undefinedMethod'
            ), $e->getMessage());
        }
    }

    public function testAssertClosurePushed(): void
    {
        $this->fake->push(function (): void {
            // Do nothing
        });

        $this->fake->assertClosurePushed();
    }

    public function testAssertClosurePushedWithTimes(): void
    {
        $this->fake->push(function (): void {
            // Do nothing
        });

        $this->fake->push(function (): void {
            // Do nothing
        });

        $this->fake->assertClosurePushed(2);
    }

    public function testAssertClosureNotPushed(): void
    {
        $this->fake->push($this->job);

        $this->fake->assertClosureNotPushed();
    }

    public function testItDoesntFakeJobsPassedViaExcept(): void
    {
        $job = new JobStub;

        $queue = new QueueFakeTestRecordingQueue;

        $fake = (new QueueFake(new Application, [], $queue))->except(JobStub::class);

        $fake->push($job);
        $fake->push(new JobToFakeStub());

        $this->assertSame([[$job, '', null]], $queue->pushed);

        $fake->assertNotPushed(JobStub::class);
        $fake->assertPushed(JobToFakeStub::class);
    }

    public function testItCanSerializeAndRestoreJobs(): void
    {
        // confirm that the default behavior is maintained
        $this->fake->push(new JobWithSerialization('hello'));
        $this->fake->assertPushed(JobWithSerialization::class, fn ($job): bool => $job->value === 'hello');

        $job = new JobWithSerialization('hello');

        $fake = new QueueFake(new Application);
        $fake->serializeAndRestore();
        $fake->push($job);

        $fake->assertPushed(
            JobWithSerialization::class,
            fn ($job): bool => $job->value === 'hello-serialized-unserialized'
        );
    }

    public function testItCanInvokeCallbacksBeforeAndAfterPushingFakedJobs(): void
    {
        $steps = [];

        $this->fake->beforePushing(function ($job, $data, $queue) use (&$steps): void {
            $steps[] = ['before', is_object($job) ? $job::class : $job, $data, $queue];
        });

        $this->fake->beforePushing(function ($job, $data, $queue) use (&$steps): void {
            $steps[] = ['before again', is_object($job) ? $job::class : $job, $data, $queue];
        });

        $this->fake->afterPushing(function ($job, $data, $queue) use (&$steps): void {
            $steps[] = ['after', is_object($job) ? $job::class : $job, $data, $queue];
        });

        $this->fake->afterPushing(function ($job, $data, $queue) use (&$steps): void {
            $steps[] = ['after again', is_object($job) ? $job::class : $job, $data, $queue];
        });

        $this->fake->push($this->job, ['foo' => 'bar'], 'redis');

        $this->assertSame([
            ['before', JobStub::class, ['foo' => 'bar'], 'redis'],
            ['before again', JobStub::class, ['foo' => 'bar'], 'redis'],
            ['after', JobStub::class, ['foo' => 'bar'], 'redis'],
            ['after again', JobStub::class, ['foo' => 'bar'], 'redis'],
        ], $steps);
    }

    public function testItCanInvokeCallbacksBeforeAndAfterPushingDispatchedJobs(): void
    {
        $job = new JobStub;
        $steps = [];

        $queue = new QueueFakeTestRecordingQueue;

        $fake = (new QueueFake(new Application, [], $queue))
            ->except(JobStub::class)
            ->beforePushing(function ($job, $data, $queue) use (&$steps): void {
                $steps[] = ['before', is_object($job) ? $job::class : $job, $data, $queue];
            })
            ->beforePushing(function ($job, $data, $queue) use (&$steps): void {
                $steps[] = ['before again', is_object($job) ? $job::class : $job, $data, $queue];
            })
            ->afterPushing(function ($job, $data, $queue) use (&$steps): void {
                $steps[] = ['after', is_object($job) ? $job::class : $job, $data, $queue];
            })
            ->afterPushing(function ($job, $data, $queue) use (&$steps): void {
                $steps[] = ['after again', is_object($job) ? $job::class : $job, $data, $queue];
            });

        $fake->push($job, ['foo' => 'bar'], 'redis');

        $this->assertSame([[$job, ['foo' => 'bar'], 'redis']], $queue->pushed);
        $this->assertSame([
            ['before', JobStub::class, ['foo' => 'bar'], 'redis'],
            ['before again', JobStub::class, ['foo' => 'bar'], 'redis'],
            ['after', JobStub::class, ['foo' => 'bar'], 'redis'],
            ['after again', JobStub::class, ['foo' => 'bar'], 'redis'],
        ], $steps);
    }

    public function testItCanFakePushedJobsWithClassAndPayload(): void
    {
        $fake = new QueueFake(new Application, ['JobStub']);

        $this->assertTrue($fake->shouldFakeJob('JobStub'));

        $fake->push('JobStub', ['job' => 'payload']);

        $fake->assertPushed('JobStub');
        $fake->assertPushed('JobStub', 1);
        $fake->assertPushed('JobStub', fn ($job, $queue, $payload): bool => $payload === ['job' => 'payload']);
    }

    public function testAssertChainUsingClassesOrObjectsArray(): void
    {
        $job = new JobWithChainStub([
            new JobStub,
        ]);

        $job->assertHasChain([
            JobStub::class,
        ]);

        $job->assertHasChain([
            new JobStub(),
        ]);
    }

    public function testAssertNoChain(): void
    {
        $job = new JobWithChainStub([]);

        $job->assertDoesntHaveChain();
    }

    public function testAssertChainErrorHandling(): void
    {
        $job = new JobWithChainStub([
            new JobStub,
        ]);

        try {
            $job->assertHasChain([]);
            $this->fail();
        } catch (ExpectationFailedException $e) {
            $this->assertStringContainsString('The expected chain can not be empty.', $e->getMessage());
        }

        try {
            $job->assertHasChain([
                new JobStub,
                new JobStub,
            ]);
            $this->fail();
        } catch (ExpectationFailedException $e) {
            $this->assertStringContainsString('The job does not have the expected chain.', $e->getMessage());
        }

        try {
            $job->assertHasChain([
                JobStub::class,
                JobStub::class,
            ]);
            $this->fail();
        } catch (ExpectationFailedException $e) {
            $this->assertStringContainsString('The job does not have the expected chain.', $e->getMessage());
        }

        try {
            $job->assertDoesntHaveChain();
            $this->fail();
        } catch (ExpectationFailedException $e) {
            $this->assertStringContainsString('The job has chained jobs.', $e->getMessage());
        }
    }

    public function testPendingJobs(): void
    {
        $this->fake->push($this->job, '', 'foo');
        $this->fake->push(new JobToFakeStub, '', 'bar');

        $pending = $this->fake->pendingJobs('foo');

        $this->assertCount(1, $pending);
        $this->assertInstanceOf(InspectedJob::class, $pending->first());
        $this->assertIsString($pending->first()->uuid);
        $this->assertSame(JobStub::class, $pending->first()->name);
        $this->assertSame(0, $pending->first()->attempts);
        $this->assertSame('foo', $pending->first()->queue);
    }

    public function testPendingJobsAcceptsUnitEnums(): void
    {
        $this->fake->push($this->job, '', QueueNameEnumStub::Foo);
        $this->fake->push(new JobToFakeStub, '', QueueNameEnumStub::Bar);

        $pending = $this->fake->pendingJobs(QueueNameEnumStub::Foo);

        $this->assertCount(1, $pending);
        $this->assertSame(JobStub::class, $pending->first()->name);
    }

    public function testAllPendingJobs(): void
    {
        $this->fake->push($this->job, '', 'foo');
        $this->fake->push(new JobToFakeStub, '', 'bar');

        $pending = $this->fake->allPendingJobs();

        $this->assertCount(2, $pending);
        $this->assertInstanceOf(InspectedJob::class, $pending->first());
        $this->assertCount(2, $pending->pluck('uuid')->unique());
        $this->assertTrue($pending->contains(fn ($job): bool => $job->name === JobStub::class));
        $this->assertTrue($pending->contains(fn ($job): bool => $job->name === JobToFakeStub::class));
    }

    public function testTotalSize(): void
    {
        $this->fake->push($this->job, '', 'foo');
        $this->fake->later(10, new JobToFakeStub, '', 'bar');
        $this->fake->reserve(new JobToFakeStub, 'baz');

        $this->assertSame(3, $this->fake->totalSize());
    }

    public function testTotalPendingSize(): void
    {
        $this->fake->push($this->job, '', 'foo');
        $this->fake->push(new JobToFakeStub, '', 'bar');

        $this->assertSame(2, $this->fake->totalPendingSize());
    }

    public function testDelayedJobs(): void
    {
        $this->fake->later(10, $this->job, '', 'foo');
        $this->fake->later(10, new JobToFakeStub, '', 'bar');

        $delayed = $this->fake->delayedJobs('foo');

        $this->assertCount(1, $delayed);
        $this->assertInstanceOf(InspectedJob::class, $delayed->first());
        $this->assertIsString($delayed->first()->uuid);
        $this->assertSame(JobStub::class, $delayed->first()->name);
        $this->assertSame(0, $delayed->first()->attempts);
        $this->assertSame('foo', $delayed->first()->queue);
    }

    public function testAllDelayedJobs(): void
    {
        $this->fake->later(10, $this->job, '', 'foo');
        $this->fake->later(10, new JobToFakeStub, '', 'bar');

        $delayed = $this->fake->allDelayedJobs();

        $this->assertCount(2, $delayed);
        $this->assertInstanceOf(InspectedJob::class, $delayed->first());
        $this->assertCount(2, $delayed->pluck('uuid')->unique());
        $this->assertTrue($delayed->contains(fn ($job): bool => $job->name === JobStub::class));
        $this->assertTrue($delayed->contains(fn ($job): bool => $job->name === JobToFakeStub::class));
    }

    public function testTotalDelayedSize(): void
    {
        $this->fake->later(10, $this->job, '', 'foo');
        $this->fake->later(10, new JobToFakeStub, '', 'bar');

        $this->assertSame(2, $this->fake->totalDelayedSize());
    }

    public function testDelayedSize(): void
    {
        $this->fake->later(10, $this->job, '', 'foo');
        $this->fake->later(10, new JobToFakeStub, '', 'bar');

        $this->assertSame(1, $this->fake->delayedSize('foo'));
        $this->assertSame(1, $this->fake->delayedSize('bar'));
        $this->assertSame(0, $this->fake->delayedSize('baz'));
    }

    public function testDelayedJobsAreStillPushed(): void
    {
        $this->fake->later(10, $this->job, '', 'foo');

        $this->fake->assertPushedOn('foo', JobStub::class);
    }

    public function testCreationTimeOfOldestPendingJob(): void
    {
        Carbon::setTestNow($now = Carbon::now());

        $this->assertNull($this->fake->creationTimeOfOldestPendingJob('foo'));

        $this->fake->push($this->job, '', 'foo');

        Carbon::setTestNow($now->copy()->addMinutes(5));

        $this->fake->push(new JobToFakeStub, '', 'foo');

        $this->assertSame($now->getTimestamp(), $this->fake->creationTimeOfOldestPendingJob('foo'));
    }

    public function testReservedJobs(): void
    {
        $this->fake->reserve($this->job, 'foo');
        $this->fake->reserve(new JobToFakeStub, 'bar');

        $reserved = $this->fake->reservedJobs('foo');

        $this->assertCount(1, $reserved);
        $this->assertInstanceOf(InspectedJob::class, $reserved->first());
        $this->assertIsString($reserved->first()->uuid);
        $this->assertSame(JobStub::class, $reserved->first()->name);
        $this->assertSame(0, $reserved->first()->attempts);
        $this->assertSame('foo', $reserved->first()->queue);
    }

    public function testAllReservedJobs(): void
    {
        $this->fake->reserve($this->job, 'foo');
        $this->fake->reserve(new JobToFakeStub, 'bar');

        $reserved = $this->fake->allReservedJobs();

        $this->assertCount(2, $reserved);
        $this->assertInstanceOf(InspectedJob::class, $reserved->first());
        $this->assertTrue($reserved->contains(fn ($job): bool => $job->name === JobStub::class));
        $this->assertTrue($reserved->contains(fn ($job): bool => $job->name === JobToFakeStub::class));
    }

    public function testTotalReservedSize(): void
    {
        $this->fake->reserve($this->job, 'foo');
        $this->fake->reserve(new JobToFakeStub, 'bar');

        $this->assertSame(2, $this->fake->totalReservedSize());
    }

    public function testReservedSize(): void
    {
        $this->fake->reserve($this->job, 'foo');
        $this->fake->reserve(new JobToFakeStub, 'bar');

        $this->assertSame(1, $this->fake->reservedSize('foo'));
        $this->assertSame(1, $this->fake->reservedSize('bar'));
        $this->assertSame(0, $this->fake->reservedSize('baz'));
    }

    public function testReservedJobsAreNotPushed(): void
    {
        $this->fake->reserve($this->job, 'foo');

        $this->fake->assertNotPushed(JobStub::class);
    }

    public function testClearReserved(): void
    {
        $this->fake->reserve($this->job, 'foo');
        $this->fake->reserve(new JobToFakeStub, 'bar');

        $this->fake->clearReserved();

        $this->assertSame(0, $this->fake->reservedSize('foo'));
        $this->assertSame(0, $this->fake->reservedSize('bar'));
    }

    public function testGetRawPushes(): void
    {
        $this->fake->pushRaw('some-payload', null, ['options' => 'yeah']);
        $this->fake->pushRaw('some-other-payload', 'my-queue', ['options' => 'also yeah']);

        $actualPushedRaw = $this->fake->rawPushes();

        $this->assertEqualsCanonicalizing([
            ['payload' => 'some-payload', 'queue' => null, 'options' => ['options' => 'yeah']],
            ['payload' => 'some-other-payload', 'queue' => 'my-queue', 'options' => ['options' => 'also yeah']],
        ], $actualPushedRaw);
    }

    public function testRawPushesAcceptUnitEnums(): void
    {
        $this->fake->pushRaw('some-payload', QueueNameEnumStub::Foo, ['options' => 'yeah']);

        $this->assertEqualsCanonicalizing([
            ['payload' => 'some-payload', 'queue' => 'foo', 'options' => ['options' => 'yeah']],
        ], $this->fake->rawPushes());

        $pushedRaw = $this->fake->pushedRaw(
            fn ($payload, $queue, $options): bool => $payload === 'some-payload'
                && $queue === 'foo'
                && $options['options'] === 'yeah'
        );

        $this->assertCount(1, $pushedRaw);
    }

    public function testPushedRaw(): void
    {
        $this->fake->pushRaw('some-payload', null, ['options' => 'yeah']);
        $this->fake->pushRaw('some-other-payload', 'my-queue', ['options' => 'also yeah']);

        $this->assertCount(2, $this->fake->pushedRaw());

        $pushedRaw = $this->fake->pushedRaw(fn ($payload): bool => $payload === 'some-payload');
        $this->assertCount(1, $pushedRaw);
        $this->assertEqualsCanonicalizing(
            ['payload' => 'some-payload', 'queue' => null, 'options' => ['options' => 'yeah']],
            $pushedRaw[0]
        );

        $pushedRaw = $this->fake->pushedRaw(
            fn ($payload, $queue, $options): bool => $payload === 'some-other-payload'
                && $queue === 'my-queue'
                && $options['options'] === 'also yeah'
        );
        $this->assertCount(1, $pushedRaw);

        $pushedRaw = $this->fake->pushedRaw(fn ($payload, $queue, $options): bool => $options === []);
        $this->assertCount(0, $pushedRaw);
    }
}

enum QueueNameEnumStub: string
{
    case Foo = 'foo';
    case Bar = 'bar';
}

class JobStub
{
    public function handle(): void
    {
        //
    }
}

class JobToFakeStub
{
    public function handle(): void
    {
        //
    }
}

class JobWithPropertiesStub
{
    public function __construct(public string $status, public ?ModelForQueueFakeStub $model = null)
    {
    }
}

class ModelForQueueFakeStub extends Model
{
    protected $guarded = [];
}

#[Delay(15)]
class JobWithDelayAttributeStub
{
    use Queueable;

    public function handle(): void
    {
        //
    }
}

class JobWithRuntimeDelayStub
{
    use Queueable;

    public function handle(): void
    {
        //
    }
}

class JobWithChainStub
{
    use Queueable;

    public function __construct($chain)
    {
        $this->chain($chain);
    }

    public function handle(): void
    {
        //
    }
}

class JobWithChainAndParameterStub
{
    use Queueable;

    public $parameter;

    public function __construct($parameter, $chain)
    {
        $this->parameter = $parameter;
        $this->chain($chain);
    }

    public function handle(): void
    {
        //
    }
}

class JobWithSerialization
{
    use Queueable;

    public function __construct(public $value)
    {
    }

    public function __serialize(): array
    {
        return ['value' => $this->value.'-serialized'];
    }

    public function __unserialize(array $data): void
    {
        $this->value = $data['value'].'-unserialized';
    }
}

class QueueFakeTestRecordingQueue extends NullQueue
{
    public array $pushed = [];

    public function push($job, $data = '', $queue = null): void
    {
        $this->pushed[] = [$job, $data, $queue];
    }
}
