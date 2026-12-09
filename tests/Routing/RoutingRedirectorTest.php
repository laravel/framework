<?php

namespace Illuminate\Tests\Routing;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Redirector;
use Illuminate\Routing\UrlGenerator;
use Illuminate\Session\NullSessionHandler;
use Illuminate\Session\Store;
use Illuminate\Support\Uri;
use JMac\Testing\Double;
use JMac\Testing\Integrations\PHPUnit\VerifiesDoubles;
use PHPUnit\Framework\TestCase;
use Symfony\Component\HttpFoundation\HeaderBag;

class RoutingRedirectorTest extends TestCase
{
    use VerifiesDoubles;

    protected $headers;
    protected $request;
    protected $url;
    protected $session;
    protected $redirect;

    protected function setUp(): void
    {
        $this->headers = new HeaderBag;

        $this->request = Request::create('/', 'GET');
        $this->request->setRouteResolver(fn (): bool => true);
        $this->request->headers = $this->headers;

        $this->url = Double::for(UrlGenerator::class);
        $this->url->allows('getRequest')->returns($this->request);
        $this->url->allows('to')->with('bar', [], null)->returns('http://foo.com/bar');
        $this->url->allows('to')->with('bar', [], true)->returns('https://foo.com/bar');
        $this->url->allows('to')->with('login', [], null)->returns('http://foo.com/login');
        $this->url->allows('to')->with('http://foo.com/bar', [], null)->returns('http://foo.com/bar');
        $this->url->allows('to')->with('/', [], null)->returns('http://foo.com/');
        $this->url->allows('to')->with('http://foo.com/bar?signature=secret', [], null)->returns('http://foo.com/bar?signature=secret');

        $this->session = new Store('test', new NullSessionHandler);

        $this->redirect = new Redirector($this->url);
        $this->redirect->setSession($this->session);
    }

    public function testBasicRedirectTo(): void
    {
        $response = $this->redirect->to('bar');

        $this->assertInstanceOf(RedirectResponse::class, $response);
        $this->assertSame('http://foo.com/bar', $response->getTargetUrl());
        $this->assertEquals(302, $response->getStatusCode());
        $this->assertEquals($this->session, $response->getSession());
    }

    public function testComplexRedirectTo(): void
    {
        $response = $this->redirect->to('bar', 303, ['X-RateLimit-Limit' => 60, 'X-RateLimit-Remaining' => 59], true);

        $this->assertSame('https://foo.com/bar', $response->getTargetUrl());
        $this->assertEquals(303, $response->getStatusCode());
        $this->assertEquals(60, $response->headers->get('X-RateLimit-Limit'));
        $this->assertEquals(59, $response->headers->get('X-RateLimit-Remaining'));
    }

    public function testRedirectToWithUri(): void
    {
        $response = $this->redirect->to(Uri::of('bar'));

        $this->assertInstanceOf(RedirectResponse::class, $response);
        $this->assertSame('http://foo.com/bar', $response->getTargetUrl());

        $response = $this->redirect->secure(Uri::of('bar'));

        $this->assertSame('https://foo.com/bar', $response->getTargetUrl());
    }

    public function testGuestPutCurrentUrlInSession(): void
    {
        $this->url->expects('full')->returns('http://foo.com/bar');

        $response = $this->redirect->guest('login');

        $this->assertSame('http://foo.com/login', $response->getTargetUrl());
        $this->assertSame('http://foo.com/bar', $this->session->get('url.intended'));
    }

    public function testGuestPutPreviousUrlInSession(): void
    {
        $this->request->setMethod('POST');
        $this->url->expects('previous')->returns('http://foo.com/bar');

        $response = $this->redirect->guest('login');

        $this->assertSame('http://foo.com/login', $response->getTargetUrl());
        $this->assertSame('http://foo.com/bar', $this->session->get('url.intended'));
    }

    public function testIntendedRedirectToIntendedUrlInSession(): void
    {
        $this->session->put('url.intended', 'http://foo.com/bar');

        $response = $this->redirect->intended();

        $this->assertSame('http://foo.com/bar', $response->getTargetUrl());
        $this->assertNull($this->session->get('url.intended'));
    }

    public function testIntendedWithoutIntendedUrlInSession(): void
    {
        // without fallback url
        $response = $this->redirect->intended();
        $this->assertSame('http://foo.com/', $response->getTargetUrl());

        // with a fallback url
        $response = $this->redirect->intended('bar');
        $this->assertSame('http://foo.com/bar', $response->getTargetUrl());
    }

    public function testRefreshRedirectToCurrentUrl(): void
    {
        $this->url->expects('getRequest')->returns(Request::create('/bar'));

        $response = $this->redirect->refresh();
        $this->assertSame('http://foo.com/bar', $response->getTargetUrl());
    }

    public function testBackRedirectToHttpReferer(): void
    {
        $this->url->expects('previous')->returns('http://foo.com/bar');
        $response = $this->redirect->back();
        $this->assertSame('http://foo.com/bar', $response->getTargetUrl());
    }

    public function testAwayDoesntValidateTheUrl(): void
    {
        $response = $this->redirect->away('bar');
        $this->assertSame('bar', $response->getTargetUrl());
    }

    public function testAwayWithUri(): void
    {
        $response = $this->redirect->away(Uri::of('https://example.com/path?foo=bar'));

        $this->assertSame('https://example.com/path?foo=bar', $response->getTargetUrl());
    }

    public function testSecureRedirectToHttpsUrl(): void
    {
        $response = $this->redirect->secure('bar');
        $this->assertSame('https://foo.com/bar', $response->getTargetUrl());
    }

    public function testAction(): void
    {
        $this->url->expects('action')->with('bar@index', [])->returns('http://foo.com/bar');
        $response = $this->redirect->action('bar@index');
        $this->assertSame('http://foo.com/bar', $response->getTargetUrl());
    }

    public function testRoute(): void
    {
        $this->url->expects('route')->with('home', [])->returns('http://foo.com/bar');

        $response = $this->redirect->route('home');
        $this->assertSame('http://foo.com/bar', $response->getTargetUrl());
    }

    public function testSignedRoute(): void
    {
        $this->url->expects('signedRoute')->with('home', [], null)->returns('http://foo.com/bar?signature=secret');

        $response = $this->redirect->signedRoute('home');
        $this->assertSame('http://foo.com/bar?signature=secret', $response->getTargetUrl());
    }

    public function testTemporarySignedRoute(): void
    {
        $this->url->expects('temporarySignedRoute')->with('home', 10, [])->returns('http://foo.com/bar?signature=secret');

        $response = $this->redirect->temporarySignedRoute('home', 10);
        $this->assertSame('http://foo.com/bar?signature=secret', $response->getTargetUrl());
    }

    public function testItSetsAndGetsValidIntendedUrl(): void
    {
        $result = $this->redirect->setIntendedUrl('http://foo.com/bar');
        $this->assertInstanceOf(Redirector::class, $result);

        $this->assertSame('http://foo.com/bar', $this->redirect->getIntendedUrl());
    }
}
