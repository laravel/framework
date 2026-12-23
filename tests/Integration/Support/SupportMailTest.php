<?php

namespace Illuminate\Tests\Integration\Support;

use Illuminate\Support\Facades\Mail;
use Illuminate\Tests\Mail\Fixtures\TestMail;
use Orchestra\Testbench\TestCase;

final class SupportMailTest extends TestCase
{
    public function testItRegisterAndCallMacros(): void
    {
        Mail::macro('test', fn (string $str): string => $str === 'foo'
            ? 'it works!'
            : 'it failed.',
        );

        $this->assertSame('it works!', Mail::test('foo'));
    }

    public function testItRegisterAndCallMacrosWhenFaked(): void
    {
        Mail::macro('test', fn (string $str): string => $str === 'foo'
            ? 'it works!'
            : 'it failed.',
        );

        Mail::fake();

        $this->assertSame('it works!', Mail::test('foo'));
    }

    public function testEmailSent(): void
    {
        Mail::fake();
        Mail::assertNothingSent();

        Mail::to('hello@laravel.com')->send(new TestMail());

        Mail::assertSent(TestMail::class);
    }
}
