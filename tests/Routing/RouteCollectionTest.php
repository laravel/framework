<?php

namespace Illuminate\Tests\Routing;

use ArrayIterator;
use Illuminate\Container\Container;
use Illuminate\Events\Dispatcher;
use Illuminate\Http\Request;
use Illuminate\Routing\CompiledRouteCollection;
use Illuminate\Routing\Route;
use Illuminate\Routing\RouteCollection;
use Illuminate\Routing\Router;
use LogicException;
use PHPUnit\Framework\TestCase;
use Symfony\Component\HttpKernel\Exception\MethodNotAllowedHttpException;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

final class RouteCollectionTest extends TestCase
{
    protected RouteCollection $routeCollection;

    protected function setUp(): void
    {
        $this->routeCollection = new RouteCollection;
    }

    public function testRouteCollectionCanAddRoute(): void
    {
        $this->routeCollection->add(new Route('GET', 'foo', [
            'uses' => 'FooController@index',
            'as' => 'foo_index',
        ]));
        $this->assertCount(1, $this->routeCollection);
    }

    public function testRouteCollectionAddReturnsTheRoute(): void
    {
        $outputRoute = $this->routeCollection->add($inputRoute = new Route('GET', 'foo', [
            'uses' => 'FooController@index',
            'as' => 'foo_index',
        ]));
        $this->assertInstanceOf(Route::class, $outputRoute);
        $this->assertEquals($inputRoute, $outputRoute);
    }

    public function testRouteCollectionCanRetrieveByName(): void
    {
        $this->routeCollection->add($routeIndex = new Route('GET', 'foo/index', [
            'uses' => 'FooController@index',
            'as' => 'route_name',
        ]));

        $this->assertSame('route_name', $routeIndex->getName());
        $this->assertSame('route_name', $this->routeCollection->getByName('route_name')->getName());
        $this->assertEquals($routeIndex, $this->routeCollection->getByName('route_name'));
    }

    public function testRouteCollectionCanRetrieveByAction(): void
    {
        $this->routeCollection->add($routeIndex = new Route('GET', 'foo/index', $action = [
            'uses' => 'FooController@index',
            'as' => 'route_name',
        ]));

        $this->assertSame($action, $routeIndex->getAction());
    }

    public function testRouteCollectionCanRetrieveByMethod(): void
    {
        $this->routeCollection->add($routeIndex = new Route('GET', 'foo/index', $action = [
            'uses' => 'FooController@index',
            'as' => 'route_name',
        ]));

        $this->assertCount(1, $this->routeCollection->get('GET'));
        $this->assertCount(0, $this->routeCollection->get('GET.foo/index'));
        $this->assertSame($routeIndex, $this->routeCollection->get('GET')['foo/index']);

        $this->routeCollection->add($routeShow = new Route('GET', 'bar/show', [
            'uses' => 'BarController@show',
            'as' => 'bar_show',
        ]));
        $this->assertCount(2, $this->routeCollection->get('GET'));
    }

    public function testRouteCollectionCanGetIterator(): void
    {
        $this->routeCollection->add(new Route('GET', 'foo/index', [
            'uses' => 'FooController@index',
            'as' => 'foo_index',
        ]));
        $this->assertInstanceOf(ArrayIterator::class, $this->routeCollection->getIterator());
    }

    public function testRouteCollectionCanGetIteratorWhenEmpty(): void
    {
        $this->assertCount(0, $this->routeCollection);
        $this->assertInstanceOf(ArrayIterator::class, $this->routeCollection->getIterator());
    }

    public function testRouteCollectionCanGetIteratorWhenRouteAreAdded(): void
    {
        $this->routeCollection->add($routeIndex = new Route('GET', 'foo/index', [
            'uses' => 'FooController@index',
            'as' => 'foo_index',
        ]));
        $this->assertCount(1, $this->routeCollection);

        $this->routeCollection->add($routeShow = new Route('GET', 'bar/show', [
            'uses' => 'BarController@show',
            'as' => 'bar_show',
        ]));
        $this->assertCount(2, $this->routeCollection);

        $this->assertInstanceOf(ArrayIterator::class, $this->routeCollection->getIterator());
    }

    public function testRouteCollectionCanHandleSameRoute(): void
    {
        $routeIndex = new Route('GET', 'foo/index', [
            'uses' => 'FooController@index',
            'as' => 'foo_index',
        ]);

        $this->routeCollection->add($routeIndex);
        $this->assertCount(1, $this->routeCollection);

        // Add exactly the same route
        $this->routeCollection->add($routeIndex);
        $this->assertCount(1, $this->routeCollection);

        // Add a non-existing route
        $this->routeCollection->add(new Route('GET', 'bar/show', [
            'uses' => 'BarController@show',
            'as' => 'bar_show',
        ]));
        $this->assertCount(2, $this->routeCollection);
    }

    public function testRouteCollectionCanRefreshNameLookups(): void
    {
        $routeIndex = new Route('GET', 'foo/index', [
            'uses' => 'FooController@index',
        ]);

        // The name of the route is not yet set. It will be while adding if to the RouteCollection.
        $this->assertNull($routeIndex->getName());

        // The route name is set by calling \Illuminate\Routing\Route::name()
        $this->routeCollection->add($routeIndex)->name('route_name');

        // No route is found. This is normal, as no refresh as been done.
        $this->assertNull($this->routeCollection->getByName('route_name'));

        // After the refresh, the name will be properly set to the route.
        $this->routeCollection->refreshNameLookups();
        $this->assertEquals($routeIndex, $this->routeCollection->getByName('route_name'));
    }

    public function testRouteCollectionCanGetAllRoutes(): void
    {
        $this->routeCollection->add($routeIndex = new Route('GET', 'foo/index', [
            'uses' => 'FooController@index',
            'as' => 'foo_index',
        ]));

        $this->routeCollection->add($routeShow = new Route('GET', 'foo/show', [
            'uses' => 'FooController@show',
            'as' => 'foo_show',
        ]));

        $this->routeCollection->add($routeNew = new Route('POST', 'bar', [
            'uses' => 'BarController@create',
            'as' => 'bar_create',
        ]));

        $allRoutes = [
            $routeIndex,
            $routeShow,
            $routeNew,
        ];
        $this->assertEquals($allRoutes, $this->routeCollection->getRoutes());
    }

    public function testRouteCollectionCanGetRoutesByName(): void
    {
        $routesByName = [
            'foo_index' => new Route('GET', 'foo/index', [
                'uses' => 'FooController@index',
                'as' => 'foo_index',
            ]),
            'foo_show' => new Route('GET', 'foo/show', [
                'uses' => 'FooController@show',
                'as' => 'foo_show',
            ]),
            'bar_create' => new Route('POST', 'bar', [
                'uses' => 'BarController@create',
                'as' => 'bar_create',
            ]),
        ];

        $this->routeCollection->add($routesByName['foo_index']);
        $this->routeCollection->add($routesByName['foo_show']);
        $this->routeCollection->add($routesByName['bar_create']);

        $this->assertSame($routesByName, $this->routeCollection->getRoutesByName());
    }

    public function testRouteCollectionCanGetRoutesByMethod(): void
    {
        $routes = [
            'foo_index' => new Route('GET', 'foo/index', [
                'uses' => 'FooController@index',
                'as' => 'foo_index',
            ]),
            'foo_show' => new Route('GET', 'foo/show', [
                'uses' => 'FooController@show',
                'as' => 'foo_show',
            ]),
            'bar_create' => new Route('POST', 'bar', [
                'uses' => 'BarController@create',
                'as' => 'bar_create',
            ]),
        ];

        $this->routeCollection->add($routes['foo_index']);
        $this->routeCollection->add($routes['foo_show']);
        $this->routeCollection->add($routes['bar_create']);

        $this->assertSame([
            'GET' => [
                'foo/index' => $routes['foo_index'],
                'foo/show' => $routes['foo_show'],
            ],
            'HEAD' => [
                'foo/index' => $routes['foo_index'],
                'foo/show' => $routes['foo_show'],
            ],
            'POST' => [
                'bar' => $routes['bar_create'],
            ],
        ], $this->routeCollection->getRoutesByMethod());
    }

    public function testRouteCollectionCleansUpOverwrittenRoutes(): void
    {
        // Create two routes with the same path and method.
        $routeA = new Route('GET', 'product', ['controller' => 'View@view', 'as' => 'routeA']);
        $routeB = new Route('GET', 'product', ['controller' => 'OverwrittenView@view', 'as' => 'overwrittenRouteA']);

        $this->routeCollection->add($routeA);
        $this->routeCollection->add($routeB);

        // Check if the lookups of $routeA and $routeB are there.
        $this->assertEquals($routeA, $this->routeCollection->getByName('routeA'));
        $this->assertEquals($routeA, $this->routeCollection->getByAction('View@view'));
        $this->assertEquals($routeB, $this->routeCollection->getByName('overwrittenRouteA'));
        $this->assertEquals($routeB, $this->routeCollection->getByAction('OverwrittenView@view'));

        // Rebuild the lookup arrays.
        $this->routeCollection->refreshNameLookups();
        $this->routeCollection->refreshActionLookups();

        // The lookups of $routeA should not be there anymore, because they are no longer valid.
        $this->assertNull($this->routeCollection->getByName('routeA'));
        $this->assertNull($this->routeCollection->getByAction('View@view'));
        // The lookups of $routeB are still there.
        $this->assertEquals($routeB, $this->routeCollection->getByName('overwrittenRouteA'));
        $this->assertEquals($routeB, $this->routeCollection->getByAction('OverwrittenView@view'));
    }

    public function testCannotCacheDuplicateRouteNames(): void
    {
        $this->routeCollection->add(
            new Route('GET', 'users', ['uses' => 'UsersController@index', 'as' => 'users'])
        );
        $this->routeCollection->add(
            new Route('GET', 'users/{user}', ['uses' => 'UsersController@show', 'as' => 'users'])
        );

        $this->expectException(LogicException::class);

        $this->routeCollection->compile();
    }

    public function testCompiledRouteCollectionPreservesRouteMetadata(): void
    {
        $this->routeCollection->add(
            new Route('GET', 'users', [
                'uses' => 'UsersController@index',
                'as' => 'users',
                'metadata' => ['head' => ['title' => 'Users']],
            ])
        );

        $route = $this->routeCollection
            ->toCompiledRouteCollection(new Router(new Dispatcher, new Container), new Container)
            ->getByName('users');

        $this->assertSame(['title' => 'Users'], $route->getMetadata('head'));
    }

    public function testRouteCollectionDontMatchNonMatchingDoubleSlashes(): void
    {
        $this->expectExceptionObject(new NotFoundHttpException('The route foo could not be found.'));

        $this->routeCollection->add(new Route('GET', 'foo', [
            'uses' => 'FooController@index',
            'as' => 'foo_index',
        ]));

        $request = Request::create('', 'GET');
        // We have to set uri in REQUEST_URI otherwise Request uses parse_url() which trim the slashes
        $request->server->set(
            'REQUEST_URI', '//foo'
        );
        $this->routeCollection->match($request);
    }

    public function testRouteCollectionRequestMethodNotAllowed(): void
    {
        $this->expectExceptionObject(new MethodNotAllowedHttpException(['GET', 'HEAD'], 'The POST method is not supported for route users. Supported methods: GET, HEAD.'));

        $this->routeCollection->add(
            new Route('GET', 'users', ['uses' => 'UsersController@index', 'as' => 'users'])
        );

        $request = Request::create('users', 'POST');

        $this->routeCollection->match($request);
    }

    public function testHasNameRouteMethod(): void
    {
        $this->routeCollection->add(
            new Route('GET', 'users', ['uses' => 'UsersController@index', 'as' => 'users'])
        );
        $this->routeCollection->add(
            new Route('GET', 'posts/{post}', ['uses' => 'PostController@show', 'as' => 'posts'])
        );

        $this->routeCollection->add(
            new Route('GET', 'books/{book}', ['uses' => 'BookController@show'])
        );

        $this->assertTrue($this->routeCollection->hasNamedRoute('users'));
        $this->assertTrue($this->routeCollection->hasNamedRoute('posts'));
        $this->assertFalse($this->routeCollection->hasNamedRoute('article'));
        $this->assertFalse($this->routeCollection->hasNamedRoute('books'));
    }

    public function testToSymfonyRouteCollection(): void
    {
        $this->routeCollection->add(
            new Route('GET', 'users', ['uses' => 'UsersController@index', 'as' => 'users'])
        );

        $this->assertInstanceOf("\Symfony\Component\Routing\RouteCollection", $this->routeCollection->toSymfonyRouteCollection());
    }

    public function testOverlappingRoutesMatchesFirstRoute(): void
    {
        $this->routeCollection->add(
            new Route('GET', 'users/{id}/{other}', ['uses' => 'UsersController@other', 'as' => 'first'])
        );

        $this->routeCollection->add(
            new Route('GET', 'users/{id}/show', ['uses' => 'UsersController@show', 'as' => 'second'])
        );

        $request = Request::create('users/1/show', 'GET');

        $this->assertCount(2, $this->routeCollection->getRoutes());
        $this->assertSame('first', $this->routeCollection->match($request)->getName());
    }

    public function testPrependsRoutesWithDomain(): void
    {
        $this->routeCollection->add(
            $noDomainGet1 = new Route('GET', 'no-domain-get1', ['uses' => 'NoDomainController@index'])
        );

        $this->routeCollection->add(
            $fooDomainGet1 = (new Route('GET', 'foo-domain-get1', ['uses' => 'FooDomainController@index']))->domain('foo.test')
        );

        $this->routeCollection->add(
            $barDomainGet1 = (new Route('GET', 'bar-domain-get1', ['uses' => 'BarDomainController@index']))->domain('bar.test')
        );

        $this->routeCollection->add(
            $noDomainGet2 = new Route('GET', 'no-domain-get2', ['uses' => 'NoDomainController@show'])
        );

        $this->routeCollection->add(
            $fooDomainGet2 = (new Route('GET', 'foo-domain-get2', ['uses' => 'FooDomainController@show']))->domain('foo.test')
        );

        $this->routeCollection->add(
            $barDomainGet2 = (new Route('GET', 'bar-domain-get2', ['uses' => 'BarDomainController@show']))->domain('bar.test')
        );

        $this->assertSame([
            $fooDomainGet1,
            $barDomainGet1,
            $fooDomainGet2,
            $barDomainGet2,
            $noDomainGet1,
            $noDomainGet2,
        ], $this->routeCollection->getRoutes());

        $this->assertSame([
            'GET' => [
                'foo.testfoo-domain-get1' => $fooDomainGet1,
                'bar.testbar-domain-get1' => $barDomainGet1,

                'foo.testfoo-domain-get2' => $fooDomainGet2,
                'bar.testbar-domain-get2' => $barDomainGet2,

                'no-domain-get1' => $noDomainGet1,
                'no-domain-get2' => $noDomainGet2,
            ],

            'HEAD' => [
                'foo.testfoo-domain-get1' => $fooDomainGet1,
                'bar.testbar-domain-get1' => $barDomainGet1,

                'foo.testfoo-domain-get2' => $fooDomainGet2,
                'bar.testbar-domain-get2' => $barDomainGet2,

                'no-domain-get1' => $noDomainGet1,
                'no-domain-get2' => $noDomainGet2,
            ],
        ], $this->routeCollection->getRoutesByMethod());
    }

    public function testDomainRoutesAreMatchedBeforeNonDomainRoutes(): void
    {
        $this->routeCollection->add(
            (new Route('GET', 'users', ['uses' => 'NoDomainController@index']))->name('no-domain')
        );

        $this->routeCollection->add(
            (new Route('GET', 'users', ['uses' => 'DomainController@index']))->domain('api.test')->name('with-domain')
        );

        $request = Request::create('http://api.test/users', 'GET');

        $this->assertSame('with-domain', $this->routeCollection->match($request)->getName());
    }

    public function testCompiledRouteCollectionGetReturnsAllRoutesWhenMethodIsNull(): void
    {
        $this->routeCollection->add(
            new Route('GET', 'users', ['uses' => 'UsersController@index', 'as' => 'users.index'])
        );
        $this->routeCollection->add(
            new Route('POST', 'users', ['uses' => 'UsersController@store', 'as' => 'users.store'])
        );

        $compiled = $this->toCompiledRouteCollection();

        $this->assertCount(2, $compiled->get());
        $this->assertCount(2, $compiled->getRoutes());
    }

    public function testCompiledRouteCollectionCanRetrieveByMethod(): void
    {
        $this->routeCollection->add(new Route('GET', 'foo/index', [
            'uses' => 'FooController@index',
            'as' => 'route_name',
        ]));

        $compiled = $this->toCompiledRouteCollection();

        $this->assertCount(1, $compiled->get('GET'));
        $this->assertCount(0, $compiled->get('PUT'));
        $this->assertSame('route_name', $compiled->get('GET')['foo/index']->getName());

        $this->routeCollection->add(new Route('GET', 'bar/show', [
            'uses' => 'BarController@show',
            'as' => 'bar_show',
        ]));

        $compiled = $this->toCompiledRouteCollection();

        $this->assertCount(2, $compiled->get('GET'));
    }

    public function testCompiledRouteCollectionCanRetrieveByAction(): void
    {
        $this->routeCollection->add(
            new Route('GET', 'foo/index', ['controller' => 'FooController@index', 'as' => 'foo_index'])
        );

        $compiled = $this->toCompiledRouteCollection();

        $route = $compiled->getByAction('FooController@index');

        $this->assertNotNull($route);
        $this->assertSame('foo_index', $route->getName());

        $this->assertNull($compiled->getByAction('Missing@action'));
    }

    public function testCompiledRouteCollectionActionLookupPrefersFirstRegisteredRoute(): void
    {
        $this->routeCollection->add(
            new Route('GET', 'first', ['controller' => 'FooController@index', 'as' => 'first_route'])
        );
        $this->routeCollection->add(
            new Route('GET', 'second', ['controller' => 'FooController@index', 'as' => 'second_route'])
        );

        $route = $this->toCompiledRouteCollection()->getByAction('FooController@index');

        $this->assertSame('first_route', $route->getName());
    }

    public function testCompiledRouteCollectionCanGetRoutesByMethod(): void
    {
        $this->routeCollection->add(
            new Route('GET', 'foo/index', ['uses' => 'FooController@index', 'as' => 'foo_index'])
        );
        $this->routeCollection->add(
            new Route('GET', 'foo/show', ['uses' => 'FooController@show', 'as' => 'foo_show'])
        );
        $this->routeCollection->add(
            new Route('POST', 'bar', ['uses' => 'BarController@create', 'as' => 'bar_create'])
        );

        $routesByMethod = $this->toCompiledRouteCollection()->getRoutesByMethod();

        $this->assertSame(['foo/index', 'foo/show'], array_keys($routesByMethod['GET']));
        $this->assertSame(['foo/index', 'foo/show'], array_keys($routesByMethod['HEAD']));
        $this->assertSame(['bar'], array_keys($routesByMethod['POST']));
        $this->assertSame('foo_index', $routesByMethod['GET']['foo/index']->getName());
        $this->assertSame('bar_create', $routesByMethod['POST']['bar']->getName());
    }

    public function testCompiledRouteCollectionDynamicallyAddedRouteOverridesCachedRouteForSameUri(): void
    {
        $this->routeCollection->add(
            new Route('GET', 'users', ['uses' => 'UsersController@index', 'as' => 'users.cached'])
        );

        $compiled = $this->toCompiledRouteCollection();

        $compiled->add(
            new Route('GET', 'users', ['uses' => 'UsersController@dynamicIndex', 'as' => 'users.dynamic'])
        );

        $routes = $compiled->get('GET');

        $this->assertCount(1, $routes);
        $this->assertSame('users.dynamic', $routes['users']->getName());
    }

    public function testCompiledRouteCollectionRequestMethodNotAllowed(): void
    {
        $this->expectExceptionObject(new MethodNotAllowedHttpException(
            ['GET', 'HEAD'],
            'The POST method is not supported for route users. Supported methods: GET, HEAD.'
        ));

        $this->routeCollection->add(
            new Route('GET', 'users', ['uses' => 'UsersController@index', 'as' => 'users'])
        );

        $request = Request::create('users', 'POST');

        $this->toCompiledRouteCollection()->match($request);
    }

    public function testCompiledRouteCollectionThrowsNotFoundForUnmatchedPath(): void
    {
        $this->expectExceptionObject(new NotFoundHttpException(
            'The route this-path-does-not-exist could not be found.'
        ));

        $this->routeCollection->add(
            new Route('GET', 'users', ['uses' => 'UsersController@index', 'as' => 'users'])
        );

        $request = Request::create('this-path-does-not-exist', 'GET');

        $this->toCompiledRouteCollection()->match($request);
    }

    protected function toCompiledRouteCollection(): CompiledRouteCollection
    {
        return $this->routeCollection->toCompiledRouteCollection(new Router(new Dispatcher, new Container), new Container);
    }
}
