<?php

namespace Illuminate\Tests\Foundation\Cloud;

use Illuminate\Foundation\Cloud\CloudManager;
use Illuminate\Foundation\Cloud\Queue as CloudQueue;
use Illuminate\Support\Facades\Cloud;
use JMac\Testing\Double;
use JMac\Testing\Integrations\PHPUnit\VerifiesDoubles;
use Orchestra\Testbench\TestCase;
use PHPUnit\Framework\Attributes\TestWith;
use RuntimeException;

class CloudManagerTest extends TestCase
{
    use VerifiesDoubles;

    #[TestWith([null, false])]
    #[TestWith(['sqs', false])]
    #[TestWith(['cloud', true])]
    public function testUsesManagedQueuesReflectsTheCloudConnectionDriver(?string $driver, bool $managed): void
    {
        config(['queue.connections.cloud.driver' => $driver]);

        $this->assertSame($managed, Cloud::usesManagedQueues());
    }

    public function testQueueThrowsWhenManagedQueuesAreNotConfigured(): void
    {
        $this->expectExceptionObject(new RuntimeException(
            'Laravel Cloud managed queues are not configured for this application.'
        ));

        Cloud::queue();
    }

    #[TestWith(['emails', true])]
    #[TestWith(['exports', false])]
    public function testIsManagedQueueChecksTheConfiguredManagedQueues(string $queue, bool $managed): void
    {
        $cloudQueue = Double::for(CloudQueue::class);
        $cloudQueue->allows('managedQueues')->returns(['emails']);

        $cloud = Cloud::partialMock();
        $cloud->shouldReceive('usesManagedQueues')->andReturn(true);
        $cloud->shouldReceive('queue')->andReturn($cloudQueue);

        $this->assertSame($managed, Cloud::isManagedQueue($queue));
    }

    public function testFacadeResolvesTheCloudManager(): void
    {
        $this->assertInstanceOf(CloudManager::class, Cloud::getFacadeRoot());
    }

    public function testCloudManagerIsMacroable(): void
    {
        CloudManager::macro('foo', fn (): string => 'bar');

        $this->assertSame('bar', Cloud::foo());
    }
}
