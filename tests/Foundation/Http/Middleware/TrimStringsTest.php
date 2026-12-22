<?php

namespace Illuminate\Tests\Foundation\Http\Middleware;

use Illuminate\Foundation\Http\Middleware\TrimStrings;
use Illuminate\Http\Request;
use PHPUnit\Framework\TestCase;
use Symfony\Component\HttpFoundation\Request as SymfonyRequest;

class TrimStringsTest extends TestCase
{
    public function testNonStringValuesDoNotCheckExclusions(): void
    {
        $middleware = new class extends TrimStrings
        {
            protected function shouldSkip($key, $except): void
            {
                TestCase::fail('Non-string values should not check trimming exclusions.');
            }
        };

        $data = ['values' => [[0], [false], [null], [1.5], []]];

        $middleware->handle(new Request($data), function ($request) use ($data): void {
            $this->assertSame($data, $request->query->all());
        });
    }

    public function testTrimStringsIgnoringExceptAttribute(): void
    {
        $middleware = new TrimStringsWithExceptAttribute;
        $symfonyRequest = new SymfonyRequest([
            'abc' => '  123  ',
            'xyz' => '  456  ',
            'foo' => '  789  ',
            'bar' => '  010  ',
        ]);
        $symfonyRequest->server->set('REQUEST_METHOD', 'GET');
        $request = Request::createFromBase($symfonyRequest);

        $middleware->handle($request, function (Request $request): void {
            $this->assertSame('123', $request->get('abc'));
            $this->assertSame('456', $request->get('xyz'));
            $this->assertSame('  789  ', $request->get('foo'));
            $this->assertSame('  010  ', $request->get('bar'));
        });
    }

    public function testTrimStringsIgnoringLiteralAndWildcardExceptAttributes(): void
    {
        $middleware = new class extends TrimStrings
        {
            protected $except = ['password', 'users.*.secret', 'a.c', 5];
        };

        $request = new Request([
            'password' => ' x ',
            'password_hint' => ' x ',
            'Password' => ' x ',
            'users' => [['secret' => ' x ', 'name' => ' x ']],
            'a' => ['c' => ' x ', 'd' => ' x '],
            'abc' => ' x ',
            5 => ' x ',
            55 => ' x ',
        ]);

        $middleware->handle($request, function (Request $request): void {
            $this->assertSame([
                'password' => ' x ',
                'password_hint' => 'x',
                'Password' => 'x',
                'users' => [['secret' => ' x ', 'name' => 'x']],
                'a' => ['c' => ' x ', 'd' => 'x'],
                'abc' => 'x',
                5 => ' x ',
                55 => 'x',
            ], $request->query->all());
        });
    }

    public function testTrimStringsNBSP(): void
    {
        $middleware = new TrimStrings;
        $symfonyRequest = new SymfonyRequest([
            // Here has some NBSP, but it still display to space.
            // Please note, do not edit in browser
            'abc' => '   123    ',
            'zwnbsp' => '﻿  ha  ﻿﻿',
            'xyz' => 'だ',
            'foo' => 'ム',
            'bar' => '   だ    ',
            'baz' => '   ム    ',
            'binary' => " \xE9  ",
        ]);
        $symfonyRequest->server->set('REQUEST_METHOD', 'GET');
        $request = Request::createFromBase($symfonyRequest);

        $middleware->handle($request, function (Request $request): void {
            $this->assertSame('123', $request->get('abc'));
            $this->assertSame('ha', $request->get('zwnbsp'));
            $this->assertSame('だ', $request->get('xyz'));
            $this->assertSame('ム', $request->get('foo'));
            $this->assertSame('だ', $request->get('bar'));
            $this->assertSame('ム', $request->get('baz'));
            $this->assertSame("\xE9", $request->get('binary'));
        });
    }
}

class TrimStringsWithExceptAttribute extends TrimStrings
{
    protected $except = [
        'foo',
        'bar',
    ];
}
