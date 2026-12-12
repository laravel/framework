<?php

namespace Illuminate\Tests\Integration\Routing;

use Illuminate\Contracts\Routing\ResponseFactory;
use Orchestra\Testbench\TestCase;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;

class RoutingServiceProviderTest extends TestCase
{
    public function testResolvingPsrRequest()
    {
        $psrRequest = $this->app->make(ServerRequestInterface::class);

        $this->assertInstanceOf(ServerRequestInterface::class, $psrRequest);
    }

    public function testResolvingPsrResponse()
    {
        $psrResponse = $this->app->make(ResponseInterface::class);

        $this->assertInstanceOf(ResponseInterface::class, $psrResponse);
    }

    public function testResolvingResponseFactoryDefersViewAndRedirectorUntilNeeded()
    {
        $factory = $this->app->make(ResponseFactory::class);

        $this->assertSame('{"ok":true}', $factory->json(['ok' => true])->getContent());
        $this->assertFalse($this->app->resolved('view'));
        $this->assertFalse($this->app->resolved('redirect'));

        $this->assertSame('http://localhost/home', $factory->redirectTo('home')->getTargetUrl());
        $this->assertTrue($this->app->resolved('view'));
        $this->assertTrue($this->app->resolved('redirect'));
    }
}
