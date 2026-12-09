<?php

namespace Illuminate\Tests\Integration\Queue;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldBeUnique;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Database\DatabaseTransactionsManager;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Support\Facades\Bus;
use JMac\Testing\Double;
use JMac\Testing\Integrations\PHPUnit\VerifiesDoubles;
use Orchestra\Testbench\Attributes\WithConfig;
use Orchestra\Testbench\TestCase;
use Throwable;

#[WithConfig('queue.default', 'sqs')]
#[WithConfig('queue.connections.sqs.after_commit', true)]
class QueueConnectionTest extends TestCase
{
    use VerifiesDoubles;

    protected function tearDown(): void
    {
        QueueConnectionTestJob::$ran = false;
        QueueConnectionTestUniqueJob::$ran = false;

        parent::tearDown();
    }

    public function testJobWontGetDispatchedInsideATransaction(): void
    {
        $this->app->singleton('db.transactions', function () {
            $transactionManager = Double::for(DatabaseTransactionsManager::class);
            $transactionManager->expects('addCallback')->returns(null);
            $transactionManager->expects('addCallbackForRollback')->never();

            return $transactionManager;
        });

        Bus::dispatch(new QueueConnectionTestJob);
    }

    public function testJobWillGetDispatchedInsideATransactionWhenExplicitlyIndicated(): void
    {
        $this->app->singleton('db.transactions', function () {
            $transactionManager = Double::for(DatabaseTransactionsManager::class);
            $transactionManager->expects('addCallback')->returns(null)->never();
            $transactionManager->expects('addCallbackForRollback')->never();

            return $transactionManager;
        });

        try {
            Bus::dispatch((new QueueConnectionTestJob)->beforeCommit());
        } catch (Throwable) {
            // This job was dispatched
        }
    }

    public function testJobWontGetDispatchedInsideATransactionWhenExplicitlyIndicated(): void
    {
        $this->app['config']->set('queue.connections.sqs.after_commit', false);

        $this->app->singleton('db.transactions', function () {
            $transactionManager = Double::for(DatabaseTransactionsManager::class);
            $transactionManager->expects('addCallback')->returns(null);
            $transactionManager->expects('addCallbackForRollback')->never();

            return $transactionManager;
        });

        try {
            Bus::dispatch((new QueueConnectionTestJob)->afterCommit());
        } catch (SqsException) {
            // This job was dispatched
        }
    }

    public function testUniqueJobWontGetDispatchedInsideATransaction(): void
    {
        $this->app->singleton('db.transactions', function () {
            $transactionManager = Double::for(DatabaseTransactionsManager::class);
            $transactionManager->expects('addCallback')->returns(null);
            $transactionManager->expects('addCallbackForRollback')->returns(null);

            return $transactionManager;
        });

        Bus::dispatch(new QueueConnectionTestUniqueJob);
    }

    public function testUniqueJobWillGetDispatchedInsideATransactionWhenExplicitlyIndicated(): void
    {
        $this->app->singleton('db.transactions', function () {
            $transactionManager = Double::for(DatabaseTransactionsManager::class);
            $transactionManager->expects('addCallback')->returns(null)->never();
            $transactionManager->expects('addCallbackForRollback')->returns(null)->never();

            return $transactionManager;
        });

        try {
            Bus::dispatch((new QueueConnectionTestUniqueJob)->beforeCommit());
        } catch (Throwable) {
            // This job was dispatched
        }
    }

    public function testUniqueJobWontGetDispatchedInsideATransactionWhenExplicitlyIndicated(): void
    {
        $this->app['config']->set('queue.connections.sqs.after_commit', false);

        $this->app->singleton('db.transactions', function () {
            $transactionManager = Double::for(DatabaseTransactionsManager::class);
            $transactionManager->expects('addCallback')->returns(null);
            $transactionManager->expects('addCallbackForRollback')->returns(null);

            return $transactionManager;
        });

        try {
            Bus::dispatch((new QueueConnectionTestUniqueJob)->afterCommit());
        } catch (SqsException) {
            // This job was dispatched
        }
    }
}

class QueueConnectionTestJob implements ShouldQueue
{
    use Dispatchable, Queueable;

    public static $ran = false;

    public function handle()
    {
        static::$ran = true;
    }
}

class QueueConnectionTestUniqueJob implements ShouldQueue, ShouldBeUnique
{
    use Dispatchable, Queueable;

    public static $ran = false;

    public function handle()
    {
        static::$ran = true;
    }
}
