<?php

namespace Illuminate\Tests\Integration\Foundation\Http\Middleware;

use Illuminate\Foundation\Http\Middleware\PreventStaleDatabaseReads;
use Illuminate\Session\Middleware\StartSession;
use Illuminate\Support\Facades\DB;
use Orchestra\Testbench\TestCase;

final class PreventStaleDatabaseReadsTest extends TestCase
{
    protected function defineEnvironment($app): void
    {
        $app['config']->set('database.connections.testing', [
            'driver' => 'sqlite',
            'database' => ':memory:',
            'read' => ['database' => ':memory:'],
            'write' => ['database' => ':memory:'],
        ]);

        $app['config']->set('session.driver', 'array');
    }

    protected function defineRoutes($router): void
    {
        $router->middleware([StartSession::class, PreventStaleDatabaseReads::class])->group(function ($router): void {
            $router->get('read', fn () => DB::select('select 1'));
            $router->post('write', fn () => DB::statement('select 1'));
        });

        $router->middleware([StartSession::class, PreventStaleDatabaseReads::for(10)])->group(function ($router): void {
            $router->get('read-later', fn () => DB::select('select 1'));
        });
    }

    protected function setUp(): void
    {
        parent::setUp();

        $this->freezeTime();
    }

    public function testReadsUseTheReadConnectionWithoutARecentWrite(): void
    {
        DB::enableQueryLog();

        $this->get('read')->assertOk();

        $this->assertSame('read', DB::getQueryLog()[0]['readWriteType']);
    }

    public function testReadsUseTheWriteConnectionAfterAWrite(): void
    {
        $this->post('write')->assertOk();

        DB::forgetRecordModificationState();
        DB::enableQueryLog();

        $this->travel(2)->seconds();

        $this->get('read')->assertOk();

        $this->assertSame('write', DB::getQueryLog()[0]['readWriteType']);
    }

    public function testReadsUseTheReadConnectionOnceTheDelayHasPassed(): void
    {
        $this->post('write')->assertOk();

        DB::forgetRecordModificationState();
        DB::enableQueryLog();

        $this->travel(3)->seconds();

        $this->get('read')->assertOk();

        $this->assertSame('read', DB::getQueryLog()[0]['readWriteType']);
    }

    public function testTheDelayCanBeCustomized(): void
    {
        $this->post('write')->assertOk();

        DB::forgetRecordModificationState();
        DB::enableQueryLog();

        $this->travel(10)->seconds();

        $this->get('read-later')->assertOk();

        $this->assertSame('write', DB::getQueryLog()[0]['readWriteType']);
    }

    public function testTheConnectionStopsBeingStickyOnceTheDelayHasPassed(): void
    {
        $this->post('write')->assertOk();

        DB::forgetRecordModificationState();

        $this->get('read')->assertOk();

        DB::enableQueryLog();

        $this->travel(3)->seconds();

        $this->get('read')->assertOk();

        $this->assertSame('read', DB::getQueryLog()[0]['readWriteType']);
    }
}
