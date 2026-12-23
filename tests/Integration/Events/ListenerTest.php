<?php

namespace Illuminate\Tests\Integration\Events;

use Illuminate\Database\DatabaseTransactionsManager;
use Illuminate\Support\Facades\Event;
use Orchestra\Testbench\TestCase;

final class ListenerTest extends TestCase
{
    protected function tearDown(): void
    {
        ListenerTestListener::$ran = false;
        ListenerTestListenerAfterCommit::$ran = false;

        parent::tearDown();
    }

    public function testClassListenerRunsImmediatelyInsideTransaction(): void
    {
        $manager = new DatabaseTransactionsManager;
        $this->app->singleton('db.transactions', fn (): DatabaseTransactionsManager => $manager);

        Event::listen(ListenerTestEvent::class, ListenerTestListener::class);

        $manager->begin('default', 1);

        Event::dispatch(new ListenerTestEvent);

        $this->assertTrue(ListenerTestListener::$ran);
    }

    public function testClassListenerRunsNormallyIfNoTransactions(): void
    {
        $this->app->singleton('db.transactions', fn (): DatabaseTransactionsManager => new DatabaseTransactionsManager);

        Event::listen(ListenerTestEvent::class, ListenerTestListener::class);

        Event::dispatch(new ListenerTestEvent);

        $this->assertTrue(ListenerTestListener::$ran);
    }

    public function testClassListenerDoesntRunInsideTransaction(): void
    {
        $manager = new DatabaseTransactionsManager;
        $this->app->singleton('db.transactions', fn (): DatabaseTransactionsManager => $manager);

        Event::listen(ListenerTestEvent::class, ListenerTestListenerAfterCommit::class);

        $manager->begin('default', 1);

        Event::dispatch(new ListenerTestEvent);

        $this->assertFalse(ListenerTestListenerAfterCommit::$ran);

        $manager->commit('default', 1, 0);

        $this->assertTrue(ListenerTestListenerAfterCommit::$ran);
    }
}

class ListenerTestEvent
{
    //
}

class ListenerTestListener
{
    public static $ran = false;

    public function handle(): void
    {
        static::$ran = true;
    }
}

class ListenerTestListenerAfterCommit
{
    public static $ran = false;

    public $afterCommit = true;

    public function handle(): void
    {
        static::$ran = true;
    }
}
