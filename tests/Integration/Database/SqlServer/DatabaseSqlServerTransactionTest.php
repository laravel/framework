<?php

namespace Illuminate\Tests\Integration\Database\SqlServer;

use Illuminate\Database\QueryException;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use PHPUnit\Framework\Attributes\RequiresPhpExtension;

#[RequiresPhpExtension('pdo_sqlsrv')]
class DatabaseSqlServerTransactionTest extends SqlServerTestCase
{
    protected function afterRefreshingDatabase(): void
    {
        Schema::create('savepoint_test_rows', function (Blueprint $table) {
            $table->integer('id')->primary();
            $table->string('value');
        });
    }

    protected function destroyDatabaseMigrations(): void
    {
        Schema::dropIfExists('savepoint_test_rows');
    }

    public function testMissingSavepointPreservesOriginalErrorAndAllowsTheNextTransactionToCommit()
    {
        $connection = DB::connection();
        $table = $connection->table('savepoint_test_rows');
        $table->insert(['id' => 1, 'value' => 'original']);

        try {
            try {
                $connection->transaction(fn () => $connection->transaction(fn () => $table->upsert([
                    ['id' => 1, 'value' => 'first'],
                    ['id' => 1, 'value' => 'second'],
                ], ['id'], ['value'])));

                $this->fail('Expected SQL Server to reject the duplicate MERGE source rows.');
            } catch (QueryException $e) {
                $this->assertSame(8672, (int) $e->errorInfo[1]);
            }

            $this->assertSame(0, $connection->transactionLevel());
            $this->assertFalse($connection->getPdo()->inTransaction());

            $connection->transaction(fn () => $table->insert(['id' => 2, 'value' => 'committed']));

            $observer = $this->app['db.factory']->make($connection->getConfig());

            try {
                $observer->statement('SET LOCK_TIMEOUT 1000');

                $this->assertSame('committed', $observer->table('savepoint_test_rows')->where('id', 2)->value('value'));
            } finally {
                $observer->disconnect();
            }
        } finally {
            DB::purge($connection->getName());
        }
    }

    public function testOrdinaryStatementFailureStillOnlyRollsBackToTheSavepoint()
    {
        $connection = DB::connection();
        $table = $connection->table('savepoint_test_rows');

        $connection->transaction(function () use ($connection, $table) {
            $table->insert(['id' => 1, 'value' => 'outer']);

            try {
                $connection->transaction(fn () => $table->insert(['id' => 1, 'value' => 'duplicate']));

                $this->fail('Expected the duplicate insert to fail.');
            } catch (UniqueConstraintViolationException) {
                $this->assertSame(1, $connection->transactionLevel());
            }

            $table->insert(['id' => 2, 'value' => 'after savepoint']);
        });

        $this->assertSame(['outer', 'after savepoint'], $table->orderBy('id')->pluck('value')->all());
    }
}
