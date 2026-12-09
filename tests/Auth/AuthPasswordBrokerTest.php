<?php

namespace Illuminate\Tests\Auth;

use Illuminate\Auth\Passwords\PasswordBroker;
use Illuminate\Auth\Passwords\TokenRepositoryInterface;
use Illuminate\Contracts\Auth\CanResetPassword;
use Illuminate\Contracts\Auth\PasswordBroker as PasswordBrokerContract;
use Illuminate\Contracts\Auth\UserProvider;
use Illuminate\Foundation\Auth\User;
use Illuminate\Support\Arr;
use Illuminate\Support\Sleep;
use JMac\Testing\Double;
use JMac\Testing\Integrations\PHPUnit\VerifiesDoubles;
use PHPUnit\Framework\TestCase;
use UnexpectedValueException;

class AuthPasswordBrokerTest extends TestCase
{
    use VerifiesDoubles;

    protected function setUp(): void
    {
        parent::setUp();

        Sleep::fake();
    }

    public function testIfUserIsNotFoundErrorRedirectIsReturned(): void
    {
        $broker = $this->getBroker($mocks = $this->getMocks());
        $mocks['users']->expects('retrieveByCredentials')->with(['credentials'])->returns(null);

        $this->assertSame(PasswordBrokerContract::INVALID_USER, $broker->sendResetLink(['credentials']));
    }

    public function testIfTokenIsRecentlyCreated(): void
    {
        $broker = $this->getBroker($mocks = $this->getMocks());
        $user = new User;
        $mocks['users']->expects('retrieveByCredentials')->with(['foo'])->returns($user);
        $mocks['tokens']->expects('recentlyCreatedToken')->with($user)->returns(true);

        $this->assertSame(PasswordBrokerContract::RESET_THROTTLED, $broker->sendResetLink(['foo']));
    }

    public function testGetUserThrowsExceptionIfUserDoesntImplementCanResetPassword(): void
    {
        $this->expectExceptionObject(new UnexpectedValueException('User must implement CanResetPassword interface.'));

        $broker = $this->getBroker($mocks = $this->getMocks());
        $mocks['users']->expects('retrieveByCredentials')->with(['foo'])->returns('bar');

        $broker->getUser(['foo']);
    }

    public function testUserIsRetrievedByCredentials(): void
    {
        $broker = $this->getBroker($mocks = $this->getMocks());
        $user = new User;
        $mocks['users']->expects('retrieveByCredentials')->with(['foo'])->returns($user);

        $this->assertEquals($user, $broker->getUser(['foo']));
    }

    public function testBrokerCreatesTokenAndRedirectsWithoutError(): void
    {
        $broker = $this->getBroker($mocks = $this->getMocks());
        $user = Double::for(CanResetPassword::class);
        $mocks['users']->expects('retrieveByCredentials')->with(['foo'])->returns($user);
        $mocks['tokens']->expects('recentlyCreatedToken')->with($user)->returns(false);
        $mocks['tokens']->expects('create')->with($user)->returns('token');
        $user->expects('sendPasswordResetNotification')->with('token');

        $this->assertSame(PasswordBrokerContract::RESET_LINK_SENT, $broker->sendResetLink(['foo']));
    }

    public function testRedirectIsReturnedByResetWhenUserCredentialsInvalid(): void
    {
        $broker = $this->getBroker($mocks = $this->getMocks());
        $mocks['users']->expects('retrieveByCredentials')->with(['creds'])->returns(null);

        $this->assertSame(PasswordBrokerContract::INVALID_USER, $broker->reset(['creds'], function (): void {
            //
        }));
    }

    public function testRedirectReturnedByRemindWhenRecordDoesntExistInTable(): void
    {
        $creds = ['token' => 'token'];
        $broker = $this->getBroker($mocks = $this->getMocks());
        $user = new User;
        $mocks['users']->expects('retrieveByCredentials')->with(Arr::except($creds, ['token']))->returns($user);
        $mocks['tokens']->expects('exists')->with($user, 'token')->returns(false);

        $this->assertSame(PasswordBrokerContract::INVALID_TOKEN, $broker->reset($creds, function (): void {
            //
        }));
    }

    public function testResetRemovesRecordOnReminderTableAndCallsCallback(): void
    {
        unset($_SERVER['__password.reset.test']);
        $broker = $this->getBroker($mocks = $this->getMocks());
        $user = new User;
        $mocks['users']->expects('retrieveByCredentials')->with(['password' => 'password'])->returns($user);
        $mocks['tokens']->expects('exists')->with($user, 'token')->returns(true);
        $mocks['tokens']->expects('delete')->with($user);
        $callback = function ($user, $password): string {
            $_SERVER['__password.reset.test'] = ['user' => $user, 'password' => $password];

            return 'foo';
        };

        $this->assertSame(PasswordBrokerContract::PASSWORD_RESET, $broker->reset(['password' => 'password', 'token' => 'token'], $callback));
        $this->assertEquals(['user' => $user, 'password' => 'password'], $_SERVER['__password.reset.test']);
    }

    public function testExecutesCallbackInsteadOfSendingNotification(): void
    {
        $executed = false;

        $closure = function () use (&$executed): void {
            $executed = true;
        };

        $broker = $this->getBroker($mocks = $this->getMocks());
        $user = new User;
        $mocks['users']->expects('retrieveByCredentials')->with(['foo'])->returns($user);
        $mocks['tokens']->expects('recentlyCreatedToken')->with($user)->returns(false);
        $mocks['tokens']->expects('create')->with($user)->returns('token');

        $this->assertEquals(PasswordBrokerContract::RESET_LINK_SENT, $broker->sendResetLink(['foo'], $closure));

        $this->assertTrue($executed);
    }

    protected function getBroker($mocks)
    {
        return new PasswordBroker($mocks['tokens'], $mocks['users']);
    }

    protected function getMocks()
    {
        return [
            'tokens' => Double::for(TokenRepositoryInterface::class),
            'users' => Double::for(UserProvider::class),
        ];
    }
}
