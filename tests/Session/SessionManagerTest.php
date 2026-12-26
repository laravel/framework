<?php

namespace Illuminate\Tests\Session;

use Illuminate\Cache\CacheManager;
use Illuminate\Config\Repository as Config;
use Illuminate\Container\Container;
use Illuminate\Contracts\Redis\Factory as RedisFactory;
use Illuminate\Session\SessionManager;
use Illuminate\Support\Carbon;
use JMac\Testing\Double;
use JMac\Testing\Integrations\PHPUnit\VerifiesDoubles;
use PHPUnit\Framework\TestCase;

class SessionManagerTest extends TestCase
{
    use VerifiesDoubles;

    protected function tearDown(): void
    {
        Carbon::setTestNow();

        parent::tearDown();
    }

    public function testSetDefaultDriverAcceptsBackedEnum()
    {
        $app = new Container;
        $app->singleton('config', fn () => new Config(['session' => ['driver' => 'array']]));

        $manager = new SessionManager($app);
        $manager->setDefaultDriver(SessionDriverName::Array);

        $this->assertSame('array', $app['config']['session.driver']);
    }

    public function testRedisDriverUsesConfiguredSessionPrefix()
    {
        $app = new Container;
        $app->singleton('config', fn () => new Config([
            'session' => ['driver' => 'redis', 'lifetime' => 120, 'prefix' => 'some_custom_prefix'],
            'cache' => ['prefix' => 'cache_prefix', 'stores' => ['redis' => ['driver' => 'redis']]],
        ]));
        $app->singleton('cache', fn ($app) => new CacheManager($app));
        $app->instance('redis', Double::for(RedisFactory::class));

        $manager = new SessionManager($app);

        $this->assertSame('some_custom_prefix', $manager->driver()->getHandler()->getCache()->getStore()->getPrefix());
    }

    public function testRedisDriverFallsBackToCachePrefixWhenNoSessionPrefix()
    {
        $app = new Container;
        $app->singleton('config', fn () => new Config([
            'session' => ['driver' => 'redis', 'lifetime' => 120],
            'cache' => ['prefix' => 'cache_prefix', 'stores' => ['redis' => ['driver' => 'redis']]],
        ]));
        $app->singleton('cache', fn ($app) => new CacheManager($app));
        $app->instance('redis', Double::for(RedisFactory::class));

        $manager = new SessionManager($app);

        $this->assertSame('cache_prefix', $manager->driver()->getHandler()->getCache()->getStore()->getPrefix());
    }

    public function testUnchangedSessionsAreWrittenAtMostOncePerMinute()
    {
        Carbon::setTestNow($now = Carbon::now()->startOfSecond());

        $session = $this->arraySession(['lifetime' => 120]);

        $this->assertSame($now->unix(), $this->saveAndReadSavedAt($session));

        Carbon::setTestNow($now->copy()->addSeconds(59));
        $this->assertSame($now->unix(), $this->saveAndReadSavedAt($session));

        Carbon::setTestNow($now->copy()->addSeconds(60));
        $this->assertSame($now->unix() + 60, $this->saveAndReadSavedAt($session));
    }

    public function testUnchangedSessionsAreWrittenMoreOftenWhenTheLifetimeIsShort()
    {
        Carbon::setTestNow($now = Carbon::now()->startOfSecond());

        $session = $this->arraySession(['lifetime' => 1]);

        $this->assertSame($now->unix(), $this->saveAndReadSavedAt($session));

        Carbon::setTestNow($now->copy()->addSeconds(29));
        $this->assertSame($now->unix(), $this->saveAndReadSavedAt($session));

        Carbon::setTestNow($now->copy()->addSeconds(30));
        $this->assertSame($now->unix() + 30, $this->saveAndReadSavedAt($session));
    }

    public function testSessionsAreAlwaysWrittenWhenLazyWritesAreDisabled()
    {
        $session = $this->arraySession(['lifetime' => 120, 'lazy_write' => false]);

        $this->assertNull($this->saveAndReadSavedAt($session));
    }

    protected function arraySession(array $config)
    {
        $app = new Container;
        $app->singleton('config', fn () => new Config(['session' => ['driver' => 'array'] + $config]));

        return (new SessionManager($app))->driver();
    }

    protected function saveAndReadSavedAt($session)
    {
        $session->start();
        $session->save();

        return unserialize($session->getHandler()->read($session->getId()))['_saved_at'] ?? null;
    }
}

enum SessionDriverName: string
{
    case Array = 'array';
}
