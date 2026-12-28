<?php

namespace Illuminate\Tests\Integration\Session;

use BadMethodCallException;
use Illuminate\Auth\SessionGuard;
use Illuminate\Contracts\Http\Kernel;
use Illuminate\Foundation\Auth\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Session\Middleware\AuthenticateSession;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Orchestra\Testbench\Attributes\WithConfig;
use Orchestra\Testbench\Attributes\WithMigration;
use Orchestra\Testbench\Factories\UserFactory;
use Orchestra\Testbench\TestCase;

use function is_null;

#[WithMigration]
#[WithConfig('app.key', 'base64:IUHRqAQ99pZ0A1MPjbuv1D6ff3jxv0GIvS2qIW4JNU4=')]
final class AuthenticateSessionTest extends TestCase
{
    use RefreshDatabase;

    protected function tearDown(): void
    {
        AuthenticateSession::redirectUsing(fn (): null => null);

        parent::tearDown();
    }

    protected function defineEnvironment($app): void
    {
        $app['config']->set('auth.guards.legacy', ['driver' => 'legacy-session', 'provider' => 'users']);
        $app['config']->set('auth.providers.users.model', User::class);

        Auth::extend('legacy-session', fn ($app, $name, $config): LegacySessionGuard => new LegacySessionGuard(
            $name, Auth::createUserProvider($config['provider']), $app['session.store']
        ));

        $app['config']->set('auth.guards.unchecked', ['driver' => 'unchecked-session', 'provider' => 'users']);

        Auth::extend('unchecked-session', function ($app, $name, $config) {
            $guard = new UncheckedRecallerSessionGuard(
                $name, Auth::createUserProvider($config['provider']), $app['session.store']
            );

            $guard->setCookieJar($app['cookie']);
            $app->refresh('request', $guard, 'setRequest');

            return $guard;
        });

        $app['config']->set('auth.guards.stateless', ['driver' => 'stateless']);

        Auth::viaRequest('stateless', fn () => Auth::guard('web')->user());
    }

    protected function defineRoutes($router): void
    {
        $router->get('login', fn (): string => 'login')->name('login');
        $router->get('without-session', fn (): string => 'ok')->middleware(AuthenticateSession::class);
        $router->get('unprotected', fn (): string => 'ok')->middleware('web');
        $router->get('protected', fn (): string => 'ok')->middleware(['web', AuthenticateSession::class]);
    }

    public function testItPassesThroughWithoutASession(): void
    {
        $this->actingAs(UserFactory::new()->create());

        $this->get('without-session')->assertOk();
    }

    public function testItPassesThroughForGuests(): void
    {
        $this->get('protected')->assertOk()->assertSessionMissing('password_hash_web');
    }

    public function testItPassesThroughForUsersWithoutAPassword(): void
    {
        $this->actingAs(UserFactory::new()->make(['password' => null]));

        $this->get('protected')->assertOk()->assertSessionMissing('password_hash_web');
    }

    public function testItStoresThePasswordHashInTheSession(): void
    {
        $user = UserFactory::new()->create();

        $this->actingAs($user)->get('protected')
            ->assertOk()
            ->assertSessionHas('password_hash_web', $this->hashFor($user));
    }

    public function testItKeepsTheSessionWhenThePasswordHashMatches(): void
    {
        $user = UserFactory::new()->create();

        $this->actingAs($user)
            ->withSession(['password_hash_web' => $this->hashFor($user), 'a' => '1'])
            ->get('protected')
            ->assertOk()
            ->assertSessionHas(['password_hash_web' => $this->hashFor($user), 'a' => '1']);
    }

    public function testItLogsOutWhenThePasswordHashDoesNotMatch(): void
    {
        $user = UserFactory::new()->create();

        $this->actingAs($user)
            ->withSession(['password_hash_web' => 'invalid-password', 'a' => '1'])
            ->getJson('protected')
            ->assertUnauthorized()
            ->assertSessionMissing('password_hash_web')
            ->assertSessionMissing('a');

        $this->assertGuest();
    }

    public function testItRedirectsUsingTheConfiguredCallback(): void
    {
        // The default redirect is registered once the HTTP kernel is resolved...
        $this->app->make(Kernel::class);

        AuthenticateSession::redirectUsing(fn (): string => '/i-wanna-go-home');

        $user = UserFactory::new()->create();

        $this->actingAs($user)
            ->withSession(['password_hash_web' => 'invalid-password'])
            ->get('protected')
            ->assertRedirect('/i-wanna-go-home');
    }

    public function testItAcceptsAValidRememberCookie(): void
    {
        $user = UserFactory::new()->create();

        $this->withRecaller($user, $this->hashFor($user))
            ->withSession(['password_hash_web' => $this->hashFor($user), 'a' => '1'])
            ->get('protected')
            ->assertOk()
            ->assertSessionHas('a', '1');

        $this->assertTrue(Auth::guard()->viaRemember());
    }

    public function testItLogsOutWhenTheRememberedSessionHashDoesNotMatch(): void
    {
        $user = UserFactory::new()->create();

        $this->withRecaller($user, $this->hashFor($user))
            ->withSession(['password_hash_web' => 'invalid-password', 'a' => '1'])
            ->get('protected')
            ->assertRedirect(route('login'))
            ->assertSessionMissing('password_hash_web')
            ->assertSessionMissing('a');
    }

    public function testItIgnoresARememberCookieWithAStaleHash(): void
    {
        $user = UserFactory::new()->create();

        $this->withRecaller($user, $this->hashFor($user).'-stale')
            ->withSession(['a' => '1'])
            ->get('protected')
            ->assertOk()
            ->assertSessionHas('a', '1')
            ->assertSessionMissing('password_hash_web');

        $this->assertGuest();
    }

    public function testItLogsOutARememberedSessionAfterThePasswordChanges(): void
    {
        $user = UserFactory::new()->create();

        $this->withRecaller($user, $this->hashFor($user))->get('unprotected')->assertOk();
        $this->assertAuthenticatedAs($user);

        Auth::forgetGuards();
        $user->forceFill(['password' => Hash::make('new-password')])->save();

        $this->get('protected')->assertRedirect(route('login'));
        $this->assertGuest();
    }

    public function testItLogsOutWhenACustomGuardRemembersTheUserWithoutCheckingTheCookieHash(): void
    {
        $user = UserFactory::new()->create();

        $this->app['config']->set('auth.defaults.guard', 'unchecked');

        $name = Auth::guard('unchecked')->getRecallerName();

        // The built-in guard rejects a stale hash itself, but a custom guard might not...
        $this->withCookie($name, "{$user->getAuthIdentifier()}|{$user->getRememberToken()}|stale-hash")
            ->withSession(['a' => '1'])
            ->get('protected')
            ->assertRedirect(route('login'))
            ->assertSessionMissing('a');
    }

    public function testItUpgradesTheOldFormatPasswordHash(): void
    {
        $user = UserFactory::new()->create();

        // Old cookies and sessions hold the raw password hash instead of its HMAC...
        $this->withRecaller($user, $user->password)
            ->withSession(['password_hash_web' => $user->password, 'a' => '1'])
            ->get('protected')
            ->assertOk()
            ->assertSessionHas(['password_hash_web' => $this->hashFor($user), 'a' => '1']);
    }

    public function testItSupportsGuardsWithoutPasswordHashing(): void
    {
        $user = UserFactory::new()->create();

        $this->app['config']->set('auth.defaults.guard', 'legacy');

        $this->actingAs($user, 'legacy')
            ->withSession(['password_hash_legacy' => $user->password, 'a' => '1'])
            ->get('protected')
            ->assertOk()
            ->assertSessionHas(['password_hash_legacy' => $user->password, 'a' => '1']);
    }

    public function testItPassesThroughWhenTheDefaultGuardIsNotStateful(): void
    {
        $user = UserFactory::new()->create();

        $this->actingAs($user, 'web');

        // A request guard may resolve its user from the session, like Sanctum does...
        $this->app['config']->set('auth.defaults.guard', 'stateless');

        $this->withSession(['a' => '1'])
            ->get('protected')
            ->assertOk()
            ->assertSessionHas('a', '1')
            ->assertSessionMissing('password_hash_stateless');

        $this->assertAuthenticatedAs($user, 'web');
    }

    protected function hashFor($user)
    {
        return Auth::guard('web')->hashPasswordForCookie($user->password);
    }

    protected function withRecaller($user, $hash)
    {
        $name = Auth::guard('web')->getRecallerName();

        return $this->withCookie($name, "{$user->getAuthIdentifier()}|{$user->getRememberToken()}|{$hash}");
    }
}

class LegacySessionGuard extends SessionGuard
{
    public function hashPasswordForCookie($passwordHash): never
    {
        throw new BadMethodCallException;
    }
}

class UncheckedRecallerSessionGuard extends SessionGuard
{
    protected function userFromRecaller($recaller)
    {
        if (! $recaller->valid() || $this->recallAttempted) {
            return;
        }

        $this->recallAttempted = true;

        $this->viaRemember = ! is_null($user = $this->provider->retrieveByToken(
            $recaller->id(), $recaller->token()
        ));

        return $this->viaRemember ? $user : null;
    }
}
