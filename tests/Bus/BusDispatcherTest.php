<?php

namespace Illuminate\Tests\Bus;

use Illuminate\Bus\Dispatcher;
use Illuminate\Bus\Queueable;
use Illuminate\Config\Repository as Config;
use Illuminate\Container\Container;
use Illuminate\Contracts\Queue\Queue;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Queue\Attributes\Connection;
use Illuminate\Queue\Attributes\Delay;
use Illuminate\Queue\Attributes\Queue as QueueAttribute;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\QueueRoutes;
use Illuminate\Support\Testing\Fakes\QueueFake;
use JMac\Testing\Double;
use JMac\Testing\Integrations\PHPUnit\VerifiesDoubles;
use JMac\Testing\Matching\Argument;
use PHPUnit\Framework\TestCase;
use RuntimeException;

use function count;

final class BusDispatcherTest extends TestCase
{
    use VerifiesDoubles;

    public function testCommandsThatShouldQueueIsQueued()
    {
        $container = new Container;
        $container->instance('queue.routes', new QueueRoutes);
        Container::setInstance($container);
        $queue = new QueueFake($container);
        $dispatcher = new Dispatcher($container, fn (): QueueFake => $queue);

        $dispatcher->dispatch(new BusDispatcherQueueable);

        $queue->assertPushedOnce(BusDispatcherQueueable::class);

        Container::setInstance(null);
    }

    public function testCommandsThatShouldQueueIsQueuedUsingCustomHandler()
    {
        $container = new Container;
        $container->instance('queue.routes', new QueueRoutes);
        Container::setInstance($container);
        $queue = new QueueFake($container);
        $dispatcher = new Dispatcher($container, fn (): QueueFake => $queue);

        $dispatcher->dispatch(new BusDispatcherTestCustomQueueCommand);

        $queue->assertPushedOnce(BusDispatcherTestCustomQueueCommand::class);

        Container::setInstance(null);
    }

    public function testCommandsThatShouldQueueIsQueuedUsingCustomQueueAndDelay()
    {
        $container = new Container;
        $container->instance('queue.routes', new QueueRoutes);
        Container::setInstance($container);
        $dispatcher = new Dispatcher($container, function () {
            $mock = Double::for(Queue::class);
            $mock->expects('later')->with(10, Argument::type(BusDispatcherTestSpecificQueueAndDelayCommand::class), '', 'foo');

            return $mock;
        });

        $dispatcher->dispatch(new BusDispatcherTestSpecificQueueAndDelayCommand);

        Container::setInstance(null);
    }

    public function testCommandsAreQueuedUsingAttributesInheritedFromParentClass()
    {
        $container = new Container;
        $container->instance('queue.routes', new QueueRoutes);
        Container::setInstance($container);
        $usedConnection = null;
        $dispatcher = new Dispatcher($container, function ($connection) use (&$usedConnection) {
            $usedConnection = $connection;

            $mock = Double::for(Queue::class);
            $mock->expects('later')->with(10, Argument::type(BusDispatcherTestQueueableChildCommand::class), '', 'foo');

            return $mock;
        });

        $dispatcher->dispatch(new BusDispatcherTestQueueableChildCommand);

        $this->assertSame('redis', $usedConnection);

        Container::setInstance(null);
    }

    public function testCommandsAreDispatchedWithQueueRoute()
    {
        Container::setInstance($container = new Container);
        $queueRoutes = new QueueRoutes;
        $queueRoutes->set(BusDispatcherQueueable::class, 'high-priority');
        $container->instance('queue.routes', $queueRoutes);

        $queue = new QueueFake($container);
        $dispatcher = new Dispatcher($container, fn (): QueueFake => $queue);

        $dispatcher->dispatch(new BusDispatcherQueueable);

        $queue->assertPushedOn('high-priority', BusDispatcherQueueable::class);

        Container::setInstance(null);
    }

    public function testCommandsAreForwardedToConnectionByQueueName()
    {
        Container::setInstance($container = new Container);
        $queueRoutes = new QueueRoutes;
        $queueRoutes->forward('reports', 'processing', 'cloud');
        $container->instance('queue.routes', $queueRoutes);

        $queue = new QueueFake($container);
        $usedConnection = false;

        $dispatcher = new Dispatcher($container, function ($connection) use ($queue, &$usedConnection): QueueFake {
            $usedConnection = $connection;

            return $queue;
        });

        $dispatcher->dispatch((new BusDispatcherQueueable)->onQueue('reports'));

        $this->assertSame('cloud', $usedConnection);
        $queue->assertPushedOn('reports', BusDispatcherQueueable::class);

        Container::setInstance(null);
    }

    public function testExplicitConnectionWinsOverForwardedQueue()
    {
        Container::setInstance($container = new Container);
        $queueRoutes = new QueueRoutes;
        $queueRoutes->forward('reports', 'processing', 'cloud');
        $container->instance('queue.routes', $queueRoutes);

        $mock = Double::for(Queue::class);
        $mock->expects('push')->with(Argument::type(BusDispatcherQueueable::class), '', 'reports');

        $usedConnection = false;

        $dispatcher = new Dispatcher($container, function ($connection) use ($mock, &$usedConnection) {
            $usedConnection = $connection;

            return $mock;
        });

        $dispatcher->dispatch((new BusDispatcherQueueable)->onConnection('redis')->onQueue('reports'));

        $this->assertSame('redis', $usedConnection);

        Container::setInstance(null);
    }

    public function testDispatchNowShouldNeverQueue()
    {
        $container = new Container;
        $queue = new QueueFake($container);
        $dispatcher = new Dispatcher($container, fn (): QueueFake => $queue);

        $dispatcher->dispatch(new BusDispatcherBasicCommand);

        $queue->assertNothingPushed();
    }

    public function testDispatcherCanDispatchStandAloneHandler()
    {
        $container = new Container;
        $queue = new QueueFake($container);
        $dispatcher = new Dispatcher($container, fn (): QueueFake => $queue);

        $dispatcher->map([StandAloneCommand::class => StandAloneHandler::class]);

        $response = $dispatcher->dispatch(new StandAloneCommand);

        $this->assertInstanceOf(StandAloneCommand::class, $response);
        $queue->assertNothingPushed();
    }

    public function testOnConnectionOnJobWhenDispatching()
    {
        Container::setInstance($container = new Container);
        $container->singleton('config', function (): Config {
            return new Config([
                'queue' => [
                    'default' => 'null',
                    'connections' => [
                        'null' => ['driver' => 'null'],
                    ],
                ],
            ]);
        });
        $container->instance('queue.routes', new QueueRoutes);
        Container::setInstance($container);

        $queue = new QueueFake($container);
        $dispatcher = new Dispatcher($container, fn (): QueueFake => $queue);

        $job = (new ShouldNotBeDispatched)->onConnection('null');

        $dispatcher->dispatch($job);

        $queue->assertPushedOnce(ShouldNotBeDispatched::class);

        Container::setInstance(null);
    }

    public function testDispatchBulk()
    {
        $container = new Container;
        $container->instance('queue.routes', new QueueRoutes);
        Container::setInstance($container);

        $mock = Double::for(Queue::class);
        $mock->expects('bulk')->with(Argument::satisfies(fn ($jobs): bool => count($jobs) === 2), '', null);
        $mock->expects('bulk')->with(Argument::satisfies(fn ($jobs): bool => count($jobs) === 1), '', 'high');

        $dispatcher = new Dispatcher($container, fn () => $mock);

        $dispatcher->bulk([
            new BusDispatcherQueueable,
            new BusDispatcherQueueable,
            new BusDispatcherTestSpecificQueueCommand,
        ]);

        Container::setInstance(null);
    }
}

class BusInjectionStub
{
    //
}

class BusDispatcherBasicCommand
{
    public function __construct(public $name = null)
    {
    }

    public function handle(BusInjectionStub $stub): void
    {
        //
    }
}

class BusDispatcherTestCustomQueueCommand implements ShouldQueue
{
    public function queue($queue, $command): void
    {
        $queue->push($command);
    }
}

class BusDispatcherTestSpecificQueueAndDelayCommand implements ShouldQueue
{
    public $queue = 'foo';
    public $delay = 10;
}

class BusDispatcherTestSpecificQueueCommand implements ShouldQueue
{
    public $queue = 'high';
}

#[Connection('redis')]
#[QueueAttribute('foo')]
#[Delay(10)]
abstract class BusDispatcherTestParentCommandWithAttributes implements ShouldQueue
{
    //
}

class BusDispatcherTestQueueableChildCommand extends BusDispatcherTestParentCommandWithAttributes
{
    use Queueable;
}

class BusDispatcherQueueable implements ShouldQueue
{
    use Queueable;
}

class StandAloneCommand
{
    //
}

class StandAloneHandler
{
    public function handle(StandAloneCommand $command): \Illuminate\Tests\Bus\StandAloneCommand
    {
        return $command;
    }
}

class ShouldNotBeDispatched implements ShouldQueue
{
    use InteractsWithQueue, Queueable;

    public function handle(): never
    {
        throw new RuntimeException('This should not be run');
    }
}
