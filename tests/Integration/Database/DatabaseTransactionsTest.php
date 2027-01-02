<?php

namespace Illuminate\Tests\Integration\Database;

use Illuminate\Support\Facades\DB;
use Orchestra\Testbench\Attributes\RequiresDatabase;

final class DatabaseTransactionsTest extends DatabaseTestCase
{
    protected function defineEnvironment($app): void
    {
        parent::defineEnvironment($app);

        $app['config']->set([
            'database.connections.second_connection' => [
                'driver' => 'sqlite',
                'database' => ':memory:',
            ],
        ]);
    }

    public function testTransactionCallbacks(): void
    {
        [$firstObject, $secondObject, $thirdObject] = [
            new TestObjectForTransactions(),
            new TestObjectForTransactions(),
            new TestObjectForTransactions(),
        ];

        DB::transaction(function () use ($secondObject, $firstObject): void {
            DB::afterCommit(fn () => $firstObject->handle());

            DB::transaction(function () use ($secondObject): void {
                DB::afterCommit(fn () => $secondObject->handle());
            });
        });

        $this->assertTrue($firstObject->ran);
        $this->assertTrue($secondObject->ran);
        $this->assertEquals(1, $firstObject->runs);
        $this->assertEquals(1, $secondObject->runs);
        $this->assertFalse($thirdObject->ran);
    }

    public function testTransactionCallbacksDoNotInterfereWithOneAnother(): void
    {
        [$firstObject, $secondObject, $thirdObject] = [
            new TestObjectForTransactions(),
            new TestObjectForTransactions(),
            new TestObjectForTransactions(),
        ];

        // The problem here is that we're initiating a base transaction, and then two nested transactions.
        // Although these two nested transactions are not the same, they share the same level (2).
        // Since they are not the same, the latter one failing should not affect the first one.
        DB::transaction(function () use ($thirdObject, $secondObject, $firstObject): void { // Adds a transaction @ level 1
            DB::transaction(function () use ($firstObject): void { // Adds a transaction @ level 2
                DB::afterCommit(fn () => $firstObject->handle()); // Adds a callback to be executed after transaction level 2 is committed
            });

            DB::afterCommit(fn () => $secondObject->handle()); // Adds a callback to be executed after transaction 1 @ lvl 1

            try {
                DB::transaction(function () use ($thirdObject): never { // Adds a transaction 3 @ level 2
                    DB::afterCommit(fn () => $thirdObject->handle());
                    throw new \Exception(); // This should only affect callback 3, not 1, even though both share the same transaction level.
                });
            } catch (\Exception) {
            }
        });

        $this->assertTrue($firstObject->ran);
        $this->assertTrue($secondObject->ran);
        $this->assertEquals(1, $firstObject->runs);
        $this->assertEquals(1, $secondObject->runs);
        $this->assertFalse($thirdObject->ran);
    }

    public function testTransactionsDoNotAffectDifferentConnections(): void
    {
        [$firstObject, $secondObject, $thirdObject] = [
            new TestObjectForTransactions(),
            new TestObjectForTransactions(),
            new TestObjectForTransactions(),
        ];

        DB::transaction(function () use ($secondObject, $firstObject, $thirdObject): void {
            DB::transaction(function () use ($secondObject): void {
                DB::afterCommit(fn () => $secondObject->handle());
            });

            DB::afterCommit(fn () => $firstObject->handle());

            try {
                DB::connection('second_connection')->transaction(function () use ($thirdObject): never {
                    DB::afterCommit(fn () => $thirdObject->handle());

                    throw new \Exception;
                });
            } catch (\Exception) {
                //
            }
        });

        $this->assertTrue($firstObject->ran);
        $this->assertTrue($secondObject->ran);
        $this->assertFalse($thirdObject->ran);
    }

    public function testAfterRollbackCallbacksAreExecuted(): void
    {
        $afterCommitRan = false;
        $afterRollbackRan = false;

        try {
            DB::transaction(function () use (&$afterCommitRan, &$afterRollbackRan): never {
                DB::afterCommit(function () use (&$afterCommitRan): void {
                    $afterCommitRan = true;
                });

                DB::afterRollBack(function () use (&$afterRollbackRan): void {
                    $afterRollbackRan = true;
                });

                throw new \RuntimeException('rollback');
            });
        } catch (\RuntimeException) {
            // Ignore the expected rollback exception.
        }

        $this->assertFalse($afterCommitRan);
        $this->assertTrue($afterRollbackRan);
    }

    #[RequiresDatabase(['mysql', 'mariadb'])]
    public function testOriginalExceptionIsThrownWhenTheServerAlreadyRolledBackTheTransaction(): void
    {
        try {
            DB::transaction(function (): void {
                DB::beginTransaction();

                try {
                    // A deadlock ends the transaction on the server without the connection knowing.
                    DB::getPdo()->exec('ROLLBACK');

                    throw new \RuntimeException('deadlock');
                } catch (\RuntimeException $e) {
                    DB::rollBack();

                    throw $e;
                }
            });

            $this->fail('The original exception was not thrown.');
        } catch (\RuntimeException $e) {
            $this->assertSame('deadlock', $e->getMessage());
        }

        $this->assertSame(0, DB::transactionLevel());
    }

    #[RequiresDatabase(['mysql', 'mariadb'])]
    public function testEntireTransactionIsRolledBackWhenTheSavepointDoesNotExist(): void
    {
        DB::beginTransaction();
        DB::beginTransaction();

        DB::getPdo()->exec('RELEASE SAVEPOINT trans2');

        DB::rollBack();

        $this->assertSame(1, DB::transactionLevel());
        $this->assertFalse(DB::getPdo()->inTransaction());
    }
}

class TestObjectForTransactions
{
    public $ran = false;

    public $runs = 0;

    public function handle(): void
    {
        $this->ran = true;
        $this->runs++;
    }
}
