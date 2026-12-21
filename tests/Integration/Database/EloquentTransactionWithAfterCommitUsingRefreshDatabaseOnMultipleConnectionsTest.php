<?php

namespace Illuminate\Tests\Integration\Database;

use Illuminate\Support\Facades\DB;
use Orchestra\Testbench\Attributes\WithConfig;

use function Orchestra\Testbench\artisan;

#[WithConfig('database.connections.second', ['driver' => 'sqlite', 'database' => ':memory:', 'foreign_key_constraints' => false])]
final class EloquentTransactionWithAfterCommitUsingRefreshDatabaseOnMultipleConnectionsTest extends EloquentTransactionWithAfterCommitUsingRefreshDatabaseTest
{
    /** {@inheritDoc} */
    protected function connectionsToTransact(): array
    {
        return [null, 'second'];
    }

    /** {@inheritDoc} */
    protected function afterRefreshingDatabase(): void
    {
        artisan($this, 'migrate', ['--database' => 'second']);
    }

    public function testAfterCommitCallbacksAreCalledCorrectlyWhenNoAppTransaction(): void
    {
        $called = false;

        DB::afterCommit(function () use (&$called): void {
            $called = true;
        });

        $this->assertTrue($called);
    }

    public function testAfterCommitCallbacksAreCalledWithWrappingTransactionsCorrectly(): void
    {
        $calls = [];

        DB::transaction(function () use (&$calls): void {
            DB::afterCommit(function () use (&$calls): void {
                $calls[] = 'first transaction callback';
            });

            DB::connection('second')->transaction(function () use (&$calls): void {
                DB::connection('second')->afterCommit(function () use (&$calls): void {
                    $calls[] = 'second transaction callback';
                });
            });
        });

        $this->assertEquals([
            'second transaction callback',
            'first transaction callback',
        ], $calls);
    }
}
