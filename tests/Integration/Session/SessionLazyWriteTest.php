<?php

namespace Illuminate\Tests\Integration\Session;

use Illuminate\Session\ArraySessionHandler;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Session;
use Illuminate\Support\Str;
use Orchestra\Testbench\TestCase;

class SessionLazyWriteTest extends TestCase
{
    protected $handler;

    public function testUnchangedSessionIsNotWrittenAgain()
    {
        $this->get('/');
        $this->assertSame(1, $this->handler->writes);

        $this->withSessionCookie()->get('/');
        $this->assertSame(1, $this->handler->writes);
    }

    public function testChangedSessionIsWritten()
    {
        $this->get('/');
        $this->withSessionCookie()->get('/change');

        $this->assertSame(2, $this->handler->writes);
        $this->assertSame('bar', Session::get('foo'));
    }

    public function testRegeneratedSessionIsWritten()
    {
        $this->get('/');
        $this->withSessionCookie()->get('/regenerate');

        $this->assertSame(2, $this->handler->writes);
    }

    public function testUnchangedSessionIsWrittenAfterAMinute()
    {
        $this->get('/');

        $this->travel(59)->seconds();
        $this->withSessionCookie()->get('/');
        $this->assertSame(1, $this->handler->writes);

        $this->travel(1)->seconds();
        $this->withSessionCookie()->get('/');
        $this->assertSame(2, $this->handler->writes);
    }

    public function testUnchangedSessionIsWrittenWhenLazyWritesAreDisabled()
    {
        config(['session.lazy_write' => false]);

        $this->get('/');
        $this->withSessionCookie()->get('/');

        $this->assertSame(2, $this->handler->writes);
    }

    protected function withSessionCookie()
    {
        return $this->withCookie(Session::getName(), Session::getId());
    }

    protected function defineRoutes($router)
    {
        Route::middleware('web')->group(function () {
            Route::get('/', fn () => 'ok');
            Route::get('/change', fn () => tap('ok', fn () => Session::put('foo', 'bar')));
            Route::get('/regenerate', fn () => tap('ok', fn () => Session::regenerate()));
        });
    }

    protected function defineEnvironment($app)
    {
        $handler = $this->handler = new CountingSessionHandler(120);

        Session::extend('counting', fn () => $handler);

        $app['config']->set('app.key', Str::random(32));
        $app['config']->set('session.driver', 'counting');
    }
}

class CountingSessionHandler extends ArraySessionHandler
{
    public $writes = 0;

    public function write($sessionId, $data): bool
    {
        $this->writes++;

        return parent::write($sessionId, $data);
    }
}
