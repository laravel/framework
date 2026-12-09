<?php

namespace Illuminate\Tests\Database;

use DateTime;
use ErrorException;
use Exception;
use Illuminate\Database\Connection;
use Illuminate\Database\DatabaseTransactionsManager;
use Illuminate\Database\DeadlockException;
use Illuminate\Database\Events\QueryExecuted;
use Illuminate\Database\Events\TransactionBeginning;
use Illuminate\Database\Events\TransactionCommitted;
use Illuminate\Database\Events\TransactionCommitting;
use Illuminate\Database\Events\TransactionRolledBack;
use Illuminate\Database\MultipleColumnsSelectedException;
use Illuminate\Database\MySqlConnection;
use Illuminate\Database\Query\Grammars\Grammar;
use Illuminate\Database\Query\Processors\Processor;
use Illuminate\Database\QueryException;
use Illuminate\Database\Schema\Builder;
use Illuminate\Events\Dispatcher;
use Illuminate\Support\Testing\Fakes\EventFake;
use JMac\Testing\Double;
use JMac\Testing\Integrations\PHPUnit\VerifiesDoubles;
use PDO;
use PDOException;
use PDOStatement;
use PHPUnit\Framework\Attributes\AllowMockObjectsWithoutExpectations;
use PHPUnit\Framework\TestCase;
use ReflectionClass;

class DatabaseConnectionTest extends TestCase
{
    use VerifiesDoubles;

    public function testSettingDefaultCallsGetDefaultGrammar(): void
    {
        $connection = $this->getMockConnection();
        $mock = new Grammar($connection);
        $connection->expects($this->once())->method('getDefaultQueryGrammar')->willReturn($mock);
        $connection->useDefaultQueryGrammar();
        $this->assertEquals($mock, $connection->getQueryGrammar());
    }

    public function testSettingDefaultCallsGetDefaultPostProcessor(): void
    {
        $connection = $this->getMockConnection();
        $mock = new Processor;
        $connection->expects($this->once())->method('getDefaultPostProcessor')->willReturn($mock);
        $connection->useDefaultPostProcessor();
        $this->assertEquals($mock, $connection->getPostProcessor());
    }

    public function testSelectOneCallsSelectAndReturnsSingleResult(): void
    {
        $connection = $this->getMockConnection(['select']);
        $connection->expects($this->once())->method('select')->with('foo', ['bar' => 'baz'])->willReturn(['foo']);
        $this->assertSame('foo', $connection->selectOne('foo', ['bar' => 'baz']));
    }

    public function testScalarCallsSelectOneAndReturnsSingleResult(): void
    {
        $connection = $this->getMockConnection(['selectOne']);
        $connection->expects($this->once())->method('selectOne')->with('select count(*) from tbl')->willReturn((object) ['count(*)' => 5]);
        $this->assertSame(5, $connection->scalar('select count(*) from tbl'));
    }

    public function testScalarThrowsExceptionIfMultipleColumnsAreSelected(): void
    {
        $connection = $this->getMockConnection(['selectOne']);
        $connection->expects($this->once())->method('selectOne')->with('select a, b from tbl')->willReturn((object) ['a' => 'a', 'b' => 'b']);
        $this->expectException(MultipleColumnsSelectedException::class);
        $connection->scalar('select a, b from tbl');
    }

    public function testScalarReturnsNullIfUnderlyingSelectReturnsNoRows(): void
    {
        $connection = $this->getMockConnection(['selectOne']);
        $connection->expects($this->once())->method('selectOne')->with('select foo from tbl where 0=1')->willReturn(null);
        $this->assertNull($connection->scalar('select foo from tbl where 0=1'));
    }

    public function testSelectProperlyCallsPDO(): void
    {
        $pdo = $this->getMockBuilder(DatabaseConnectionTestMockPDO::class)->onlyMethods(['prepare'])->getMock();
        $writePdo = $this->getMockBuilder(DatabaseConnectionTestMockPDO::class)->onlyMethods(['prepare'])->getMock();
        $writePdo->expects($this->never())->method('prepare');
        $statement = $this->getMockBuilder('PDOStatement')
            ->onlyMethods(['setFetchMode', 'execute', 'fetchAll', 'bindValue'])
            ->getMock();
        $statement->expects($this->once())->method('setFetchMode');
        $statement->expects($this->once())->method('bindValue')->with('foo', 'bar', 2);
        $statement->expects($this->once())->method('execute');
        $statement->expects($this->once())->method('fetchAll')->willReturn(['boom']);
        $pdo->expects($this->once())->method('prepare')->with('foo')->willReturn($statement);
        $mock = $this->getMockConnection(['prepareBindings'], $writePdo);
        $mock->setReadPdo($pdo);
        $mock->expects($this->once())->method('prepareBindings')->with(['foo' => 'bar'])->willReturn(['foo' => 'bar']);
        $results = $mock->select('foo', ['foo' => 'bar']);
        $this->assertEquals(['boom'], $results);
        $log = $mock->getQueryLog();
        $this->assertSame('foo', $log[0]['query']);
        $this->assertEquals(['foo' => 'bar'], $log[0]['bindings']);
        $this->assertIsNumeric($log[0]['time']);
    }

    public function testSelectResultsetsReturnsMultipleRowset(): void
    {
        $pdo = $this->getMockBuilder(DatabaseConnectionTestMockPDO::class)->onlyMethods(['prepare'])->getMock();
        $writePdo = $this->getMockBuilder(DatabaseConnectionTestMockPDO::class)->onlyMethods(['prepare'])->getMock();
        $writePdo->expects($this->never())->method('prepare');
        $statement = $this->getMockBuilder('PDOStatement')
            ->onlyMethods(['setFetchMode', 'execute', 'fetchAll', 'bindValue', 'nextRowset'])
            ->getMock();
        $statement->expects($this->once())->method('setFetchMode');
        $statement->expects($this->once())->method('bindValue')->with(1, 'foo', 2);
        $statement->expects($this->once())->method('execute');
        $statement->expects($this->atLeastOnce())->method('fetchAll')->willReturn(['boom']);
        $statement->expects($this->atLeastOnce())->method('nextRowset')->willReturnCallback(function (): bool {
            static $i = 1;

            return ++$i <= 2;
        });
        $pdo->expects($this->once())->method('prepare')->with('CALL a_procedure(?)')->willReturn($statement);
        $mock = $this->getMockConnection(['prepareBindings'], $writePdo);
        $mock->setReadPdo($pdo);
        $mock->expects($this->once())->method('prepareBindings')->with(['foo'])->willReturn(['foo']);
        $results = $mock->selectResultsets('CALL a_procedure(?)', ['foo']);
        $this->assertEquals([['boom'], ['boom']], $results);
        $log = $mock->getQueryLog();
        $this->assertSame('CALL a_procedure(?)', $log[0]['query']);
        $this->assertEquals(['foo'], $log[0]['bindings']);
        $this->assertIsNumeric($log[0]['time']);
    }

    public function testInsertCallsTheStatementMethod(): void
    {
        $connection = $this->getMockConnection(['statement']);
        $connection->expects($this->once())->method('statement')->with('foo', ['bar'])->willReturn('baz');
        $results = $connection->insert('foo', ['bar']);
        $this->assertSame('baz', $results);
    }

    public function testUpdateCallsTheAffectingStatementMethod(): void
    {
        $connection = $this->getMockConnection(['affectingStatement']);
        $connection->expects($this->once())->method('affectingStatement')->with('foo', ['bar'])->willReturn('baz');
        $results = $connection->update('foo', ['bar']);
        $this->assertSame('baz', $results);
    }

    public function testDeleteCallsTheAffectingStatementMethod(): void
    {
        $connection = $this->getMockConnection(['affectingStatement']);
        $connection->expects($this->once())->method('affectingStatement')->with('foo', ['bar'])->willReturn(true);
        $results = $connection->delete('foo', ['bar']);
        $this->assertTrue($results);
    }

    public function testStatementProperlyCallsPDO(): void
    {
        $pdo = $this->getMockBuilder(DatabaseConnectionTestMockPDO::class)->onlyMethods(['prepare'])->getMock();
        $statement = $this->getMockBuilder('PDOStatement')->onlyMethods(['execute', 'bindValue'])->getMock();
        $statement->expects($this->once())->method('bindValue')->with(1, 'bar', 2);
        $statement->expects($this->once())->method('execute')->willReturn(true);
        $pdo->expects($this->once())->method('prepare')->with('foo')->willReturn($statement);
        $mock = $this->getMockConnection(['prepareBindings'], $pdo);
        $mock->expects($this->once())->method('prepareBindings')->with(['bar'])->willReturn(['bar']);
        $results = $mock->statement('foo', ['bar']);
        $this->assertTrue($results);
        $log = $mock->getQueryLog();
        $this->assertSame('foo', $log[0]['query']);
        $this->assertEquals(['bar'], $log[0]['bindings']);
        $this->assertIsNumeric($log[0]['time']);
    }

    public function testAffectingStatementProperlyCallsPDO(): void
    {
        $pdo = $this->getMockBuilder(DatabaseConnectionTestMockPDO::class)->onlyMethods(['prepare'])->getMock();
        $statement = $this->getMockBuilder('PDOStatement')->onlyMethods(['execute', 'rowCount', 'bindValue'])->getMock();
        $statement->expects($this->once())->method('bindValue')->with('foo', 'bar', 2);
        $statement->expects($this->once())->method('execute');
        $statement->expects($this->once())->method('rowCount')->willReturn(42);
        $pdo->expects($this->once())->method('prepare')->with('foo')->willReturn($statement);
        $mock = $this->getMockConnection(['prepareBindings'], $pdo);
        $mock->expects($this->once())->method('prepareBindings')->with(['foo' => 'bar'])->willReturn(['foo' => 'bar']);
        $results = $mock->update('foo', ['foo' => 'bar']);
        $this->assertSame(42, $results);
        $log = $mock->getQueryLog();
        $this->assertSame('foo', $log[0]['query']);
        $this->assertEquals(['foo' => 'bar'], $log[0]['bindings']);
        $this->assertIsNumeric($log[0]['time']);
    }

    #[AllowMockObjectsWithoutExpectations]
    public function testTransactionLevelNotIncrementedOnTransactionException(): void
    {
        $pdo = $this->createMock(DatabaseConnectionTestMockPDO::class);
        $pdo->expects($this->once())->method('beginTransaction')->willThrowException(new Exception);
        $connection = $this->getMockConnection([], $pdo);
        try {
            $connection->beginTransaction();
        } catch (Exception) {
            $this->assertEquals(0, $connection->transactionLevel());
        }
    }

    #[AllowMockObjectsWithoutExpectations]
    public function testBeginTransactionMethodRetriesOnFailure(): void
    {
        $pdo = $this->createMock(DatabaseConnectionTestMockPDO::class);
        $pdo->method('beginTransaction')
            ->willReturnOnConsecutiveCalls($this->throwException(new ErrorException('server has gone away')), true);
        $connection = $this->getMockConnection(['reconnect'], $pdo);
        $connection->expects($this->once())->method('reconnect');
        $connection->beginTransaction();
        $this->assertEquals(1, $connection->transactionLevel());
    }

    #[AllowMockObjectsWithoutExpectations]
    public function testBeginTransactionMethodReconnectsMissingConnection(): void
    {
        $connection = $this->getMockConnection();
        $connection->setReconnector(function ($connection): void {
            $pdo = $this->createMock(DatabaseConnectionTestMockPDO::class);
            $connection->setPdo($pdo);
        });
        $connection->disconnect();
        $connection->beginTransaction();
        $this->assertEquals(1, $connection->transactionLevel());
    }

    #[AllowMockObjectsWithoutExpectations]
    public function testConnectionIsReestablishedAfterTheConnectionIsLostDuringRollBack(): void
    {
        $pdo = $this->createMock(DatabaseConnectionTestMockPDO::class);
        $pdo->method('inTransaction')->willReturn(true);
        $pdo->expects($this->once())->method('beginTransaction');
        $pdo->expects($this->once())->method('rollBack')->willThrowException(new PDOException('server has gone away'));

        $newPdo = $this->createMock(DatabaseConnectionTestMockPDO::class);
        $newPdo->expects($this->once())->method('beginTransaction');

        $connection = $this->getMockConnection([], $pdo);
        $connection->setReconnector(fn ($connection) => $connection->setPdo($newPdo));

        $connection->beginTransaction();

        try {
            $connection->rollBack();

            $this->fail('A PDOException was not thrown.');
        } catch (PDOException) {
            $this->assertSame(0, $connection->transactionLevel());
        }

        $connection->beginTransaction();

        $this->assertSame(1, $connection->transactionLevel());
        $this->assertSame($newPdo, $connection->getPdo());
    }

    #[AllowMockObjectsWithoutExpectations]
    public function testNestedTransactionIsRolledBackToItsSavepointOnConcurrencyError(): void
    {
        $pdo = $this->createMock(DatabaseConnectionTestMockPDO::class);
        $pdo->expects($this->once())->method('beginTransaction');
        $pdo->expects($this->exactly(2))->method('exec')->willReturnCallback(function ($sql): int {
            static $calls = [];
            $calls[] = $sql;
            $this->assertSame(['SAVEPOINT trans2', 'ROLLBACK TO SAVEPOINT trans2'][count($calls) - 1], $sql);

            return 0;
        });

        $connection = $this->getMockConnection([], $pdo);
        $connection->setQueryGrammar(new Grammar($connection));
        $connection->beginTransaction();

        try {
            $connection->transaction(function () {
                throw new QueryException('conn', '', [], new Exception('Lock wait timeout exceeded; try restarting transaction'));
            });

            $this->fail('A DeadlockException was not thrown.');
        } catch (DeadlockException) {
            $this->assertSame(1, $connection->transactionLevel());
        }
    }

    public function testBeginTransactionMethodNeverRetriesIfWithinTransaction(): void
    {
        $pdo = $this->createMock(DatabaseConnectionTestMockPDO::class);
        $pdo->expects($this->once())->method('beginTransaction');
        $pdo->expects($this->once())->method('exec')->willThrowException(new Exception);
        $connection = $this->getMockConnection(['reconnect'], $pdo);
        $queryGrammar = $this->createMock(Grammar::class);
        $queryGrammar->expects($this->once())->method('compileSavepoint')->willReturn('trans1');
        $queryGrammar->expects($this->once())->method('supportsSavepoints')->willReturn(true);
        $connection->setQueryGrammar($queryGrammar);
        $connection->expects($this->never())->method('reconnect');
        $connection->beginTransaction();
        $this->assertEquals(1, $connection->transactionLevel());
        try {
            $connection->beginTransaction();
        } catch (Exception) {
            $this->assertEquals(1, $connection->transactionLevel());
        }
    }

    #[AllowMockObjectsWithoutExpectations]
    public function testSwapPDOWithOpenTransactionResetsTransactionLevel(): void
    {
        $pdo = $this->createMock(DatabaseConnectionTestMockPDO::class);
        $pdo->expects($this->once())->method('beginTransaction')->willReturn(true);
        $connection = $this->getMockConnection([], $pdo);
        $connection->beginTransaction();
        $connection->disconnect();
        $this->assertEquals(0, $connection->transactionLevel());
    }

    #[AllowMockObjectsWithoutExpectations]
    public function testDisconnectClearsTransactionManagerState(): void
    {
        $connection = $this->getMockConnection(['getName']);
        $connection->method('getName')->willReturn('default');
        $manager = new DatabaseTransactionsManager;
        $connection->setTransactionManager($manager);

        $manager->begin('default', 1);
        $manager->begin('default', 2);
        $manager->stageTransactions('default', 2);

        $this->assertCount(1, $manager->getCommittedTransactions());
        $this->assertCount(1, $manager->getPendingTransactions());

        $connection->disconnect();

        $this->assertCount(0, $manager->getCommittedTransactions());
        $this->assertCount(0, $manager->getPendingTransactions());
    }

    #[AllowMockObjectsWithoutExpectations]
    public function testBeganTransactionFiresEventsIfSet(): void
    {
        $pdo = $this->createStub(DatabaseConnectionTestMockPDO::class);
        $connection = $this->getMockConnection(['getName'], $pdo);
        $connection->method('getName')->willReturn('name');
        $events = new EventFake(new Dispatcher);
        $connection->setEventDispatcher($events);
        $connection->beginTransaction();
        $events->assertDispatched(TransactionBeginning::class);
    }

    #[AllowMockObjectsWithoutExpectations]
    public function testCommittedFiresEventsIfSet(): void
    {
        $pdo = $this->createStub(DatabaseConnectionTestMockPDO::class);
        $connection = $this->getMockConnection(['getName'], $pdo);
        $connection->method('getName')->willReturn('name');
        $events = new EventFake(new Dispatcher);
        $connection->setEventDispatcher($events);
        $connection->commit();
        $events->assertDispatched(TransactionCommitted::class);
    }

    #[AllowMockObjectsWithoutExpectations]
    public function testCommittingFiresEventsIfSet(): void
    {
        $pdo = $this->createStub(DatabaseConnectionTestMockPDO::class);
        $connection = $this->getMockConnection(['getName', 'transactionLevel'], $pdo);
        $connection->method('getName')->willReturn('name');
        $connection->method('transactionLevel')->willReturn(1);
        $events = new EventFake(new Dispatcher);
        $connection->setEventDispatcher($events);
        $connection->commit();
        $events->assertDispatched(TransactionCommitting::class);
        $events->assertDispatched(TransactionCommitted::class);
    }

    #[AllowMockObjectsWithoutExpectations]
    public function testRollBackedFiresEventsIfSet(): void
    {
        $pdo = $this->createStub(DatabaseConnectionTestMockPDO::class);
        $connection = $this->getMockConnection(['getName'], $pdo);
        $connection->method('getName')->willReturn('name');
        $connection->beginTransaction();
        $events = new EventFake(new Dispatcher);
        $connection->setEventDispatcher($events);
        $connection->rollBack();
        $events->assertDispatched(TransactionRolledBack::class);
    }

    #[AllowMockObjectsWithoutExpectations]
    public function testRedundantRollBackFiresNoEvent(): void
    {
        $pdo = $this->createStub(DatabaseConnectionTestMockPDO::class);
        $connection = $this->getMockConnection(['getName'], $pdo);
        $connection->method('getName')->willReturn('name');
        $events = new EventFake(new Dispatcher);
        $connection->setEventDispatcher($events);
        $connection->rollBack();
        $events->assertNothingDispatched();
    }

    #[AllowMockObjectsWithoutExpectations]
    public function testWhenTransactionRunsLongerThan(): void
    {
        $pdo = $this->createStub(DatabaseConnectionTestMockPDO::class);
        $connection = $this->getMockConnection([], $pdo);
        $connection->setQueryGrammar(new Grammar($connection));
        $connection->setEventDispatcher(new Dispatcher);
        $called = 0;
        $connection->whenTransactionRunsLongerThan(10, function () use (&$called): void {
            $called++;
        });

        $connection->transaction(fn () => null);
        $this->assertSame(0, $called);

        $connection->transaction(function ($connection): void {
            $connection->transaction(fn () => usleep(20000));
        });
        $this->assertSame(1, $called);
    }

    #[AllowMockObjectsWithoutExpectations]
    public function testTransactionMethodRunsSuccessfully(): void
    {
        $pdo = $this->getMockBuilder(DatabaseConnectionTestMockPDO::class)->onlyMethods(['beginTransaction', 'commit'])->getMock();
        $mock = $this->getMockConnection([], $pdo);
        $pdo->expects($this->once())->method('beginTransaction');
        $pdo->expects($this->once())->method('commit');
        $result = $mock->transaction(function ($db) {
            return $db;
        });
        $this->assertEquals($mock, $result);
    }

    #[AllowMockObjectsWithoutExpectations]
    public function testTransactionRetriesOnCommitDeadlockWhenPDOHasActiveTransaction(): void
    {
        $pdo = $this->getMockBuilder(DatabaseConnectionTestMockPDO::class)->onlyMethods(['inTransaction', 'beginTransaction', 'commit', 'rollBack'])->getMock();
        $mock = $this->getMockConnection([], $pdo);

        $pdo->expects($this->exactly(2))->method('beginTransaction');
        $pdo->expects($this->exactly(2))->method('commit')->willReturnOnConsecutiveCalls(
            $this->throwException(new DatabaseConnectionTestMockPDOException('Serialization failure', '40001')),
            true,
        );
        $pdo->method('inTransaction')->willReturn(true);
        $pdo->expects($this->once())->method('rollBack');

        $result = $mock->transaction(function (): string {
            return 'success';
        }, 2);

        $this->assertSame('success', $result);
    }

    #[AllowMockObjectsWithoutExpectations]
    public function testTransactionRetriesOnSerializationFailure(): void
    {
        $this->expectException(PDOException::class);
        $this->expectExceptionMessage('Serialization failure');

        $pdo = $this->getMockBuilder(DatabaseConnectionTestMockPDO::class)->onlyMethods(['inTransaction', 'beginTransaction', 'commit', 'rollBack'])->getMock();
        $mock = $this->getMockConnection([], $pdo);
        $pdo->expects($this->exactly(3))->method('commit')->willThrowException(new DatabaseConnectionTestMockPDOException('Serialization failure', '40001'));
        $pdo->expects($this->exactly(3))->method('beginTransaction');
        $pdo->method('inTransaction')->willReturn(true);
        $pdo->expects($this->exactly(2))->method('rollBack');
        $mock->transaction(function (): void {
        }, 3);
    }

    #[AllowMockObjectsWithoutExpectations]
    public function testTransactionMethodRetriesOnDeadlock(): void
    {
        $this->expectException(QueryException::class);
        $this->expectExceptionMessage('Deadlock found when trying to get lock (Connection: conn, SQL: )');

        $pdo = $this->getMockBuilder(DatabaseConnectionTestMockPDO::class)->onlyMethods(['inTransaction', 'beginTransaction', 'commit', 'rollBack'])->getMock();
        $mock = $this->getMockConnection([], $pdo);
        $pdo->method('inTransaction')->willReturn(true);
        $pdo->expects($this->exactly(3))->method('beginTransaction');
        $pdo->expects($this->exactly(3))->method('rollBack');
        $pdo->expects($this->never())->method('commit');
        $mock->transaction(function () {
            throw new QueryException('conn', '', [], new Exception('Deadlock found when trying to get lock'));
        }, 3);
    }

    #[AllowMockObjectsWithoutExpectations]
    public function testTransactionMethodRollsbackAndThrows(): void
    {
        $pdo = $this->getMockBuilder(DatabaseConnectionTestMockPDO::class)->onlyMethods(['inTransaction', 'beginTransaction', 'commit', 'rollBack'])->getMock();
        $mock = $this->getMockConnection([], $pdo);
        // $pdo->expects($this->once())->method('inTransaction');
        $pdo->method('inTransaction')->willReturn(true);
        $pdo->expects($this->once())->method('beginTransaction');
        $pdo->expects($this->once())->method('rollBack');
        $pdo->expects($this->never())->method('commit');
        try {
            $mock->transaction(function () {
                throw new Exception('foo');
            });
        } catch (Exception $e) {
            $this->assertSame('foo', $e->getMessage());
        }
    }

    #[AllowMockObjectsWithoutExpectations]
    public function testLostConnectionDuringCommitDiscardsPdoSoTheNextTransactionReconnects(): void
    {
        $deadPdo = $this->getMockBuilder(DatabaseConnectionTestMockPDO::class)->onlyMethods(['inTransaction', 'beginTransaction', 'commit'])->getMock();
        $deadPdo->method('inTransaction')->willReturn(true);
        $deadPdo->expects($this->once())->method('beginTransaction');
        $deadPdo->expects($this->once())->method('commit')->willThrowException(new PDOException('SQLSTATE[08006] [7] no connection to the server'));

        $freshPdo = $this->getMockBuilder(DatabaseConnectionTestMockPDO::class)->onlyMethods(['beginTransaction', 'commit'])->getMock();
        $freshPdo->expects($this->once())->method('beginTransaction');
        $freshPdo->expects($this->once())->method('commit');

        $connection = $this->getMockConnection([], $deadPdo);
        $connection->setReconnector(fn ($connection) => $connection->setPdo($freshPdo));

        try {
            $connection->transaction(fn (): string => 'first');

            $this->fail('The lost connection exception was not rethrown.');
        } catch (PDOException $e) {
            $this->assertSame('SQLSTATE[08006] [7] no connection to the server', $e->getMessage());
        }

        $this->assertSame(0, $connection->transactionLevel());
        $this->assertNull($connection->getRawPdo());

        $this->assertSame('second', $connection->transaction(fn (): string => 'second'));
    }

    public function testOnLostConnectionPDOIsNotSwappedWithinATransaction(): void
    {
        $this->expectException(QueryException::class);
        $this->expectExceptionMessage('server has gone away (Connection: , Host: , Port: , Database: , SQL: foo)');

        $pdo = Double::for(PDO::class);
        $pdo->expects('beginTransaction')->returns(true);
        $statement = Double::for(PDOStatement::class);
        $pdo->expects('prepare')->returns($statement);
        $statement->expects('execute')->throws(new PDOException('server has gone away'));

        $connection = new Connection($pdo);
        $connection->beginTransaction();
        $connection->statement('foo');
    }

    public function testQueryExceptionEmbedsBindingsByDefault(): void
    {
        $connection = new Connection($this->getFailingPdo(), '', '', []);

        try {
            $connection->statement('SELECT * FROM users WHERE email = ?', ['foo@example.com']);

            $this->fail('A QueryException was not thrown.');
        } catch (QueryException $e) {
            $this->assertStringContainsString('SQL: SELECT * FROM users WHERE email = foo@example.com', $e->getMessage());
        }
    }

    public function testQueryExceptionMasksBindingsWhenEnabledOnTheConnection(): void
    {
        $connection = new Connection($this->getFailingPdo(), '', '', [
            'mask_bindings_in_exception_messages' => true,
        ]);

        try {
            $connection->statement('SELECT * FROM users WHERE email = ?', ['foo@example.com']);

            $this->fail('A QueryException was not thrown.');
        } catch (QueryException $e) {
            $this->assertStringContainsString('SQL: SELECT * FROM users WHERE email = ?', $e->getMessage());
            $this->assertStringNotContainsString('foo@example.com', $e->getMessage());
            $this->assertSame(['foo@example.com'], $e->getBindings());
        }
    }

    protected function getFailingPdo()
    {
        $statement = Double::for(PDOStatement::class);
        $statement->expects('bindValue')->returns(true);
        $statement->expects('execute')->throws(new PDOException('SQLSTATE[42S02]: Base table or view not found'));

        $pdo = Double::for(PDO::class);
        $pdo->expects('prepare')->returns($statement);

        return $pdo;
    }

    public function testOnLostConnectionPDOIsSwappedOutsideTransaction(): void
    {
        $pdo = Double::for(PDO::class);

        $statement = Double::for(PDOStatement::class);
        $executions = 0;
        $statement->expects('execute')->times(2)->resolves(function () use (&$executions): bool {
            if ($executions++ === 0) {
                throw new PDOException('server has gone away');
            }

            return true;
        });

        $pdo->expects('prepare')->times(2)->returns($statement);

        $connection = new Connection($pdo);

        $called = false;

        $connection->setReconnector(function ($connection) use (&$called): void {
            $called = true;
        });

        $this->assertTrue($connection->statement('foo'));

        $this->assertTrue($called);
    }

    public function testQueriesRunWhileReconnectingDoNotReconnectAgain(): void
    {
        $statement = Double::for(PDOStatement::class);
        $statement->expects('execute')->times(2)->throws(
            new PDOException('SQLSTATE[08006] [7] connection to server at "127.0.0.1", port 5432 failed: Connection refused')
        );

        $pdo = Double::for(PDO::class);
        $pdo->expects('prepare')->times(2)->returns($statement);

        $connection = new Connection($pdo);

        $reconnects = 0;

        $connection->setReconnector(function ($connection) use (&$reconnects): void {
            if (++$reconnects > 1) {
                $this->fail('The connection reconnected while it was already reconnecting.');
            }

            $connection->statement('bar');
        });

        try {
            $connection->statement('foo');

            $this->fail('A QueryException was not thrown.');
        } catch (QueryException) {
            $this->assertSame(1, $reconnects);
        }
    }

    public function testRunMethodRetriesOnFailure(): void
    {
        $method = (new ReflectionClass(Connection::class))->getMethod('run');

        $pdo = $this->createStub(DatabaseConnectionTestMockPDO::class);
        $mock = $this->getMockConnection(['tryAgainIfCausedByLostConnection'], $pdo);
        $mock->expects($this->once())->method('tryAgainIfCausedByLostConnection');

        $method->invokeArgs($mock, ['', [], function () {
            throw new QueryException('', '', [], new Exception);
        }]);
    }

    public function testRunMethodNeverRetriesIfWithinTransaction(): void
    {
        $this->expectException(QueryException::class);
        $this->expectExceptionMessage('(Connection: conn, SQL: ) (Connection: , Host: , Port: , Database: , SQL: )');

        $method = (new ReflectionClass(Connection::class))->getMethod('run');

        $pdo = $this->getMockBuilder(DatabaseConnectionTestMockPDO::class)->onlyMethods(['beginTransaction'])->getMock();
        $mock = $this->getMockConnection(['tryAgainIfCausedByLostConnection'], $pdo);
        $pdo->expects($this->once())->method('beginTransaction');
        $mock->expects($this->never())->method('tryAgainIfCausedByLostConnection');
        $mock->beginTransaction();

        $method->invokeArgs($mock, ['', [], function () {
            throw new QueryException('conn', '', [], new Exception);
        }]);
    }

    #[AllowMockObjectsWithoutExpectations]
    public function testPrepareBindings(): void
    {
        $date = Double::for(DateTime::class);
        $date->expects('format')->with('foo')->returns('bar');
        $bindings = ['test' => $date];
        $conn = $this->getMockConnection();
        $grammar = Double::for(Grammar::class);
        $grammar->expects('getDateFormat')->returns('foo');
        $conn->setQueryGrammar($grammar);
        $result = $conn->prepareBindings($bindings);
        $this->assertEquals(['test' => 'bar'], $result);
    }

    #[AllowMockObjectsWithoutExpectations]
    public function testLogQueryFiresEventsIfSet(): void
    {
        $connection = $this->getMockConnection();
        $connection->logQuery('foo', [], time());
        $events = new EventFake(new Dispatcher);
        $connection->setEventDispatcher($events);
        $connection->logQuery('foo', [], null);
        $events->assertDispatched(QueryExecuted::class);
    }

    #[AllowMockObjectsWithoutExpectations]
    public function testBeforeExecutingHooksCanBeRegistered(): void
    {
        $this->expectExceptionObject(new Exception('The callback was fired'));

        $connection = $this->getMockConnection();
        $connection->beforeExecuting(function () {
            throw new Exception('The callback was fired');
        });
        $connection->select('foo bar', ['baz']);
    }

    #[AllowMockObjectsWithoutExpectations]
    public function testBeforeStartingTransactionHooksCanBeRegistered(): void
    {
        $this->expectExceptionObject(new Exception('The callback was fired'));

        $connection = $this->getMockConnection();
        $connection->beforeStartingTransaction(function () {
            throw new Exception('The callback was fired');
        });
        $connection->beginTransaction();
    }

    #[AllowMockObjectsWithoutExpectations]
    public function testPretendOnlyLogsQueries(): void
    {
        $connection = $this->getMockConnection();
        $queries = $connection->pretend(function ($connection): void {
            $connection->select('foo bar', ['baz']);
        });
        $this->assertSame('foo bar', $queries[0]['query']);
        $this->assertEquals(['baz'], $queries[0]['bindings']);
    }

    public function testOlapRunsCallbackUsingOlapWorkloadOnVitess(): void
    {
        $pdo = $this->getMockBuilder(DatabaseConnectionTestMockPDO::class)->onlyMethods(['getAttribute'])->getMock();
        $pdo->expects($this->once())->method('getAttribute')->with(PDO::ATTR_SERVER_VERSION)->willReturn('8.0.34-PlanetScale');

        $queries = (new MySqlConnection($pdo))->pretend(function ($connection): void {
            $connection->olap(fn ($connection) => $connection->select('foo bar'));
        });

        $this->assertSame([
            "set workload = 'olap'",
            'foo bar',
            "set workload = 'oltp'",
        ], array_column($queries, 'query'));
    }

    public function testOlapSetsWorkloadOnReadAndWriteConnections(): void
    {
        $writePdo = $this->getMockBuilder(DatabaseConnectionTestMockPDO::class)->onlyMethods(['getAttribute', 'exec'])->getMock();
        $writePdo->expects($this->once())->method('getAttribute')->willReturn('8.0.34-PlanetScale');
        $writePdo->expects($this->exactly(2))->method('exec');

        $readPdo = $this->getMockBuilder(DatabaseConnectionTestMockPDO::class)->onlyMethods(['exec'])->getMock();
        $readPdo->expects($this->exactly(2))->method('exec');

        $connection = (new MySqlConnection($writePdo))->setReadPdo($readPdo);

        $this->assertSame('foo', $connection->olap(fn (): string => 'foo'));
    }

    public function testUsingWritePdoUsesWritePdoForReadsWithinCallback(): void
    {
        $writePdo = new DatabaseConnectionTestMockPDO;
        $readPdo = new DatabaseConnectionTestMockPDO;

        $connection = (new MySqlConnection($writePdo))->setReadPdo($readPdo);

        $this->assertSame($readPdo, $connection->getReadPdo());

        $this->assertSame('foo', $connection->usingWritePdo(function ($connection) use ($writePdo): string {
            $this->assertSame($writePdo, $connection->getReadPdo());

            return 'foo';
        }));

        $this->assertSame($readPdo, $connection->getReadPdo());
    }

    public function testUsingWritePdoRestoresPreviousStateWhenCallbackThrows(): void
    {
        $writePdo = new DatabaseConnectionTestMockPDO;
        $readPdo = new DatabaseConnectionTestMockPDO;

        $connection = (new MySqlConnection($writePdo))->setReadPdo($readPdo);

        try {
            $connection->usingWritePdo(function () {
                throw new Exception('Whoops!');
            });

            $this->fail('Exception was not thrown.');
        } catch (Exception $e) {
            $this->assertSame('Whoops!', $e->getMessage());
        }

        $this->assertSame($readPdo, $connection->getReadPdo());
    }

    public function testUsingWritePdoPreservesAnAlreadyEnabledWriteConnectionPreference(): void
    {
        $writePdo = new DatabaseConnectionTestMockPDO;
        $readPdo = new DatabaseConnectionTestMockPDO;

        $connection = (new MySqlConnection($writePdo))->setReadPdo($readPdo);
        $connection->useWriteConnectionWhenReading();

        $connection->usingWritePdo(fn () => null);

        $this->assertSame($writePdo, $connection->getReadPdo());
    }

    public function testWithoutAffectingStickiness(): void
    {
        $connection = new MySqlConnection(new DatabaseConnectionTestMockPDO);

        $connection->withoutAffectingStickiness(fn ($connection) => $connection->recordsHaveBeenModified());

        $this->assertFalse($connection->hasModifiedRecords());
    }

    public function testUsingReadPdoUsesReadPdoWhenSticky(): void
    {
        $writePdo = new DatabaseConnectionTestMockPDO;
        $readPdo = new DatabaseConnectionTestMockPDO;

        $connection = (new MySqlConnection($writePdo, config: ['sticky' => true]))->setReadPdo($readPdo);
        $connection->recordsHaveBeenModified();

        $this->assertSame($readPdo, $connection->usingReadPdo(fn ($connection) => $connection->getReadPdo()));
        $this->assertSame($writePdo, $connection->getReadPdo());
    }

    #[AllowMockObjectsWithoutExpectations]
    public function testSchemaBuilderCanBeCreated(): void
    {
        $connection = $this->getMockConnection();
        $schema = $connection->getSchemaBuilder();
        $this->assertInstanceOf(Builder::class, $schema);
        $this->assertSame($connection, $schema->getConnection());
    }

    public function testGetRawQueryLog(): void
    {
        $mock = $this->getMockConnection(['getQueryLog']);
        $mock->expects($this->once())->method('getQueryLog')->willReturn([
            [
                'query' => 'select * from tbl where col = ?',
                'bindings' => [
                    0 => 'foo',
                ],
                'time' => 1.23,
            ],
        ]);

        $queryGrammar = $this->createMock(Grammar::class);
        $queryGrammar->expects($this->once())
            ->method('substituteBindingsIntoRawSql')
            ->with('select * from tbl where col = ?', ['foo'])
            ->willReturn("select * from tbl where col = 'foo'");
        $mock->setQueryGrammar($queryGrammar);

        $log = $mock->getRawQueryLog();

        $this->assertSame("select * from tbl where col = 'foo'", $log[0]['raw_query']);
        $this->assertSame(1.23, $log[0]['time']);
    }

    public function testQueryExceptionContainsReadConnectionDetailsWhenUsingReadPdo(): void
    {
        // Create write PDO mock that will NOT be used for this query
        $writePdo = $this->getMockBuilder(DatabaseConnectionTestMockPDO::class)
            ->onlyMethods(['prepare'])
            ->getMock();
        $writePdo->expects($this->never())->method('prepare');

        // Create read PDO mock that throws an exception
        $readPdo = $this->getMockBuilder(DatabaseConnectionTestMockPDO::class)
            ->onlyMethods(['prepare'])
            ->getMock();
        $readPdo->expects($this->once())
            ->method('prepare')
            ->willThrowException(new PDOException('Connection refused'));

        // Write configuration (passed to constructor)
        $writeConfig = [
            'driver' => 'mysql',
            'name' => 'mysql',
            'host' => '192.168.1.10',
            'port' => '3306',
            'database' => 'write_db',
        ];

        // Create connection with write config
        $connection = new Connection($writePdo, 'write_db', '', $writeConfig);
        $connection->useDefaultQueryGrammar();
        $connection->useDefaultPostProcessor();

        // Read configuration (different from write)
        $readConfig = [
            'host' => '192.168.1.20',
            'port' => '3307',
            'database' => 'read_db',
        ];

        // Set read PDO and its config
        $connection->setReadPdo($readPdo);
        $connection->setReadPdoConfig($readConfig);

        try {
            $connection->select('SELECT * FROM users', useReadPdo: true);
            $this->fail('Expected QueryException was not thrown');
        } catch (QueryException $e) {
            // Verify the readWriteType is correctly set to 'read'
            $this->assertSame('read', $e->readWriteType);

            // Verify connection details show READ config, not write config
            $connectionDetails = $e->getConnectionDetails();
            $this->assertSame('192.168.1.20', $connectionDetails['host']);
            $this->assertSame('3307', $connectionDetails['port']);
            $this->assertSame('read_db', $connectionDetails['database']);
        }
    }

    public function testQueryExceptionContainsReadConnectionDetailsWhenReadPdoConnectionFails(): void
    {
        // Write PDO (won't be used)
        $writePdo = $this->getMockBuilder(DatabaseConnectionTestMockPDO::class)
            ->onlyMethods(['prepare'])
            ->getMock();
        $writePdo->expects($this->never())->method('prepare');

        // Write configuration
        $writeConfig = [
            'driver' => 'mysql',
            'name' => 'mysql',
            'host' => '192.168.1.10',
            'port' => '3306',
            'database' => 'write_db',
        ];

        $connection = new Connection($writePdo, 'write_db', '', $writeConfig);
        $connection->useDefaultQueryGrammar();
        $connection->useDefaultPostProcessor();

        // Read config (different host)
        $readConfig = [
            'host' => '192.168.1.20',
            'port' => '3307',
            'database' => 'read_db',
        ];

        // Simulate lazy PDO that fails during connection (e.g., SET NAMES fails)
        $connection->setReadPdo(function () {
            throw new PDOException('SQLSTATE[HY000] SET NAMES failed');
        });
        $connection->setReadPdoConfig($readConfig);

        try {
            $connection->select('SELECT * FROM users', useReadPdo: true);
            $this->fail('Expected QueryException was not thrown');
        } catch (QueryException $e) {
            $this->assertSame('read', $e->readWriteType);

            // Verify connection details show READ config even for connection-time failures
            $connectionDetails = $e->getConnectionDetails();
            $this->assertSame('192.168.1.20', $connectionDetails['host']);
            $this->assertSame('3307', $connectionDetails['port']);
            $this->assertSame('read_db', $connectionDetails['database']);
        }
    }

    public function testQueryExceptionContainsWriteConnectionDetailsWhenUsingWritePdo(): void
    {
        // Create write PDO mock that throws an exception
        $writePdo = $this->getMockBuilder(DatabaseConnectionTestMockPDO::class)
            ->onlyMethods(['prepare'])
            ->getMock();
        $writePdo->expects($this->once())
            ->method('prepare')
            ->willThrowException(new PDOException('Connection refused'));

        // Create read PDO mock that will NOT be used
        $readPdo = $this->getMockBuilder(DatabaseConnectionTestMockPDO::class)
            ->onlyMethods(['prepare'])
            ->getMock();
        $readPdo->expects($this->never())->method('prepare');

        // Write configuration (passed to constructor)
        $writeConfig = [
            'driver' => 'mysql',
            'name' => 'mysql',
            'host' => '192.168.1.10',
            'port' => '3306',
            'database' => 'write_db',
        ];

        $connection = new Connection($writePdo, 'write_db', '', $writeConfig);
        $connection->useDefaultQueryGrammar();
        $connection->useDefaultPostProcessor();

        // Read configuration (different from write)
        $readConfig = [
            'host' => '192.168.1.20',
            'port' => '3307',
            'database' => 'read_db',
        ];

        $connection->setReadPdo($readPdo);
        $connection->setReadPdoConfig($readConfig);

        try {
            $connection->select('SELECT * FROM users', useReadPdo: false);
            $this->fail('Expected QueryException was not thrown');
        } catch (QueryException $e) {
            // Verify the readWriteType is correctly set to 'write'
            $this->assertSame('write', $e->readWriteType);

            // Verify connection details show WRITE config, not read config
            $connectionDetails = $e->getConnectionDetails();
            $this->assertSame('192.168.1.10', $connectionDetails['host']);
            $this->assertSame('3306', $connectionDetails['port']);
            $this->assertSame('write_db', $connectionDetails['database']);
        }
    }

    public function testQueryExceptionContainsWriteConnectionDetailsWhenWritePdoConnectionFails(): void
    {
        // Write configuration
        $writeConfig = [
            'driver' => 'mysql',
            'name' => 'mysql',
            'host' => '192.168.1.10',
            'port' => '3306',
            'database' => 'write_db',
        ];

        // Simulate lazy write PDO that fails during connection (e.g., SET NAMES fails)
        $connection = new Connection(function () {
            throw new PDOException('SQLSTATE[HY000] SET NAMES failed');
        }, 'write_db', '', $writeConfig);
        $connection->useDefaultQueryGrammar();
        $connection->useDefaultPostProcessor();

        // Read config (different host)
        $readConfig = [
            'host' => '192.168.1.20',
            'port' => '3307',
            'database' => 'read_db',
        ];

        $connection->setReadPdo(new DatabaseConnectionTestMockPDO);
        $connection->setReadPdoConfig($readConfig);

        try {
            $connection->select('SELECT * FROM users', useReadPdo: false);
            $this->fail('Expected QueryException was not thrown');
        } catch (QueryException $e) {
            $this->assertSame('write', $e->readWriteType);

            // Verify connection details show WRITE config even for connection-time failures
            $connectionDetails = $e->getConnectionDetails();
            $this->assertSame('192.168.1.10', $connectionDetails['host']);
            $this->assertSame('3306', $connectionDetails['port']);
            $this->assertSame('write_db', $connectionDetails['database']);
        }
    }

    public function testDirectPdoCanBeSetAndResolved(): void
    {
        $connection = new Connection(new DatabaseConnectionTestMockPDO);
        $directPdo = new DatabaseConnectionTestMockPDO;

        $connection->setDirectPdo(function () use ($directPdo) {
            return $directPdo;
        });

        $this->assertSame($directPdo, $connection->getDirectPdo());
        $this->assertSame($directPdo, $connection->getRawDirectPdo());
    }

    public function testDirectConnectionConfigurationCanBeSet(): void
    {
        $connection = new Connection(new DatabaseConnectionTestMockPDO);

        $this->assertFalse($connection->hasDirectConnection());

        $connection->setDirectPdoConfig($config = [
            'host' => 'direct-host',
            'database' => 'direct_db',
        ]);

        $this->assertTrue($connection->hasDirectConnection());
        $this->assertSame($config, $connection->getDirectPdoConfig());
    }

    public function testDisconnectClearsDirectPdo(): void
    {
        $connection = new Connection(new DatabaseConnectionTestMockPDO);

        $connection->setDirectPdo(new DatabaseConnectionTestMockPDO);
        $connection->disconnect();

        $this->assertNull($connection->getRawDirectPdo());
    }

    public function testNameWithReadWriteTypeIncludesDirectType(): void
    {
        $connection = new Connection(new DatabaseConnectionTestMockPDO, 'database', '', [
            'name' => 'pgsql',
        ]);

        $connection->setReadWriteType('direct');

        $this->assertSame('pgsql::direct', $connection->getNameWithReadWriteType());
    }

    public function testNameKeepsTheDirectRoutingType(): void
    {
        $connection = new Connection(new DatabaseConnectionTestMockPDO, 'database', '', [
            'name' => 'pgsql',
        ]);

        $connection->setReadWriteType('direct');

        $this->assertSame('pgsql::direct', $connection->getName());
    }

    public function testNameCollapsesTheReadAndWriteRoutingTypes(): void
    {
        $connection = new Connection(new DatabaseConnectionTestMockPDO, 'database', '', [
            'name' => 'pgsql',
        ]);

        foreach ([null, 'read', 'write'] as $readWriteType) {
            $connection->setReadWriteType($readWriteType);

            $this->assertSame('pgsql', $connection->getName());
        }
    }

    public function testQueryExceptionContainsDirectConnectionDetailsWhenUsingDirectConnection(): void
    {
        $directPdo = $this->getMockBuilder(DatabaseConnectionTestMockPDO::class)
            ->onlyMethods(['prepare'])
            ->getMock();
        $directPdo->expects($this->once())
            ->method('prepare')
            ->willThrowException(new PDOException('Connection refused'));

        $connection = new Connection($directPdo, 'write_db', '', [
            'driver' => 'pgsql',
            'name' => 'pgsql',
            'host' => 'pooler-host',
            'port' => '6432',
            'database' => 'write_db',
        ]);
        $connection->useDefaultQueryGrammar();
        $connection->useDefaultPostProcessor();
        $connection->setReadWriteType('direct');
        $connection->setDirectPdoConfig([
            'host' => 'direct-host',
            'port' => '5432',
            'database' => 'direct_db',
        ]);

        try {
            $connection->select('SELECT * FROM users', useReadPdo: false);
            $this->fail('Expected QueryException was not thrown');
        } catch (QueryException $e) {
            $this->assertSame('direct', $e->readWriteType);

            $connectionDetails = $e->getConnectionDetails();
            $this->assertSame('direct-host', $connectionDetails['host']);
            $this->assertSame('5432', $connectionDetails['port']);
            $this->assertSame('direct_db', $connectionDetails['database']);
        }
    }

    public function testDisconnectReleasesEveryPdoWhenReleasingThemRaisesWarnings(): void
    {
        $connection = new Connection(new DatabaseConnectionTestPdoThatWarnsWhenReleased);
        $connection->setReadPdo(new DatabaseConnectionTestPdoThatWarnsWhenReleased);
        $connection->setDirectPdo(new DatabaseConnectionTestPdoThatWarnsWhenReleased);

        $this->convertingWarningsToExceptions(fn () => $connection->disconnect());

        $this->assertNull($connection->getRawPdo());
        $this->assertNull($connection->getRawReadPdo());
        $this->assertNull($connection->getRawDirectPdo());
    }

    public function testLostConnectionIsRetriedWhenReleasingADeadReadPdoRaisesAWarning(): void
    {
        $statement = Double::for(PDOStatement::class);
        $executions = 0;
        $statement->expects('execute')->times(2)->resolves(function () use (&$executions): bool {
            if ($executions++ === 0) {
                throw new PDOException('server has gone away');
            }

            return true;
        });

        $pdo = Double::for(PDO::class);
        $pdo->expects('prepare')->times(2)->returns($statement);

        $connection = new Connection(fn () => $pdo);
        $connection->setReadPdo(new DatabaseConnectionTestPdoThatWarnsWhenReleased);

        $connection->setReconnector(function ($connection) use ($pdo): void {
            $connection->disconnect();
            $connection->setPdo(fn () => $pdo);
        });

        $this->assertTrue($this->convertingWarningsToExceptions(fn () => $connection->statement('foo')));
        $this->assertNull($connection->getRawReadPdo());
    }

    protected function convertingWarningsToExceptions(callable $callback)
    {
        $errorReporting = error_reporting(E_ALL);

        set_error_handler(function ($level, $message, $file = '', $line = 0): void {
            if (error_reporting() & $level) {
                throw new ErrorException($message, 0, $level, $file, $line);
            }
        });

        try {
            return $callback();
        } finally {
            restore_error_handler();

            error_reporting($errorReporting);
        }
    }

    protected function getMockConnection($methods = [], $pdo = null)
    {
        $pdo = $pdo ?: new DatabaseConnectionTestMockPDO;
        $defaults = ['getDefaultQueryGrammar', 'getDefaultPostProcessor', 'getDefaultSchemaGrammar'];
        $connection = $this->getMockBuilder(Connection::class)->onlyMethods(array_merge($defaults, $methods))->setConstructorArgs([$pdo])->getMock();
        $connection->enableQueryLog();

        return $connection;
    }
}

class DatabaseConnectionTestMockPDO extends PDO
{
    public function __construct()
    {
        //
    }
}

class DatabaseConnectionTestPdoThatWarnsWhenReleased
{
    public function __destruct()
    {
        trigger_error('SSL: Broken pipe', E_USER_WARNING);
    }
}

class DatabaseConnectionTestMockPDOException extends PDOException
{
    /**
     * Overrides Exception::__construct, which casts $code to integer, so that we can create
     * an exception with a string $code consistent with the real PDOException behavior.
     *
     * @param  string|null  $message
     * @param  string|null  $code
     */
    public function __construct($message = null, $code = null)
    {
        $this->message = $message;
        $this->code = $code;
    }
}
