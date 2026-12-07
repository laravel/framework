<?php

namespace Illuminate\Tests\Foundation\Http\Middleware;

use Illuminate\Foundation\Http\Middleware\TrimStrings;
use Illuminate\Http\Request;
use PHPUnit\Framework\TestCase;
use Symfony\Component\HttpFoundation\Request as SymfonyRequest;

class TrimStringsTest extends TestCase
{
    public function testGlobalWildcardExclusionsCanChangeBetweenRequests()
    {
        $middleware = new TrimStrings;
        $data = ['items' => [['title' => '  Product  ']], 'password' => '  secret  '];

        try {
            TrimStrings::except('items.*.title');

            $middleware->handle(new Request($data), function ($request) use ($data) {
                $this->assertSame($data, $request->query->all());
            });

            TrimStrings::flushState();

            $middleware->handle(new Request($data), function ($request) {
                $this->assertSame('Product', $request->query->all()['items'][0]['title']);
                $this->assertSame('  secret  ', $request->query->get('password'));
            });
        } finally {
            TrimStrings::flushState();
        }
    }

    public function testNonStringValuesDoNotCheckExclusions()
    {
        $middleware = new class extends TrimStrings
        {
            protected function shouldSkip($key, $except)
            {
                TestCase::fail('Non-string values should not check trimming exclusions.');
            }
        };

        $data = ['values' => [[0], [false], [null], [1.5], []]];

        $middleware->handle(new Request($data), function ($request) use ($data) {
            $this->assertSame($data, $request->query->all());
        });
    }

    public function testTrimStringsIgnoringExceptAttribute()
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

        $middleware->handle($request, function (Request $request) {
            $this->assertSame('123', $request->get('abc'));
            $this->assertSame('456', $request->get('xyz'));
            $this->assertSame('  789  ', $request->get('foo'));
            $this->assertSame('  010  ', $request->get('bar'));
        });
    }

    public function testTrimStringsNBSP()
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

        $middleware->handle($request, function (Request $request) {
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
