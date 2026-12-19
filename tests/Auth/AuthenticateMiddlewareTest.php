<?php

namespace Illuminate\Tests\Auth;

use Illuminate\Auth\AuthenticationException;
use Illuminate\Auth\AuthManager;
use Illuminate\Auth\EloquentUserProvider;
use Illuminate\Auth\Middleware\Authenticate;
use Illuminate\Auth\Middleware\AuthenticateWithBasicAuth;
use Illuminate\Auth\RequestGuard;
use Illuminate\Config\Repository as Config;
use Illuminate\Container\Container;
use Illuminate\Http\Request;
use JMac\Testing\Double;
use JMac\Testing\Integrations\PHPUnit\VerifiesDoubles;
use PHPUnit\Framework\TestCase;
use stdClass;

class AuthenticateMiddlewareTest extends TestCase
{
    use VerifiesDoubles;

    protected $auth;

    protected function setUp(): void
    {
        $container = Container::setInstance(new Container);

        $this->auth = new AuthManager($container);

        $container->singleton('config', function () {
            return $this->createConfig();
        });
    }

    protected function tearDown(): void
    {
        Container::setInstance(null);
    }

    public function testItCanGenerateDefinitionViaStaticMethod()
    {
        $signature = Authenticate::using('foo');
        $this->assertSame('Illuminate\Auth\Middleware\Authenticate:foo', $signature);

        $signature = Authenticate::using('foo', 'bar');
        $this->assertSame('Illuminate\Auth\Middleware\Authenticate:foo,bar', $signature);

        $signature = Authenticate::using('foo', 'bar', 'baz');
        $this->assertSame('Illuminate\Auth\Middleware\Authenticate:foo,bar,baz', $signature);

        $signature = Authenticate::using(GuardName::Default, 'bar', GuardName::Secondary);
        $this->assertSame('Illuminate\Auth\Middleware\Authenticate:default,bar,secondary', $signature);
    }

    public function testItCanGenerateDefinitionViaStaticMethodForBasic()
    {
        $signature = AuthenticateWithBasicAuth::using('guard');
        $this->assertSame('Illuminate\Auth\Middleware\AuthenticateWithBasicAuth:guard', $signature);

        $signature = AuthenticateWithBasicAuth::using('guard', 'field');
        $this->assertSame('Illuminate\Auth\Middleware\AuthenticateWithBasicAuth:guard,field', $signature);

        $signature = AuthenticateWithBasicAuth::using(field: 'field');
        $this->assertSame('Illuminate\Auth\Middleware\AuthenticateWithBasicAuth:,field', $signature);

        $signature = AuthenticateWithBasicAuth::using(GuardName::Default, 'field');
        $this->assertSame('Illuminate\Auth\Middleware\AuthenticateWithBasicAuth:default,field', $signature);
    }

    public function testDefaultUnauthenticatedThrows()
    {
        $this->expectExceptionObject(new AuthenticationException('Unauthenticated.'));

        $this->registerAuthDriver('default', false);

        $this->authenticate();
    }

    public function testDefaultUnauthenticatedThrowsWithGuards()
    {
        try {
            $this->registerAuthDriver('default', false);

            $this->authenticate('default');
        } catch (AuthenticationException $e) {
            $this->assertContains('default', $e->guards());

            return;
        }

        $this->fail();
    }

    public function testDefaultAuthenticatedKeepsDefaultDriver()
    {
        $driver = $this->registerAuthDriver('default', true);

        $this->authenticate();

        $this->assertSame($driver, $this->auth->guard());
    }

    public function testSecondaryAuthenticatedUpdatesDefaultDriver()
    {
        $this->registerAuthDriver('default', false);

        $secondary = $this->registerAuthDriver('secondary', true);

        $this->authenticate('secondary');

        $this->assertSame($secondary, $this->auth->guard());
    }

    public function testMultipleDriversUnauthenticatedThrows()
    {
        $this->expectExceptionObject(new AuthenticationException('Unauthenticated.'));

        $this->registerAuthDriver('default', false);

        $this->registerAuthDriver('secondary', false);

        $this->authenticate('default', 'secondary');
    }

    public function testMultipleDriversUnauthenticatedThrowsWithGuards()
    {
        $expectedGuards = ['default', 'secondary'];

        try {
            $this->registerAuthDriver('default', false);

            $this->registerAuthDriver('secondary', false);

            $this->authenticate(...$expectedGuards);
        } catch (AuthenticationException $e) {
            $this->assertEquals($expectedGuards, $e->guards());

            return;
        }

        $this->fail();
    }

    public function testMultipleDriversAuthenticatedUpdatesDefault()
    {
        $this->registerAuthDriver('default', false);

        $secondary = $this->registerAuthDriver('secondary', true);

        $this->authenticate('default', 'secondary');

        $this->assertSame($secondary, $this->auth->guard());
    }

    public function testCustomDriverClosureBoundObjectIsAuthManager()
    {
        $this->auth->extend(self::class, fn () => $this);
        $this->assertSame($this->auth, $this->auth->guard(self::class));
    }

    public function testCustomDriverStatic()
    {
        $driver = new stdClass;

        $this->auth->extend(self::class, fn (): stdClass => $driver);
        $this->assertSame($driver, $this->auth->guard(self::class));
    }

    public function testCustomInvokableDriver()
    {
        $driver = new stdClass;
        $creator = new CustomAuthDriver($driver);

        $this->auth->extend(self::class, $creator(...));
        $this->assertSame($driver, $this->auth->guard(self::class));
    }

    public function testAuthManagerCanResolveBackedEnumGuard()
    {
        $driver = $this->registerAuthDriver('default', true);

        $guard1 = $this->auth->guard(GuardName::Default);
        $guard2 = $this->auth->guard('default');

        $this->assertSame($guard1, $guard2);
        $this->assertSame($driver, $guard1);
    }

    public function testShouldUseAcceptsBackedEnum()
    {
        $this->registerAuthDriver('default', true);
        $secondary = $this->registerAuthDriver('secondary', true);

        $this->auth->shouldUse(GuardName::Secondary);

        $this->assertSame('secondary', $this->auth->getDefaultDriver());
        $this->assertSame($secondary, $this->auth->guard());
    }

    public function testSetDefaultDriverAcceptsBackedEnum()
    {
        $this->auth->setDefaultDriver(GuardName::Secondary);

        $this->assertSame('secondary', $this->auth->getDefaultDriver());
    }

    /**
     * Create a new config repository instance.
     *
     * @return \Illuminate\Config\Repository
     */
    protected function createConfig()
    {
        return new Config([
            'auth' => [
                'defaults' => ['guard' => 'default'],
                'guards' => [
                    'default' => ['driver' => 'default'],
                    'secondary' => ['driver' => 'secondary'],
                    self::class => ['driver' => self::class],
                ],
            ],
        ]);
    }

    /**
     * Create and register a new auth driver with the auth manager.
     *
     * @param  string  $name
     * @param  bool  $authenticated
     * @return \Illuminate\Auth\RequestGuard
     */
    protected function registerAuthDriver($name, $authenticated)
    {
        $driver = $this->createAuthDriver($authenticated);

        $this->auth->extend($name, function () use ($driver) {
            return $driver;
        });

        return $driver;
    }

    /**
     * Create a new auth driver.
     *
     * @param  bool  $authenticated
     * @return \Illuminate\Auth\RequestGuard
     */
    protected function createAuthDriver($authenticated)
    {
        return new RequestGuard(function () use ($authenticated): ?stdClass {
            return $authenticated ? new stdClass : null;
        }, new Request, Double::for(EloquentUserProvider::class));
    }

    /**
     * Call the authenticate middleware with the given guards.
     *
     * @param  string  ...$guards
     * @return void
     *
     * @throws \Illuminate\Auth\AuthenticationException
     */
    protected function authenticate(...$guards)
    {
        $request = Request::create('/');

        $nextParam = null;

        $next = function ($param) use (&$nextParam): void {
            $nextParam = $param;
        };

        (new Authenticate($this->auth))->handle($request, $next, ...$guards);

        $this->assertSame($request, $nextParam);
    }
}

enum GuardName: string
{
    case Default = 'default';
    case Secondary = 'secondary';
}

class CustomAuthDriver
{
    public function __construct(private object $driver)
    {
    }

    public function __invoke(): object
    {
        return $this->driver;
    }
}
