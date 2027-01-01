<?php

namespace Illuminate\Tests\Integration\Foundation\Testing\Concerns;

use Illuminate\Database\Schema\Blueprint;
use Illuminate\Foundation\Auth\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Schema;
use Orchestra\Testbench\Attributes\WithMigration;
use Orchestra\Testbench\TestCase;

#[WithMigration]
final class InteractsWithAuthenticationTest extends TestCase
{
    use RefreshDatabase;

    protected function defineEnvironment($app): void
    {
        $app['config']->set('auth.guards.api', [
            'driver' => 'token',
            'provider' => 'users',
            'hash' => false,
        ]);
    }

    protected function afterRefreshingDatabase(): void
    {
        Schema::table('users', function (Blueprint $table): void {
            $table->renameColumn('name', 'username');
        });

        Schema::table('users', function (Blueprint $table): void {
            $table->tinyInteger('is_active')->default(0);
        });

        User::forceCreate([
            'username' => 'taylorotwell',
            'email' => 'taylorotwell@laravel.com',
            'password' => bcrypt('password'),
            'is_active' => true,
        ]);
    }

    public function testActingAsIsProperlyHandledForSessionAuth(): void
    {
        Route::get('me', function (Request $request): string {
            return 'Hello '.$request->user()->username;
        })->middleware(['auth']);

        $user = User::where('username', '=', 'taylorotwell')->first();

        $this->actingAs($user)
            ->get('/me')
            ->assertSuccessful()
            ->assertSeeText('Hello taylorotwell');
    }

    public function testActingAsIsProperlyHandledForAuthViaRequest(): void
    {
        Route::get('me', function (Request $request): string {
            return 'Hello '.$request->user()->username;
        })->middleware(['auth:api']);

        Auth::viaRequest('api', function ($request) {
            return $request->user();
        });

        $user = User::where('username', '=', 'taylorotwell')->first();

        $this->actingAs($user, 'api')
            ->get('/me')
            ->assertSuccessful()
            ->assertSeeText('Hello taylorotwell');
    }

    public function testActingAsGuestClearsTheUser(): void
    {
        Route::get('me', function (Request $request): string {
            return 'Hello '.$request->user()->username;
        })->middleware(['auth']);
        Route::get('login', function (): string {
            return 'Login';
        })->name('login');

        $user = User::where('username', '=', 'taylorotwell')->first();

        $this->actingAs($user);
        $this->assertAuthenticated();

        $this->get('/me')
            ->assertSuccessful()
            ->assertSeeText('Hello taylorotwell');

        $this->actingAsGuest();
        $this->assertGuest();

        $this->get('/me')
            ->assertRedirect(route('login'));
    }

    public function testGuardCanBePassedAsAnEnum(): void
    {
        Route::get('me', function (Request $request): string {
            return 'Hello '.$request->user(Guard::Api)->username;
        })->middleware(['auth:api']);

        $user = User::where('username', '=', 'taylorotwell')->first();

        $this->actingAs($user, Guard::Api);

        $this->assertAuthenticated(Guard::Api);
        $this->assertAuthenticatedAs($user, Guard::Api);
        $this->assertSame($user, auth(Guard::Api)->user());

        $this->get('/me')
            ->assertSuccessful()
            ->assertSeeText('Hello taylorotwell');

        $this->actingAsGuest(Guard::Api);

        $this->assertGuest(Guard::Api);
    }
}

enum Guard: string
{
    case Api = 'api';
}
