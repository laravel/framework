<?php

namespace Illuminate\Tests\Filesystem;

use Illuminate\Config\Repository;
use Illuminate\Container\Container;
use Illuminate\Filesystem\FilesystemServiceProvider;
use Illuminate\Foundation\Application;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Facade;
use InvalidArgumentException;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class FilesystemServiceProviderTest extends TestCase
{
    protected $app;

    protected function tearDown(): void
    {
        $this->app?->flush();
        Facade::clearResolvedInstances();
        Facade::setFacadeApplication(null);
        Container::setInstance(null);

        parent::tearDown();
    }

    #[DataProvider('overlappingRouteProvider')]
    public function testOverlappingRoutesMatchTheMostSpecificDisk($method, $childFirst)
    {
        $disks = [
            'parent' => ['url' => '/storage'],
            'child' => ['url' => '/storage/reports'],
        ];

        $provider = $this->provider($childFirst ? array_reverse($disks, true) : $disks);
        $provider->boot();
        $this->app->boot();

        $routes = $this->app['router']->getRoutes();
        $suffix = $method === 'PUT' ? '.upload' : '';
        $child = $routes->match(Request::create('/storage/reports/nested/annual.pdf', $method));
        $parent = $routes->match(Request::create('/storage/other.pdf', $method));

        $this->assertSame('storage.child'.$suffix, $child->getName());
        $this->assertSame('nested/annual.pdf', $child->parameter('path'));
        $this->assertSame('storage.parent'.$suffix, $parent->getName());
        $this->assertSame('other.pdf', $parent->parameter('path'));
    }

    public static function overlappingRouteProvider()
    {
        return [
            'download, parent configured first' => ['GET', false],
            'download, child configured first' => ['GET', true],
            'upload, parent configured first' => ['PUT', false],
            'upload, child configured first' => ['PUT', true],
        ];
    }

    public function testRoutesAreSortedByDescendingUriLengthThenLexicographically()
    {
        $provider = $this->provider([
            'zebra' => ['url' => 'https://example.com/zzz/'],
            'short' => ['url' => '/a'],
            'long' => ['url' => '/storage/nested'],
            'alpha' => ['url' => '/aaa'],
            'middle' => ['url' => '/mmm'],
        ]);
        $provider->boot();
        $this->app->boot();

        $names = array_map(fn ($route) => $route->getName(), $this->app['router']->getRoutes()->getRoutes());

        $this->assertSame([
            'storage.long', 'storage.long.upload',
            'storage.alpha', 'storage.alpha.upload',
            'storage.middle', 'storage.middle.upload',
            'storage.zebra', 'storage.zebra.upload',
            'storage.short', 'storage.short.upload',
        ], $names);
    }

    #[DataProvider('conflictingUriProvider')]
    public function testConflictingUrisFailBeforeAnyRoutesAreRegistered(array $disks)
    {
        $provider = $this->provider($disks);

        try {
            $provider->boot();
            $this->fail('Expected conflicting file serving URIs to be rejected.');
        } catch (InvalidArgumentException $e) {
            $this->assertStringEndsWith('Each served disk must have a unique URL.', $e->getMessage());
            $this->app->boot();
            $this->assertCount(0, $this->app['router']->getRoutes());
        }
    }

    public static function conflictingUriProvider()
    {
        return [
            'identical paths' => [[
                'first' => ['url' => '/aaa'],
                'second' => ['url' => '/aaa'],
            ]],
            'duplicates separated by an equal-length path' => [[
                'first' => ['url' => '/aaa'],
                'middle' => ['url' => '/bbb'],
                'last' => ['url' => '/aaa'],
            ]],
            'trailing slash is ignored' => [[
                'first' => ['url' => '/storage/files/'],
                'second' => ['url' => '/storage/files'],
            ]],
            'default prefix conflicts with an explicit prefix' => [[
                'first' => [],
                'second' => ['url' => '/storage'],
            ]],
            'different hosts with identical route paths' => [[
                'first' => ['url' => 'https://first.example.com/storage'],
                'second' => ['url' => 'https://second.example.com/storage'],
            ]],
        ];
    }

    public function testDisabledAndNonLocalDisksDoNotParticipateInSortingOrConflictDetection()
    {
        $provider = $this->provider([
            'disabled' => ['serve' => false],
            'not_enabled' => ['serve' => null],
            's3' => ['driver' => 's3'],
            'local' => [],
        ]);
        $this->app['config']->set('filesystems.disks.not_enabled', ['driver' => 'local']);
        $provider->boot();
        $this->app->boot();

        $routes = $this->app['router']->getRoutes();

        $this->assertCount(2, $routes);
        $this->assertSame('storage.local', $routes->match(Request::create('/storage/file.txt'))->getName());
        $this->assertSame('storage.local.upload', $routes->match(Request::create('/storage/file.txt', 'PUT'))->getName());
    }

    public function testDefaultPrefixRoutesAreRegisteredOnlyAfterTheApplicationHasBooted()
    {
        $provider = $this->provider(['local' => []]);
        $provider->boot();

        $this->assertCount(0, $this->app['router']->getRoutes());

        $this->app->boot();

        $routes = $this->app['router']->getRoutes();
        $this->assertCount(2, $routes);
        $this->assertSame('storage.local', $routes->match(Request::create('/storage/nested/file.txt'))->getName());
        $this->assertSame('storage.local', $routes->match(Request::create('/storage/file.txt', 'HEAD'))->getName());
    }

    public function testCachedRoutesSkipRegistrationAndConflictDetection()
    {
        $provider = $this->provider(['first' => [], 'second' => []]);
        $this->app->instance('routes.cached', true);

        $provider->boot();
        $this->app->boot();

        $this->assertCount(0, $this->app['router']->getRoutes());
    }

    public function testMissingDiskConfigurationDoesNotRegisterRoutes()
    {
        $provider = $this->provider([]);
        $this->app['config']->set('filesystems', []);

        $provider->boot();
        $this->app->boot();

        $this->assertCount(0, $this->app['router']->getRoutes());
    }

    protected function provider(array $disks)
    {
        $this->app = new Application;
        $this->app->instance('env', 'testing');
        $this->app->instance('routes.cached', false);
        $this->app->instance('config', new Repository([
            'filesystems' => [
                'disks' => array_map(fn ($config) => array_merge(['driver' => 'local', 'serve' => true], $config), $disks),
            ],
        ]));
        Facade::clearResolvedInstances();
        Facade::setFacadeApplication($this->app);

        return new FilesystemServiceProvider($this->app);
    }
}
