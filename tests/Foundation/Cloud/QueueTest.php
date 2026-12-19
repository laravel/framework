<?php

namespace Illuminate\Tests\Foundation\Cloud;

use Aws\CommandInterface;
use Aws\Credentials\Credentials;
use Aws\Exception\AwsException;
use Aws\MockHandler;
use Aws\Result;
use Aws\Sqs\SqsClient;
use Exception;
use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Database\LostConnectionDetector;
use Illuminate\Foundation\Cloud\AgentAwareLostConnectionDetector;
use Illuminate\Foundation\Cloud\AgentUnreachableException;
use Illuminate\Foundation\Cloud\CloudJob;
use Illuminate\Foundation\Cloud\Events;
use Illuminate\Foundation\Cloud\ExceptionReporter;
use Illuminate\Foundation\Cloud\FailedJobProvider;
use Illuminate\Foundation\Cloud\ManagedQueueNotFoundException;
use Illuminate\Foundation\Cloud\Queue;
use Illuminate\Foundation\Cloud\QueueConnector;
use Illuminate\Foundation\CloudBootstrapper;
use Illuminate\Foundation\Exceptions\Renderer\Mappers\BladeMapper;
use Illuminate\Foundation\Testing\DatabaseMigrations;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\HttpClientException;
use Illuminate\Http\Client\Request;
use Illuminate\Http\Client\RequestException;
use Illuminate\Queue\Connectors\ConnectorInterface;
use Illuminate\Queue\Connectors\SqsConnector;
use Illuminate\Queue\Events\WorkerStopping;
use Illuminate\Queue\Failed\FileFailedJobProvider;
use Illuminate\Queue\Jobs\FakeJob;
use Illuminate\Queue\Jobs\SqsJob;
use Illuminate\Queue\SqsQueue;
use Illuminate\Queue\Worker;
use Illuminate\Queue\WorkerStopReason;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\LazyCollection;
use Illuminate\Support\Sleep;
use Illuminate\Support\Str;
use Illuminate\Support\Testing\Fakes\QueueFake;
use InvalidArgumentException;
use Orchestra\Testbench\Attributes\WithMigration;
use Orchestra\Testbench\TestCase;
use PHPUnit\Framework\Attributes\RequiresPhpExtension;
use PHPUnit\Framework\Attributes\TestWith;
use Ramsey\Uuid\Uuid;
use RuntimeException;
use Throwable;

use function strlen;

#[WithMigration]
#[WithMigration('laravel', 'queue')]
class QueueTest extends TestCase
{
    use DatabaseMigrations;

    /**
     * The original $_SERVER['argv'], restored in tearDown() after fakeQueue()
     * spoofs a queue:work worker.
     *
     * @var array|null
     */
    private $savedArgv;

    protected function defineEnvironment($app): void
    {
        $app['config']->set('app.key', Str::random(32));
    }

    protected function setUp(): void
    {
        $this->savedArgv = $_SERVER['argv'];

        Worker::$restartable = true;
        Worker::$pausable = true;
        Worker::$memoryExceededExitCode = null;
        Worker::$timedOutExitCode = null;
        Worker::killUsing(null);
        $_SERVER['LARAVEL_CLOUD'] = '1';
        $_SERVER['LARAVEL_CLOUD_MANAGED_QUEUES_CONFIG'] = json_encode([
            'driver' => 'cloud',
            'connection' => [
                'driver' => 'sqs',
                'region' => 'us-east-2',
                'prefix' => 'https://sqs.us-east-2.amazonaws.com/1234567',
                'suffix' => '-env-8280cf2c-2081-47e8-a1f1-9cdfcba8618f',
                'queue' => 'default',
            ],
        ]);

        parent::setUp();

        $this->app['config']->set('queue.connections.cloud', json_decode($_SERVER['LARAVEL_CLOUD_MANAGED_QUEUES_CONFIG'], true));
        Http::preventStrayRequests();
        Sleep::fake(syncWithCarbon: true);
    }

    protected function tearDown(): void
    {
        // Restore before the parent tears down (and even when setUp failed) so
        // a spoofed queue:work argv never leaks into the rest of the process.
        if ($this->savedArgv !== null) {
            $_SERVER['argv'] = $this->savedArgv;
            $this->savedArgv = null;
        }

        parent::tearDown();

        unset($_SERVER['LARAVEL_CLOUD'], $_SERVER['LARAVEL_CLOUD_MANAGED_QUEUES_CONFIG']);
        Worker::$restartable = true;
        Worker::$pausable = true;
        Worker::$memoryExceededExitCode = null;
        Worker::$timedOutExitCode = null;
        Worker::killUsing(null);
    }

    public function testItDisablesQueueRestartPollingForManagedQueues(): void
    {
        $argv = $_SERVER['argv'];
        $_SERVER['argv'] = ['artisan', 'queue:work'];

        try {
            CloudBootstrapper::registerEvents($this->app);
            CloudBootstrapper::bootManagedQueues($this->app);
            $this->assertTrue(Worker::$restartable);

            $this->app['queue']->connection('cloud');
            $this->assertFalse(Worker::$restartable);
        } finally {
            $_SERVER['argv'] = $argv;
        }
    }

    public function testItDisablesQueuePausePollingForManagedQueues(): void
    {
        $argv = $_SERVER['argv'];
        $_SERVER['argv'] = ['artisan', 'queue:work'];

        try {
            CloudBootstrapper::registerEvents($this->app);
            CloudBootstrapper::bootManagedQueues($this->app);
            $this->assertTrue(Worker::$pausable);

            $this->app['queue']->connection('cloud');
            $this->assertFalse(Worker::$pausable);
        } finally {
            $_SERVER['argv'] = $argv;
        }
    }

    public function testItDefaultsTheMemoryExceededExitCodeForManagedQueues(): void
    {
        $argv = $_SERVER['argv'];
        $_SERVER['argv'] = ['artisan', 'queue:work'];

        try {
            CloudBootstrapper::registerEvents($this->app);
            CloudBootstrapper::bootManagedQueues($this->app);

            Worker::$memoryExceededExitCode = Worker::EXIT_SUCCESS;
            $this->assertSame(Worker::EXIT_SUCCESS, Worker::$memoryExceededExitCode);

            $this->app['queue']->connection('cloud');
            $this->assertNull(Worker::$memoryExceededExitCode);
        } finally {
            $_SERVER['argv'] = $argv;
        }
    }

    #[RequiresPhpExtension('pcntl')]
    public function testItExitsWithTheTimedOutExitCodeWhenKilledForManagedQueues(): void
    {
        $argv = $_SERVER['argv'];
        $_SERVER['argv'] = ['artisan', 'queue:work'];

        try {
            CloudBootstrapper::registerEvents($this->app);
            CloudBootstrapper::bootManagedQueues($this->app);

            Worker::$timedOutExitCode = null;
            Worker::killUsing(null);

            $this->assertNull(Worker::$timedOutExitCode);

            $this->app['queue']->connection('cloud');
            $this->assertSame(124, Worker::$timedOutExitCode);

            if (($pid = pcntl_fork()) === 0) {
                $this->app['queue.worker']->kill(Worker::$timedOutExitCode, reason: WorkerStopReason::TimedOut);
            }

            pcntl_waitpid($pid, $status);

            $this->assertTrue(pcntl_wifexited($status));
            $this->assertSame(124, pcntl_wexitstatus($status));
        } finally {
            Worker::$timedOutExitCode = null;
            Worker::killUsing(null);

            $_SERVER['argv'] = $argv;
        }
    }

    public function testItConfiguresCloudConnectionFromManagedQueuesConfig(): void
    {
        $this->app['config']->set('queue.connections.cloud', null);

        CloudBootstrapper::configureManagedQueues($this->app);

        $expected = json_decode($_SERVER['LARAVEL_CLOUD_MANAGED_QUEUES_CONFIG'], true);
        $expected['connection']['after_commit'] = false;
        $expected['connection']['overflow'] = [
            'enabled' => false,
            'store' => null,
            'always' => false,
            'delete_after_processing' => true,
        ];
        $expected['connection']['credential_cache'] = [
            'enabled' => false,
            'store' => null,
            'fallback_store' => 'file',
        ];

        $this->assertSame(
            $expected,
            $this->app['config']->get('queue.connections.cloud'),
        );
    }

    public function testItDoesNotConfigureManagedQueuesWhenNotEnabled(): void
    {
        unset($_SERVER['LARAVEL_CLOUD_MANAGED_QUEUES_CONFIG']);
        $this->app['config']->set('queue.connections.cloud', null);

        CloudBootstrapper::configureManagedQueues($this->app);

        $this->assertNull($this->app['config']->get('queue.connections.cloud'));
    }

    public function testItBindsQueueConnectorAndNewsUpSqsConnector(): void
    {
        $this->app->bind(SqsConnector::class, fn (): never => throw new RuntimeException('Should not be resolved'));
        CloudBootstrapper::registerEvents($this->app);
        CloudBootstrapper::bootManagedQueues($this->app);

        $this->assertInstanceOf(QueueConnector::class, $this->app[QueueConnector::class]);
    }

    public function testItBindsCloudQueue(): void
    {
        CloudBootstrapper::registerEvents($this->app);
        CloudBootstrapper::bootManagedQueues($this->app);

        $this->assertInstanceOf(Queue::class, $this->app['queue']->connection('cloud'));
    }

    public function testItBindsCloudEventsAsSingleton(): void
    {
        CloudBootstrapper::registerEvents($this->app);
        CloudBootstrapper::bootManagedQueues($this->app);

        $this->assertFalse($this->app->resolved(Events::class));
        $this->assertSame($this->app[Events::class], $this->app[Events::class]);
    }

    public function testItBindsTheQueueFailer(): void
    {
        CloudBootstrapper::registerEvents($this->app);
        CloudBootstrapper::bootManagedQueues($this->app);

        $this->assertInstanceOf(FailedJobProvider::class, $this->app['queue.failer']);
    }

    public function testItDoesNotRegisterCloudConnectorWhenCloudQueueConnectionIsNotConfigured(): void
    {
        $this->app['config']->set('queue.connections.cloud', null);

        CloudBootstrapper::registerEvents($this->app);
        CloudBootstrapper::bootManagedQueues($this->app);

        $this->expectExceptionObject(new InvalidArgumentException('The [cloud] queue connection has not been configured.'));
        $this->app['queue']->connection('cloud');
    }

    public function testItDoesNotRegisterCloudConnectorWhenCloudQueueConnectionDriverIsNotCloud(): void
    {
        $this->app['config']->set('queue.connections.cloud.driver', 'sqs');
        $originalFailer = $this->app['queue.failer'];

        CloudBootstrapper::bootManagedQueues($this->app);

        $this->assertSame($originalFailer, $this->app['queue.failer']);
    }

    public function testCredentialCachingIsInertWhenTheDriverIsNotCloud(): void
    {
        $this->app['config']->set('queue.connections.cloud.driver', 'sqs');

        CloudBootstrapper::registerEvents($this->app);
        CloudBootstrapper::bootManagedQueues($this->app);

        // The cloud connector - and with it the managed queue credential cache
        // defaults - is never registered when the driver is not "cloud".
        $this->assertFalse($this->app->bound(QueueConnector::class));
    }

    public function testItDefaultsCredentialCachingForAppLevelSqsConnections(): void
    {
        $this->app['config']->set('queue.connections.sqs', ['driver' => 'sqs', 'region' => 'us-east-1', 'queue' => 'default']);
        $this->app['config']->set('queue.connections.redis', ['driver' => 'redis', 'queue' => 'default']);
        $this->app['config']->set('queue.connections.other-sqs', ['driver' => 'sqs', 'credential_cache' => ['enabled' => false]]);

        CloudBootstrapper::configureQueueCredentialCaching($this->app);

        // App-level SQS connections receive the credential cache configuration,
        // but caching remains disabled until it is explicitly enabled.
        $this->assertSame(
            ['enabled' => false, 'store' => null, 'fallback_store' => 'file'],
            $this->app['config']->get('queue.connections.sqs.credential_cache'),
        );

        // Non-SQS connections and explicit configuration are left untouched.
        $this->assertArrayNotHasKey('credential_cache', $this->app['config']->get('queue.connections.redis'));
        $this->assertSame(['enabled' => false], $this->app['config']->get('queue.connections.other-sqs.credential_cache'));
    }

    public function testManagedQueueCredentialsAreServedFromTheSharedCacheWithoutFetching(): void
    {
        $_SERVER['AWS_CONTAINER_CREDENTIALS_FULL_URI'] = 'http://169.254.170.23/v1/credentials';

        try {
            CloudBootstrapper::registerEvents($this->app);
            CloudBootstrapper::configureManagedQueues($this->app);
            config([
                'queue.connections.cloud.connection.credential_cache.enabled' => true,
                'queue.connections.cloud.connection.credential_cache.store' => 'array',
            ]);
            CloudBootstrapper::bootManagedQueues($this->app);

            Cache::store('array')->forever(
                SqsConnector::credentialsCacheKey(config('queue.connections.cloud.connection')),
                new Credentials('cached-key', 'cached-secret', 'cached-token', time() + 3600),
            );

            // A cache hit resolves the fleet-shared credentials without the
            // provider ever contacting the Pod Identity Agent.
            $credentials = $this->app['queue']->connection('cloud')->getSqs()->getCredentials()->wait();

            $this->assertSame('cached-key', $credentials->getAccessKeyId());
            $this->assertSame('cached-secret', $credentials->getSecretKey());
        } finally {
            unset($_SERVER['AWS_CONTAINER_CREDENTIALS_FULL_URI']);
        }
    }

    public function testItDoesNotEmitEventsWhilePoppingWhenNoJobsAreProcessingAndNoJobsAreAvailableToPop(): void
    {
        $eventsFake = $this->fakeEvents();
        [$queue] = $this->fakeQueue();

        $queue->pop();

        $this->assertSame([], $eventsFake->emitted);
    }

    public function testAgentRequestsIgnoreGlobalClientConfiguration(): void
    {
        $options = null;
        $hasGlobalHeader = null;

        $this->fakeEvents();
        Http::globalOptions([
            'force_ip_resolve' => 'v4',
            'connect_timeout' => 5,
            'timeout' => 30,
        ]);
        Http::globalRequestMiddleware(fn ($request) => $request->withHeader('X-Global', 'Foo'));
        Http::fake(function ($request, $requestOptions) use (&$options, &$hasGlobalHeader): void {
            if (str_ends_with($request->url(), '/next')) {
                $options = $requestOptions;
                $hasGlobalHeader = $request->hasHeader('X-Global');
            }
        });

        [$queue] = $this->fakeQueue();

        $queue->pop();

        $this->assertIsArray($options);
        $this->assertArrayNotHasKey('force_ip_resolve', $options);
        $this->assertSame(10, $options['connect_timeout']);
        $this->assertFalse($hasGlobalHeader);
    }

    public function testItEmitsStartedEventWhenJobIsSuccessfullyPopped(): void
    {
        $this->travelTo('2000-01-02 03:04:05.060708');
        $eventsFake = $this->fakeEvents();
        [$queue, $agent] = $this->fakeQueue();

        $agent->pushJob();
        $queue->pop();

        $this->assertSame([[
            '_cloud_event' => 'queue',
            'timestamp' => '2000-01-02 03:04:05.060708',
            'type' => 'started',
            'queue' => 'default',
        ]], $eventsFake->emitted);
    }

    public function testItEmitsProcessedEventWhenNextJobIsAboutToPop(): void
    {
        $this->travelTo('2000-01-02 03:04:05.060708');
        $eventsFake = $this->fakeEvents();
        [$queue, $agent] = $this->fakeQueue();

        $agent->pushJob();
        $queue->pop();
        $this->travel(1)->second();
        $queue->pop();

        $this->assertSame([
            [
                '_cloud_event' => 'queue',
                'timestamp' => '2000-01-02 03:04:05.060708',
                'type' => 'started',
                'queue' => 'default',
            ],
            [
                '_cloud_event' => 'queue',
                'timestamp' => '2000-01-02 03:04:06.060708',
                'type' => 'processed',
                'queue' => 'default',
                'duration_ms' => 1000,
            ],
        ], $eventsFake->emitted);
    }

    public function testItDoesNotEmitEventsForTheSameJobAfterItHasBeenProcessed(): void
    {
        $this->travelTo('2000-01-02 03:04:05.060708');
        $eventsFake = $this->fakeEvents();
        [$queue, $agent] = $this->fakeQueue();

        $agent->pushJob();
        $queue->pop();
        $queue->pop();
        $queue->pop();
        $queue->pop();

        $this->assertCount(2, $eventsFake->emitted);
    }

    public function testItRemembersTheQueueForTheProcessedEvent(): void
    {
        $this->travelTo('2000-01-02 03:04:05.060708');
        $eventsFake = $this->fakeEvents();
        [$queue, $agent] = $this->fakeQueue();

        $agent->pushJob();
        $agent->pushJob();
        // Each pop finishes the previous job, so its processed event must carry
        // the queue that job was popped from, not the queue being popped now.
        // The agent only serves the worker's own queue, so retarget the worker
        // alongside each pop.
        $_SERVER['argv'] = ['artisan', 'queue:work', '--queue=first'];
        $queue->pop('first');
        $_SERVER['argv'] = ['artisan', 'queue:work', '--queue=second'];
        $queue->pop('second');
        $_SERVER['argv'] = ['artisan', 'queue:work', '--queue=third'];
        $queue->pop('third');

        $this->assertSame([
            [
                '_cloud_event' => 'queue',
                'timestamp' => '2000-01-02 03:04:05.060708',
                'type' => 'started',
                'queue' => 'first',
            ],
            [
                '_cloud_event' => 'queue',
                'timestamp' => '2000-01-02 03:04:05.060708',
                'type' => 'processed',
                'queue' => 'first',
                'duration_ms' => 0,
            ], [
                '_cloud_event' => 'queue',
                'timestamp' => '2000-01-02 03:04:05.060708',
                'type' => 'started',
                'queue' => 'second',
            ],
            [
                '_cloud_event' => 'queue',
                'timestamp' => '2000-01-02 03:04:05.060708',
                'type' => 'processed',
                'queue' => 'second',
                'duration_ms' => 0,
            ],
        ], $eventsFake->emitted);
    }

    public function testPopReceivesFromTheAgentForANonDefaultWorkerQueue(): void
    {
        $this->fakeEvents();
        [$queue, $agent] = $this->fakeQueue();
        $agent->pushJob(['messageId' => 'message-id']);

        // A managed worker started for a non-default queue is still served by the
        // agent: the agent polls whatever queue the worker is processing.
        $_SERVER['argv'] = ['artisan', 'queue:work', '--queue=emails'];

        $job = $queue->pop('emails');

        $this->assertInstanceOf(CloudJob::class, $job);
        $this->assertSame('message-id', $job->getJobId());
    }

    public function testPopReadsTheWorkerQueueFromTheSpaceSeparatedQueueOption(): void
    {
        $this->fakeEvents();
        [$queue, $agent] = $this->fakeQueue();
        $agent->pushJob(['messageId' => 'message-id']);

        // The --queue option may be given space-separated rather than with "=".
        $_SERVER['argv'] = ['artisan', 'queue:work', '--queue', 'emails'];

        $job = $queue->pop('emails');

        $this->assertInstanceOf(CloudJob::class, $job);
        $this->assertSame('message-id', $job->getJobId());
    }

    public function testPopReceivesFromSqsWhenTheQueueIsNotTheWorkerQueue(): void
    {
        $this->fakeEvents();
        [$queue, $agent] = $this->fakeQueue();
        $agent->pushJob();

        // A pop for a queue other than the one the worker is processing has no
        // agent feeding it, so it comes from SQS directly and the socket is never
        // polled.
        $_SERVER['argv'] = ['artisan', 'queue:work', '--queue=emails'];

        $this->assertNull($queue->pop('not-the-worker-queue'));

        Http::assertNothingSent();
    }

    public function testPopReceivesFromSqsForAMultiQueueWorker(): void
    {
        $this->fakeEvents();
        [$queue, $agent] = $this->fakeQueue();
        $agent->pushJob();

        // The agent serves a single queue, so a worker spanning several queues
        // (the worker pops each individually) cannot be served by it and falls
        // back to SQS rather than being handed the agent's one queue for all.
        $_SERVER['argv'] = ['artisan', 'queue:work', '--queue=high,low'];

        $this->assertNull($queue->pop('high'));
        $this->assertNull($queue->pop('low'));

        Http::assertNothingSent();
    }

    public function testPopReceivesFromTheAgentWhenTheQueueOptionIsOmitted(): void
    {
        $this->fakeEvents();
        // WorkCommand falls back to the connection's top-level "queue" key when
        // --queue is omitted, so workerQueue() must mirror that exact fallback.
        config(['queue.connections.cloud.queue' => 'emails']);
        [$queue, $agent] = $this->fakeQueue();
        $agent->pushJob(['messageId' => 'message-id']);

        $_SERVER['argv'] = ['artisan', 'queue:work'];

        $job = $queue->pop('emails');

        $this->assertInstanceOf(CloudJob::class, $job);
        $this->assertSame('message-id', $job->getJobId());
    }

    public function testPopReceivesFromSqsWhenNotRunningAsAQueueWorker(): void
    {
        $this->fakeEvents();
        [$queue, $agent] = $this->fakeQueue();
        $agent->pushJob();

        // Outside a queue:work worker (e.g. a web request) the agent sidecar is
        // not serving us, so jobs come from SQS directly.
        $_SERVER['argv'] = ['artisan', 'tinker'];

        $this->assertNull($queue->pop());

        Http::assertNothingSent();
    }

    public function testItEmitsFailedJobEvents(): void
    {
        $this->travelTo('2000-01-02 03:04:05.060708');
        $eventsFake = $this->fakeEvents();
        [$queue, $agent] = $this->fakeQueue();
        $failerFake = $this->fakeFailer();
        $failedJobProvider = new FailedJobProvider($failerFake, $eventsFake, $this->app['encrypter']);
        $failedJobProvider->setQueue($queue);
        $this->app[FailedJobProvider::class] = $failedJobProvider;

        $agent->pushJob();
        $job = $queue->pop();
        $job->fail();
        Str::createUuidsUsingSequence([Uuid::fromString('00dc709e-90c4-70c2-87c8-9b7127d20e8f')]);
        $line = __LINE__ + 1;
        $failedJobProvider->log('cloud', 'default', json_encode(['payload' => 'here', 'displayName' => 'App\\Jobs\\ProcessPodcast']), new RuntimeException('Whoops!'));
        Str::createUuidsNormally();
        $queue->pop();

        unset($eventsFake->emitted[1]['exception']);
        $this->assertSame([
            [
                '_cloud_event' => 'queue',
                'timestamp' => '2000-01-02 03:04:05.060708',
                'type' => 'started',
                'queue' => 'default',
            ],
            [
                '_cloud_event' => 'failed_job',
                'id' => '00dc709e-90c4-70c2-87c8-9b7127d20e8f',
                'queue' => 'default',
                'started_at' => '2000-01-02 03:04:05.060708',
                'attempts' => 1,
                'payload' => json_encode(['payload' => 'here', 'displayName' => 'App\\Jobs\\ProcessPodcast']),
                'exception_preview' => 'RuntimeException: Whoops! in '.__FILE__.':'.$line,
                'job_name' => 'App\\Jobs\\ProcessPodcast',
            ],
            [
                '_cloud_event' => 'queue',
                'timestamp' => '2000-01-02 03:04:05.060708',
                'type' => 'failed',
                'queue' => 'default',
                'duration_ms' => 0,
            ],
        ], $eventsFake->emitted);
    }

    public function testItEmitsTheExceptionIdWithFailedJobEvents(): void
    {
        $eventsFake = $this->fakeEvents();
        [$queue, $agent] = $this->fakeQueue();
        $reporter = new ExceptionReporter(
            $eventsFake,
            fn () => $this->app[BladeMapper::class],
            $this->app->basePath().DIRECTORY_SEPARATOR,
            ['stop' => true],
        );
        $failedJobProvider = new FailedJobProvider($this->fakeFailer(), $eventsFake, $this->app['encrypter'], $reporter);
        $failedJobProvider->setQueue($queue);

        $agent->pushJob();
        $queue->pop()->fail();
        $failedJobProvider->log('cloud', 'default', json_encode([]), $exception = new RuntimeException('Whoops!'));

        // The exception is reported after the job is logged as failed, so the
        // identifier the reporter will use must be the one emitted here.
        $this->assertTrue(Str::isUuid($eventsFake->emitted[1]['exception_id']));
        $this->assertSame($reporter->exceptionId($exception), $eventsFake->emitted[1]['exception_id']);
    }

    public function testTheQueueFailerReportsTheExceptionIdWhenExceptionReportingIsEnabled(): void
    {
        CloudBootstrapper::registerEvents($this->app);
        $eventsFake = $this->fakeEvents();
        [$queue, $agent] = $this->fakeQueue();
        $_SERVER['LARAVEL_CLOUD_EXCEPTIONS'] = json_encode([]);
        CloudBootstrapper::configureExceptions($this->app);
        CloudBootstrapper::registerExceptionReporting($this->app);
        CloudBootstrapper::bootManagedQueues($this->app);

        $this->app['queue.failer']->setQueue($queue);
        $agent->pushJob();
        $queue->pop()->fail();
        $this->app['queue.failer']->log('cloud', 'default', json_encode([]), $exception = new RuntimeException('Whoops!'));

        $this->assertSame(
            $this->app[ExceptionReporter::class]->exceptionId($exception),
            $eventsFake->emitted[1]['exception_id'],
        );
    }

    public function testItDoesNotEmitTheExceptionIdWhenExceptionReportingIsDisabled(): void
    {
        $eventsFake = $this->fakeEvents();
        [$queue, $agent] = $this->fakeQueue();
        $failedJobProvider = new FailedJobProvider($this->fakeFailer(), $eventsFake, $this->app['encrypter']);
        $failedJobProvider->setQueue($queue);

        $agent->pushJob();
        $queue->pop()->fail();
        $failedJobProvider->log('cloud', 'default', json_encode([]), new RuntimeException('Whoops!'));

        // There is no reporter to identify the exception, so the failed job
        // carries no reference to one.
        $this->assertArrayNotHasKey('exception_id', $eventsFake->emitted[1]);
    }

    public function testItEmitsFailedJobEventsWithExceptionPreviewWithMessage(): void
    {
        $this->travelTo('2000-01-02 03:04:05.060708');
        $eventsFake = $this->fakeEvents();
        [$queue, $agent] = $this->fakeQueue();
        $failerFake = $this->fakeFailer();
        $failedJobProvider = new FailedJobProvider($failerFake, $eventsFake, $this->app['encrypter']);
        $failedJobProvider->setQueue($queue);
        $this->app[FailedJobProvider::class] = $failedJobProvider;

        $agent->pushJob();
        $job = $queue->pop();
        $job->fail();
        Str::createUuidsUsingSequence([Uuid::fromString('00dc709e-90c4-70c2-87c8-9b7127d20e8f')]);
        $line = __LINE__ + 1;
        $failedJobProvider->log('cloud', 'default', json_encode(['payload' => 'here']), new RuntimeException('Whoops!'));
        Str::createUuidsNormally();
        $queue->pop();

        $this->assertSame(
            'RuntimeException: Whoops! in '.__FILE__.':'.$line,
            $eventsFake->emitted[1]['exception_preview'],
        );
    }

    public function testItEmitsFailedJobEventsWithExceptionPreviewWithoutMessage(): void
    {
        $this->travelTo('2000-01-02 03:04:05.060708');
        $eventsFake = $this->fakeEvents();
        [$queue, $agent] = $this->fakeQueue();
        $failerFake = $this->fakeFailer();
        $failedJobProvider = new FailedJobProvider($failerFake, $eventsFake, $this->app['encrypter']);
        $failedJobProvider->setQueue($queue);
        $this->app[FailedJobProvider::class] = $failedJobProvider;

        $agent->pushJob();
        $job = $queue->pop();
        $job->fail();
        Str::createUuidsUsingSequence([Uuid::fromString('00dc709e-90c4-70c2-87c8-9b7127d20e8f')]);
        $line = __LINE__ + 1;
        $failedJobProvider->log('cloud', 'default', json_encode(['payload' => 'here']), new RuntimeException);
        Str::createUuidsNormally();
        $queue->pop();

        $this->assertSame(
            'RuntimeException in '.__FILE__.':'.$line,
            $eventsFake->emitted[1]['exception_preview'],
        );
    }

    public function testItTruncatesLongExceptionPreviews(): void
    {
        $this->travelTo('2000-01-02 03:04:05.060708');
        $eventsFake = $this->fakeEvents();
        [$queue, $agent] = $this->fakeQueue();
        $failerFake = $this->fakeFailer();
        $failedJobProvider = new FailedJobProvider($failerFake, $eventsFake, $this->app['encrypter']);
        $failedJobProvider->setQueue($queue);
        $this->app[FailedJobProvider::class] = $failedJobProvider;

        $agent->pushJob();
        $job = $queue->pop();
        $job->fail();
        $failedJobProvider->log('cloud', 'default', json_encode(['payload' => 'here']), new RuntimeException(str_repeat('a', 2000)));
        $queue->pop();

        $this->assertSame(1001, mb_strlen($eventsFake->emitted[1]['exception_preview']));
        $this->assertSame('RuntimeException: '.str_repeat('a', 1001 - strlen('RuntimeException: ')), $eventsFake->emitted[1]['exception_preview']);
    }

    public function testItTruncatesExceptionPreviewsByWidthNotByteCountForMultibyteMessages(): void
    {
        $this->travelTo('2000-01-02 03:04:05.060708');
        $eventsFake = $this->fakeEvents();
        [$queue, $agent] = $this->fakeQueue();
        $failerFake = $this->fakeFailer();
        $failedJobProvider = new FailedJobProvider($failerFake, $eventsFake, $this->app['encrypter']);
        $failedJobProvider->setQueue($queue);
        $this->app[FailedJobProvider::class] = $failedJobProvider;

        $message = str_repeat('😎', 4).str_repeat('a', 2000);

        $agent->pushJob();
        $job = $queue->pop();
        $job->fail();
        $failedJobProvider->log('cloud', 'default', json_encode(['payload' => 'here']), new RuntimeException($message));
        $queue->pop();

        $this->assertSame(1001, mb_strlen($eventsFake->emitted[1]['exception_preview']));
        $this->assertSame('RuntimeException: '.str_repeat('😎', 4).str_repeat('a', 1001 - 4 - strlen('RuntimeException: ')), $eventsFake->emitted[1]['exception_preview']);
    }

    public function testItSanitizesInvalidUtf8InTheExceptionField(): void
    {
        $this->travelTo('2000-01-02 03:04:05.060708');
        $eventsFake = $this->fakeEvents();
        [$queue, $agent] = $this->fakeQueue();
        $failerFake = $this->fakeFailer();
        $failedJobProvider = new FailedJobProvider($failerFake, $eventsFake, $this->app['encrypter']);
        $failedJobProvider->setQueue($queue);
        $this->app[FailedJobProvider::class] = $failedJobProvider;

        $agent->pushJob();
        $job = $queue->pop();
        $job->fail();
        Str::createUuidsUsingSequence([Uuid::fromString('00dc709e-90c4-70c2-87c8-9b7127d20e8f')]);
        $failedJobProvider->log('cloud', 'default', json_encode(['payload' => 'here']), new RuntimeException("Bad byte: \xFF"));
        Str::createUuidsNormally();
        $queue->pop();

        $this->assertTrue(mb_check_encoding($eventsFake->stream, 'UTF-8'));
        $this->assertTrue(mb_check_encoding($eventsFake->emitted[1]['exception'], 'UTF-8'));
        $this->assertStringContainsString('Bad byte: �', $eventsFake->emitted[1]['exception']);
        $this->assertStringContainsString('Bad byte: ?', $eventsFake->emitted[1]['exception_preview']);
    }

    public function testItEmitsFailedJobEventsWithJobDisplayName(): void
    {
        $this->travelTo('2000-01-02 03:04:05.060708');
        $eventsFake = $this->fakeEvents();
        [$queue, $agent] = $this->fakeQueue();
        $failerFake = $this->fakeFailer();
        $failedJobProvider = new FailedJobProvider($failerFake, $eventsFake, $this->app['encrypter']);
        $failedJobProvider->setQueue($queue);
        $this->app[FailedJobProvider::class] = $failedJobProvider;

        $agent->pushJob();
        $job = $queue->pop();
        $job->fail();
        Str::createUuidsUsingSequence([Uuid::fromString('00dc709e-90c4-70c2-87c8-9b7127d20e8f')]);
        $failedJobProvider->log('cloud', 'default', json_encode(['displayName' => 'App\\Jobs\\ProcessPodcast']), new RuntimeException('Whoops!'));
        Str::createUuidsNormally();
        $queue->pop();

        $this->assertSame(
            'App\\Jobs\\ProcessPodcast',
            $eventsFake->emitted[1]['job_name'],
        );
    }

    public function testItEmitsFailedJobEventsWithoutJobDisplayName(): void
    {
        $this->travelTo('2000-01-02 03:04:05.060708');
        $eventsFake = $this->fakeEvents();
        [$queue, $agent] = $this->fakeQueue();
        $failerFake = $this->fakeFailer();
        $failedJobProvider = new FailedJobProvider($failerFake, $eventsFake, $this->app['encrypter']);
        $failedJobProvider->setQueue($queue);
        $this->app[FailedJobProvider::class] = $failedJobProvider;

        $agent->pushJob();
        $job = $queue->pop();
        $job->fail();
        Str::createUuidsUsingSequence([Uuid::fromString('00dc709e-90c4-70c2-87c8-9b7127d20e8f')]);
        $failedJobProvider->log('cloud', 'default', json_encode(['payload' => 'here']), new RuntimeException('Whoops!'));
        Str::createUuidsNormally();
        $queue->pop();

        $this->assertSame(
            '',
            $eventsFake->emitted[1]['job_name'],
        );
    }

    public function testItEmitsReleasedJobEvents(): void
    {
        $this->travelTo('2000-01-02 03:04:05.060708');
        $eventsFake = $this->fakeEvents();
        [$queue, $agent] = $this->fakeQueue();

        $agent->pushJob();
        $job = $queue->pop();
        $job->release();
        $queue->pop();

        $this->assertSame([
            [
                '_cloud_event' => 'queue',
                'timestamp' => '2000-01-02 03:04:05.060708',
                'type' => 'started',
                'queue' => 'default',
            ],
            [
                '_cloud_event' => 'queue',
                'timestamp' => '2000-01-02 03:04:05.060708',
                'type' => 'released',
                'queue' => 'default',
                'duration_ms' => 0,
            ],
        ], $eventsFake->emitted);
    }

    public function testPopReturnsACloudJobBuiltFromTheAgentResponse(): void
    {
        $this->fakeEvents();
        [$queue, $agent] = $this->fakeQueue();

        $agent->pushJob(['messageId' => 'message-id', 'body' => 'job-body']);

        $job = $queue->pop();

        $this->assertInstanceOf(CloudJob::class, $job);
        $this->assertSame('message-id', $job->getJobId());
        $this->assertSame('job-body', $job->getRawBody());
    }

    public function testPopReturnsNullWhenTheAgentHasNoJob(): void
    {
        $this->fakeEvents();
        [$queue] = $this->fakeQueue();

        $this->assertNull($queue->pop());
    }

    public function testPopReceivesDirectlyFromSqsWhenTheAgentIsDisabled(): void
    {
        // With the agent disabled (the default) the queue receives from SQS.
        Http::fake();
        $this->fakeEvents();

        $mock = new MockHandler();
        $mock->append(fn (CommandInterface $cmd): Result => new Result([
            'Messages' => [[
                'MessageId' => 'message-id',
                'ReceiptHandle' => 'receipt-handle',
                'Body' => 'job-body',
                'Attributes' => ['ApproximateReceiveCount' => 1],
            ]],
        ]));

        $queue = $this->getRealQueue($mock);

        $job = $queue->pop();

        $this->assertInstanceOf(SqsJob::class, $job);
        $this->assertNotInstanceOf(CloudJob::class, $job);
        $this->assertSame('message-id', $job->getJobId());
        $this->assertSame('job-body', $job->getRawBody());
        Http::assertNothingSent();
    }

    public function testPopReturnsNullWhenSqsHasNoMessageAndTheAgentIsDisabled(): void
    {
        $this->fakeEvents();

        $mock = new MockHandler();
        $mock->append(fn (CommandInterface $cmd): Result => new Result(['Messages' => null]));

        $queue = $this->getRealQueue($mock);

        $this->assertNull($queue->pop());
    }

    public function testDeletingAJobReportsProcessedToTheAgentWithoutTouchingSqs(): void
    {
        $this->fakeEvents();
        [$queue, $agent] = $this->fakeQueue();
        $pushed = $agent->pushJob();

        $job = $queue->pop();
        $job->delete();

        $this->assertTrue($job->isDeleted());
        $this->assertAgentResults([
            ['messageId' => $pushed['messageId'], 'receiptHandle' => $pushed['receiptHandle'], 'status' => 'processed'],
        ]);
    }

    public function testFailingAJobReportsProcessedExactlyOnce(): void
    {
        $this->fakeEvents();
        [$queue, $agent] = $this->fakeQueue();
        $pushed = $agent->pushJob();

        $job = $queue->pop();
        $job->fail(new RuntimeException('Whoops!'));

        // fail() routes through delete(), so it reports a single "processed".
        $this->assertTrue($job->hasFailed());
        $this->assertAgentResults([
            ['messageId' => $pushed['messageId'], 'receiptHandle' => $pushed['receiptHandle'], 'status' => 'processed'],
        ]);
    }

    public function testReleasingAJobReportsReleasedWithTheDelayToTheAgent(): void
    {
        $this->fakeEvents();
        [$queue, $agent] = $this->fakeQueue();
        $pushed = $agent->pushJob();

        $job = $queue->pop();
        $job->release(30);

        $this->assertTrue($job->isReleased());
        $this->assertAgentResults([
            ['messageId' => $pushed['messageId'], 'receiptHandle' => $pushed['receiptHandle'], 'status' => 'released', 'delay' => 30],
        ]);
    }

    public function testPopBuildsTheJobWithTheCloudConnectionName(): void
    {
        $this->fakeEvents();
        [$queue, $agent] = $this->fakeQueue();
        $agent->pushJob();

        $this->assertSame('cloud', $queue->pop()->getConnectionName());
    }

    public function testPopUsesTheReceiveCountSuppliedByTheAgent(): void
    {
        $this->fakeEvents();
        [$queue, $agent] = $this->fakeQueue();
        $agent->pushJob(['attributes' => ['ApproximateReceiveCount' => '5']]);

        $this->assertSame(5, $queue->pop()->attempts());
    }

    public function testReportingAnOutcomeOmitsTheReceiptHandleWhenTheAgentDoesNotSupplyOne(): void
    {
        $this->fakeEvents();
        [$queue, $agent] = $this->fakeQueue();
        // A non-string handle is treated as absent, so the result omits it and
        // the agent falls back to matching on the message id alone.
        $pushed = $agent->pushJob(['receiptHandle' => null]);

        $queue->pop()->delete();

        $this->assertAgentResults([
            ['messageId' => $pushed['messageId'], 'status' => 'processed'],
        ]);
    }

    public function testPopToleratesANonStringBodyFromTheAgent(): void
    {
        $this->fakeEvents();
        [$queue, $agent] = $this->fakeQueue();
        $agent->pushJob(['body' => ['not' => 'a-string']]);

        $job = $queue->pop();

        $this->assertInstanceOf(CloudJob::class, $job);
        $this->assertSame('', $job->getRawBody());
    }

    public function testPopAcceptsAFalsyButValidMessageId(): void
    {
        $this->fakeEvents();
        [$queue, $agent] = $this->fakeQueue();
        // "0" is a valid, non-empty id that empty() would wrongly reject.
        $agent->pushJob(['messageId' => '0']);

        $this->assertSame('0', $queue->pop()->getJobId());
    }

    public function testARejectedResultIsReportedOnlyOnce(): void
    {
        $this->fakeEvents();
        [$queue, $agent] = $this->fakeQueue();
        $pushed = $agent->pushJob();

        $agent->resultStatus = 422;

        $job = $queue->pop();

        try {
            $job->delete();
            $this->fail('Expected the rejected report to throw a RequestException.');
        } catch (RequestException) {
            //
        }

        // The agent's rejection is authoritative for this message, so only
        // transient socket failures are retried - never the verdict itself.
        $this->assertAgentResults([
            ['messageId' => $pushed['messageId'], 'receiptHandle' => $pushed['receiptHandle'], 'status' => 'processed'],
        ]);
    }

    public function testPopResolvesOverflowPayloadsThroughTheCacheAndCleansUpOnDelete(): void
    {
        $this->fakeEvents();
        config(['queue.connections.cloud.connection.overflow' => [
            'enabled' => true,
            'store' => 'array',
            'delete_after_processing' => true,
        ]]);
        [$queue, $agent] = $this->fakeQueue();

        $payload = json_encode(['job' => MyJob::class, 'data' => ['resolved' => true]]);
        Cache::store('array')->put('overflow-pointer', $payload);

        $agent->pushJob(['body' => json_encode(['@pointer' => 'overflow-pointer'])]);

        $job = $queue->pop();

        // The payload is resolved from the cache, not the raw "@pointer" body.
        $this->assertSame($payload, $job->getRawBody());

        // Deleting still cleans up the cached payload.
        $job->delete();

        $this->assertNull(Cache::store('array')->get('overflow-pointer'));
    }

    public function testOverflowPayloadIsRetainedWhenTheProcessedReportFails(): void
    {
        $this->fakeEvents();
        config(['queue.connections.cloud.connection.overflow' => [
            'enabled' => true,
            'store' => 'array',
            'delete_after_processing' => true,
        ]]);
        [$queue, $agent] = $this->fakeQueue();

        // The agent rejects POST /result with a client error.
        $agent->resultStatus = 422;

        $payload = json_encode(['job' => MyJob::class, 'data' => ['resolved' => true]]);
        Cache::store('array')->put('overflow-pointer', $payload);

        $agent->pushJob(['body' => json_encode(['@pointer' => 'overflow-pointer'])]);

        $job = $queue->pop();

        // A rejected report throws, so delete() never reaches the overflow purge.
        try {
            $job->delete();
            $this->fail('Expected the rejected report to throw a RequestException.');
        } catch (RequestException) {
            //
        }

        // The unacknowledged payload is retained for the redelivered job.
        $this->assertSame($payload, Cache::store('array')->get('overflow-pointer'));
    }

    public function testDeletingPropagatesWhenTheAgentIsUnreachable(): void
    {
        $this->fakeEvents();
        [$queue, $agent] = $this->fakeQueue($this->failOnAnyRequestSqsClient());
        $agent->pushJob();

        $job = $queue->pop();

        // An unreachable agent propagates rather than deleting from SQS directly.
        $agent->resultUnreachable = true;

        $this->expectException(AgentUnreachableException::class);

        $job->delete();
    }

    public function testReleasingPropagatesWhenTheAgentIsUnreachable(): void
    {
        $this->fakeEvents();
        [$queue, $agent] = $this->fakeQueue($this->failOnAnyRequestSqsClient());
        $agent->pushJob();

        $job = $queue->pop();

        // An unreachable agent propagates rather than resetting visibility on SQS.
        $agent->resultUnreachable = true;

        $this->expectException(AgentUnreachableException::class);

        $job->release(30);
    }

    public function testReportingThrowsWhenTheAgentRejectsTheResult(): void
    {
        $this->fakeEvents();
        [$queue, $agent] = $this->fakeQueue($this->failOnAnyRequestSqsClient());
        $agent->pushJob();

        $job = $queue->pop();

        // A client-error rejection is message-specific, so it propagates as a
        // RequestException for the worker to report rather than deleting from
        // SQS directly or restarting the pod.
        $agent->resultStatus = 422;

        $this->expectException(RequestException::class);

        $job->delete();
    }

    public function testReportingEscalatesWhenTheAgentReturnsAServerError(): void
    {
        $this->fakeEvents();
        [$queue, $agent] = $this->fakeQueue($this->failOnAnyRequestSqsClient());
        $agent->pushJob();

        $job = $queue->pop();

        // A server error means the agent itself is wedged, so it escalates as
        // an unreachable fault to restart the pod rather than deleting from SQS.
        $agent->resultStatus = 500;

        $this->expectException(AgentUnreachableException::class);

        $job->delete();
    }

    public function testPopThrowsWhenTheAgentReturnsAnError(): void
    {
        $this->fakeEvents();
        [$queue, $agent] = $this->fakeQueue();

        // Drive the agent's own GET /next stub so the non-200 branch is hit;
        // a separate Http::fake() would be shadowed by the agent closure.
        $agent->nextResponse = Http::response('error', 500);

        // An error status means the agent cannot serve work, so it escalates
        // as an unrecoverable fault rather than idling and re-polling forever.
        $this->expectException(AgentUnreachableException::class);

        $queue->pop();
    }

    public function testPopThrowsWhenTheAgentReturnsAnUnexpectedSuccessStatus(): void
    {
        $this->fakeEvents();
        [$queue, $agent] = $this->fakeQueue();

        // The agent only ever answers 200 (job) or 204 (empty); any other 2xx
        // is off-contract, so it escalates rather than being decoded as a job.
        $agent->nextResponse = Http::response('', 202);

        $this->expectException(AgentUnreachableException::class);

        $queue->pop();
    }

    public function testPopThrowsWhenTheAgentReturnsANonArrayBody(): void
    {
        $this->fakeEvents();
        [$queue, $agent] = $this->fakeQueue();

        // A 200 that decodes to a scalar is an agent fault; treat it the same
        // as an unreachable agent rather than idling.
        $agent->nextResponse = Http::response('"not-an-array"', 200);

        $this->expectException(AgentUnreachableException::class);

        $queue->pop();
    }

    public function testPopThrowsWhenTheAgentSocketIsUnreachable(): void
    {
        $this->fakeEvents();
        [$queue] = $this->fakeQueue();

        // An unreachable socket must escalate as an unrecoverable fault, not idle.
        Http::fake(fn ($request) => throw new ConnectionException(
            $request,
            new HttpClientException('Connection refused'))
        );

        $this->expectException(AgentUnreachableException::class);

        $queue->pop();
    }

    public function testPopRetriesATimedOutLongPollImmediately(): void
    {
        $this->fakeEvents();
        [$queue, $agent] = $this->fakeQueue();

        // A worker that scaled to zero mid long-poll wakes with its request
        // deadline lapsed, so the poll times out even though the agent is
        // healthy. The poll is retried transparently - and without any backoff,
        // since the agent typically answers the fresh attempt at once.
        $agent->nextExceptions = [$this->pollTimeoutException()];
        $agent->pushJob(['messageId' => 'message-id', 'body' => 'job-body']);

        $job = $queue->pop();

        $this->assertInstanceOf(CloudJob::class, $job);
        $this->assertSame('message-id', $job->getJobId());
        $this->assertSame(2, $agent->nextRequests);
        Sleep::assertNeverSlept();
    }

    public function testPopThrowsWhenEveryLongPollAttemptTimesOut(): void
    {
        $this->fakeEvents();
        [$queue, $agent] = $this->fakeQueue();

        // Timeouts across the original attempt and both retries mean the agent is
        // live but wedged - the socket accepts, yet nothing answers - so it
        // escalates to restart the pod. The second retry backs off to give an
        // agent that is itself still waking a moment to recover.
        $agent->nextExceptions = [
            $this->pollTimeoutException(),
            $this->pollTimeoutException(),
            $this->pollTimeoutException(),
        ];

        try {
            $queue->pop();

            $this->fail('AgentUnreachableException was not thrown.');
        } catch (AgentUnreachableException) {
            $this->assertSame(3, $agent->nextRequests);
            Sleep::assertSequence([Sleep::usleep(500_000)]);
        }
    }

    public function testAgentAwareDetectorTreatsAnUnreachableAgentAsALostConnection(): void
    {
        $detector = new AgentAwareLostConnectionDetector(new LostConnectionDetector);

        // An unreachable agent is treated as a lost connection so the worker exits.
        $this->assertTrue($detector->causedByLostConnection(new AgentUnreachableException));

        // Everything else is delegated to the wrapped detector untouched.
        $this->assertFalse($detector->causedByLostConnection(new \RuntimeException('boom')));
        $this->assertTrue($detector->causedByLostConnection(new \RuntimeException('server has gone away')));
    }

    public function testReleasingThenFailingReportsBothOutcomesToTheAgent(): void
    {
        $this->fakeEvents();
        [$queue, $agent] = $this->fakeQueue();
        $pushed = $agent->pushJob();

        $job = $queue->pop();
        $job->release(30);
        $job->fail(new RuntimeException('Whoops!'));

        // CloudJob keeps no memory of prior reports, so both outcomes are
        // reported in order; reconciling them is the agent's responsibility.
        $this->assertAgentResults([
            ['messageId' => $pushed['messageId'], 'receiptHandle' => $pushed['receiptHandle'], 'status' => 'released', 'delay' => 30],
            ['messageId' => $pushed['messageId'], 'receiptHandle' => $pushed['receiptHandle'], 'status' => 'processed'],
        ]);
    }

    public function testItEmitsJobQueuedEvent(): void
    {
        $this->travelTo('2000-01-02 03:04:05.060708');
        CloudBootstrapper::configureManagedQueues($this->app);
        CloudBootstrapper::bootManagedQueues($this->app);
        $eventsFake = $this->fakeEvents();
        [$queue] = $this->mockedQueue([
            ...array_fill(0, 5, new Result()),
            fn (CommandInterface $cmd): Result => new Result([
                'Successful' => array_map(fn ($entry): array => ['Id' => $entry['Id'], 'MessageId' => 'id'], $cmd['Entries']),
            ]),
        ]);

        $queue->push(new FakeJob, queue: '1');
        $queue->pushOn('2', new FakeJob);
        $queue->pushRaw('', queue: '3');
        $queue->later(1, new FakeJob, queue: '4');
        $queue->laterOn('5', 1, new FakeJob);
        $queue->bulk([new FakeJob, new FakeJob], queue: '6');

        $this->assertSame([
            [
                '_cloud_event' => 'queue',
                'timestamp' => '2000-01-02 03:04:05.060708',
                'type' => 'queued',
                'queue' => '1',
            ],
            [
                '_cloud_event' => 'queue',
                'timestamp' => '2000-01-02 03:04:05.060708',
                'type' => 'queued',
                'queue' => '2',
            ],
            [
                '_cloud_event' => 'queue',
                'timestamp' => '2000-01-02 03:04:05.060708',
                'type' => 'queued',
                'queue' => '3',
            ],
            [
                '_cloud_event' => 'queue',
                'timestamp' => '2000-01-02 03:04:05.060708',
                'type' => 'queued',
                'queue' => '4',
            ],
            [
                '_cloud_event' => 'queue',
                'timestamp' => '2000-01-02 03:04:05.060708',
                'type' => 'queued',
                'queue' => '5',
            ],
            [
                '_cloud_event' => 'queue',
                'timestamp' => '2000-01-02 03:04:05.060708',
                'type' => 'queued',
                'queue' => '6',
            ],
            [
                '_cloud_event' => 'queue',
                'timestamp' => '2000-01-02 03:04:05.060708',
                'type' => 'queued',
                'queue' => '6',
            ],
        ], $eventsFake->emitted);
    }

    public function testItEmitsReleasedEventWhenWorkerStopsBecauseItTimedOut(): void
    {
        $argv = $_SERVER['argv'];
        $_SERVER['argv'] = ['artisan', 'queue:work'];

        try {
            $this->travelTo('2000-01-02 03:04:05.060708');
            CloudBootstrapper::configureManagedQueues($this->app);
            CloudBootstrapper::bootManagedQueues($this->app);
            $eventsFake = $this->fakeEvents();
            [$queue, $agent] = $this->fakeQueue();

            $agent->pushJob();
            $queue->pop();
            $this->travel(2)->seconds();

            $this->app['events']->dispatch(new WorkerStopping(0, null, WorkerStopReason::TimedOut));

            $this->assertSame([
                [
                    '_cloud_event' => 'queue',
                    'timestamp' => '2000-01-02 03:04:05.060708',
                    'type' => 'started',
                    'queue' => 'default',
                ],
                [
                    '_cloud_event' => 'queue',
                    'timestamp' => '2000-01-02 03:04:07.060708',
                    'type' => 'released',
                    'queue' => 'default',
                    'duration_ms' => 2000,
                ],
            ], $eventsFake->emitted);
        } finally {
            $_SERVER['argv'] = $argv;
        }
    }

    public function testItEmitsProcessedEventWhenWorkerStopsForReasonsOtherThanTimedOut(): void
    {
        $argv = $_SERVER['argv'];
        $_SERVER['argv'] = ['artisan', 'queue:work'];

        $reasons = [
            WorkerStopReason::Interrupted,
            WorkerStopReason::LostConnection,
            WorkerStopReason::MaxJobsExceeded,
            WorkerStopReason::MaxMemoryExceeded,
            WorkerStopReason::MaxTimeExceeded,
            WorkerStopReason::QueueEmpty,
            WorkerStopReason::ReceivedRestartSignal,
        ];

        try {
            $this->travelTo('2000-01-02 03:04:05.060708');
            CloudBootstrapper::configureManagedQueues($this->app);
            CloudBootstrapper::bootManagedQueues($this->app);
            $eventsFake = $this->fakeEvents();
            [$queue, $agent] = $this->fakeQueue();

            foreach ($reasons as $index => $reason) {
                $agent->pushJob();
                $queue->pop();

                $this->app['events']->dispatch(new WorkerStopping(0, null, $reason));

                $this->assertSame([
                    '_cloud_event' => 'queue',
                    'timestamp' => '2000-01-02 03:04:05.060708',
                    'type' => 'processed',
                    'queue' => 'default',
                    'duration_ms' => 0,
                ], $eventsFake->emitted[($index * 2) + 1]);
            }
        } finally {
            $_SERVER['argv'] = $argv;
        }
    }

    public function testItEmitsProcessedEventWhenWorkerStopsWithoutAReason(): void
    {
        $argv = $_SERVER['argv'];
        $_SERVER['argv'] = ['artisan', 'queue:work'];

        try {
            $this->travelTo('2000-01-02 03:04:05.060708');
            CloudBootstrapper::configureManagedQueues($this->app);
            CloudBootstrapper::bootManagedQueues($this->app);
            $eventsFake = $this->fakeEvents();
            [$queue, $agent] = $this->fakeQueue();

            $agent->pushJob();
            $queue->pop();

            $this->app['events']->dispatch(new WorkerStopping);

            $this->assertSame([
                [
                    '_cloud_event' => 'queue',
                    'timestamp' => '2000-01-02 03:04:05.060708',
                    'type' => 'started',
                    'queue' => 'default',
                ],
                [
                    '_cloud_event' => 'queue',
                    'timestamp' => '2000-01-02 03:04:05.060708',
                    'type' => 'processed',
                    'queue' => 'default',
                    'duration_ms' => 0,
                ],
            ], $eventsFake->emitted);
        } finally {
            $_SERVER['argv'] = $argv;
        }
    }

    public function testWorkerStoppingListenerEmitsFailedTypeWhenProcessingJobHasFailed(): void
    {
        $argv = $_SERVER['argv'];
        $_SERVER['argv'] = ['artisan', 'queue:work'];

        try {
            $this->travelTo('2000-01-02 03:04:05.060708');
            CloudBootstrapper::configureManagedQueues($this->app);
            CloudBootstrapper::bootManagedQueues($this->app);
            $eventsFake = $this->fakeEvents();
            [$queue, $agent] = $this->fakeQueue();

            $agent->pushJob();
            $job = $queue->pop();
            $job->fail();

            $this->app['events']->dispatch(new WorkerStopping(0, null, WorkerStopReason::TimedOut));

            $this->assertSame('failed', $eventsFake->emitted[1]['type']);
        } finally {
            $_SERVER['argv'] = $argv;
        }
    }

    public function testWorkerStoppingListenerEmitsReleasedTypeWhenProcessingJobWasReleased(): void
    {
        $argv = $_SERVER['argv'];
        $_SERVER['argv'] = ['artisan', 'queue:work'];

        try {
            $this->travelTo('2000-01-02 03:04:05.060708');
            CloudBootstrapper::configureManagedQueues($this->app);
            CloudBootstrapper::bootManagedQueues($this->app);
            $eventsFake = $this->fakeEvents();
            [$queue, $agent] = $this->fakeQueue();

            $agent->pushJob();
            $job = $queue->pop();
            $job->release();

            $this->app['events']->dispatch(new WorkerStopping(0, null, WorkerStopReason::MaxJobsExceeded));

            $this->assertSame('released', $eventsFake->emitted[1]['type']);
        } finally {
            $_SERVER['argv'] = $argv;
        }
    }

    public function testWorkerStoppingListenerDoesNothingWhenNoJobIsProcessing(): void
    {
        $argv = $_SERVER['argv'];
        $_SERVER['argv'] = ['artisan', 'queue:work'];

        try {
            CloudBootstrapper::configureManagedQueues($this->app);
            CloudBootstrapper::bootManagedQueues($this->app);
            $eventsFake = $this->fakeEvents();
            $this->fakeQueue();

            $this->app['events']->dispatch(new WorkerStopping(0, null, WorkerStopReason::TimedOut));
            $this->app['events']->dispatch(new WorkerStopping(0, null, WorkerStopReason::QueueEmpty));

            $this->assertSame([], $eventsFake->emitted);
        } finally {
            $_SERVER['argv'] = $argv;
        }
    }

    public function testItDoesNotRegisterWorkerStoppingListenerWhenNotRunningQueueWork(): void
    {
        $argv = $_SERVER['argv'];
        $_SERVER['argv'] = ['artisan', 'tinker'];

        try {
            $this->travelTo('2000-01-02 03:04:05.060708');
            CloudBootstrapper::configureManagedQueues($this->app);
            CloudBootstrapper::bootManagedQueues($this->app);
            $eventsFake = $this->fakeEvents();
            [$queue, $agent] = $this->fakeQueue();

            $agent->pushJob();
            $queue->pop();

            $this->app['events']->dispatch(new WorkerStopping(0, null, WorkerStopReason::TimedOut));

            $this->assertSame([
                [
                    '_cloud_event' => 'queue',
                    'timestamp' => '2000-01-02 03:04:05.060708',
                    'type' => 'started',
                    'queue' => 'default',
                ],
            ], $eventsFake->emitted);
        } finally {
            $_SERVER['argv'] = $argv;
        }
    }

    public function testItRespectsDispatchAfterTransaction(): void
    {
        $this->travelTo('2000-01-02 03:04:05.060708');
        CloudBootstrapper::configureManagedQueues($this->app);
        CloudBootstrapper::bootManagedQueues($this->app);
        $eventsFake = $this->fakeEvents();
        $this->app['config']->set('queue.connections.cloud.connection.after_commit', true);
        [$queue] = $this->mockedQueue([
            ...array_fill(0, 5, new Result()),
            fn (CommandInterface $cmd): Result => new Result([
                'Successful' => array_map(fn ($entry): array => ['Id' => $entry['Id'], 'MessageId' => 'id'], $cmd['Entries']),
            ]),
        ]);

        DB::beginTransaction();

        $queue->push(new FakeJob, queue: '1');
        $queue->pushOn('2', new FakeJob);
        $queue->pushRaw('', queue: '3');
        $queue->later(1, new FakeJob, queue: '4');
        $queue->laterOn('5', 1, new FakeJob);
        $queue->bulk([new FakeJob, new FakeJob], queue: '6');

        $this->travel(10)->minutes();
        DB::commit();

        $this->assertSame([
            [
                '_cloud_event' => 'queue',
                'timestamp' => '2000-01-02 03:04:05.060708',
                'type' => 'queued',
                'queue' => '3',
            ],
            [
                '_cloud_event' => 'queue',
                'timestamp' => '2000-01-02 03:14:05.060708',
                'type' => 'queued',
                'queue' => '1',
            ],
            [
                '_cloud_event' => 'queue',
                'timestamp' => '2000-01-02 03:14:05.060708',
                'type' => 'queued',
                'queue' => '2',
            ],
            [
                '_cloud_event' => 'queue',
                'timestamp' => '2000-01-02 03:14:05.060708',
                'type' => 'queued',
                'queue' => '4',
            ],
            [
                '_cloud_event' => 'queue',
                'timestamp' => '2000-01-02 03:14:05.060708',
                'type' => 'queued',
                'queue' => '5',
            ],
            [
                '_cloud_event' => 'queue',
                'timestamp' => '2000-01-02 03:14:05.060708',
                'type' => 'queued',
                'queue' => '6',
            ],
            [
                '_cloud_event' => 'queue',
                'timestamp' => '2000-01-02 03:14:05.060708',
                'type' => 'queued',
                'queue' => '6',
            ],
        ], $eventsFake->emitted);
    }

    public function testItCapturesDurationForMultipleJobs(): void
    {
        $this->travelTo('2000-01-02 03:04:05.060708');
        $eventsFake = $this->fakeEvents();
        [$queue, $agent] = $this->fakeQueue();

        $agent->pushJob();
        $agent->pushJob();
        $queue->pop();
        $this->travel(1)->second();
        $queue->pop();
        $this->travel(0.5)->second();
        $queue->pop();

        $this->assertSame(1000, $eventsFake->emitted[1]['duration_ms']);
        $this->assertSame(500, $eventsFake->emitted[3]['duration_ms']);
    }

    public function testItCapturesUtcTime(): void
    {
        date_default_timezone_set('Australia/Melbourne');
        $this->travelTo(Carbon::parse('2000-01-02 03:04:05.060708', 'Australia/Melbourne'));
        $eventsFake = $this->fakeEvents();
        [$queue, $agent] = $this->fakeQueue();

        $agent->pushJob();
        $queue->pop();
        $this->travel(1)->second();
        $queue->pop();

        $this->assertSame([
            [
                '_cloud_event' => 'queue',
                'timestamp' => '2000-01-01 16:04:05.060708',
                'type' => 'started',
                'queue' => 'default',
            ],
            [
                '_cloud_event' => 'queue',
                'timestamp' => '2000-01-01 16:04:06.060708',
                'type' => 'processed',
                'queue' => 'default',
                'duration_ms' => 1000,
            ],
        ], $eventsFake->emitted);
    }

    public function testFindProxiesToFailerForNonUrls(): void
    {
        $eventsFake = $this->fakeEvents();
        $failer = $this->fakeFailer();
        $provider = new FailedJobProvider($failer, $eventsFake, $this->app['encrypter']);

        $job = $provider->find('not-a-url');

        $this->assertNull($job);
    }

    public function testFindGetsUrlAndDecryptsResponse(): void
    {
        $eventsFake = $this->fakeEvents();
        $failer = $this->fakeFailer();
        $provider = new FailedJobProvider($failer, $eventsFake, $this->app['encrypter']);

        $payload = [
            'data' => [['id' => 'test-job-id', 'connection' => 'cloud', 'queue' => 'default', 'payload' => '{"job":"App\\\\Jobs\\\\TestJob"}']],
            'links' => [
                'next' => null,
                'self' => 'https://cloud.laravel.com/api/jobs/test-job-id?signature=abc',
            ],
        ];
        $encrypted = Crypt::encryptString(json_encode($payload));

        Http::fake([
            'https://cloud.laravel.com/*' => Http::response($encrypted, headers: [
                'Cloud-Payload-Version' => '1',
            ]),
        ]);

        $result = $provider->find('https://cloud.laravel.com/api/jobs/test-job-id?signature=abc');

        $this->assertIsObject($result);
        $this->assertInstanceOf(LazyCollection::class, $result);
        $count = 0;
        foreach ($result as $key => $failedJob) {
            $count++;
            $this->assertSame('test-job-id', $failedJob->id);
            $this->assertSame('https://cloud.laravel.com/api/jobs/test-job-id?signature=abc:test-job-id', $key);
            $this->assertSame('cloud', $failedJob->connection);
            $this->assertSame('default', $failedJob->queue);
            $this->assertSame('{"job":"App\\\\Jobs\\\\TestJob"}', $failedJob->payload);
        }
        $this->assertSame(1, $count);
        Http::assertSent(fn ($request): bool => $request->url() === 'https://cloud.laravel.com/api/jobs/test-job-id?signature=abc');
    }

    public function testFindWrapsTheResponseWhenThePayloadVersionIsMissing(): void
    {
        $eventsFake = $this->fakeEvents();
        $failer = $this->fakeFailer();
        $provider = new FailedJobProvider($failer, $eventsFake, $this->app['encrypter']);

        // Responses that don't announce a payload version contain a single,
        // unpaginated failed job, so they are wrapped in the paginated shape
        // the iterator expects.
        $encrypted = Crypt::encryptString(json_encode([
            'id' => 'test-job-id',
            'connection' => 'cloud',
            'queue' => 'default',
            'payload' => '{"job":"App\\\\Jobs\\\\TestJob"}',
        ]));

        Http::fake([
            'https://cloud.laravel.com/*' => Http::response($encrypted),
        ]);

        $url = 'https://cloud.laravel.com/api/jobs/test-job-id?signature=abc';
        $jobs = $provider->find($url)->all();

        $this->assertSame([$url.':test-job-id'], array_keys($jobs));
        $this->assertSame('test-job-id', $jobs[$url.':test-job-id']->id);
        $this->assertSame('cloud', $jobs[$url.':test-job-id']->connection);
        $this->assertSame('default', $jobs[$url.':test-job-id']->queue);
        $this->assertSame('{"job":"App\\\\Jobs\\\\TestJob"}', $jobs[$url.':test-job-id']->payload);
        Http::assertSentCount(1);
    }

    #[TestWith(['0'])]
    #[TestWith(['2'])]
    #[TestWith(['1.0'])]
    public function testFindThrowsWhenThePayloadVersionIsNotSupported(string $version): void
    {
        $eventsFake = $this->fakeEvents();
        $failer = $this->fakeFailer();
        $provider = new FailedJobProvider($failer, $eventsFake, $this->app['encrypter']);

        $encrypted = Crypt::encryptString(json_encode([
            'data' => [['id' => 'test-job-id', 'connection' => 'cloud', 'queue' => 'default', 'payload' => '{"job":"App\\\\Jobs\\\\TestJob"}']],
            'links' => [
                'next' => null,
                'self' => 'https://cloud.laravel.com/api/jobs/test-job-id?signature=abc',
            ],
        ]));

        Http::fake([
            'https://cloud.laravel.com/*' => Http::response($encrypted, headers: [
                'Cloud-Payload-Version' => $version,
            ]),
        ]);

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('Unsupported payload version: '.$version);

        $provider->find('https://cloud.laravel.com/api/jobs/test-job-id?signature=abc')->all();
    }

    public function testForgetEmitsEventAfterFindingAPayloadWithoutAVersion(): void
    {
        $this->travelTo('2000-01-02 03:04:05.060708');
        $eventsFake = $this->fakeEvents();
        $failer = $this->fakeFailer();
        $provider = new FailedJobProvider($failer, $eventsFake, $this->app['encrypter']);

        $encrypted = Crypt::encryptString(json_encode([
            'id' => 'forget-test-id',
            'connection' => 'cloud',
            'queue' => 'default',
            'payload' => '{"job":"App\\\\Jobs\\\\TestJob"}',
        ]));

        Http::fake([
            'https://cloud.laravel.com/*' => Http::response($encrypted),
        ]);

        $url = 'https://cloud.laravel.com/api/jobs/forget-test-id?signature=abc';
        $count = 0;

        foreach ($provider->find($url) as $id => $failedJob) {
            $count++;
            $forgotten = $provider->forget($id);
        }

        $this->assertSame(1, $count);
        $this->assertTrue($forgotten);
        $this->assertSame([
            [
                '_cloud_event' => 'failed_job',
                'id' => 'forget-test-id',
                'queue' => 'default',
                'retried_at' => '2000-01-02 03:04:05.060708',
            ],
        ], $eventsFake->emitted);
    }

    public function testFindReturnsNullWhenDecryptionFails(): void
    {
        $eventsFake = $this->fakeEvents();
        $failer = $this->fakeFailer();
        $provider = new FailedJobProvider($failer, $eventsFake, $this->app['encrypter']);

        Http::fake([
            'https://cloud.laravel.com/*' => Http::response('not-valid-encrypted-data'),
        ]);

        try {
            $result = $provider->find('https://cloud.laravel.com/api/jobs/test-job-id?signature=abc');

            foreach ($result as $failedJob) {
                // This loop should not be entered to trigger decryption
            }
            $this->fail();
        } catch (Throwable $e) {
            $this->assertInstanceOf(DecryptException::class, $e);
        }
    }

    public function testFindReturnsNullWhenHttpRequestFails(): void
    {
        $eventsFake = $this->fakeEvents();
        $failer = $this->fakeFailer();
        $provider = new FailedJobProvider($failer, $eventsFake, $this->app['encrypter']);

        Http::fake([
            'https://cloud.laravel.com/*' => Http::response('Server Error', 500),
        ]);

        try {
            $result = $provider->find('https://cloud.laravel.com/api/jobs/test-job-id?signature=abc');
            foreach ($result as $failedJob) {
                // This loop should not be entered to trigger the HTTP request
            }
            $this->fail();
        } catch (Throwable $e) {
            $this->assertInstanceOf(RequestException::class, $e);
        }
    }

    public function testForgetProxiesToFailerForNonUrls(): void
    {
        $eventsFake = $this->fakeEvents();
        $failer = $this->fakeFailer();
        $provider = new FailedJobProvider($failer, $eventsFake, $this->app['encrypter']);

        // First log a job to the failer with a UUID
        $uuid = (string) Str::uuid();
        $failer->log('database', 'default', json_encode(['uuid' => $uuid]), new \Exception('test'));
        $jobId = $failer->ids()[0];

        // Forget should delegate to the underlying failer
        $result = $provider->forget($jobId);

        $this->assertTrue($result);
        $this->assertEmpty($failer->ids());
    }

    public function testForgetEmitsEventAfterFind(): void
    {
        $this->travelTo('2000-01-02 03:04:05.060708');
        $eventsFake = $this->fakeEvents();
        $failer = $this->fakeFailer();
        $provider = new FailedJobProvider($failer, $eventsFake, $this->app['encrypter']);

        $payload = [
            'data' => [['id' => 'forget-test-id', 'connection' => 'cloud', 'queue' => 'default', 'payload' => '{"job":"App\\\\Jobs\\\\TestJob"}']],
            'links' => [
                'next' => null,
                'self' => 'https://cloud.laravel.com/api/jobs/test-job-id?signature=abc',
            ],
        ];
        $encrypted = Crypt::encryptString(json_encode($payload));

        Http::fake([
            'https://cloud.laravel.com/*' => Http::response($encrypted, headers: [
                'Cloud-Payload-Version' => '1',
            ]),
        ]);

        $url = 'https://cloud.laravel.com/api/jobs/forget-test-id?signature=abc';
        $result = $provider->find($url);
        $count = 0;
        foreach ($result as $id => $failedJob) {
            $count++;
            $forgotten = $provider->forget($id);
        }

        $this->assertSame(1, $count);
        $this->assertTrue($forgotten);
        $this->assertSame([
            [
                '_cloud_event' => 'failed_job',
                'id' => 'forget-test-id',
                'queue' => 'default',
                'retried_at' => '2000-01-02 03:04:05.060708',
            ],
        ], $eventsFake->emitted);
    }

    public function testForgetReturnsFalseWithoutPriorFind(): void
    {
        $eventsFake = $this->fakeEvents();
        $failer = $this->fakeFailer();
        $provider = new FailedJobProvider($failer, $eventsFake, $this->app['encrypter']);

        $result = $provider->forget('https://cloud.laravel.com/api/jobs/some-id?signature=abc');

        $this->assertFalse($result);
        $this->assertEmpty($eventsFake->emitted);
    }

    public function testRetriesAPaginatedCollectionOfFailedJobsAndDoesNotResolveThemAllEagerly(): void
    {
        $this->travelTo('2000-01-02 03:04:05.060708');
        $eventsFake = $this->fakeEvents();
        $provider = new FailedJobProvider($this->fakeFailer(), $eventsFake, $this->app['encrypter']);
        $this->app->instance('queue.failer', $provider);

        $sequence = [];

        // Each page holds a single failed job and links to the next one, so a
        // page is only fetched once the previous page's job has been retried.
        Http::fake(function ($request) use (&$sequence) {
            $page = (int) Str::after($request->url(), 'page=');

            $sequence[] = "fetched page {$page}";

            return Http::response(Crypt::encryptString(json_encode([
                'data' => [[
                    'id' => "job-{$page}",
                    'connection' => 'cloud',
                    'queue' => 'default',
                    'payload' => json_encode(['uuid' => "job-{$page}", 'displayName' => MyJob::class]),
                ]],
                'links' => [
                    'self' => $request->url(),
                    'next' => $page < 3 ? 'https://cloud.laravel.com/api/failed-jobs?page='.($page + 1) : null,
                ],
            ])), headers: ['Cloud-Payload-Version' => '1']);
        });

        $queue = new class($this->app) extends QueueFake
        {
            public $recorder;

            public function setContainer($container): self
            {
                return $this;
            }

            public function pushRaw($payload, $queue = null, array $options = [])
            {
                ($this->recorder)(json_decode($payload, true)['uuid']);

                return parent::pushRaw($payload, $queue, $options);
            }
        };

        $queue->recorder = function ($id) use (&$sequence): void {
            $sequence[] = "pushed {$id}";
        };

        $this->app['queue']->addConnector('cloud', fn (): object => new class($queue) implements ConnectorInterface
        {
            public function __construct(private $queue)
            {
                //
            }

            public function connect($config)
            {
                return $this->queue;
            }
        });

        $this->artisan('queue:retry', ['id' => ['https://cloud.laravel.com/api/failed-jobs?page=1']])->run();

        $this->assertSame([
            'fetched page 1',
            'pushed job-1',
            'fetched page 2',
            'pushed job-2',
            'fetched page 3',
            'pushed job-3',
        ], $sequence);

        $this->assertSame([
            [
                '_cloud_event' => 'failed_job',
                'id' => 'job-1',
                'queue' => 'default',
                'retried_at' => '2000-01-02 03:04:05.060708',
            ],
            [
                '_cloud_event' => 'failed_job',
                'id' => 'job-2',
                'queue' => 'default',
                'retried_at' => '2000-01-02 03:04:05.060708',
            ],
            [
                '_cloud_event' => 'failed_job',
                'id' => 'job-3',
                'queue' => 'default',
                'retried_at' => '2000-01-02 03:04:05.060708',
            ],
        ], $eventsFake->emitted);
    }

    public function testItThrowsManagedQueueNotFoundExceptionWhenQueueDoesNotExist(): void
    {
        CloudBootstrapper::configureManagedQueues($this->app);
        CloudBootstrapper::bootManagedQueues($this->app);
        $this->fakeEvents();

        $mock = new MockHandler();
        $mock->append(fn (CommandInterface $cmd): AwsException => new AwsException('Queue does not exist.', $cmd, [
            'code' => 'AWS.SimpleQueueService.NonExistentQueue',
        ]));

        $client = new SqsClient([
            'region' => 'us-east-2',
            'version' => 'latest',
            'handler' => $mock,
            'credentials' => false,
        ]);

        $this->app->instance(QueueConnector::class, new QueueConnector(new class($client) implements ConnectorInterface
        {
            public function __construct(private $client)
            {
            }

            public function connect($config)
            {
                return new SqsQueue(
                    $this->client,
                    $config['queue'],
                    $config['prefix'] ?? '',
                    $config['suffix'] ?? '',
                    $config['after_commit'] ?? null,
                    $config['overflow'] ?? [],
                );
            }
        }, $this->app));

        $this->app['queue']->addConnector('cloud', $this->app->factory(QueueConnector::class));

        $queue = $this->app['queue']->connection('cloud');

        $this->expectExceptionObject(new ManagedQueueNotFoundException('Managed queue [missing-queue] does not exist.'));

        $queue->push(new FakeJob, queue: 'missing-queue');
    }

    public function testItUsesConfigValuesToNormalizeQueueName(): void
    {
        CloudBootstrapper::configureManagedQueues($this->app);
        CloudBootstrapper::bootManagedQueues($this->app);
        $eventsFake = $this->fakeEvents();

        $mock = new MockHandler();
        $mock->append(fn (CommandInterface $cmd): Result => new Result());

        $queue = $this->getRealQueue($mock);

        unset($_SERVER['SQS_PREFIX'], $_SERVER['SQS_SUFFIX']);

        $queue->push(new FakeJob, queue: 'https://sqs.us-east-2.amazonaws.com/1234567/my-queue-env-8280cf2c-2081-47e8-a1f1-9cdfcba8618f');

        $this->assertSame('my-queue', $eventsFake->emitted[0]['queue']);
    }

    public function testItNormalizesFifoQueueNamesWithoutLeakingTheSuffix(): void
    {
        CloudBootstrapper::configureManagedQueues($this->app);
        CloudBootstrapper::bootManagedQueues($this->app);
        $eventsFake = $this->fakeEvents();

        $mock = new MockHandler();
        $mock->append(fn (CommandInterface $cmd): Result => new Result());

        $queue = $this->getRealQueue($mock);

        $queue->push(new FakeJob, queue: 'orders.fifo');

        // The suffix is injected before ".fifo", so it must be stripped without
        // leaking into the normalized name.
        $this->assertSame('orders.fifo', $eventsFake->emitted[0]['queue']);
    }

    #[TestWith([['default', 'emails']], 'standard list')]
    #[TestWith([['default' => ['timeout' => 10], 'emails' => ['timeout' => 1]]], 'map keyed by name')]
    public function testManagedQueuesReturnsTheConfiguredQueueNames($queues): void
    {
        config(['queue.connections.cloud.queues' => $queues]);
        $this->fakeEvents();
        [$queue] = $this->mockedQueue();

        $this->assertSame(['default', 'emails'], $queue->managedQueues());
    }

    public function testTotalSizeSumsAcrossManagedQueues(): void
    {
        config(['queue.connections.cloud.queues' => ['default', 'emails']]);
        $this->fakeEvents();
        $result = new Result([
            'Attributes' => [
                'ApproximateNumberOfMessages' => 2,
                'ApproximateNumberOfMessagesDelayed' => 1,
                'ApproximateNumberOfMessagesNotVisible' => 3,
            ],
        ]);
        [$queue] = $this->mockedQueue([$result, $result]);

        $this->assertSame(12, $queue->totalSize());
    }

    public function testTotalPendingSizeSumsAcrossManagedQueues(): void
    {
        config(['queue.connections.cloud.queues' => ['default', 'emails']]);
        $this->fakeEvents();
        $result = new Result([
            'Attributes' => ['ApproximateNumberOfMessages' => 2],
        ]);
        [$queue] = $this->mockedQueue([$result, $result]);

        $this->assertSame(4, $queue->totalPendingSize());
    }

    public function testTotalDelayedSizeSumsAcrossManagedQueues(): void
    {
        config(['queue.connections.cloud.queues' => ['default', 'emails']]);
        $this->fakeEvents();
        $result = new Result([
            'Attributes' => ['ApproximateNumberOfMessagesDelayed' => 1],
        ]);
        [$queue] = $this->mockedQueue([$result, $result]);

        $this->assertSame(2, $queue->totalDelayedSize());
    }

    public function testTotalReservedSizeSumsAcrossManagedQueues(): void
    {
        config(['queue.connections.cloud.queues' => ['default', 'emails']]);
        $this->fakeEvents();
        $result = new Result([
            'Attributes' => ['ApproximateNumberOfMessagesNotVisible' => 3],
        ]);
        [$queue] = $this->mockedQueue([$result, $result]);

        $this->assertSame(6, $queue->totalReservedSize());
    }

    /**
     * Build a Cloud queue backed by a real SqsClient whose HTTP layer is
     * stubbed via an Aws\MockHandler, instead of mocking the client itself.
     */
    private function getRealQueue(MockHandler $handler): Queue
    {
        $client = new SqsClient([
            'region' => 'us-east-2',
            'version' => 'latest',
            'handler' => $handler,
            'credentials' => false,
        ]);

        $this->app->instance(QueueConnector::class, new QueueConnector(new class($client) implements ConnectorInterface
        {
            public function __construct(private $client)
            {
                //
            }

            public function connect($config)
            {
                return new SqsQueue(
                    $this->client,
                    $config['queue'],
                    $config['prefix'] ?? '',
                    $config['suffix'] ?? '',
                    $config['after_commit'] ?? null,
                    $config['overflow'] ?? [],
                );
            }
        }, $this->app));

        $this->app['queue']->addConnector('cloud', $this->app->factory(QueueConnector::class));

        return $this->app['queue']->connection('cloud');
    }

    /**
     * @param  array<int, Result|callable>  $results
     * @return array{Queue, MockHandler}
     */
    private function mockedQueue(array $results = []): array
    {
        $handler = new MockHandler($results);

        return [$this->getRealQueue($handler), $handler];
    }

    /**
     * Build an SqsClient that fails on any request.
     */
    private function failOnAnyRequestSqsClient(): SqsClient
    {
        return new SqsClient([
            'region' => 'us-east-2',
            'version' => 'latest',
            'handler' => new MockHandler(),
            'credentials' => false,
        ]);
    }

    private function fakeEvents()
    {
        return $this->app->instance(Events::class, new class('test-socket') extends Events
        {
            public array $emitted = [];
            public string $stream = '';

            protected function connected(): bool
            {
                return true;
            }

            protected function write(string $payload): void
            {
                $this->stream .= $payload;

                foreach (explode("\n", rtrim($payload, "\n")) as $write) {
                    $this->emitted[] = json_decode($write, associative: true);
                }
            }
        });
    }

    /**
     * Build a Cloud queue whose agent runtime socket is faked via Http::fake().
     *
     * The returned agent exposes pushJob() to script the next GET /next
     * responses; once drained the agent answers 204. POST /result requests are
     * recorded by the HTTP fake and can be asserted with Http::assertSent().
     *
     * @return array{Queue, object{jobs: array}}
     */
    private function fakeQueue($sqs = null): array
    {
        // Enable the agent so pop() long-polls the faked runtime socket.
        $this->app['config']->set('queue.connections.cloud.agent', [
            'enabled' => true,
            'socket' => '/tmp/cloud-agent.sock',
        ]);

        // A real client suffices while the SQS seams stay no-ops; callers asserting
        // no direct SQS calls pass a client that fails on any request.
        $sqs ??= new SqsClient(['region' => 'us-east-2', 'version' => 'latest', 'credentials' => false]);

        $fakeQueue = new class($this->app, $sqs) extends QueueFake
        {
            public function __construct($app, private $sqs)
            {
                parent::__construct($app);
            }

            public function getQueue($queue): string
            {
                $queue ??= 'default';

                return config('queue.connections.cloud.connection.prefix').'/'.$queue.config('queue.connections.cloud.connection.suffix');
            }

            public function getContainer()
            {
                return $this->app;
            }

            public function getSqs()
            {
                return $this->sqs;
            }

            public function getConnectionName()
            {
                return 'cloud';
            }

            public function setConfig(array $config): self
            {
                return $this;
            }

            public function setContainer($container): self
            {
                return $this;
            }
        };

        $this->app->instance(QueueConnector::class, new QueueConnector(new class($fakeQueue) implements ConnectorInterface
        {
            public function __construct(private $fakeQueue)
            {
                //
            }

            public function connect($config)
            {
                return $this->fakeQueue;
            }
        }, $this->app));

        $this->app['queue']->addConnector('cloud', $this->app->factory(QueueConnector::class));

        $agent = $this->fakeAgent();

        $connection = $this->app['queue']->connection('cloud');

        // The agent only serves a queue:work worker popping its queue, so present
        // as one for pop() (see usesAgent()). Set after connecting so the
        // connector's worker wiring - which expects the cloud failed-job provider
        // - isn't exercised here. Restored in tearDown().
        $_SERVER['argv'] = ['artisan', 'queue:work'];

        return [$connection, $agent];
    }

    /**
     * Fake the cloud-agent runtime socket with Http::fake(): GET /next serves
     * scripted jobs (204 once drained) and POST /result is accepted (and
     * recorded for assertions). The returned object scripts jobs via pushJob().
     */
    private function fakeAgent(): object
    {
        $agent = new class
        {
            public array $jobs = [];

            public int $resultStatus = 200;

            public bool $resultUnreachable = false;

            public $nextResponse;

            /**
             * Exceptions GET /next throws, one per request, before serving jobs.
             */
            public array $nextExceptions = [];

            /**
             * The number of GET /next requests the agent has received.
             */
            public int $nextRequests = 0;

            public function pushJob(array $job = []): array
            {
                $job = array_merge([
                    'messageId' => (string) Str::uuid(),
                    'receiptHandle' => 'receipt-handle',
                    // The agent always reports the SQS queue URL the message came from.
                    'queueUrl' => 'https://sqs.us-east-1.amazonaws.com/123456789012/default',
                    'body' => json_encode(['job' => MyJob::class, 'data' => []]),
                    // SQS always returns ApproximateReceiveCount, so mirror it.
                    'attributes' => ['ApproximateReceiveCount' => 1],
                ], $job);

                $this->jobs[] = $job;

                return $job;
            }
        };

        Http::fake(function ($request) use ($agent) {
            if (str_ends_with($request->url(), '/next')) {
                $agent->nextRequests++;

                if ($exception = array_shift($agent->nextExceptions)) {
                    throw $exception;
                }

                if ($agent->nextResponse !== null) {
                    return $agent->nextResponse;
                }

                $job = array_shift($agent->jobs);

                return $job === null
                    ? Http::response('', 204)
                    : Http::response($job, 200);
            }

            if (str_ends_with($request->url(), '/result')) {
                if ($agent->resultUnreachable) {
                    throw new ConnectionException($request, new HttpClientException('Connection refused'));
                }

                return Http::response('', $agent->resultStatus);
            }

            return Http::response('', 404);
        });

        return $agent;
    }

    /**
     * Build the exception a timed-out GET /next long-poll surfaces as. The
     * message mirrors the curl handler's format, which the client preserves
     * when wrapping Guzzle's ConnectException.
     */
    private function pollTimeoutException(): ConnectionException
    {
        return new ConnectionException(
            new Request(new \GuzzleHttp\Psr7\Request('GET', 'http://localhost/next')),
            new HttpClientException('cURL error 28: Operation timed out after 76900 milliseconds with 0 bytes received (see https://curl.se/libcurl/c/libcurl-errors.html) for http://localhost/next')
        );
    }

    private function fakeFailer(): FileFailedJobProvider
    {
        return new FileFailedJobProvider(tempnam(sys_get_temp_dir(), 'cloud_failed_job_test_'));
    }

    /**
     * Assert the exact sequence of POST /result bodies sent to the agent.
     */
    private function assertAgentResults(array $expected): void
    {
        $results = Http::recorded(fn ($request): bool => str_ends_with($request->url(), '/result'))
            ->map(fn ($record) => $record[0]->data())
            ->values()
            ->all();

        $this->assertSame($expected, $results);
    }
}

class MyJob
{
    public function fire(): void
    {
        //
    }
}
