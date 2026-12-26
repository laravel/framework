<?php

namespace Illuminate\Tests\Database;

use Exception;
use Illuminate\Database\Capsule\Manager as DB;
use Illuminate\Database\DatabaseTransactionsManager;
use Illuminate\Database\SQLiteConnection;
use JMac\Testing\Double;
use JMac\Testing\Integrations\PHPUnit\VerifiesDoubles;
use PDO;
use PDOException;
use PHPUnit\Framework\TestCase;
use Throwable;

final class DatabaseTransactionsTest extends TestCase
{
    use VerifiesDoubles;

    /**
     * Setup the database schema.
     */
    protected function setUp(): void
    {
        $db = new DB;

        $db->addConnection([
            'driver' => 'sqlite',
            'database' => ':memory:',
        ]);

        $db->addConnection([
            'driver' => 'sqlite',
            'database' => ':memory:',
        ], 'second_connection');

        $db->setAsGlobal();

        $this->createSchema();
    }

    protected function createSchema(): void
    {
        foreach (['default', 'second_connection'] as $connection) {
            $this->schema($connection)->create('users', function ($table): void {
                $table->increments('id');
                $table->string('name')->nullable();
                $table->string('value')->nullable();
            });
        }
    }

    /**
     * Tear down the database schema.
     */
    protected function tearDown(): void
    {
        foreach (['default', 'second_connection'] as $connection) {
            $this->schema($connection)->drop('users');
        }
    }

    public function testTransactionIsRecordedAndCommitted()
    {
        $transactionManager = Double::for(new DatabaseTransactionsManager);
        $transactionManager->expects('begin')->with('default', 1);
        $transactionManager->expects('commit')->with('default', 1, 0);

        $this->connection()->setTransactionManager($transactionManager);

        $this->connection()->table('users')->insert([
            'name' => 'zain', 'value' => 1,
        ]);

        $this->connection()->transaction(function (): void {
            $this->connection()->table('users')->where(['name' => 'zain'])->update([
                'value' => 2,
            ]);
        });
    }

    public function testTransactionIsRecordedAndCommittedUsingTheSeparateMethods()
    {
        $transactionManager = Double::for(new DatabaseTransactionsManager);
        $transactionManager->expects('begin')->with('default', 1);
        $transactionManager->expects('commit')->with('default', 1, 0);

        $this->connection()->setTransactionManager($transactionManager);

        $this->connection()->table('users')->insert([
            'name' => 'zain', 'value' => 1,
        ]);

        $this->connection()->beginTransaction();
        $this->connection()->table('users')->where(['name' => 'zain'])->update([
            'value' => 2,
        ]);
        $this->connection()->commit();
    }

    public function testNestedTransactionIsRecordedAndCommitted()
    {
        $transactionManager = Double::for(new DatabaseTransactionsManager);
        $transactionManager->expects('begin')->with('default', 1);
        $transactionManager->expects('begin')->with('default', 2);
        $transactionManager->expects('commit')->with('default', 2, 1);
        $transactionManager->expects('commit')->with('default', 1, 0);

        $this->connection()->setTransactionManager($transactionManager);

        $this->connection()->table('users')->insert([
            'name' => 'zain', 'value' => 1,
        ]);

        $this->connection()->transaction(function (): void {
            $this->connection()->table('users')->where(['name' => 'zain'])->update([
                'value' => 2,
            ]);

            $this->connection()->transaction(function (): void {
                $this->connection()->table('users')->where(['name' => 'zain'])->update([
                    'value' => 2,
                ]);
            });
        });
    }

    public function testNestedTransactionIsRecordeForDifferentConnectionsdAndCommitted()
    {
        $transactionManager = Double::for(new DatabaseTransactionsManager);
        $transactionManager->expects('begin')->with('default', 1);
        $transactionManager->expects('begin')->with('second_connection', 1);
        $transactionManager->expects('begin')->with('second_connection', 2);
        $transactionManager->expects('commit')->with('default', 1, 0);
        $transactionManager->expects('commit')->with('second_connection', 2, 1);
        $transactionManager->expects('commit')->with('second_connection', 1, 0);

        $this->connection()->setTransactionManager($transactionManager);
        $this->connection('second_connection')->setTransactionManager($transactionManager);

        $this->connection()->table('users')->insert([
            'name' => 'zain', 'value' => 1,
        ]);

        $this->connection()->transaction(function (): void {
            $this->connection()->table('users')->where(['name' => 'zain'])->update([
                'value' => 2,
            ]);

            $this->connection('second_connection')->transaction(function (): void {
                $this->connection('second_connection')->table('users')->where(['name' => 'zain'])->update([
                    'value' => 2,
                ]);

                $this->connection('second_connection')->transaction(function (): void {
                    $this->connection('second_connection')->table('users')->where(['name' => 'zain'])->update([
                        'value' => 2,
                    ]);
                });
            });
        });
    }

    public function testTransactionIsRolledBack()
    {
        $transactionManager = Double::for(new DatabaseTransactionsManager);
        $transactionManager->expects('begin')->with('default', 1);
        $transactionManager->expects('rollback')->with('default', 0);
        $transactionManager->expects('commit')->never();

        $this->connection()->setTransactionManager($transactionManager);

        $this->connection()->table('users')->insert([
            'name' => 'zain', 'value' => 1,
        ]);

        try {
            $this->connection()->transaction(function (): never {
                $this->connection()->table('users')->where(['name' => 'zain'])->update([
                    'value' => 2,
                ]);

                throw new Exception;
            });
        } catch (Throwable) {
        }
    }

    public function testFailedCommitRollsBackTheTransactionsManager()
    {
        $manager = new DatabaseTransactionsManager;
        $this->connection()->setTransactionManager($manager);

        $afterCommitRan = false;
        $rolledBack = false;

        try {
            $this->connection()->transaction(function () use (&$afterCommitRan, &$rolledBack): void {
                $this->connection()->afterCommit(function () use (&$afterCommitRan): void {
                    $afterCommitRan = true;
                });

                $this->connection()->afterRollBack(function () use (&$rolledBack): void {
                    $rolledBack = true;
                });

                // Bypass Laravel so commit fails, but keep PDO's transaction state in sync on PHP 8.3.
                $this->connection()->getPdo()->rollBack();
            });

            $this->fail('The failed commit should have thrown.');
        } catch (PDOException) {
        }

        $this->assertSame(0, $this->connection()->transactionLevel());
        $this->assertCount(0, $manager->getPendingTransactions());
        $this->assertFalse($afterCommitRan);
        $this->assertTrue($rolledBack);
    }

    public function testFailedSqliteCommitRollsBackBeforeRunningRollbackCallbacks(): void
    {
        $connection = $this->connection();
        $connection->setTransactionManager(new DatabaseTransactionsManager);
        $activeDuringRollback = null;

        $this->failDeferredCommit(function () use ($connection, &$activeDuringRollback): void {
            $activeDuringRollback = $connection->getPdo()->inTransaction();
        });

        $this->assertSame(0, $connection->transactionLevel());
        $this->assertFalse($activeDuringRollback);
        $this->assertSame(0, $connection->table('posts')->count());
    }

    public function testSqliteConnectionCanStartAnotherTransactionAfterAFailedCommit(): void
    {
        $connection = $this->connection();
        $pdo = $connection->getPdo();

        $this->failDeferredCommit();

        $connection->transaction(function () use ($connection): void {
            $connection->table('users')->insert(['id' => 1]);
        });

        $this->assertSame($pdo, $connection->getPdo());
        $this->assertSame(1, $connection->table('users')->count());
        $this->assertSame(0, $connection->table('posts')->count());
    }

    public function testSqliteRetriesALockedCommitAfterRollingBackTheFirstAttempt(): void
    {
        $path = tempnam(sys_get_temp_dir(), 'sqlite');

        try {
            $pdo = new PDO('sqlite:'.$path);
            $pdo->exec('PRAGMA journal_mode = DELETE');
            $pdo->exec('PRAGMA busy_timeout = 0');
            $pdo->exec('CREATE TABLE attempts (id INTEGER PRIMARY KEY)');

            // A shared read lock allows the insert but prevents the first commit.
            $reader = new PDO('sqlite:'.$path);
            $reader->beginTransaction();
            $reader->query('SELECT COUNT(*) FROM attempts')->fetchColumn();

            $connection = new SQLiteConnection($pdo, config: ['name' => 'sqlite']);
            $connection->setTransactionManager(new DatabaseTransactionsManager);
            $attempt = 0;
            $activeDuringRollback = [];

            $connection->transaction(function () use ($connection, $reader, &$attempt, &$activeDuringRollback): void {
                $connection->table('attempts')->insert(['id' => ++$attempt]);

                $connection->afterRollBack(function () use ($connection, $reader, &$activeDuringRollback): void {
                    $activeDuringRollback[] = $connection->getPdo()->inTransaction();
                    $reader->rollBack();
                });
            }, 2);

            $this->assertSame(2, $attempt);
            $this->assertSame($pdo, $connection->getPdo());
            $this->assertFalse($pdo->inTransaction());
            $this->assertSame(0, $connection->transactionLevel());
            $this->assertSame([2], $connection->table('attempts')->pluck('id')->all());
            $this->assertSame([false], $activeDuringRollback);
        } finally {
            unset($connection, $reader, $pdo);
            unlink($path);
        }
    }

    public function testSqlitePreservesTheCommitExceptionWhenRollbackAlsoFails(): void
    {
        $failure = new PDOException('database is locked');
        $pdo = $this->getMockBuilder(PDO::class)
            ->setConstructorArgs(['sqlite::memory:'])
            ->onlyMethods(['commit', 'rollBack'])
            ->getMock();
        $pdo->expects($this->once())->method('commit')->willThrowException($failure);
        $pdo->expects($this->once())->method('rollBack')->willThrowException(new PDOException('Rollback failed'));

        $connection = new SQLiteConnection($pdo, config: ['name' => 'sqlite']);
        $connection->setTransactionManager($manager = new DatabaseTransactionsManager);
        $rollbacks = 0;

        try {
            $connection->transaction(function () use ($connection, &$rollbacks): void {
                $connection->afterRollBack(function () use (&$rollbacks): void {
                    $rollbacks++;
                });
            }, 2);

            $this->fail('The failed commit should have thrown.');
        } catch (PDOException $e) {
            $this->assertSame($failure, $e);
        }

        $this->assertNull($connection->getRawPdo());
        $this->assertSame(0, $connection->transactionLevel());
        $this->assertCount(0, $manager->getPendingTransactions());
        $this->assertSame(1, $rollbacks);
    }

    private function failDeferredCommit(?callable $onRollback = null): void
    {
        $connection = $this->connection();
        $connection->statement('PRAGMA foreign_keys = ON');
        $connection->statement('CREATE TABLE posts (user_id INTEGER REFERENCES users(id) DEFERRABLE INITIALLY DEFERRED)');

        $inserted = false;

        try {
            $connection->transaction(function () use ($connection, $onRollback, &$inserted): void {
                $inserted = $connection->table('posts')->insert(['user_id' => 1]);

                if ($onRollback !== null) {
                    $connection->afterRollBack($onRollback);
                }
            });

            $this->fail('The deferred foreign key should have rejected the commit.');
        } catch (PDOException $e) {
            $this->assertTrue($inserted);
            $this->assertSame('23000', $e->getCode());
        }
    }

    public function testTransactionIsRolledBackUsingSeparateMethods()
    {
        $transactionManager = Double::for(new DatabaseTransactionsManager);
        $transactionManager->expects('begin')->with('default', 1);
        $transactionManager->expects('rollback')->with('default', 0);
        $transactionManager->expects('commit')->never();

        $this->connection()->setTransactionManager($transactionManager);

        $this->connection()->table('users')->insert([
            'name' => 'zain', 'value' => 1,
        ]);

        $this->connection()->beginTransaction();

        $this->connection()->table('users')->where(['name' => 'zain'])->update([
            'value' => 2,
        ]);

        $this->connection()->rollBack();
    }

    public function testNestedTransactionsAreRolledBack()
    {
        $transactionManager = Double::for(new DatabaseTransactionsManager);
        $transactionManager->expects('begin')->with('default', 1);
        $transactionManager->expects('begin')->with('default', 2);
        $transactionManager->expects('rollback')->with('default', 1);
        $transactionManager->expects('rollback')->with('default', 0);
        $transactionManager->expects('commit')->never();

        $this->connection()->setTransactionManager($transactionManager);

        $this->connection()->table('users')->insert([
            'name' => 'zain', 'value' => 1,
        ]);

        try {
            $this->connection()->transaction(function (): void {
                $this->connection()->table('users')->where(['name' => 'zain'])->update([
                    'value' => 2,
                ]);

                $this->connection()->transaction(function (): never {
                    $this->connection()->table('users')->where(['name' => 'zain'])->update([
                        'value' => 2,
                    ]);

                    throw new Exception;
                });
            });
        } catch (Throwable) {
        }
    }

    /**
     * Get a schema builder instance.
     *
     * @return \Illuminate\Database\Schema\Builder
     */
    protected function schema($connection = 'default')
    {
        return $this->connection($connection)->getSchemaBuilder();
    }

    public function connection($name = 'default')
    {
        return DB::connection($name);
    }
}
