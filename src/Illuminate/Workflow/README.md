# Illuminate Workflow

Durable, multi-step workflows for Laravel, inspired by the workflow engines in [Laravel Go](https://github.com/laravel/go-framework) and [Laravel Rust](https://github.com/laravel/rust-framework).

A workflow lets you write a long-running process as one PHP class. Laravel runs each step once, saves what it returned, and carries the run across sleeps, webhooks, deploys, and worker restarts.

## Setup

```bash
php artisan make:workflow-table
php artisan migrate
php artisan config:publish workflow
```

Advances run on your queue workers. Schedule recovery for runs whose advance job was lost, and pruning for finished runs:

```php
Schedule::command('workflow:recover')->everyMinute();
Schedule::command('workflow:prune --hours=168')->daily();
```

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
use Illuminate\Workflow\Attributes\Name;
use Illuminate\Workflow\Run;
use Illuminate\Workflow\Workflow;

#[Name('onboard-user'), Queue('workflows'), Tries(5), Backoff(10, 60)]
class OnboardUser extends Workflow
{
    public function __construct(public int $userId)
    {
    }

    public function handle(Run $run, Mailer $mailer): void
    {
        $run->do('send welcome email', fn () => $mailer->to($this->user())->send(new Welcome));

        $run->sleep(now()->addDays(3), 'onboarding delay');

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

`handle` is called again from the top every time the run advances. Completed steps return their saved value instead of running again, so everything with a side effect belongs inside a step.

The `#[Queue]`, `#[Connection]`, `#[Tries]`, `#[Backoff]`, and `#[Timeout]` attributes configure where the workflow's advances run and the default retry policy for its steps. By default, each step is tried 3 times, waiting 10 seconds and then 60 seconds between tries, with no timeout.

### Workflow properties

A workflow's properties are stored as JSON when the run starts. They may hold scalars, arrays, and backed enums. Starting a workflow that holds any other object, such as an Eloquent model, throws an exception, so store the model's key and load it inside a step.

### Steps

`$run->step($name, $callback)` runs the callback once and returns its result. `$run->do()` does the same but discards the result. Step names must be unique within a run; inside loops, include the loop key in the name, such as `"import chunk {$index}"`.

Step results are stored as JSON, so objects come back as arrays, even the first time the step runs. Return arrays or scalars from steps.

Each step may override the workflow's `tries`, `backoff`, and `timeout`:

```php
$run->step('charge card', fn () => $gateway->charge($amount), tries: 3, backoff: [5, 30], timeout: 20);
```

A step's `timeout` does not interrupt the callback. When the callback takes longer than its timeout, the attempt counts as failed after it returns, so callbacks with side effects should enforce their own timeouts, such as an HTTP client timeout.

The step callback is resolved through the container and may type-hint `Illuminate\Workflow\Attempt`:

- `$attempt->number` is the attempt number, starting at 1.
- `$attempt->key` is unique to the run and step. Pass it to external services as an idempotency key. When duplicate runs must not repeat a side effect, use a key from your own domain, such as an order ID, instead.
- `$attempt->fail($e)` fails the step without retrying.
- `$attempt->release($delay)` tries again later. Like releasing a queued job, a release counts towards the step's tries.

Each attempt is recorded before its callback runs, so an attempt interrupted by a crashed worker still counts towards the step's tries.

### Sleeping

```php
$run->sleep(3600);                       // seconds
$run->sleep(now()->addDays(3));
$run->sleepUntil($user->localMorning()); // any timezone
```

Unnamed sleeps are numbered in the order they are reached. If you may add or remove sleeps while runs are in flight, name them: `$run->sleep(3600, 'cool down')`.

### Waiting for input

A run may wait for a value delivered to a token by your application, such as a webhook or a signed approval link:

```php
$decision = $run->waitFor("expenses.{$this->expenseId}.decision");

[$decision, $received] = $run->waitWithin("expenses.{$this->expenseId}.decision", now()->addDays(2));

if (! $received) {
    // The wait timed out...
}
```

Deliver the value from anywhere in your application:

```php
use Illuminate\Support\Facades\Workflow;
use Illuminate\Workflow\Resumed;

$result = Workflow::resume("expenses.{$expense->id}.decision", 'approved');
```

`resume` returns a `Resumed` case:

- `Resumed::Delivered`: the run was waiting for the value and will be advanced to read it.
- `Resumed::Buffered`: the run owns the token but is not waiting for this value, such as a second click after a decision was already delivered, or a value that arrives before the run reaches its wait. The value is kept until the run asks for it, or discarded when the run finishes.
- `Resumed::NotFound`: no unfinished run owns the token, because it never existed, has not been claimed yet, or its run has finished.

`Buffered` does not tell an early value from a late one. When the difference matters, such as to tell someone their approval came too late, record the decision in your own model and check it before resuming.

A run only owns a token once it reaches the wait. When a value may arrive before that, such as a webhook racing the run's first steps, claim the token when starting the run so the value is buffered instead of lost:

```php
Workflow::claimToken("payments.{$order->id}.confirmed")->start(new CheckoutOrder($order->id));
```

A token is owned by one unfinished run at a time; claiming a token that another run owns throws a `TokenOwnedException`.

`$run->newToken()` generates a token unique to the run, such as for a one-off approval link. Tokens are signed with your application key, so they cannot be guessed from the run ID. Still protect the routes that resume them, such as with signed URLs.

To receive several values on one token, such as a comment thread, open an inbox:

```php
$inbox = $run->inbox("expenses.{$this->expenseId}.comments");

for ($round = 1; ; $round++) {
    [$comment, $received] = $inbox->nextWithin(now()->addWeek());

    if (! $received || $comment['action'] === 'approve') {
        break;
    }

    $run->do("notify employee {$round}", fn () => $this->notifyEmployee($comment));
}
```

Each `Workflow::resume()` call on the inbox's token adds the next value:

```php
Workflow::resume("expenses.{$expense->id}.comments", ['action' => 'comment', 'body' => $request->body]);
```

A run may read an inbox at most 1,000 times.

### Compensation

When a later step fails, you may undo earlier ones by catching the exception:

```php
$run->do('reserve stock', fn () => $inventory->reserve($this->orderId));

try {
    $run->do('charge card', fn () => $gateway->charge($this->orderId));
    $run->waitFor("payments.{$this->orderId}.confirmed");
    $run->do('ship', fn () => $shipping->ship($this->orderId));
} catch (Throwable $e) {
    $run->do('release stock', fn () => $inventory->release($this->orderId));

    throw $e;
}
```

Compensation must not be retried: `workflow:retry` refuses runs that ran further steps after the failure. Start a new run instead.

When a run is cancelled, the workflow's `cancelled` method is called with the reason. The run has already ended, so undo its work directly or by dispatching jobs, rather than with steps:

```php
public function cancelled(string $reason): void
{
    RefundOrder::dispatch($this->orderId);
}
```

Waiting and sleeping end the current advance by throwing an internal exception, which a `catch (Throwable)` also catches. Once a run is suspended, every further step, sleep, or wait in the same advance rethrows the suspension, and the advance ends as suspended even if the exception is swallowed, so compensating steps only run for real failures. Keep compensation inside steps.

### Attributes

Attributes are indexed string values used to find runs:

```php
Workflow::attribute('expense', (string) $expense->id)->start(new ApproveExpense($expense->id));

$run->setAttribute('approver', $manager->email);

Workflow::list(new Filter(attributes: ['expense' => $expense->id]));
```

### Workflow names and deploys

Each run stores the name of its workflow. By default the name is the class name, so renaming a class breaks its in-flight runs. Give each workflow a stable name with the `#[Name]` attribute; `make:workflow` adds one for you. Named workflows within `app/Workflows` are discovered automatically. Configure the discovery paths when bootstrapping the application:

```php
->withWorkflows(discover: [__DIR__.'/../app/Workflows', __DIR__.'/../modules/Billing/Workflows'])
```

To rename a workflow class that has no `#[Name]`, give the new class a `#[Name]` holding the old class name, such as `#[Name('App\Workflows\OnboardUser')]`, so its in-flight runs still resolve.

When a worker advances a run whose workflow it cannot resolve, such as an old worker during a rolling deploy, it reports the exception and tries the run again later instead of failing it.

Runs in flight replay your current code, so change workflows with care:

- Renaming a completed step makes it run again under its new name, with a new `$attempt->key`. Rename steps only when running them again is safe.
- A new property is not set for runs that started before it existed. Give it a default value outside the constructor or make it nullable.
- Restart your queue workers after deploying, as with any queued job.

## Starting runs

```php
use Illuminate\Support\Facades\Workflow;

$id = OnboardUser::start($user->id);

$id = Workflow::onQueue('high')->delay(now()->addHour())->start(new OnboardUser($user->id));
```

`startOnce` starts a run unless an unfinished run already holds the key, like a unique job. Once that run finishes, the key may be used again, so guard against repeating finished work, such as charging an order twice, with your own records:

```php
$started = Workflow::startOnce("imports.{$file}", new ImportFile($file));

$started->id;      // The ID of the new or existing run
$started->outcome; // StartOutcome::New or StartOutcome::Existing
```

Runs started or resumed inside a database transaction are written as part of that transaction, and their first advance is dispatched only after it commits. If the transaction rolls back, the run never existed. Keep the workflow tables on the same connection as your application data to get this guarantee.

## Failures

When a step runs out of tries, or `handle` throws, the run fails. The exception is reported through your application's exception handler, the workflow's `failed` method is called, and a `WorkflowFailed` event is dispatched. `WorkflowStarted`, `WorkflowCompleted`, and `WorkflowCancelled` events are dispatched too.

A run's status is `waiting` whenever it is not being advanced: while it sleeps, waits for a token, or backs off before retrying a step. `workflow:show` lists what it is waiting for.

Exceptions that retrying cannot fix, such as a deleted model, should fail the step at once with `$attempt->fail($e)`.

Fix the cause, then retry the run from its failed step:

```bash
php artisan workflow:retry 01a260f1-e555-75ba-9ddb-daffbdbae0da
```

`#[PurgeWhenFinished]` clears a run's payload once it completes or is cancelled. Failed runs keep their payload so they may be inspected and retried.

## Configuration

`config/workflow.php` defines the workflow stores. Each run is advanced by one worker at a time, which holds the run for a lease. The lease is renewed before each step and extended by the step's timeout; set the store's `lease`, in seconds, above your slowest step that has no timeout.

## Testing

Fake the facade to assert that runs were started or resumed without running them:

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

`fastForward` travels to each wake-up and advances the run until it finishes or waits for a token, which skips sleeps, retry backoff, and wait timeouts:

```php
Workflow::test(new OnboardUser($user->id))->fastForward()->assertCompleted();
```

Start options apply to test runs, and while a test run is active the `Workflow` facade uses its in-memory store, so your routes and listeners can resume it:

```php
$run = Workflow::claimToken('expenses.1.decision')->test(new ApproveExpense(1));

$this->get(URL::signedRoute('expenses.approve', ['expense' => 1]))->assertOk();

$run->advance()->assertCompleted();
```

A test run's `newToken($number)` returns the token that the workflow's numbered `$run->newToken()` call generated, so you can resume it.

## Operating workflows

```bash
php artisan workflow:list --status=waiting --attribute=expense=42
php artisan workflow:show 01a260f1-e555-75ba-9ddb-daffbdbae0da
php artisan workflow:retry 01a260f1-e555-75ba-9ddb-daffbdbae0da
php artisan workflow:cancel 01a260f1-e555-75ba-9ddb-daffbdbae0da
```
