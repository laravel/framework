<?php

namespace Illuminate\Tests\Broadcasting;

use Exception;
use Illuminate\Broadcasting\Broadcasters\Broadcaster;
use Illuminate\Container\Container;
use Illuminate\Contracts\Routing\BindingRegistrar;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Routing\RouteBinding;
use JMac\Testing\Double;
use JMac\Testing\Integrations\PHPUnit\VerifiesDoubles;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Symfony\Component\HttpKernel\Exception\HttpException;

class BroadcasterTest extends TestCase
{
    use VerifiesDoubles;

    /**
     * @var \Illuminate\Tests\Broadcasting\FakeBroadcaster
     */
    public $broadcaster;

    protected function setUp(): void
    {
        $this->broadcaster = new FakeBroadcaster;
    }

    protected function tearDown(): void
    {
        Container::setInstance(null);
    }

    public function testExtractingParametersWhileCheckingForUserAccess(): void
    {
        $callback = function ($user, BroadcasterTestEloquentModelStub $model, $nonModel): void {
            //
        };
        $parameters = $this->broadcaster->extractAuthParameters('asd.{model}.{nonModel}', 'asd.1.something', $callback);
        $this->assertEquals(['model.1.instance', 'something'], $parameters);

        $callback = function ($user, BroadcasterTestEloquentModelStub $model, BroadcasterTestEloquentModelStub $model2, $something): void {
            //
        };
        $parameters = $this->broadcaster->extractAuthParameters('asd.{model}.{model2}.{nonModel}', 'asd.1.uid.something', $callback);
        $this->assertEquals(['model.1.instance', 'model.uid.instance', 'something'], $parameters);

        $callback = function ($user): void {
            //
        };
        $parameters = $this->broadcaster->extractAuthParameters('asd', 'asd', $callback);
        $this->assertSame([], $parameters);

        $callback = function ($user, $something): void {
            //
        };
        $parameters = $this->broadcaster->extractAuthParameters('asd', 'asd', $callback);
        $this->assertSame([], $parameters);

        // Test Explicit Binding...
        $container = new Container;
        Container::setInstance($container);
        $binder = Double::for(BindingRegistrar::class);
        $binder->expects('getBindingCallback')->times(2)->with('model')->returns(function (): string {
            return 'bound';
        });
        $container->instance(BindingRegistrar::class, $binder);
        $callback = function ($user, $model): void {
            //
        };
        $parameters = $this->broadcaster->extractAuthParameters('something.{model}', 'something.1', $callback);
        $this->assertEquals(['bound'], $parameters);
        Container::setInstance(new Container);
    }

    public function testCanUseChannelClasses(): void
    {
        $parameters = $this->broadcaster->extractAuthParameters('asd.{model}.{nonModel}', 'asd.1.something', DummyBroadcastingChannel::class);
        $this->assertEquals(['model.1.instance', 'something'], $parameters);
    }

    public function testModelRouteBinding(): void
    {
        $container = new Container;
        Container::setInstance($container);
        $binder = Double::for(BindingRegistrar::class);
        $callback = RouteBinding::forModel($container, BroadcasterTestEloquentModelStub::class);

        $binder->expects('getBindingCallback')->times(2)->with('model')->returns($callback);
        $container->instance(BindingRegistrar::class, $binder);
        $callback = function ($user, $model): void {
            //
        };
        $parameters = $this->broadcaster->extractAuthParameters('something.{model}', 'something.1', $callback);
        $this->assertEquals(['model.1.instance'], $parameters);
        Container::setInstance(new Container);
    }

    public function testUnknownChannelAuthHandlerTypeThrowsException(): void
    {
        $this->expectException(Exception::class);

        $this->broadcaster->extractAuthParameters('asd.{model}.{nonModel}', 'asd.1.something', 123);
    }

    public function testCanRegisterChannelsAsClasses(): void
    {
        $this->broadcaster->channel('something', function (): void {
            //
        });

        $this->broadcaster->channel('somethingelse', DummyBroadcastingChannel::class);

        $this->assertSame([], $this->broadcaster->retrieveChannelOptions('something'));
        $this->assertSame([], $this->broadcaster->retrieveChannelOptions('somethingelse'));
    }

    public function testNotFoundThrowsHttpException(): void
    {
        $this->expectException(HttpException::class);

        $callback = function ($user, BroadcasterTestEloquentModelNotFoundStub $model): void {
            //
        };
        $this->broadcaster->extractAuthParameters('asd.{model}', 'asd.1', $callback);
    }

    public function testCanRegisterChannelsWithoutOptions(): void
    {
        $this->broadcaster->channel('somechannel', function (): void {
            //
        });

        $this->assertSame([], $this->broadcaster->retrieveChannelOptions('somechannel'));
    }

    public function testCanRetrieveChannelsOptions(): void
    {
        $options = ['a' => ['b', 'c']];
        $this->broadcaster->channel('somechannel', function (): void {
            //
        }, $options);

        $this->assertEquals(
            $options,
            $this->broadcaster->retrieveChannelOptions('somechannel')
        );
    }

    public function testCanRetrieveChannelsOptionsUsingAChannelNameContainingArgs(): void
    {
        $options = ['a' => ['b', 'c']];
        $this->broadcaster->channel('somechannel.{id}.test.{text}', function (): void {
            //
        }, $options);

        $this->assertEquals(
            $options,
            $this->broadcaster->retrieveChannelOptions('somechannel.23.test.mytext')
        );
    }

    public function testCanRetrieveChannelsOptionsWhenMultipleChannelsAreRegistered(): void
    {
        $options = ['a' => ['b', 'c']];
        $this->broadcaster->channel('somechannel', function (): void {
            //
        });
        $this->broadcaster->channel('someotherchannel', function (): void {
            //
        }, $options);

        $this->assertEquals(
            $options,
            $this->broadcaster->retrieveChannelOptions('someotherchannel')
        );
    }

    public function testDontRetrieveChannelsOptionsWhenChannelDoesntExists(): void
    {
        $options = ['a' => ['b', 'c']];
        $this->broadcaster->channel('somechannel', function (): void {
            //
        }, $options);

        $this->assertEquals(
            [],
            $this->broadcaster->retrieveChannelOptions('someotherchannel')
        );
    }

    protected function requestResolvingUsers(array $users, array &$guards = []): Request
    {
        $request = new Request;
        $request->setUserResolver(function ($guard = null) use ($users, &$guards) {
            $guards[] = $guard;

            return $users[$guard ?? ''] ?? null;
        });

        return $request;
    }

    public function testRetrieveUserWithoutGuard(): void
    {
        $this->broadcaster->channel('somechannel', function (): void {
            //
        });

        $request = $this->requestResolvingUsers(['' => new DummyUser]);

        $this->assertInstanceOf(
            DummyUser::class,
            $this->broadcaster->retrieveUser($request, 'somechannel')
        );
    }

    public function testRetrieveUserWithOneGuardUsingAStringForSpecifyingGuard(): void
    {
        $this->broadcaster->channel('somechannel', function (): void {
            //
        }, ['guards' => 'myguard']);

        $request = $this->requestResolvingUsers(['myguard' => new DummyUser]);

        $this->assertInstanceOf(
            DummyUser::class,
            $this->broadcaster->retrieveUser($request, 'somechannel')
        );
    }

    public function testRetrieveUserWithMultipleGuardsAndRespectGuardsOrder(): void
    {
        $this->broadcaster->channel('somechannel', function (): void {
            //
        }, ['guards' => ['myguard1', 'myguard2']]);
        $this->broadcaster->channel('someotherchannel', function (): void {
            //
        }, ['guards' => ['myguard2', 'myguard1']]);

        $guards = [];
        $request = $this->requestResolvingUsers(['myguard1' => null, 'myguard2' => new DummyUser], $guards);

        $this->assertInstanceOf(
            DummyUser::class,
            $this->broadcaster->retrieveUser($request, 'somechannel')
        );

        $this->assertInstanceOf(
            DummyUser::class,
            $this->broadcaster->retrieveUser($request, 'someotherchannel')
        );

        $this->assertSame(['myguard1', 'myguard2', 'myguard2'], $guards);
    }

    public function testRetrieveUserDontUseDefaultGuardWhenOneGuardSpecified(): void
    {
        $this->broadcaster->channel('somechannel', function (): void {
            //
        }, ['guards' => 'myguard']);

        $guards = [];
        $request = $this->requestResolvingUsers(['myguard' => null], $guards);

        $this->broadcaster->retrieveUser($request, 'somechannel');

        $this->assertSame(['myguard'], $guards);
    }

    public function testRetrieveUserDontUseDefaultGuardWhenMultipleGuardsSpecified(): void
    {
        $this->broadcaster->channel('somechannel', function (): void {
            //
        }, ['guards' => ['myguard1', 'myguard2']]);

        $guards = [];
        $request = $this->requestResolvingUsers(['myguard1' => null, 'myguard2' => null], $guards);

        $this->broadcaster->retrieveUser($request, 'somechannel');

        $this->assertSame(['myguard1', 'myguard2'], $guards);
    }

    public function testUserAuthenticationWithValidUser(): void
    {
        $this->broadcaster->resolveAuthenticatedUserUsing(function ($request): array {
            return ['id' => '12345', 'socket' => $request->socket_id];
        });

        $user = $this->broadcaster->resolveAuthenticatedUser(new Request(['socket_id' => '1234.1234']));

        $this->assertSame([
            'id' => '12345',
            'socket' => '1234.1234',
        ], $user);
    }

    public function testUserAuthenticationWithInvalidUser(): void
    {
        $this->broadcaster->resolveAuthenticatedUserUsing(function ($request) {
            return null;
        });

        $user = $this->broadcaster->resolveAuthenticatedUser(new Request(['socket_id' => '1234.1234']));

        $this->assertNull($user);
    }

    public function testUserAuthenticationWithoutResolve(): void
    {
        $this->assertNull($this->broadcaster->resolveAuthenticatedUser(new Request(['socket_id' => '1234.1234'])));
    }

    #[DataProvider('channelNameMatchPatternProvider')]
    public function testChannelNameMatchPattern($channel, $pattern, $shouldMatch): void
    {
        $this->assertEquals($shouldMatch, $this->broadcaster->channelNameMatchesPattern($channel, $pattern));
    }

    public static function channelNameMatchPatternProvider()
    {
        return [
            ['something', 'something', true],
            ['something.23', 'something.{id}', true],
            ['something.23.test', 'something.{id}.test', true],
            ['something.23.test.42', 'something.{id}.test.{id2}', true],
            ['something-23:test-42', 'something-{id}:test-{id2}', true],
            ['something..test.42', 'something.{id}.test.{id2}', false],
            ['23:string:test', '{id}:string:{text}', true],
            ['something.23', 'something', false],
            ['something.23.test.42', 'something.test.{id}', false],
            ['something-23-test-42', 'something-{id}-test', false],
            ['23:test', '{id}:test:abcd', false],
            ['customer.order.1', 'order.{id}', false],
            ['customerorder.1', 'order.{id}', false],
        ];
    }
}

class FakeBroadcaster extends Broadcaster
{
    public function auth($request)
    {
        //
    }

    public function validAuthenticationResponse($request, $result)
    {
        //
    }

    public function broadcast(array $channels, $event, array $payload = [])
    {
        //
    }

    public function extractAuthParameters($pattern, $channel, $callback)
    {
        return parent::extractAuthParameters($pattern, $channel, $callback);
    }

    public function retrieveChannelOptions($channel)
    {
        return parent::retrieveChannelOptions($channel);
    }

    public function retrieveUser($request, $channel)
    {
        return parent::retrieveUser($request, $channel);
    }

    public function channelNameMatchesPattern($channel, $pattern)
    {
        return parent::channelNameMatchesPattern($channel, $pattern);
    }
}

class BroadcasterTestEloquentModelStub extends Model
{
    public function getRouteKeyName()
    {
        return 'id';
    }

    public function where($key, $value)
    {
        $this->value = $value;

        return $this;
    }

    public function first()
    {
        return "model.{$this->value}.instance";
    }
}

class BroadcasterTestEloquentModelNotFoundStub extends Model
{
    public function getRouteKeyName()
    {
        return 'id';
    }

    public function where($key, $value)
    {
        $this->value = $value;

        return $this;
    }

    public function first()
    {
        //
    }
}

class DummyBroadcastingChannel
{
    public function join($user, BroadcasterTestEloquentModelStub $model, $nonModel)
    {
        //
    }
}

class DummyUser
{
    //
}
