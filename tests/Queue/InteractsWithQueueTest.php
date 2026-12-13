<?php

namespace Illuminate\Tests\Queue;

use Exception;
use Illuminate\Contracts\Queue\Job;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\Jobs\FakeJob;
use InvalidArgumentException;
use JMac\Testing\Double;
use JMac\Testing\Integrations\PHPUnit\VerifiesDoubles;
use JMac\Testing\Matching\Argument;
use PHPUnit\Framework\Attributes\TestWith;
use PHPUnit\Framework\ExpectationFailedException;
use PHPUnit\Framework\TestCase;
use RuntimeException;

class InteractsWithQueueTest extends TestCase
{
    use VerifiesDoubles;

    public function testCreatesAnExceptionFromString()
    {
        $queueJob = Double::for(Job::class);
        $queueJob->expects('fail')->with(Argument::satisfies(function ($e): bool {
            $this->assertInstanceOf(Exception::class, $e);
            $this->assertSame('Whoops!', $e->getMessage());

            return true;
        }));

        $job = new class
        {
            use InteractsWithQueue;

            public $job;
        };

        $job->job = $queueJob;
        $job->fail('Whoops!');
    }

    public function testReleaseUsingBackoffUsesTheDelayForTheCurrentAttempt()
    {
        $job = $this->jobWithBackoff('10,30,60', attempts: 2);

        $job->releaseUsingBackoff();

        $this->assertSame(30, $job->job->releaseDelay);
    }

    public function testReleaseUsingBackoffUsesTheLastDelayWhenAttemptsExceedTheSchedule()
    {
        $job = $this->jobWithBackoff('10,30,60', attempts: 5);

        $job->releaseUsingBackoff();

        $this->assertSame(60, $job->job->releaseDelay);
    }

    public function testReleaseUsingBackoffSupportsASingleValue()
    {
        $job = $this->jobWithBackoff(15, attempts: 3);

        $job->releaseUsingBackoff();

        $this->assertSame(15, $job->job->releaseDelay);
    }

    public function testReleaseUsingBackoffReleasesImmediatelyWithoutABackoff()
    {
        $job = $this->jobWithBackoff(null, attempts: 1);

        $job->releaseUsingBackoff();

        $this->assertTrue($job->job->isReleased());
        $this->assertSame(0, $job->job->releaseDelay);
    }

    public function testFakedReleaseCanBeAsserted()
    {
        $job = $this->jobWithFakeQueueInteractions();

        $job->release(30);

        $job->assertReleased();
        $job->assertReleased(30);
        $job->assertNotDeleted();
        $job->assertNotFailed();
    }

    public function testFakedDeletionCanBeAsserted()
    {
        $job = $this->jobWithFakeQueueInteractions();

        $job->delete();

        $job->assertDeleted();
        $job->assertNotReleased();
    }

    public function testFakedFailureCanBeAsserted()
    {
        $job = $this->jobWithFakeQueueInteractions();

        $job->fail(new InvalidArgumentException('Whoops!', 3));

        $job->assertFailed();
        $job->assertFailedWith(InvalidArgumentException::class);
        $job->assertFailedWith(new InvalidArgumentException('Whoops!', 3));
    }

    public function testFakedFailureCanBeAssertedByMessage()
    {
        $job = $this->jobWithFakeQueueInteractions();

        $job->fail('Whoops!');

        $job->assertFailedWith('Whoops!');
    }

    #[TestWith(['delete', 'assertReleased', 'Job was expected to be released, but was not.'])]
    #[TestWith(['release', 'assertNotReleased', 'Job was unexpectedly released.'])]
    #[TestWith(['release', 'assertDeleted', 'Job was expected to be deleted, but was not.'])]
    #[TestWith(['delete', 'assertNotDeleted', 'Job was unexpectedly deleted.'])]
    #[TestWith(['delete', 'assertFailed', 'Job was expected to be manually failed, but was not.'])]
    #[TestWith(['fail', 'assertNotFailed', 'Job was unexpectedly failed manually.'])]
    public function testFakedInteractionAssertionsFailWhenNotMet(string $interaction, string $assertion, string $message)
    {
        $job = $this->jobWithFakeQueueInteractions();

        $job->{$interaction}();

        $this->expectException(ExpectationFailedException::class);
        $this->expectExceptionMessage($message);

        $job->{$assertion}();
    }

    public function testAssertReleasedFailsWhenTheDelayDoesNotMatch()
    {
        $job = $this->jobWithFakeQueueInteractions();

        $job->release(30);

        $this->expectException(ExpectationFailedException::class);
        $this->expectExceptionMessage('Expected job to be released with delay of [60] seconds, but was released with delay of [30] seconds.');

        $job->assertReleased(60);
    }

    public function testQueueInteractionsMustBeFakedBeforeAsserting()
    {
        $job = new class
        {
            use InteractsWithQueue;
        };

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('Queue interactions have not been faked.');

        $job->assertReleased();
    }

    protected function jobWithBackoff($backoff, int $attempts)
    {
        $job = new class
        {
            use InteractsWithQueue;

            public $job;
        };

        $job->job = new class($backoff, $attempts) extends FakeJob
        {
            public function __construct(protected $backoff, protected int $attemptCount)
            {
                //
            }

            public function backoff()
            {
                return $this->backoff;
            }

            public function attempts()
            {
                return $this->attemptCount;
            }
        };

        return $job;
    }

    protected function jobWithFakeQueueInteractions()
    {
        return (new class
        {
            use InteractsWithQueue;
        })->withFakeQueueInteractions();
    }
}
