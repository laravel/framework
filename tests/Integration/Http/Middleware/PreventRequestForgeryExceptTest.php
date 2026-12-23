<?php

namespace Illuminate\Tests\Integration\Http\Middleware;

use Illuminate\Encryption\Encrypter;
use Illuminate\Http\Request;
use Illuminate\Tests\Integration\Http\Fixtures\PreventRequestForgeryExceptStub;
use Orchestra\Testbench\TestCase;

final class PreventRequestForgeryExceptTest extends TestCase
{
    private ?PreventRequestForgeryExceptStub $stub = null;
    private $request;

    protected function setUp(): void
    {
        parent::setUp();

        PreventRequestForgeryExceptStub::except(['/globally/ignored']);
        $this->stub = new PreventRequestForgeryExceptStub(app(), new Encrypter(Encrypter::generateKey('AES-128-CBC')));
        $this->request = Request::create('http://example.com/foo/bar', 'POST');
    }

    public function testItCanExceptPaths(): void
    {
        $this->assertMatchingExcept(['/foo/bar']);
        $this->assertMatchingExcept(['foo/bar']);
        $this->assertNonMatchingExcept(['/bar/foo']);
    }

    public function testPathsCanBeGloballyIgnored(): void
    {
        $this->request = Request::create('http://example.com/globally/ignored', 'POST');
        $this->assertMatchingExcept(['globally/ignored']);
    }

    public function testItCanExceptWildcardPaths(): void
    {
        $this->assertMatchingExcept(['/foo/*']);
        $this->assertNonMatchingExcept(['/bar*']);
    }

    public function testItCanExceptFullUrlPaths(): void
    {
        $this->assertMatchingExcept(['http://example.com/foo/bar']);
        $this->assertMatchingExcept(['http://example.com/foo/bar/']);

        $this->assertNonMatchingExcept(['https://example.com/foo/bar/']);
        $this->assertNonMatchingExcept(['http://foobar.com/']);
    }

    public function testItCanExceptFullUrlWildcardPaths(): void
    {
        $this->assertMatchingExcept(['http://example.com/*']);
        $this->assertMatchingExcept(['*example.com*']);

        $this->request = Request::create('https://example.com', 'POST');
        $this->assertMatchingExcept(['*example.com']);
    }

    public function testFullUrlWildcardPathsDoNotMatchTheQueryString(): void
    {
        $this->request = Request::create('http://example.com/foo/bar?x=webhook', 'POST');
        $this->assertNonMatchingExcept(['*webhook*']);
        $this->assertMatchingExcept(['http://example.com/foo/bar']);
        $this->assertMatchingExcept(['*foo/bar']);

        $this->request = Request::create('http://example.com/foo/bar/?webhook', 'POST');
        $this->assertNonMatchingExcept(['*webhook*']);

        $this->request = Request::create('http://example.com/webhook/stripe?x=1', 'POST');
        $this->assertMatchingExcept(['*webhook*']);
    }

    public function testFullUrlPathsCanMatchTheQueryStringExplicitly(): void
    {
        $this->request = Request::create('http://example.com/foo/bar?webhook=stripe', 'POST');
        $this->assertMatchingExcept(['*?webhook=*']);
        $this->assertMatchingExcept(['http://example.com/foo/bar?webhook=*']);
        $this->assertNonMatchingExcept(['http://example.com/foo/bar?other=*']);

        $this->request = Request::create('http://example.com/foo/bar?a=1&webhook=stripe&z=2', 'POST');
        $this->assertMatchingExcept(['*?webhook=*']);
        $this->assertMatchingExcept(['*?webhook=stripe*']);
        $this->assertMatchingExcept(['http://example.com/foo/bar?webhook=*']);
        $this->assertMatchingExcept(['*?a=1&webhook=*']);
        $this->assertNonMatchingExcept(['*?webhook=github*']);
        $this->assertNonMatchingExcept(['http://example.com/bar/foo?webhook=*']);

        $this->request = Request::create('http://example.com/foo/bar?a=webhook%3D1', 'POST');
        $this->assertNonMatchingExcept(['*?webhook=*']);

        $this->request = Request::create('http://example.com/foo/bar?xwebhook=1', 'POST');
        $this->assertNonMatchingExcept(['*?webhook=*']);

        $this->request = Request::create('http://example.com/foo/bar', 'POST');
        $this->assertNonMatchingExcept(['*?webhook=*']);
    }

    /**
     * @param  string[]  $except
     */
    private function assertMatchingExcept(array $except, bool $bool = true): void
    {
        $this->assertSame($bool, $this->stub->setExcept($except)->checkInExceptArray($this->request));
    }

    /**
     * @param  string[]  $except
     */
    private function assertNonMatchingExcept(array $except): void
    {
        $this->assertMatchingExcept($except, false);
    }
}
