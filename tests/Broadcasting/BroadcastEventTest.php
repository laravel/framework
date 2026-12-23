<?php

namespace Illuminate\Tests\Broadcasting;

use Exception;
use Illuminate\Broadcasting\BroadcastEvent;
use Illuminate\Broadcasting\InteractsWithBroadcasting;
use Illuminate\Broadcasting\UniqueBroadcastEvent;
use Illuminate\Contracts\Broadcasting\Broadcaster;
use Illuminate\Contracts\Broadcasting\Factory as BroadcastingFactory;
use Illuminate\Contracts\Queue\ShouldBeEncrypted;
use Illuminate\Queue\Attributes\UniqueFor;
use JMac\Testing\Double;
use JMac\Testing\Integrations\PHPUnit\VerifiesDoubles;
use PHPUnit\Framework\TestCase;
use Throwable;

final class BroadcastEventTest extends TestCase
{
    use VerifiesDoubles;

    public function testUniqueBroadcastEventReadsUniqueForAttribute()
    {
        $job = new UniqueBroadcastEvent(new TestBroadcastEventWithUniqueForAttribute);

        $this->assertSame(60, $job->uniqueFor);
    }

    public function testUniqueBroadcastEventReadsInheritedUniqueForAttribute()
    {
        $job = new UniqueBroadcastEvent(new TestBroadcastEventWithInheritedUniqueFor);

        $this->assertSame(60, $job->uniqueFor);
    }

    public function testUniqueBroadcastEventUniqueForMethodOverridesAttribute()
    {
        $job = new UniqueBroadcastEvent(new TestBroadcastEventWithUniqueForMethod);

        $this->assertSame(120, $job->uniqueFor);
    }

    public function testUniqueBroadcastEventChildPropertyOverridesInheritedAttribute()
    {
        $job = new UniqueBroadcastEvent(new TestBroadcastEventWithUniqueForProperty);

        $this->assertSame(180, $job->uniqueFor);
    }

    public function testBasicEventBroadcastParameterFormatting()
    {
        $broadcaster = Double::for(Broadcaster::class);

        $broadcaster->expects('broadcast')->with(
            ['test-channel'], TestBroadcastEvent::class, ['firstName' => 'Taylor', 'lastName' => 'Otwell', 'collection' => ['foo' => 'bar']]
        );

        $manager = Double::for(BroadcastingFactory::class);

        $manager->expects('connection')->with(null)->returns($broadcaster);

        $event = new TestBroadcastEvent;

        (new BroadcastEvent($event))->handle($manager);
    }

    public function testManualParameterSpecification()
    {
        $broadcaster = Double::for(Broadcaster::class);

        $broadcaster->expects('broadcast')->with(
            ['test-channel'], TestBroadcastEventWithManualData::class, ['name' => 'Taylor', 'socket' => null]
        );

        $manager = Double::for(BroadcastingFactory::class);

        $manager->expects('connection')->with(null)->returns($broadcaster);

        $event = new TestBroadcastEventWithManualData;

        (new BroadcastEvent($event))->handle($manager);
    }

    public function testSpecificBroadcasterGiven()
    {
        $broadcaster = Double::for(Broadcaster::class);

        $broadcaster->expects('broadcast');

        $manager = Double::for(BroadcastingFactory::class);

        $manager->expects('connection')->with('log')->returns($broadcaster);

        $event = new TestBroadcastEventWithSpecificBroadcaster;

        (new BroadcastEvent($event))->handle($manager);
    }

    public function testSpecificChannelsPerConnection()
    {
        $broadcaster = Double::for(Broadcaster::class);

        $broadcaster->expects('broadcast')->with(
            ['first-channel'], TestBroadcastEventWithChannelsPerConnection::class, ['firstName' => 'Taylor', 'lastName' => 'Otwell', 'collection' => ['foo' => 'bar']]
        );

        $broadcaster->expects('broadcast')->with(
            ['second-channel'], TestBroadcastEventWithChannelsPerConnection::class, ['firstName' => 'Taylor']
        );

        $manager = Double::for(BroadcastingFactory::class);

        $manager->expects('connection')->with('first_connection')->returns($broadcaster);
        $manager->expects('connection')->with('second_connection')->returns($broadcaster);

        $event = new TestBroadcastEventWithChannelsPerConnection;

        (new BroadcastEvent($event))->handle($manager);
    }

    public function testBroadcastAsStringIsUsedAsEventName()
    {
        $broadcaster = Double::for(Broadcaster::class);

        $broadcaster->expects('broadcast')->with(
            ['test-channel'], 'custom-name', ['firstName' => 'Taylor', 'lastName' => 'Otwell', 'collection' => ['foo' => 'bar']]
        );

        $manager = Double::for(BroadcastingFactory::class);

        $manager->expects('connection')->with(null)->returns($broadcaster);

        $event = new TestBroadcastEventWithStringName;

        (new BroadcastEvent($event))->handle($manager);
    }

    public function testBroadcastAsBackedEnumResolvesToValue()
    {
        $broadcaster = Double::for(Broadcaster::class);

        $broadcaster->expects('broadcast')->with(
            ['test-channel'], 'custom-enum-name', ['firstName' => 'Taylor', 'lastName' => 'Otwell', 'collection' => ['foo' => 'bar']]
        );

        $manager = Double::for(BroadcastingFactory::class);

        $manager->expects('connection')->with(null)->returns($broadcaster);

        $event = new TestBroadcastEventWithEnumName;

        (new BroadcastEvent($event))->handle($manager);
    }

    public function testMiddlewareProxiesMiddlewareFromUnderlyingEvent()
    {
        $event = new class
        {
            /**
             * @return array<int, string>
             */
            public function middleware(): array
            {
                return ['foo', 'bar'];
            }
        };

        $job = new BroadcastEvent($event);

        $this->assertSame(['foo', 'bar'], $job->middleware());
    }

    public function testDeletesWhenMissingModelsByDefault()
    {
        $job = new BroadcastEvent(new TestBroadcastEvent);

        $this->assertTrue($job->deleteWhenMissingModels);
    }

    public function testDeletingWhenMissingModelsCanBeDisabled()
    {
        $event = new class
        {
            public $deleteWhenMissingModels = false;
        };

        $job = new BroadcastEvent($event);

        $this->assertFalse($job->deleteWhenMissingModels);
    }

    public function testIsNotEncryptedByDefault()
    {
        $job = new BroadcastEvent(new TestBroadcastEvent);

        $this->assertFalse($job->shouldBeEncrypted);
    }

    public function testCanBeEncrypted()
    {
        $event = new class implements ShouldBeEncrypted {
        };

        $job = new BroadcastEvent($event);

        $this->assertTrue($job->shouldBeEncrypted);
    }

    public function testMiddlewareProxiesFailedHandlerFromUnderlyingEvent()
    {
        $event = new class
        {
            public $failedWith;

            public function failed(?Throwable $e = null): void
            {
                $this->failedWith = $e;
            }
        };

        $job = new BroadcastEvent($event);

        $job->failed($exception = new Exception);

        $this->assertSame($exception, $event->failedWith);
    }
}

#[UniqueFor(60)]
class TestBroadcastEventWithUniqueForAttribute extends TestBroadcastEvent
{
}

class TestBroadcastEventWithInheritedUniqueFor extends TestBroadcastEventWithUniqueForAttribute
{
}

class TestBroadcastEventWithUniqueForMethod extends TestBroadcastEventWithUniqueForAttribute
{
    public function uniqueFor(): int
    {
        return 120;
    }
}

class TestBroadcastEventWithUniqueForProperty extends TestBroadcastEventWithUniqueForAttribute
{
    public $uniqueFor = 180;
}

class TestBroadcastEvent
{
    public $firstName = 'Taylor';
    public $lastName = 'Otwell';
    public $collection;
    private string $title = 'Developer';

    public function __construct()
    {
        $this->collection = collect(['foo' => 'bar']);
    }

    /**
     * @return array<int, string>
     */
    public function broadcastOn(): array
    {
        return ['test-channel'];
    }
}

class TestBroadcastEventWithStringName extends TestBroadcastEvent
{
    public function broadcastAs(): string
    {
        return 'custom-name';
    }
}

class TestBroadcastEventWithEnumName extends TestBroadcastEvent
{
    public function broadcastAs()
    {
        return TestBroadcastEventName::Custom;
    }
}

enum TestBroadcastEventName: string
{
    case Custom = 'custom-enum-name';
}

class TestBroadcastEventWithManualData extends TestBroadcastEvent
{
    /**
     * @return array<string, string>
     */
    public function broadcastWith(): array
    {
        return ['name' => 'Taylor'];
    }
}

class TestBroadcastEventWithSpecificBroadcaster extends TestBroadcastEvent
{
    use InteractsWithBroadcasting;

    public function __construct()
    {
        $this->broadcastVia('log');
    }
}

class TestBroadcastEventWithChannelsPerConnection extends TestBroadcastEvent
{
    /**
     * @return array<int, string>
     */
    public function broadcastConnections(): array
    {
        return [
            'first_connection',
            'second_connection',
        ];
    }

    /**
     * @return array<string, array<string, array<string, string>|string>|array<string, string>>
     */
    public function broadcastWith(): array
    {
        return [
            'first_connection' => [
                'firstName' => 'Taylor',
                'lastName' => 'Otwell',
                'collection' => ['foo' => 'bar'],
            ],
            'second_connection' => [
                'firstName' => 'Taylor',
            ],
        ];
    }

    public function broadcastOn(): array
    {
        return [
            'first_connection' => ['first-channel'],
            'second_connection' => ['second-channel'],
        ];
    }
}
