<?php

namespace Illuminate\Tests\Integration\Database;

use Illuminate\Foundation\Auth\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Tests\Queue\Fixtures\EloquentTransactionWithAfterCommitTestsJob;
use Orchestra\Testbench\Concerns\WithLaravelMigrations;
use Orchestra\Testbench\Factories\UserFactory;

trait EloquentTransactionWithAfterCommitTests
{
    use WithLaravelMigrations;

    protected function setUpEloquentTransactionWithAfterCommitTests(): void
    {
        User::unguard();
    }

    protected function tearDownEloquentTransactionWithAfterCommitTests(): void
    {
        User::reguard();
    }

    public function testObserverIsCalledOnTestsWithAfterCommit(): void
    {
        User::observe($observer = EloquentTransactionWithAfterCommitTestsUserObserver::resetting());

        $user1 = User::create(UserFactory::new()->raw());

        $this->assertTrue($user1->exists);
        $this->assertEquals(1, $observer::$calledTimes, 'Failed to assert the observer was called once.');
    }

    public function testObserverCalledWithAfterCommitWhenInsideTransaction(): void
    {
        User::observe($observer = EloquentTransactionWithAfterCommitTestsUserObserver::resetting());

        $user1 = DB::transaction(fn () => User::create(UserFactory::new()->raw()));

        $this->assertTrue($user1->exists);
        $this->assertEquals(1, $observer::$calledTimes, 'Failed to assert the observer was called once.');
    }

    public function testObserverCalledWithAfterCommitWhenInsideTransactionWithDispatchSync(): void
    {
        User::observe($observer = EloquentTransactionWithAfterCommitTestsUserObserverUsingDispatchSync::resetting());

        $user1 = DB::transaction(fn () => User::create(UserFactory::new()->raw()));

        $this->assertTrue($user1->exists);
        $this->assertEquals(1, $observer::$calledTimes, 'Failed to assert the observer was called once.');

        $this->assertDatabaseHas('password_reset_tokens', [
            'email' => $user1->email,
            'token' => sha1($user1->email),
        ]);
    }

    public function testObserverIsCalledOnTestsWithAfterCommitWhenUsingSavepoint(): void
    {
        User::observe($observer = EloquentTransactionWithAfterCommitTestsUserObserver::resetting());

        $user1 = User::createOrFirst(UserFactory::new()->raw());

        $this->assertTrue($user1->exists);
        $this->assertEquals(1, $observer::$calledTimes, 'Failed to assert the observer was called once.');
    }

    public function testObserverIsCalledOnTestsWithAfterCommitWhenUsingSavepointAndInsideTransaction(): void
    {
        User::observe($observer = EloquentTransactionWithAfterCommitTestsUserObserver::resetting());

        $user1 = DB::transaction(fn () => User::createOrFirst(UserFactory::new()->raw()));

        $this->assertTrue($user1->exists);
        $this->assertEquals(1, $observer::$calledTimes, 'Failed to assert the observer was called once.');
    }

    public function testObserverIsCalledEvenWhenDeeplyNestingTransactions(): void
    {
        User::observe($observer = EloquentTransactionWithAfterCommitTestsUserObserver::resetting());

        $user1 = DB::transaction(function () use ($observer) {
            return tap(DB::transaction(function () use ($observer) {
                return tap(DB::transaction(function () use ($observer) {
                    return tap(User::createOrFirst(UserFactory::new()->raw()), function () use ($observer): void {
                        $this->assertEquals(0, $observer::$calledTimes, 'Should not have been called');
                    });
                }), function () use ($observer): void {
                    $this->assertEquals(0, $observer::$calledTimes, 'Should not have been called');
                });
            }), function () use ($observer): void {
                $this->assertEquals(0, $observer::$calledTimes, 'Should not have been called');
            });
        });

        $this->assertTrue($user1->exists);
        $this->assertEquals(1, $observer::$calledTimes, 'Failed to assert the observer was called once.');
    }

    public function testAfterCommitObserverCreatingEventFiresImmediately(): void
    {
        User::observe($observer = EloquentTransactionWithAfterCommitTestsCreatingObserver::resetting());

        DB::transaction(function () use ($observer): void {
            User::create(UserFactory::new()->raw());

            $this->assertTrue($observer::$creatingCalled, 'creating should fire immediately inside the transaction');
            $this->assertFalse($observer::$createdCalled, 'created should not fire until after commit');
        });

        $this->assertTrue($observer::$createdCalled, 'created should fire after commit');
    }

    public function testAfterCommitObserverUpdatingEventFiresImmediately(): void
    {
        User::observe($observer = EloquentTransactionWithAfterCommitTestsUpdatingObserver::resetting());

        $user = User::create(UserFactory::new()->raw());

        DB::transaction(function () use ($user, $observer): void {
            $user->update(['name' => 'Updated Name']);

            $this->assertTrue($observer::$updatingCalled, 'updating should fire immediately inside the transaction');
            $this->assertFalse($observer::$updatedCalled, 'updated should not fire until after commit');
        });

        $this->assertTrue($observer::$updatedCalled, 'updated should fire after commit');
    }

    public function testAfterCommitObserverCreatingCanCancelOperation(): void
    {
        User::observe($observer = EloquentTransactionWithAfterCommitTestsCancellingObserver::resetting());

        $user = DB::transaction(fn () => User::create(UserFactory::new()->raw()));

        $this->assertFalse($user->exists, 'Model should not be persisted when creating returns false');
        $this->assertTrue($observer::$creatingCalled, 'creating should have been called');
        $this->assertFalse($observer::$createdCalled, 'created should not fire when creating was cancelled');
    }

    public function testTransactionCallbackExceptions(): void
    {
        [$firstObject, $secondObject] = [
            new EloquentTransactionWithAfterCommitTestsTestObjectForTransactions(),
            new EloquentTransactionWithAfterCommitTestsTestObjectForTransactions(),
        ];

        $rootTransactionLevel = DB::transactionLevel();

        // After commit callbacks may fail with an exception. When they do, the rest of the callbacks are not
        // executed. It's important that the transaction would already be committed by that point, so the
        // transaction level should be modified before executing any callbacks. Also, exceptions in the
        // callbacks should not affect the connection's transaction level.
        $this->assertThrows(function () use ($rootTransactionLevel, $secondObject, $firstObject): void {
            DB::transaction(function () use ($rootTransactionLevel, $firstObject, $secondObject): void {
                DB::transaction(function () use ($rootTransactionLevel, $firstObject): void {
                    $this->assertSame($rootTransactionLevel + 2, DB::transactionLevel());

                    DB::afterCommit(function () use ($rootTransactionLevel, $firstObject): void {
                        $this->assertSame($rootTransactionLevel, DB::transactionLevel());

                        $firstObject->handle();
                    });
                });

                $this->assertSame($rootTransactionLevel + 1, DB::transactionLevel());

                DB::afterCommit(fn (): never => throw new \RuntimeException());
                DB::afterCommit(fn () => $secondObject->handle());
            });
        }, \RuntimeException::class);

        $this->assertSame($rootTransactionLevel, DB::transactionLevel());

        $this->assertTrue($firstObject->ran);
        $this->assertFalse($secondObject->ran);
        $this->assertEquals(1, $firstObject->runs);
    }
}

class EloquentTransactionWithAfterCommitTestsUserObserver
{
    public static $calledTimes = 0;

    public $afterCommit = true;

    public static function resetting(): static
    {
        static::$calledTimes = 0;

        return new static();
    }

    public function created($user): void
    {
        static::$calledTimes++;
    }
}

class EloquentTransactionWithAfterCommitTestsUserObserverUsingDispatchSync extends EloquentTransactionWithAfterCommitTestsUserObserver
{
    public function created($user): void
    {
        dispatch_sync(new EloquentTransactionWithAfterCommitTestsJob($user->email));

        parent::created($user);
    }
}

class EloquentTransactionWithAfterCommitTestsTestObjectForTransactions
{
    public $ran = false;

    public $runs = 0;

    public function handle(): void
    {
        $this->ran = true;
        $this->runs++;
    }
}

class EloquentTransactionWithAfterCommitTestsCreatingObserver
{
    public static $creatingCalled = false;

    public static $createdCalled = false;

    public $afterCommit = true;

    public static function resetting(): static
    {
        static::$creatingCalled = false;
        static::$createdCalled = false;

        return new static();
    }

    public function creating($user): void
    {
        static::$creatingCalled = true;
    }

    public function created($user): void
    {
        static::$createdCalled = true;
    }
}

class EloquentTransactionWithAfterCommitTestsUpdatingObserver
{
    public static $updatingCalled = false;

    public static $updatedCalled = false;

    public $afterCommit = true;

    public static function resetting(): static
    {
        static::$updatingCalled = false;
        static::$updatedCalled = false;

        return new static();
    }

    public function updating($user): void
    {
        static::$updatingCalled = true;
    }

    public function updated($user): void
    {
        static::$updatedCalled = true;
    }
}

class EloquentTransactionWithAfterCommitTestsCancellingObserver
{
    public static $creatingCalled = false;

    public static $createdCalled = false;

    public $afterCommit = true;

    public static function resetting(): static
    {
        static::$creatingCalled = false;
        static::$createdCalled = false;

        return new static();
    }

    public function creating($user): bool
    {
        static::$creatingCalled = true;

        return false;
    }

    public function created($user): void
    {
        static::$createdCalled = true;
    }
}
