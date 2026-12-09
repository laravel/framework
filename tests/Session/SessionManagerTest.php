<?php

declare(strict_types=1);

namespace Illuminate\Tests\Session;

use Illuminate\Cache\CacheManager;
use Illuminate\Config\Repository as Config;
use Illuminate\Container\Container;
use Illuminate\Contracts\Redis\Factory as RedisFactory;
use Illuminate\Session\SessionManager;
use JMac\Testing\Double;
use JMac\Testing\Integrations\PHPUnit\VerifiesDoubles;
use PHPUnit\Framework\TestCase;

class SessionManagerTest extends TestCase
{
    use VerifiesDoubles;

    public function testSetDefaultDriverAcceptsBackedEnum()
    {
        $app = new Container;
        $app->singleton('config', fn (): Config => new Config(['session' => ['driver' => 'array']]));

        $manager = new SessionManager($app);
        $manager->setDefaultDriver(SessionDriverName::Array);

        $this->assertSame('array', $app['config']['session.driver']);
    }

    public function testRedisDriverUsesConfiguredSessionPrefix()
    {
        $app = new Container;
        $app->singleton('config', fn (): Config => new Config([
            'session' => ['driver' => 'redis', 'lifetime' => 120, 'prefix' => 'some_custom_prefix'],
            'cache' => ['prefix' => 'cache_prefix', 'stores' => ['redis' => ['driver' => 'redis']]],
        ]));
        $app->singleton('cache', fn ($app): CacheManager => new CacheManager($app));
        $app->instance('redis', Double::for(RedisFactory::class));

        $manager = new SessionManager($app);

        $this->assertSame('some_custom_prefix', $manager->driver()->getHandler()->getCache()->getStore()->getPrefix());
    }

    public function testRedisDriverFallsBackToCachePrefixWhenNoSessionPrefix()
    {
        $app = new Container;
        $app->singleton('config', fn (): Config => new Config([
            'session' => ['driver' => 'redis', 'lifetime' => 120],
            'cache' => ['prefix' => 'cache_prefix', 'stores' => ['redis' => ['driver' => 'redis']]],
        ]));
        $app->singleton('cache', fn ($app): CacheManager => new CacheManager($app));
        $app->instance('redis', Double::for(RedisFactory::class));

        $manager = new SessionManager($app);

        $this->assertSame('cache_prefix', $manager->driver()->getHandler()->getCache()->getStore()->getPrefix());
    }
}

enum SessionDriverName: string
{
    case Array = 'array';
}
