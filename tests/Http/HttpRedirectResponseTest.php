<?php

namespace Illuminate\Tests\Http;

use BadMethodCallException;
use Illuminate\Contracts\Support\MessageProvider;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Session\NullSessionHandler;
use Illuminate\Session\Store;
use Illuminate\Support\MessageBag;
use Illuminate\Support\ViewErrorBag;
use JMac\Testing\Double;
use JMac\Testing\Integrations\PHPUnit\VerifiesDoubles;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Symfony\Component\HttpFoundation\Cookie;

class HttpRedirectResponseTest extends TestCase
{
    use VerifiesDoubles;

    public function testToResponseReturnsTheSameInstance(): void
    {
        $response = new RedirectResponse('foo.bar');

        $this->assertSame($response, $response->toResponse(Request::create('/')));
    }

    public function testHeaderOnRedirect(): void
    {
        $response = new RedirectResponse('foo.bar');
        $this->assertNull($response->headers->get('foo'));
        $response->header('foo', 'bar');
        $this->assertSame('bar', $response->headers->get('foo'));
        $response->header('foo', 'baz', false);
        $this->assertSame('bar', $response->headers->get('foo'));
        $response->header('foo', 'baz');
        $this->assertSame('baz', $response->headers->get('foo'));
    }

    public function testWithOnRedirect(): void
    {
        $response = new RedirectResponse('foo.bar');
        $response->setRequest(Request::create('/', 'GET', ['name' => 'Taylor', 'age' => 26]));
        $session = Double::for(Store::class);
        $response->setSession($session);
        $session->expects('flash')->times(2);
        $response->with(['name', 'age']);
    }

    public function testWithCookieOnRedirect(): void
    {
        $response = new RedirectResponse('foo.bar');
        $this->assertCount(0, $response->headers->getCookies());
        $this->assertEquals($response, $response->withCookie(new Cookie('foo', 'bar')));
        $cookies = $response->headers->getCookies();
        $this->assertCount(1, $cookies);
        $this->assertSame('foo', $cookies[0]->getName());
        $this->assertSame('bar', $cookies[0]->getValue());
    }

    public function testFragmentIdentifierOnRedirect(): void
    {
        $response = new RedirectResponse('foo.bar');

        $response->withFragment('foo');
        $this->assertSame('foo', parse_url($response->getTargetUrl(), PHP_URL_FRAGMENT));

        $response->withFragment('#bar');
        $this->assertSame('bar', parse_url($response->getTargetUrl(), PHP_URL_FRAGMENT));

        $response->withoutFragment();
        $this->assertNull(parse_url($response->getTargetUrl(), PHP_URL_FRAGMENT));
    }

    public function testInputOnRedirect(): void
    {
        $response = new RedirectResponse('foo.bar');
        $response->setRequest(Request::create('/', 'GET', ['name' => 'Taylor', 'age' => 26]));
        $session = new Store('test', new NullSessionHandler);
        $response->setSession($session);
        $response->withInput();

        $this->assertSame(['name' => 'Taylor', 'age' => 26], $session->getOldInput());
        $this->assertContains('_old_input', $session->get('_flash.new', []));
    }

    public function testWithCookies(): void
    {
        $response = new RedirectResponse('foo.bar');
        $response->setRequest(Request::create('/', 'GET', ['name' => 'Taylor', 'age' => 26]));
        $response->withCookies([
            new Cookie('name', 'milwad'),
        ]);

        $this->assertSame('name', $response->headers->getCookies()[0]->getName());
        $this->assertSame('milwad', $response->headers->getCookies()[0]->getValue());
    }

    public function testOnlyInputOnRedirect(): void
    {
        $response = new RedirectResponse('foo.bar');
        $response->setRequest(Request::create('/', 'GET', ['name' => 'Taylor', 'age' => 26]));
        $session = new Store('test', new NullSessionHandler);
        $response->setSession($session);
        $response->onlyInput('name');

        $this->assertSame(['name' => 'Taylor'], $session->getOldInput());
        $this->assertContains('_old_input', $session->get('_flash.new', []));
    }

    public function testExceptInputOnRedirect(): void
    {
        $response = new RedirectResponse('foo.bar');
        $response->setRequest(Request::create('/', 'GET', ['name' => 'Taylor', 'age' => 26]));
        $session = new Store('test', new NullSessionHandler);
        $response->setSession($session);
        $response->exceptInput('age');

        $this->assertSame(['name' => 'Taylor'], $session->getOldInput());
        $this->assertContains('_old_input', $session->get('_flash.new', []));
    }

    public function testFlashingErrorsOnRedirect(): void
    {
        $response = new RedirectResponse('foo.bar');
        $response->setRequest(Request::create('/', 'GET', ['name' => 'Taylor', 'age' => 26]));
        $session = new Store('test', new NullSessionHandler);
        $response->setSession($session);
        $provider = Double::for(MessageProvider::class);
        $provider->expects('getMessageBag')->returns(new MessageBag(['name' => ['required']]));
        $response->withErrors($provider);

        $this->assertContains('errors', $session->get('_flash.new', []));
        $errors = $session->get('errors');
        $this->assertInstanceOf(ViewErrorBag::class, $errors);
        $this->assertSame(['required'], $errors->getBag('default')->get('name'));
    }

    public function testCanEnforceSameOriginWhenSameOrigin(): void
    {
        $response = new RedirectResponse('https://example.com/foo/bar');
        $response->setRequest(Request::create('https://example.com/baz/buzz'));
        $response->enforceSameOrigin('fallback');

        $this->assertSame('https://example.com/foo/bar', $response->getTargetUrl());
    }

    public function testCanEnforceSameOriginWhenSameOriginAndCustomPort(): void
    {
        $response = new RedirectResponse('https://example.com:1/foo/bar');
        $response->setRequest(Request::create('https://example.com:1/baz/buzz'));
        $response->enforceSameOrigin('fallback');

        $this->assertSame('https://example.com:1/foo/bar', $response->getTargetUrl());
    }

    public function testCanEnforceSameOriginWhenNotSameScheme(): void
    {
        $response = new RedirectResponse('https://example.com/foo/bar');
        $response->setRequest(Request::create('http://example.com/baz/buzz'));
        $response->enforceSameOrigin('fallback');

        $this->assertSame('fallback', $response->getTargetUrl());
    }

    public function testCanEnforceSameOriginWhenNotSameHostname(): void
    {
        $response = new RedirectResponse('https://example.com/foo/bar');
        $response->setRequest(Request::create('https://example2.com/baz/buzz'));
        $response->enforceSameOrigin('fallback');

        $this->assertSame('fallback', $response->getTargetUrl());
    }

    public function testCanEnforceSameOriginWhenNotSamePort(): void
    {
        $response = new RedirectResponse('https://example.com:1/foo/bar');
        $response->setRequest(Request::create('https://example.com:2/baz/buzz'));
        $response->enforceSameOrigin('fallback');

        $this->assertSame('fallback', $response->getTargetUrl());
    }

    public function testCanEnforceSameOriginWhenNotSameSchemeAndSchemeValidationIsDisabled(): void
    {
        $response = new RedirectResponse('https://example.com/foo/bar');
        $response->setRequest(Request::create('http://example.com/baz/buzz'));
        $response->enforceSameOrigin('fallback', validateScheme: false);

        $this->assertSame('https://example.com/foo/bar', $response->getTargetUrl());
    }

    public function testCanEnforceSameOriginWhenNotSamePortAndPortValidationIsDisabled(): void
    {
        $response = new RedirectResponse('https://example.com:1/foo/bar');
        $response->setRequest(Request::create('https://example.com:2/baz/buzz'));
        $response->enforceSameOrigin('fallback', validatePort: false);

        $this->assertSame('https://example.com:1/foo/bar', $response->getTargetUrl());
    }

    #[DataProvider('ambiguousTargetUrlProvider')]
    public function testEnforceSameOriginRejectsTargetsBrowsersMayResolveToAnotherHost(string $url): void
    {
        $response = new RedirectResponse('https://example.com');
        $response->setTargetUrl($url);
        $response->setRequest(Request::create('https://example.com/baz/buzz'));
        $response->enforceSameOrigin('fallback');

        $this->assertSame('fallback', $response->getTargetUrl());
        $this->assertSame('fallback', $response->headers->get('Location'));
    }

    public static function ambiguousTargetUrlProvider(): array
    {
        return [
            'backslash in userinfo' => ['https://evil.com\@example.com'],
            'backslash in path' => ['https://example.com/foo\bar'],
            'backslashes after scheme' => ['https:\\\\evil.com'],
            'leading backslashes' => ['\\\\evil.com'],
            'slash backslash' => ['/\evil.com'],
            'tab in authority' => ["https://evil.com\t@example.com"],
            'newline in authority' => ["https://evil.com\n@example.com"],
            'leading whitespace' => [' https://example.com'],
            'null byte' => ["https://evil.com\0@example.com"],
        ];
    }

    public function testEnforceSameOriginRemovesUserInfoContainingPercentEncodedBackslash(): void
    {
        $response = new RedirectResponse('https://evil.com%5C@example.com/foo');
        $response->setRequest(Request::create('https://example.com/baz/buzz'));
        $response->enforceSameOrigin('fallback');

        $this->assertSame('https://example.com/foo', $response->getTargetUrl());
        $this->assertSame('https://example.com/foo', $response->headers->get('Location'));
    }

    #[DataProvider('sameOriginTargetUrlProvider')]
    public function testEnforceSameOriginRebuildsTargetFromParsedComponents(string $url, string $expected): void
    {
        $response = new RedirectResponse('https://example.com');
        $response->setTargetUrl($url);
        $response->setRequest(Request::create('https://example.com/baz/buzz'));
        $response->enforceSameOrigin('fallback');

        $this->assertSame($expected, $response->getTargetUrl());
        $this->assertSame($expected, $response->headers->get('Location'));
    }

    public static function sameOriginTargetUrlProvider(): array
    {
        return [
            'no path' => ['https://example.com', 'https://example.com'],
            'path, query and fragment' => ['https://example.com/foo?bar=baz#qux', 'https://example.com/foo?bar=baz#qux'],
            'user information' => ['https://user@example.com/foo', 'https://example.com/foo'],
            'user information with password' => ['https://user:secret@example.com/foo', 'https://example.com/foo'],
            'host in userinfo' => ['https://evil.com@example.com/foo', 'https://example.com/foo'],
            'uppercase host' => ['https://EXAMPLE.COM/foo', 'https://example.com/foo'],
            'path starting with double slash' => ['https://example.com//evil.com', 'https://example.com//evil.com'],
            'percent-encoded path' => ['https://example.com/caf%C3%A9?q=a%20b', 'https://example.com/caf%C3%A9?q=a%20b'],
        ];
    }

    public function testEnforceSameOriginUsesCurrentHostWhenPortValidationIsDisabled(): void
    {
        $response = new RedirectResponse('https://user@example.com:1/foo');
        $response->setRequest(Request::create('https://example.com:2/baz/buzz'));
        $response->enforceSameOrigin('fallback', validatePort: false);

        $this->assertSame('https://example.com:1/foo', $response->getTargetUrl());
    }

    public function testEnforceSameOriginUsesCurrentHostWhenSchemeValidationIsDisabled(): void
    {
        $response = new RedirectResponse('http://user@example.com/foo');
        $response->setRequest(Request::create('https://example.com/baz/buzz'));
        $response->enforceSameOrigin('fallback', validateScheme: false);

        $this->assertSame('http://example.com/foo', $response->getTargetUrl());
    }

    public function testEnforceSameOriginWithIpv6Host(): void
    {
        $response = new RedirectResponse('https://user@[::1]:8000/foo');
        $response->setRequest(Request::create('https://[::1]:8000/baz/buzz'));
        $response->enforceSameOrigin('fallback');

        $this->assertSame('https://[::1]:8000/foo', $response->getTargetUrl());
    }

    public function testEnforceSameOriginFallsBackForRelativeTarget(): void
    {
        $response = new RedirectResponse('/foo');
        $response->setRequest(Request::create('https://example.com/baz/buzz'));
        $response->enforceSameOrigin('fallback');

        $this->assertSame('fallback', $response->getTargetUrl());
    }

    public function testEnforceSameOriginFallsBackWhenTargetCannotBeParsed(): void
    {
        $response = new RedirectResponse('https://example.com');
        $response->setTargetUrl('https://[invalid');
        $response->setRequest(Request::create('https://example.com/baz/buzz'));
        $response->enforceSameOrigin('fallback');

        $this->assertSame('fallback', $response->getTargetUrl());
    }

    public function testSettersGettersOnRequest(): void
    {
        $response = new RedirectResponse('foo.bar');
        $this->assertNull($response->getRequest());
        $this->assertNull($response->getSession());

        $request = Request::create('/', 'GET');
        $session = new Store('test', new NullSessionHandler);
        $response->setRequest($request);
        $response->setSession($session);
        $this->assertSame($request, $response->getRequest());
        $this->assertSame($session, $response->getSession());
    }

    public function testRedirectWithErrorsArrayConvertsToMessageBag(): void
    {
        $response = new RedirectResponse('foo.bar');
        $response->setRequest(Request::create('/', 'GET', ['name' => 'Taylor', 'age' => 26]));
        $session = new Store('test', new NullSessionHandler);
        $response->setSession($session);
        $provider = ['foo' => 'bar'];
        $response->withErrors($provider);

        $this->assertContains('errors', $session->get('_flash.new', []));
        $errors = $session->get('errors');
        $this->assertInstanceOf(ViewErrorBag::class, $errors);
        $this->assertSame(['bar'], $errors->getBag('default')->get('foo'));
    }

    public function testMagicCall(): void
    {
        $response = new RedirectResponse('foo.bar');
        $response->setRequest(Request::create('/', 'GET', ['name' => 'Taylor', 'age' => 26]));
        $session = new Store('test', new NullSessionHandler);
        $response->setSession($session);
        $response->withFoo('bar');

        $this->assertSame('bar', $session->get('foo'));
        $this->assertContains('foo', $session->get('_flash.new', []));
    }

    public function testMagicCallException(): void
    {
        $this->expectExceptionObject(new BadMethodCallException('Call to undefined method Illuminate\Http\RedirectResponse::doesNotExist()'));

        $response = new RedirectResponse('foo.bar');
        $response->doesNotExist('bar');
    }
}
