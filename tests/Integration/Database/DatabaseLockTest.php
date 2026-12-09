<?php

namespace Illuminate\Tests\Integration\Database;

use Illuminate\Cache\DatabaseLock;
use Illuminate\Database\Connection;
use Illuminate\Database\Query\Builder;
use Illuminate\Database\QueryException;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use JMac\Testing\Double;
use JMac\Testing\Integrations\PHPUnit\VerifiesDoubles;
use JMac\Testing\Matching\Argument;
use Orchestra\Testbench\Attributes\WithMigration;
use PDOException;
use PHPUnit\Framework\Attributes\TestWith;

#[WithMigration('cache')]
class DatabaseLockTest extends DatabaseTestCase
{
    use VerifiesDoubles;

    public function testLockCanHaveASeparateConnection(): void
    {
        $this->app['config']->set('cache.stores.database.lock_connection', 'test');
        $this->app['config']->set('database.connections.test', $this->app['config']->get('database.connections.mysql'));

        $this->assertSame('test', Cache::driver('database')->lock('foo')->getConnectionName());
    }

    public function testLockCanBeAcquired(): void
    {
        $lock = Cache::driver('database')->lock('foo');
        $this->assertTrue($lock->get());

        $otherLock = Cache::driver('database')->lock('foo');
        $this->assertFalse($otherLock->get());

        $lock->release();

        $otherLock = Cache::driver('database')->lock('foo');
        $this->assertTrue($otherLock->get());

        $otherLock->release();
    }

    public function testLockCanBeForceReleased(): void
    {
        $lock = Cache::driver('database')->lock('foo');
        $this->assertTrue($lock->get());

        $otherLock = Cache::driver('database')->lock('foo');
        $otherLock->forceRelease();
        $this->assertTrue($otherLock->get());

        $otherLock->release();
    }

    public function testExpiredLockCanBeRetrieved(): void
    {
        $lock = Cache::driver('database')->lock('foo');
        $this->assertTrue($lock->get());
        DB::table('cache_locks')->update(['expiration' => Carbon::now()->subDay()->getTimestamp()]);

        $otherLock = Cache::driver('database')->lock('foo');
        $this->assertTrue($otherLock->get());

        $otherLock->release();
    }

    public function testLockCannotBeAcquiredWhileHeldInsideTransaction(): void
    {
        $lock = Cache::driver('database')->lock('foo');
        $this->assertTrue($lock->get());

        DB::transaction(function (): void {
            $this->assertFalse(Cache::driver('database')->lock('foo')->get());

            $this->assertSame(1, DB::table('cache_locks')->count());
        });

        $lock->release();
    }

    public function testExpiredLockCanBeAcquiredInsideTransaction(): void
    {
        $lock = Cache::driver('database')->lock('foo');
        $this->assertTrue($lock->get());
        DB::table('cache_locks')->update(['expiration' => Carbon::now()->subDay()->getTimestamp()]);

        DB::transaction(function (): void {
            $otherLock = Cache::driver('database')->lock('foo');
            $this->assertTrue($otherLock->get());

            $otherLock->release();
        });
    }

    public function testIsLocked(): void
    {
        $lock = Cache::driver('database')->lock('foo');
        $this->assertFalse($lock->isLocked());

        $lock->get();
        $this->assertTrue($lock->isLocked());

        $lock->release();
        $this->assertFalse($lock->isLocked());
    }

    public function testExpiredLockIsNotLocked(): void
    {
        $lock = Cache::driver('database')->lock('foo');
        $this->assertFalse($lock->isLocked());

        $lock->get();
        $this->assertTrue($lock->isLocked());

        DB::table('cache_locks')->update(['expiration' => Carbon::now()->subDay()->getTimestamp()]);
        $this->assertFalse($lock->isLocked());
    }

    public function testOtherOwnerDoesNotOwnLockAfterRestore(): void
    {
        $firstLock = Cache::store('database')->lock('foo');
        $this->assertTrue($firstLock->isOwnedBy(null));
        $this->assertTrue($firstLock->get());
        $this->assertTrue($firstLock->isOwnedBy($firstLock->owner()));

        $secondLock = Cache::store('database')->restoreLock('foo', 'other_owner');
        $this->assertTrue($secondLock->isOwnedBy($firstLock->owner()));
        $this->assertFalse($secondLock->isOwnedByCurrentProcess());
    }

    public function testLockCanBeRefreshed(): void
    {
        $lock = Cache::driver('database')->lock('foo', 10);
        $this->assertTrue($lock->get());

        // Refresh the lock for another 20 seconds
        $this->assertTrue($lock->refresh(20));

        // Lock should still be held
        $this->assertFalse(Cache::driver('database')->lock('foo', 10)->get());

        $lock->release();
    }

    public function testLockCannotBeRefreshedByAnotherOwner(): void
    {
        $firstLock = Cache::driver('database')->lock('foo', 10);
        $this->assertTrue($firstLock->get());

        // Create a new lock with a different owner
        $secondLock = Cache::store('database')->restoreLock('foo', 'other_owner');

        // Second lock should not be able to refresh
        $this->assertFalse($secondLock->refresh(20));

        // Original lock should still be able to refresh
        $this->assertTrue($firstLock->refresh(20));

        $firstLock->release();
    }

    public function testExpiredLockCannotBeRefreshedByPreviousOwner(): void
    {
        Carbon::setTestNow($now = Carbon::now());

        $lock = Cache::driver('database')->lock('foo', 10);
        $this->assertTrue($lock->get());

        DB::table('cache_locks')->update(['expiration' => $now->subDay()->getTimestamp()]);

        $this->assertFalse($lock->refresh(20));
    }

    #[TestWith(['Deadlock found when trying to get lock', 1213, true])]
    #[TestWith(['Table does not exist', 1146, false])]
    public function testIgnoresConcurrencyException(string $message, int $code, bool $hasConcurrenyError): void
    {
        $connection = Double::for(Connection::class);
        $insertBuilder = Double::for(Builder::class);
        $deleteBuilder = Double::for(Builder::class);

        $insertBuilder->expects('insertOrIgnore')->returns(1);

        $deleteBuilder->expects('where')->with('expiration', '<=', Argument::any())->returns($deleteBuilder);
        $deleteBuilder->expects('delete')->throws(new QueryException(
            'mysql',
            'delete from cache_locks where expiration <= ?',
            [],
            new PDOException($message, $code)
        ));

        $connection->expects('transactionLevel')->times($hasConcurrenyError ? 1 : 0)->returns(0);
        $connection->expects('table')->times(2)->with('cache_locks')->returns($insertBuilder, $deleteBuilder);

        $lock = new DatabaseLock($connection, 'cache_locks', 'foo', 0, lottery: [1, 1]);

        if ($hasConcurrenyError) {
            $this->assertTrue($lock->acquire());
        } else {
            $this->expectException(QueryException::class);
            $this->assertFalse($lock->acquire());
        }
    }

    #[TestWith([1, true])]
    #[TestWith([0, false])]
    public function testAcquireThrowsConcurrencyExceptionInsideTransaction(int $transactionLevel, bool $shouldThrow): void
    {
        $connection = Double::for(Connection::class);
        $insertBuilder = Double::for(Builder::class);
        $updateBuilder = Double::for(Builder::class);

        $insertBuilder->expects('insertOrIgnore')->throws(new QueryException(
            'mysql',
            'insert into cache_locks (key, owner, expiration) values (?, ?, ?)',
            [],
            new PDOException('Deadlock found when trying to get lock', 1213)
        ));

        $updateBuilder->allows('where')->returns($updateBuilder);
        $updateBuilder->expects('update')->times($shouldThrow ? 0 : 1)->returns(1);

        $connection->expects('transactionLevel')->returns($transactionLevel);
        $connection->allows('table')->with('cache_locks')->returns($insertBuilder, $updateBuilder);

        $lock = new DatabaseLock($connection, 'cache_locks', 'foo', 10, lottery: null);

        if ($shouldThrow) {
            $this->expectException(QueryException::class);
            $this->expectExceptionMessage('Deadlock found when trying to get lock');
            $lock->acquire();
        } else {
            $this->assertTrue($lock->acquire());
        }
    }

    #[TestWith(['Serialization failure: 1213 Deadlock', 40001, true])]
    #[TestWith(['Table does not exist', 1146, false])]
    public function testReleaseIgnoresConcurrencyException(string $message, int $code, bool $hasConcurrencyError): void
    {
        $connection = Double::for(Connection::class);
        $deleteBuilder = Double::for(Builder::class);

        $owner = 'owner-123';

        $deleteBuilder->expects('where')->with('key', 'foo')->returns($deleteBuilder);
        $deleteBuilder->expects('where')->with('owner', $owner)->returns($deleteBuilder);
        $deleteBuilder->expects('delete')->throws(new QueryException(
            'mysql',
            'delete from cache_locks where key = ? and owner = ?',
            ['foo', $owner],
            new PDOException($message, $code)
        ));

        $connection->expects('transactionLevel')->times($hasConcurrencyError ? 1 : 0)->returns(0);
        $connection->expects('table')->with('cache_locks')->returns($deleteBuilder);

        $lock = new DatabaseLock($connection, 'cache_locks', 'foo', 10, $owner); // same owner...

        if ($hasConcurrencyError) {
            $this->assertTrue($lock->release());
        } else {
            $this->expectException(QueryException::class);
            $this->expectExceptionMessage($message);
            $lock->release();
        }
    }

    public function testPruneThrowsConcurrencyExceptionInsideTransaction(): void
    {
        $connection = Double::for(Connection::class);
        $deleteBuilder = Double::for(Builder::class);

        $deleteBuilder->expects('where')->with('expiration', '<=', Argument::any())->returns($deleteBuilder);
        $deleteBuilder->expects('delete')->throws(new QueryException(
            'mysql',
            'delete from cache_locks where expiration <= ?',
            [],
            new PDOException('Deadlock found when trying to get lock', 1213)
        ));

        $connection->expects('transactionLevel')->returns(1);
        $connection->expects('table')->with('cache_locks')->returns($deleteBuilder);

        $lock = new DatabaseLock($connection, 'cache_locks', 'foo', 10);

        $this->expectException(QueryException::class);
        $this->expectExceptionMessage('Deadlock found when trying to get lock');
        $lock->pruneExpiredLocks();
    }

    public function testReleaseThrowsConcurrencyExceptionInsideTransaction(): void
    {
        $connection = Double::for(Connection::class);
        $deleteBuilder = Double::for(Builder::class);

        $owner = 'owner-123';

        $deleteBuilder->expects('where')->with('key', 'foo')->returns($deleteBuilder);
        $deleteBuilder->expects('where')->with('owner', $owner)->returns($deleteBuilder);
        $deleteBuilder->expects('delete')->throws(new QueryException(
            'mysql',
            'delete from cache_locks where key = ? and owner = ?',
            ['foo', $owner],
            new PDOException('Serialization failure: 1213 Deadlock', 40001)
        ));

        $connection->expects('transactionLevel')->returns(1);
        $connection->expects('table')->with('cache_locks')->returns($deleteBuilder);

        $lock = new DatabaseLock($connection, 'cache_locks', 'foo', 10, $owner);

        $this->expectException(QueryException::class);
        $this->expectExceptionMessage('Serialization failure: 1213 Deadlock');
        $lock->release();
    }
}
