<?php

namespace Illuminate\Tests\Integration\Foundation\Http\Middleware;

use Illuminate\Database\SQLiteConnection;
use Illuminate\Foundation\Http\Middleware\PreventStaleDatabaseReads;
use Illuminate\Routing\Middleware\SubstituteBindings;
use Illuminate\Session\Middleware\StartSession;
use Illuminate\Support\Facades\DB;
use Orchestra\Testbench\TestCase;
use PDO;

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

        $router->middleware([StartSession::class, PreventStaleDatabaseReads::untilReplicated()])->group(function ($router): void {
            $router->get('read-replicated', fn () => DB::select('select 1'));
            $router->post('write-replicated', fn () => DB::statement('select 1'));
        });

        $router->bind('post', fn ($id) => DB::selectOne('select ? as id', [$id]));

        $router->middleware([StartSession::class, SubstituteBindings::class, PreventStaleDatabaseReads::class])->group(function ($router): void {
            $router->get('posts/{post}', fn ($post) => $post->id);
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

    public function testRouteBindingsUseTheWriteConnectionAfterAWrite(): void
    {
        $this->post('write')->assertOk();

        DB::forgetRecordModificationState();
        DB::enableQueryLog();

        $this->get('posts/1')->assertOk();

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

    public function testReadsUseTheWriteConnectionUntilTheReplicaHasCaughtUp(): void
    {
        $connection = $this->useReplicatedConnection();

        $this->post('write-replicated')->assertOk();

        DB::forgetRecordModificationState();
        DB::enableQueryLog();

        $this->get('read-replicated')->assertOk();

        $connection->hasCaughtUp = true;

        $this->get('read-replicated')->assertOk();

        $this->assertSame(['write', 'read'], array_column(DB::getQueryLog(), 'readWriteType'));
    }

    public function testTheReplicaIsNotCheckedAgainOnceItHasCaughtUp(): void
    {
        $connection = $this->useReplicatedConnection();

        $this->post('write-replicated')->assertSessionHas('_database_commit_id', 'commit-id');

        DB::forgetRecordModificationState();

        $connection->hasCaughtUp = true;

        $this->get('read-replicated')->assertSessionMissing('_database_commit_id');
    }

    public function testTheCommitIdIsNotStoredWithoutAReplica(): void
    {
        DB::connection()->setReadPdo(null);

        $this->post('write-replicated')->assertOk()->assertSessionMissing('_database_commit_id');
    }

    protected function useReplicatedConnection(): ReplicatedConnection
    {
        DB::purge();
        DB::extend('testing', fn () => (new ReplicatedConnection(new PDO('sqlite::memory:')))->setReadPdo(new PDO('sqlite::memory:')));

        return DB::connection();
    }
}

class ReplicatedConnection extends SQLiteConnection
{
    public bool $hasCaughtUp = false;

    public function getLastCommitId(): string
    {
        return 'commit-id';
    }

    public function hasCommitId(string $value, int $wait = 0): bool
    {
        return $this->hasCaughtUp;
    }
}
