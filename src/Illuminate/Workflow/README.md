# Illuminate Workflow

Durable, multi-step workflows for Laravel, inspired by the workflow engines in [Laravel Go](https://github.com/laravel/go-framework) and [Laravel Rust](https://github.com/laravel/rust-framework).

A workflow lets you write a long-running process as one PHP class. Laravel runs each step once, saves what it returned, and carries the run across sleeps, webhooks, deploys, and worker restarts.

## Defining a workflow

```bash
php artisan make:workflow OnboardUser
```

```php
namespace App\Workflows;

use App\Mail\Tips;
use App\Mail\Welcome;
use App\Models\User;
use Illuminate\Contracts\Mail\Mailer;
use Illuminate\Queue\Attributes\Backoff;
use Illuminate\Queue\Attributes\Queue;
use Illuminate\Queue\Attributes\Tries;
use Illuminate\Workflow\Attempt;
use Illuminate\Workflow\Run;
use Illuminate\Workflow\Workflow;

#[Queue('workflows'), Tries(5), Backoff(10, 60)]
class OnboardUser extends Workflow
{
    public function __construct(public int $userId)
    {
    }

    public function handle(Run $run, Mailer $mailer): void
    {
        $run->do('send welcome email', fn () => $mailer->to($this->user())->send(new Welcome));

        $run->sleep(now()->addDays(3));

        $projects = $run->step('count projects', fn () => $this->user()->projects()->count());

        if ($projects > 0) {
            return;
        }

        $run->do('send tips', function (Attempt $attempt) use ($mailer) {
            $mailer->to($this->user())->send(new Tips(idempotencyKey: $attempt->key));
        }, tries: 10);
    }

    protected function user(): User
    {
        return User::findOrFail($this->userId);
    }
}
```

`handle` and every step callback are resolved through the container. A step callback may type-hint `Illuminate\Workflow\Attempt` to read its attempt number, call `$attempt->fail($e)` to fail without retrying, or `$attempt->release($delay)` to try again later.

A workflow's properties are stored as JSON, so they must hold JSON-compatible values such as IDs rather than models. Step return values are stored as JSON and decoded into arrays on replay.

The `#[Queue]`, `#[Connection]`, `#[Tries]`, `#[Backoff]`, and `#[Timeout]` attributes configure where the workflow's advances run and the default retry policy for its steps. Each step may override `tries`, `backoff`, and `timeout`.

### Workflow names

Each run stores the name of its workflow. By default the name is the class name. Give a workflow a stable name that survives class renames with the `#[Name]` attribute:

```php
use Illuminate\Workflow\Attributes\Name;

#[Name('onboarding')]
class OnboardUser extends Workflow
```

Named workflows within `app/Workflows` are discovered automatically. Configure the discovery paths when bootstrapping the application:

```php
->withWorkflows(discover: [__DIR__.'/../app/Workflows', __DIR__.'/../modules/Billing/Workflows'])
```

## Starting and resuming

```php
use Illuminate\Support\Facades\Workflow;

$id = OnboardUser::start($user->id);

$id = Workflow::onQueue('high')->delay(now()->addHour())->start(new OnboardUser($user->id));

Workflow::resume("expenses.{$expense->id}.decision", 'approved');
```

Runs started or resumed inside a database transaction are written as part of that transaction, and their first advance is dispatched only after it commits. If the transaction rolls back, the run never existed. Keep the workflow tables on the same connection as your application data to get this guarantee.

## Testing

```php
Workflow::fake();

OnboardUser::start($user->id);

Workflow::assertStarted(OnboardUser::class, fn (OnboardUser $workflow) => $workflow->userId === $user->id);
```

Run a workflow end to end against an in-memory store, faking steps and moving through time with the usual test helpers:

```php
$run = Workflow::test(new OnboardUser($user->id), steps: ['count projects' => 0])
    ->assertStepRan('send welcome email')
    ->assertSleeping();

$this->travel(3)->days();

$run->advance()->assertCompleted()->assertStepRan('send tips');
```

## Setup

```bash
php artisan make:workflow-table
php artisan migrate
```

Schedule recovery for runs whose advance job was lost, and pruning for finished runs:

```php
Schedule::command('workflow:recover')->everyMinute();
Schedule::command('workflow:prune --hours=168')->daily();
```

Use `workflow:list`, `workflow:show`, `workflow:retry`, and `workflow:cancel` to inspect and manage runs.
