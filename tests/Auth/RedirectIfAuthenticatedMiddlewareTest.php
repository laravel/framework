<?php

namespace Illuminate\Tests\Auth;

use Illuminate\Auth\Middleware\RedirectIfAuthenticated;
use PHPUnit\Framework\TestCase;

class RedirectIfAuthenticatedMiddlewareTest extends TestCase
{
    public function testItCanGenerateDefinitionViaStaticMethod(): void
    {
        $signature = RedirectIfAuthenticated::using('foo');
        $this->assertSame('Illuminate\Auth\Middleware\RedirectIfAuthenticated:foo', $signature);

        $signature = RedirectIfAuthenticated::using('foo', 'bar');
        $this->assertSame('Illuminate\Auth\Middleware\RedirectIfAuthenticated:foo,bar', $signature);

        $signature = RedirectIfAuthenticated::using('foo', 'bar', 'baz');
        $this->assertSame('Illuminate\Auth\Middleware\RedirectIfAuthenticated:foo,bar,baz', $signature);

        $signature = RedirectIfAuthenticated::using(RedirectIfAuthenticatedGuard::Foo, 'bar', RedirectIfAuthenticatedGuard::Baz);
        $this->assertSame('Illuminate\Auth\Middleware\RedirectIfAuthenticated:foo,bar,baz', $signature);
    }
}

enum RedirectIfAuthenticatedGuard: string
{
    case Foo = 'foo';
    case Baz = 'baz';
}
