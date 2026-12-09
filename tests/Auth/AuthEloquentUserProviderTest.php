<?php

namespace Illuminate\Tests\Auth;

use Illuminate\Auth\Authenticatable as AuthenticatableTrait;
use Illuminate\Auth\EloquentUserProvider;
use Illuminate\Auth\GenericUser;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Contracts\Hashing\Hasher;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Hashing\BcryptHasher;
use Illuminate\Tests\Database\Concerns\RestoresConnectionResolver;
use JMac\Testing\Double;
use JMac\Testing\Integrations\PHPUnit\VerifiesDoubles;
use PHPUnit\Framework\TestCase;

class AuthEloquentUserProviderTest extends TestCase
{
    use RestoresConnectionResolver;
    use VerifiesDoubles;

    public function testRetrieveByIDReturnsUser(): void
    {
        $user = $this->newProvider()->retrieveById(3);

        $this->assertInstanceOf(EloquentProviderUserStub::class, $user);
        $this->assertSame('taylor', $user->name);
    }

    public function testRetrieveByTokenReturnsUser(): void
    {
        $user = $this->newProvider()->retrieveByToken(3, 'a');

        $this->assertInstanceOf(EloquentProviderUserStub::class, $user);
        $this->assertSame('taylor', $user->name);
    }

    public function testRetrieveTokenWithBadIdentifierReturnsNull(): void
    {
        $this->assertNull($this->newProvider()->retrieveByToken(99, 'a'));
    }

    public function testRetrievingWithOnlyPasswordCredentialReturnsNull(): void
    {
        $user = $this->newProvider()->retrieveByCredentials(['api_password' => 'foo']);

        $this->assertNull($user);
    }

    public function testRetrieveByBadTokenReturnsNull(): void
    {
        $provider = $this->newProvider();

        $this->assertNull($provider->retrieveByToken(1, 'a'));
        $this->assertNull($provider->retrieveByToken(3, 'b'));
    }

    public function testRetrieveByCredentialsReturnsUser(): void
    {
        $user = $this->newProvider()->retrieveByCredentials(['username' => 'dayle', 'password' => 'foo', 'group' => ['one', 'two']]);

        $this->assertInstanceOf(EloquentProviderUserStub::class, $user);
        $this->assertSame('taylor', $user->name);
    }

    public function testRetrieveByCredentialsAcceptsCallback(): void
    {
        $user = $this->newProvider()->retrieveByCredentials([function ($builder): void {
            $builder->where('username', 'dayle');
            $builder->whereIn('group', ['one', 'two']);
        }]);

        $this->assertSame('taylor', $user->name);
    }

    public function testRetrieveByCredentialsWithMultiplyPasswordsReturnsNull(): void
    {
        $user = $this->newProvider()->retrieveByCredentials([
            'password' => 'dayle',
            'password2' => 'night',
        ]);

        $this->assertNull($user);
    }

    public function testCredentialValidation(): void
    {
        $hasher = new BcryptHasher(['rounds' => 4]);
        $provider = new EloquentUserProvider($hasher, 'foo');
        $user = new GenericUser(['password' => $hasher->make('plain')]);
        $result = $provider->validateCredentials($user, ['password' => 'plain']);

        $this->assertTrue($result);
    }

    public function testCredentialValidationFailed(): void
    {
        $hasher = new BcryptHasher(['rounds' => 4]);
        $provider = new EloquentUserProvider($hasher, 'foo');
        $user = new GenericUser(['password' => $hasher->make('plain')]);
        $result = $provider->validateCredentials($user, ['password' => 'wrong']);

        $this->assertFalse($result);
    }

    public function testCredentialValidationFailsGracefullyWithNullPassword(): void
    {
        $hasher = Double::for(Hasher::class);
        $hasher->expects('check')->never();
        $provider = new EloquentUserProvider($hasher, 'foo');
        $user = Double::for(Authenticatable::class);
        $user->expects('getAuthPassword')->returns(null);
        $result = $provider->validateCredentials($user, ['password' => 'plain']);

        $this->assertFalse($result);
    }

    public function testRehashPasswordIfRequired(): void
    {
        $hasher = new BcryptHasher(['rounds' => 5]);
        $provider = $this->newProvider($hasher);
        $user = EloquentProviderUserStub::find(3);
        $user->forceFill(['password' => (new BcryptHasher(['rounds' => 4]))->make('plain')])->save();

        $provider->rehashPasswordIfRequired($user, ['password' => 'plain']);

        $hash = $user->fresh()->password;
        $this->assertTrue($hasher->check('plain', $hash));
        $this->assertFalse($hasher->needsRehash($hash));
    }

    public function testDontRehashPasswordIfNotRequired(): void
    {
        $hasher = Double::for(Hasher::class);
        $hasher->expects('needsRehash')->with('hash')->returns(false);
        $hasher->expects('make')->never();

        $provider = $this->newProvider($hasher);
        $user = EloquentProviderUserStub::find(3);
        $provider->rehashPasswordIfRequired($user, ['password' => 'plain']);

        $this->assertSame('hash', $user->fresh()->password);
    }

    public function testModelsCanBeCreated(): void
    {
        $hasher = new BcryptHasher;
        $provider = new EloquentUserProvider($hasher, EloquentProviderUserStub::class);
        $model = $provider->createModel();

        $this->assertInstanceOf(EloquentProviderUserStub::class, $model);
    }

    public function testRegistersQueryHandler(): void
    {
        $callback = function ($builder): void {
            $builder->whereIn('group', ['one', 'two']);
        };

        $provider = $this->newProvider();
        $provider->withQuery($callback);
        $user = $provider->retrieveByCredentials([function ($builder): void {
            $builder->where('username', 'dayle');
        }]);

        $this->assertSame('taylor', $user->name);
        $this->assertSame($callback, $provider->getQueryCallback());
    }

    protected function newProvider(?Hasher $hasher = null)
    {
        $pdo = $this->useInMemoryConnection()->getPdo();
        $pdo->exec('create table "users" ("id" integer primary key, "username" text, "group" text, "name" text, "remember_token" text, "password" text)');
        $pdo->exec("insert into \"users\" values (1, 'dayle', 'three', 'other', null, null)");
        $pdo->exec("insert into \"users\" values (2, 'sam', 'one', 'third', null, null)");
        $pdo->exec("insert into \"users\" values (3, 'dayle', 'two', 'taylor', 'a', 'hash')");

        return new EloquentUserProvider($hasher ?? new BcryptHasher, EloquentProviderUserStub::class);
    }
}

class EloquentProviderUserStub extends Model implements Authenticatable
{
    use AuthenticatableTrait;

    protected $table = 'users';

    public $timestamps = false;
}
