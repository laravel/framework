<?php

namespace Illuminate\Tests\Integration\Auth;

use Illuminate\Auth\Access\Events\GateEvaluated;
use Illuminate\Database\Eloquent\Attributes\UsePolicy;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Gate;
use Illuminate\Tests\Integration\Auth\Fixtures\AuthenticationTestUser;
use Illuminate\Tests\Integration\Auth\Fixtures\Models\Policies\Nested\SubTestUserPolicy;
use Illuminate\Tests\Integration\Auth\Fixtures\Policies\AuthenticationTestUserPolicy;
use Illuminate\Tests\Integration\Auth\Fixtures\Policies\Nested\TopTestUserPolicy;
use Orchestra\Testbench\TestCase;

final class GatePolicyResolutionTest extends TestCase
{
    public function testGateEvaluationEventIsFired(): void
    {
        Event::fake();

        Gate::check('foo');

        Event::assertDispatched(GateEvaluated::class);
    }

    public function testPolicyCanBeGuessedUsingClassConventions(): void
    {
        $this->assertInstanceOf(
            AuthenticationTestUserPolicy::class,
            Gate::getPolicyFor(AuthenticationTestUser::class)
        );

        $this->assertInstanceOf(
            AuthenticationTestUserPolicy::class,
            Gate::getPolicyFor(Fixtures\Models\AuthenticationTestUser::class)
        );

        $this->assertNull(
            Gate::getPolicyFor(self::class)
        );
    }

    public function testPolicyCanBeGuessedForParallelClassHierarchies(): void
    {
        $this->assertInstanceOf(
            TopTestUserPolicy::class,
            Gate::getPolicyFor(Fixtures\Models\Nested\TopTestUser::class)
        );
    }

    public function testModelPolicyTakesPrecedenceOverParallelPolicy(): void
    {
        $this->assertTrue(class_exists(Fixtures\Policies\Nested\SubTestUserPolicy::class));

        $this->assertInstanceOf(
            SubTestUserPolicy::class,
            Gate::getPolicyFor(Fixtures\Models\Nested\SubTestUser::class)
        );
    }

    public function testPolicyCanBeGuessedUsingCallback(): void
    {
        Gate::guessPolicyNamesUsing(function () {
            return AuthenticationTestUserPolicy::class;
        });

        $this->assertInstanceOf(
            AuthenticationTestUserPolicy::class,
            Gate::getPolicyFor(AuthenticationTestUser::class)
        );
    }

    public function testPolicyCanBeGuessedMultipleTimes(): void
    {
        Gate::guessPolicyNamesUsing(function (): array {
            return [
                'App\\Policies\\TestUserPolicy',
                AuthenticationTestUserPolicy::class,
            ];
        });

        $this->assertInstanceOf(
            AuthenticationTestUserPolicy::class,
            Gate::getPolicyFor(AuthenticationTestUser::class)
        );
    }

    public function testPolicyCanBeGivenByAttribute(): void
    {
        Gate::guessPolicyNamesUsing(fn (): array => [AuthenticationTestUserPolicy::class]);

        $this->assertInstanceOf(PostPolicy::class, Gate::getPolicyFor(Post::class));
    }

    public function testPolicyGivenByAttributeIsInheritedByChildClasses(): void
    {
        $this->assertInstanceOf(PostPolicy::class, Gate::getPolicyFor(ChildPost::class));
        $this->assertInstanceOf(PostPolicy::class, Gate::getPolicyFor(GrandchildPost::class));
    }

    public function testPolicyGivenByAttributeOnChildClassOverridesParentAttribute(): void
    {
        $this->assertInstanceOf(AudioPostPolicy::class, Gate::getPolicyFor(AudioPost::class));
    }

    public function testRegisteredPolicyTakesPrecedenceOverInheritedAttribute(): void
    {
        Gate::policy(ChildPost::class, AudioPostPolicy::class);

        $this->assertInstanceOf(AudioPostPolicy::class, Gate::getPolicyFor(ChildPost::class));
    }

    public function testGuessedPolicyTakesPrecedenceOverInheritedAttribute(): void
    {
        Gate::guessPolicyNamesUsing(fn (): array => [AuthenticationTestUserPolicy::class]);

        $this->assertInstanceOf(AuthenticationTestUserPolicy::class, Gate::getPolicyFor(ChildPost::class));
    }
}

#[UsePolicy(PostPolicy::class)]
class Post extends Model
{
}

class ChildPost extends Post
{
}

class GrandchildPost extends ChildPost
{
}

#[UsePolicy(AudioPostPolicy::class)]
class AudioPost extends Post
{
}

class PostPolicy
{
}

class AudioPostPolicy
{
}
