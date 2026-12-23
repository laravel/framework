<?php

namespace Illuminate\Tests\Auth;

use Illuminate\Auth\Passwords\DatabaseTokenRepository;
use Illuminate\Contracts\Auth\CanResetPassword;
use Illuminate\Database\SQLiteConnection;
use Illuminate\Hashing\BcryptHasher;
use Illuminate\Support\Carbon;
use PDO;
use PHPUnit\Framework\TestCase;

use function strlen;

final class AuthDatabaseTokenRepositoryTest extends TestCase
{
    public function testCreateInsertsNewRecordIntoTable(): void
    {
        $repo = $this->getRepo();
        $user = $this->getUser('email');

        $token = $repo->create($user);

        $this->assertIsString($token);
        $this->assertGreaterThan(1, strlen($token));
        $this->assertTrue($repo->exists($user, $token));
    }

    public function testExistReturnsFalseIfNoRowFoundForUser(): void
    {
        $repo = $this->getRepo();

        $this->assertFalse($repo->exists($this->getUser('email'), 'token'));
    }

    public function testExistReturnsFalseIfRecordIsExpired(): void
    {
        $repo = $this->getRepo();
        $user = $this->getUser('email');
        $this->insertToken($repo, 'email', 'token', Carbon::now()->subSeconds(300000));

        $this->assertFalse($repo->exists($user, 'token'));
    }

    public function testExistReturnsTrueIfValidRecordExists(): void
    {
        $repo = $this->getRepo();
        $user = $this->getUser('email');
        $this->insertToken($repo, 'email', 'token', Carbon::now()->subMinutes(10));

        $this->assertTrue($repo->exists($user, 'token'));
    }

    public function testExistReturnsFalseIfInvalidToken(): void
    {
        $repo = $this->getRepo();
        $user = $this->getUser('email');
        $this->insertToken($repo, 'email', 'token', Carbon::now()->subMinutes(10));

        $this->assertFalse($repo->exists($user, 'wrong-token'));
    }

    public function testRecentlyCreatedReturnsFalseIfNoRowFoundForUser(): void
    {
        $repo = $this->getRepo();

        $this->assertFalse($repo->recentlyCreatedToken($this->getUser('email')));
    }

    public function testRecentlyCreatedReturnsTrueIfRecordIsRecentlyCreated(): void
    {
        Carbon::setTestNow($now = Carbon::now());

        $repo = $this->getRepo();
        $user = $this->getUser('email');
        $this->insertToken($repo, 'email', 'token', $now->clone()->subSeconds(59));

        $this->assertTrue($repo->recentlyCreatedToken($user));
    }

    public function testRecentlyCreatedReturnsFalseIfValidRecordExists(): void
    {
        Carbon::setTestNow($now = Carbon::now());

        $repo = $this->getRepo();
        $user = $this->getUser('email');
        $this->insertToken($repo, 'email', 'token', $now->clone()->subSeconds(61));

        $this->assertFalse($repo->recentlyCreatedToken($user));
    }

    public function testDeleteMethodDeletesByToken(): void
    {
        $repo = $this->getRepo();
        $user = $this->getUser('email');
        $this->insertToken($repo, 'email', 'token', Carbon::now());

        $repo->delete($user);

        $this->assertFalse($repo->exists($user, 'token'));
    }

    public function testDeleteExpiredMethodDeletesExpiredTokens(): void
    {
        $repo = $this->getRepo();
        $this->insertToken($repo, 'expired@example.com', 'expired-token', Carbon::now()->subSeconds(3700));
        $this->insertToken($repo, 'recent@example.com', 'recent-token', Carbon::now()->subSeconds(10));

        $repo->deleteExpired();

        $rows = $repo->getConnection()->table('table')->pluck('email')->all();
        $this->assertSame(['recent@example.com'], $rows);
    }

    protected function getRepo(): DatabaseTokenRepository
    {
        $connection = new SQLiteConnection(new PDO('sqlite::memory:'));

        $connection->getSchemaBuilder()->create('table', function ($table): void {
            $table->string('email')->index();
            $table->string('token');
            $table->timestamp('created_at')->nullable();
        });

        return new DatabaseTokenRepository($connection, new BcryptHasher(['rounds' => 4]), 'table', 'key');
    }

    protected function insertToken(DatabaseTokenRepository $repo, $email, $token, Carbon $createdAt): void
    {
        $repo->getConnection()->table('table')->insert([
            'email' => $email,
            'token' => $repo->getHasher()->make($token),
            'created_at' => $createdAt,
        ]);
    }

    protected function getUser($email): CanResetPassword
    {
        return new class($email) implements CanResetPassword
        {
            public function __construct(protected $email)
            {
            }

            public function getEmailForPasswordReset()
            {
                return $this->email;
            }

            public function sendPasswordResetNotification($token): void
            {
                //
            }
        };
    }
}
