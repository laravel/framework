<?php

namespace Illuminate\Tests\Database;

use Illuminate\Database\DatabaseTransactionsManager;
use PHPUnit\Framework\TestCase;

final class DatabaseTransactionsManagerTest extends TestCase
{
    public function testBeginningTransactions(): void
    {
        $manager = new DatabaseTransactionsManager;

        $manager->begin('default', 1);
        $manager->begin('default', 2);
        $manager->begin('admin', 1);

        $this->assertCount(3, $manager->getPendingTransactions());
        $this->assertSame('default', $manager->getPendingTransactions()[0]->connection);
        $this->assertEquals(1, $manager->getPendingTransactions()[0]->level);
        $this->assertSame('default', $manager->getPendingTransactions()[1]->connection);
        $this->assertEquals(2, $manager->getPendingTransactions()[1]->level);
        $this->assertSame('admin', $manager->getPendingTransactions()[2]->connection);
        $this->assertEquals(1, $manager->getPendingTransactions()[2]->level);
    }

    public function testRollingBackTransactions(): void
    {
        $manager = new DatabaseTransactionsManager;

        $manager->begin('default', 1);
        $manager->begin('default', 2);
        $manager->begin('admin', 1);

        $manager->rollback('default', 1);

        $this->assertCount(2, $manager->getPendingTransactions());

        $this->assertSame('default', $manager->getPendingTransactions()[0]->connection);
        $this->assertEquals(1, $manager->getPendingTransactions()[0]->level);

        $this->assertSame('admin', $manager->getPendingTransactions()[1]->connection);
        $this->assertEquals(1, $manager->getPendingTransactions()[1]->level);
    }

    public function testRollingBackTransactionsAllTheWay(): void
    {
        $manager = new DatabaseTransactionsManager;

        $manager->begin('default', 1);
        $manager->begin('default', 2);
        $manager->begin('admin', 1);

        $manager->rollback('default', 0);

        $this->assertCount(1, $manager->getPendingTransactions());

        $this->assertSame('admin', $manager->getPendingTransactions()[0]->connection);
        $this->assertEquals(1, $manager->getPendingTransactions()[0]->level);
    }

    public function testCommittingTransactions(): void
    {
        $manager = new DatabaseTransactionsManager;

        $manager->begin('default', 1);
        $manager->begin('default', 2);
        $manager->begin('admin', 1);
        $manager->begin('admin', 2);

        $manager->commit('default', 2, 1);
        $executedTransactions = $manager->commit('default', 1, 0);

        $executedAdminTransactions = $manager->commit('admin', 2, 1);

        $this->assertCount(1, $manager->getPendingTransactions()); // One pending "admin" transaction left...
        $this->assertCount(2, $executedTransactions); // Two committed transactions on "default"
        $this->assertCount(0, $executedAdminTransactions); // Zero executed committed transactions on "default"

        // Level 2 "admin" callback has been staged...
        $this->assertSame('admin', $manager->getCommittedTransactions()[0]->connection);
        $this->assertEquals(2, $manager->getCommittedTransactions()[0]->level);

        // Level 1 "admin" callback still pending...
        $this->assertSame('admin', $manager->getPendingTransactions()[0]->connection);
        $this->assertEquals(1, $manager->getPendingTransactions()[0]->level);
    }

    public function testCallbacksAreAddedToTheCurrentTransaction(): void
    {
        $callbacks = [];

        $manager = new DatabaseTransactionsManager;

        $manager->begin('default', 1);

        $manager->addCallback(function () use (&$callbacks): void {
        });

        $manager->begin('default', 2);

        $manager->begin('admin', 1);

        $manager->addCallback(function () use (&$callbacks): void {
        });

        $this->assertCount(1, $manager->getPendingTransactions()[0]->getCallbacks());
        $this->assertCount(0, $manager->getPendingTransactions()[1]->getCallbacks());
        $this->assertCount(1, $manager->getPendingTransactions()[2]->getCallbacks());
    }

    public function testCallbacksRunInFifoOrder(): void
    {
        $manager = new DatabaseTransactionsManager;

        $order = [];

        $manager->begin('default', 1);

        $manager->addCallback(function () use (&$order): void {
            $order[] = 1;
        });

        $manager->addCallback(function () use (&$order): void {
            $order[] = 2;
        });

        $manager->addCallback(function () use (&$order): void {
            $order[] = 3;
        });

        $manager->commit('default', 1, 0);

        $this->assertSame([1, 2, 3], $order);
    }

    public function testCommittingTransactionsExecutesCallbacks(): void
    {
        $callbacks = [];

        $manager = new DatabaseTransactionsManager;

        $manager->begin('default', 1);

        $manager->addCallback(function () use (&$callbacks): void {
            $callbacks[] = ['default', 1];
        });

        $manager->begin('default', 2);

        $manager->addCallback(function () use (&$callbacks): void {
            $callbacks[] = ['default', 2];
        });

        $manager->begin('admin', 1);

        $manager->commit('default', 2, 1);
        $manager->commit('default', 1, 0);

        $this->assertCount(2, $callbacks);
        $this->assertEquals(['default', 2], $callbacks[0]);
        $this->assertEquals(['default', 1], $callbacks[1]);
    }

    public function testCommittingExecutesOnlyCallbacksOfTheConnection(): void
    {
        $callbacks = [];

        $manager = new DatabaseTransactionsManager;

        $manager->begin('default', 1);

        $manager->addCallback(function () use (&$callbacks): void {
            $callbacks[] = ['default', 1];
        });

        $manager->begin('default', 2);
        $manager->begin('admin', 1);

        $manager->addCallback(function () use (&$callbacks): void {
            $callbacks[] = ['admin', 1];
        });

        $manager->commit('default', 2, 1);
        $manager->commit('default', 1, 0);

        $this->assertCount(1, $callbacks);
        $this->assertEquals(['default', 1], $callbacks[0]);
    }

    public function testCallbackIsExecutedIfNoTransactions(): void
    {
        $callbacks = [];

        $manager = new DatabaseTransactionsManager;

        $manager->addCallback(function () use (&$callbacks): void {
            $callbacks[] = ['default', 1];
        });

        $this->assertCount(1, $callbacks);
        $this->assertEquals(['default', 1], $callbacks[0]);
    }

    public function testCallbacksForRollbackAreAddedToTheCurrentTransaction(): void
    {
        $callbacks = [];

        $manager = new DatabaseTransactionsManager;

        $manager->begin('default', 1);

        $manager->addCallbackForRollback(function () use (&$callbacks): void {
        });

        $manager->begin('default', 2);

        $manager->begin('admin', 1);

        $manager->addCallbackForRollback(function () use (&$callbacks): void {
        });

        $this->assertCount(1, $manager->getPendingTransactions()[0]->getCallbacksForRollback());
        $this->assertCount(0, $manager->getPendingTransactions()[1]->getCallbacksForRollback());
        $this->assertCount(1, $manager->getPendingTransactions()[2]->getCallbacksForRollback());
    }

    public function testRollbackTransactionsExecutesCallbacks(): void
    {
        $callbacks = [];

        $manager = new DatabaseTransactionsManager;

        $manager->begin('default', 1);

        $manager->addCallbackForRollback(function () use (&$callbacks): void {
            $callbacks[] = ['default', 1];
        });

        $manager->begin('default', 2);

        $manager->addCallbackForRollback(function () use (&$callbacks): void {
            $callbacks[] = ['default', 2];
        });

        $manager->begin('admin', 1);

        $manager->rollback('default', 1);
        $manager->rollback('default', 0);

        $this->assertCount(2, $callbacks);
        $this->assertEquals(['default', 2], $callbacks[0]);
        $this->assertEquals(['default', 1], $callbacks[1]);
    }

    public function testRollbackExecutesCallbacksForCommittedSavepointsWhenOuterRollsBack(): void
    {
        $callbacks = [];

        $manager = new DatabaseTransactionsManager;

        $manager->begin('default', 1);

        $manager->addCallbackForRollback(function () use (&$callbacks): void {
            $callbacks[] = ['default', 1];
        });

        $manager->begin('default', 2);

        $manager->addCallbackForRollback(function () use (&$callbacks): void {
            $callbacks[] = ['default', 2];
        });

        $manager->commit('default', 2, 1);
        $manager->rollback('default', 0);

        $this->assertSame([['default', 2], ['default', 1]], $callbacks);
    }

    public function testRollbackExecutesCallbacksInDeepestFirstOrderAcrossCommittedAndOpenBranches(): void
    {
        $callbacks = [];

        $manager = new DatabaseTransactionsManager;

        $manager->begin('default', 1);

        $manager->addCallbackForRollback(function () use (&$callbacks): void {
            $callbacks[] = ['default', 1];
        });

        $manager->begin('default', 2);

        $manager->addCallbackForRollback(function () use (&$callbacks): void {
            $callbacks[] = ['committed', 2];
        });

        $manager->commit('default', 2, 1);

        $manager->begin('default', 2);
        $manager->begin('default', 3);

        $manager->addCallbackForRollback(function () use (&$callbacks): void {
            $callbacks[] = ['open', 3];
        });

        $manager->rollback('default', 0);

        $this->assertSame([['open', 3], ['committed', 2], ['default', 1]], $callbacks);
    }

    public function testRollbackExecutesCallbacksInDeepestFirstOrderAcrossCommittedBranches(): void
    {
        $callbacks = [];

        $manager = new DatabaseTransactionsManager;

        $manager->begin('default', 1);
        $manager->begin('default', 2);

        $manager->addCallbackForRollback(function () use (&$callbacks): void {
            $callbacks[] = ['first', 2];
        });

        $manager->commit('default', 2, 1);

        $manager->begin('default', 2);

        $manager->addCallbackForRollback(function () use (&$callbacks): void {
            $callbacks[] = ['second', 2];
        });

        $manager->begin('default', 3);

        $manager->addCallbackForRollback(function () use (&$callbacks): void {
            $callbacks[] = ['second', 3];
        });

        $manager->commit('default', 3, 2);
        $manager->commit('default', 2, 1);
        $manager->rollback('default', 0);

        $this->assertSame([['second', 3], ['first', 2], ['second', 2]], $callbacks);
    }

    public function testPartialRollbackExecutesCallbacksForCommittedDescendantSavepoints(): void
    {
        $callbacks = [];

        $manager = new DatabaseTransactionsManager;

        $manager->begin('default', 1);
        $manager->begin('default', 2);

        $manager->addCallbackForRollback(function () use (&$callbacks): void {
            $callbacks[] = ['default', 2];
        });

        $manager->begin('default', 3);

        $manager->addCallbackForRollback(function () use (&$callbacks): void {
            $callbacks[] = ['default', 3];
        });

        $manager->commit('default', 3, 2);
        $manager->rollback('default', 1);

        $this->assertSame([['default', 3], ['default', 2]], $callbacks);
    }

    public function testRollbackExecutesOnlyCallbacksOfTheConnection(): void
    {
        $callbacks = [];

        $manager = new DatabaseTransactionsManager;

        $manager->begin('default', 1);

        $manager->addCallbackForRollback(function () use (&$callbacks): void {
            $callbacks[] = ['default', 1];
        });

        $manager->begin('default', 2);
        $manager->begin('admin', 1);

        $manager->addCallbackForRollback(function () use (&$callbacks): void {
            $callbacks[] = ['admin', 1];
        });

        $manager->rollback('default', 1);
        $manager->rollback('default', 0);

        $this->assertCount(1, $callbacks);
        $this->assertEquals(['default', 1], $callbacks[0]);
    }

    public function testCallbackForRollbackIsNotExecutedIfNoTransactions(): void
    {
        $callbacks = [];

        $manager = new DatabaseTransactionsManager;

        $manager->addCallbackForRollback(function () use (&$callbacks): void {
            $callbacks[] = ['default', 1];
        });

        $this->assertCount(0, $callbacks);
    }

    public function testStageTransactions(): void
    {
        $manager = new DatabaseTransactionsManager;

        $manager->begin('default', 1);
        $manager->begin('admin', 1);

        $this->assertCount(2, $manager->getPendingTransactions());

        $pendingTransactions = $manager->getPendingTransactions();

        $this->assertEquals(1, $pendingTransactions[0]->level);
        $this->assertSame('default', $pendingTransactions[0]->connection);
        $this->assertEquals(1, $pendingTransactions[1]->level);
        $this->assertSame('admin', $pendingTransactions[1]->connection);

        $manager->stageTransactions('default', 1);

        $this->assertCount(1, $manager->getPendingTransactions());
        $this->assertCount(1, $manager->getCommittedTransactions());
        $this->assertSame('default', $manager->getCommittedTransactions()[0]->connection);

        $manager->stageTransactions('admin', 1);

        $this->assertCount(0, $manager->getPendingTransactions());
        $this->assertCount(2, $manager->getCommittedTransactions());
        $this->assertSame('admin', $manager->getCommittedTransactions()[1]->connection);
    }

    public function testStageTransactionsOnlyStagesTheTransactionsAtOrAboveTheGivenLevel(): void
    {
        $manager = new DatabaseTransactionsManager;

        $manager->begin('default', 1);
        $manager->begin('default', 2);
        $manager->begin('default', 3);
        $manager->stageTransactions('default', 2);

        $this->assertCount(1, $manager->getPendingTransactions());
        $this->assertCount(2, $manager->getCommittedTransactions());
    }
}
