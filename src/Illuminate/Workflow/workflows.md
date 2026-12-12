# Workflows

- [Introduction](#introduction)
- [Installation](#installation)
- [Defining Workflows](#defining-workflows)
    - [Workflow Properties](#workflow-properties)
    - [Steps](#steps)
    - [Sleeping](#sleeping)
    - [Waiting for Input](#waiting-for-input)
    - [Inboxes](#inboxes)
    - [Compensation](#compensation)
    - [Attributes](#attributes)
- [Starting Workflows](#starting-workflows)
    - [Unique Runs](#unique-runs)
    - [Database Transactions](#database-transactions)
- [Deploying Workflows](#deploying-workflows)
- [Handling Failures](#handling-failures)
    - [Retrying Failed Runs](#retrying-failed-runs)
- [Configuration](#configuration)
- [Testing](#testing)
    - [Faking Workflows](#faking-workflows)
    - [Running Workflows in Tests](#running-workflows-in-tests)
- [Managing Workflows](#managing-workflows)

<a name="introduction"></a>
## Introduction

Some processes in your application span minutes, days, or weeks: onboarding a new user, approving an expense, or importing a large file. Workflows let you write such a process as a single PHP class. Laravel records the result of each completed step, reuses it on replay, and carries the run across sleeps, webhooks, deployments, and worker restarts.

<a name="installation"></a>
## Installation

Workflows store their progress in your database. Create the workflow tables and publish the configuration file using the following Artisan commands:

```shell
php artisan make:workflow-table

php artisan migrate

php artisan config:publish workflow
```

Workflows are advanced by your [queue workers](/docs/{{version}}/queues#running-the-queue-worker). You should also [schedule](/docs/{{version}}/scheduling) the `workflow:recover` command, which re-dispatches runs whose queued job was lost, and the `workflow:prune` command, which deletes old finished runs:

```php
use Illuminate\Support\Facades\Schedule;

Schedule::command('workflow:recover')->everyMinute();
Schedule::command('workflow:prune --hours=168')->daily();
```

<a name="defining-workflows"></a>
## Defining Workflows

By default, workflows are stored in the `app/Workflows` directory. You may generate a new workflow using the `make:workflow` Artisan command:

```shell
php artisan make:workflow OnboardUser
```

A workflow's `handle` method describes the process. The method receives an `Illuminate\Workflow\Run` instance, along with any other dependencies resolved by the [service container](/docs/{{version}}/container):

```php
<?php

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
    /**
     * Create a new workflow instance.
     */
    public function __construct(public int $userId) {}

    /**
     * Execute the workflow.
     */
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

    /**
     * Get the user being onboarded.
     */
    protected function user(): User
    {
        return User::findOrFail($this->userId);
    }
}
```

Each advance calls `handle` from the beginning. Put side effects and reads that affect branching, such as a database query or a random choice, inside named steps. A replay uses the recorded values even if the underlying data has changed.

A worker may stop after sending a request but before recording its result. Make that request safe to repeat. The `Attempt` passed to a step provides a stable `$attempt->key` across retries that you can pass to services supporting idempotency keys.

The `Queue`, `Connection`, `Tries`, `Backoff`, and `Timeout` attributes configure where the workflow's advances are queued and the default retry policy for its steps. By default, each step is attempted 3 times, waiting 10 seconds and then 60 seconds between attempts, with no timeout.

<a name="workflow-properties"></a>
### Workflow Properties

A workflow's properties are stored as JSON when the run starts. Use scalars, arrays of JSON values, or properties typed as a specific backed enum. Inside arrays, store the backing value. Starting a workflow with any other object as a property, such as an Eloquent model, will throw an exception; instead, store the model's key and retrieve the model inside a step.

<a name="steps"></a>
### Steps

The `step` method runs a closure and returns its recorded result on replay. The `do` method does the same, but discards the result. Step names must be unique within a run, so steps inside loops should include the loop key in their name, such as `"import chunk {$index}"`:

```php
$total = $run->step('calculate total', fn () => $this->order()->total());

$run->do('send receipt', fn () => $this->sendReceipt($total));
```

Step results are stored as JSON, so objects are returned as arrays, even the first time a step runs. For this reason, steps should return arrays or scalar values.

Call steps, sleeps, waits, and `newToken()` from `handle` or its helpers. Nesting them inside a step callback fails that step immediately.

Each step may override the workflow's `tries`, `backoff`, and `timeout`:

```php
$run->step('charge card', fn () => $gateway->charge($amount), tries: 3, backoff: [5, 30], timeout: 20);
```

> [!WARNING]
> A step's `timeout` does not interrupt its closure. When the closure takes longer than the timeout, the attempt is considered failed once it returns. Closures with side effects should enforce their own timeouts, such as an HTTP client timeout.

<a name="step-attempts"></a>
#### Step Attempts

Step closures are resolved by the service container and may type-hint an `Illuminate\Workflow\Attempt` instance:

```php
use Illuminate\Workflow\Attempt;

$run->do('charge card', function (Attempt $attempt) use ($gateway) {
    $response = $gateway->charge($this->orderId, idempotencyKey: $attempt->key);

    if ($response->rateLimited()) {
        $attempt->release($response->retryAfter());
    }
});
```

The attempt's `number` property contains the attempt number, starting at `1`. The `key` property is unique to the run and step, and may be passed to external services as an idempotency key. When duplicate runs must not repeat a side effect, use a key from your own domain, such as an order ID, instead.

The `fail` method fails the step without retrying it, which is useful for exceptions that retrying cannot fix, such as a deleted model. The `release` method attempts the step again after the given number of seconds. Like [releasing a queued job](/docs/{{version}}/queues#manually-releasing-a-job), releasing a step counts towards its tries.

Each attempt is recorded before its closure runs, so an attempt interrupted by a crashed worker still counts towards the step's tries.

<a name="sleeping"></a>
### Sleeping

Use a queue connection that supports delayed jobs. The `sync` driver runs immediate work inline and leaves delayed starts, sleeps, and retry delays for `workflow:recover` or a manual test advance. Recovery normally waits until a wake-up is at least one lease overdue. Use `Workflow::test()` and `fastForward()` to exercise delays in tests.

The `sleep` method pauses the run for a number of seconds or until a given time. The `sleepUntil` method accepts a time in any timezone:

```php
$run->sleep(3600);

$run->sleep(now()->addDays(3));

$run->sleepUntil($user->localMorning());
```

Unnamed sleeps are numbered in the order they are reached. If you may add or remove sleeps while runs are in flight, you should give each sleep a name:

```php
$run->sleep(3600, 'cool down');
```

<a name="waiting-for-input"></a>
### Waiting for Input

A run may wait for a value delivered to a token by your application, such as from a webhook or a signed approval link. The `waitFor` method waits indefinitely, while the `waitWithin` method returns whether a value was received before the given time:

```php
$decision = $run->waitFor("expenses.{$this->expenseId}.decision");
```

To impose a deadline, use `waitWithin` instead. A value received by the deadline counts even if a worker runs later. A later value cannot satisfy this wait.

```php
[$decision, $received] = $run->waitWithin("expenses.{$this->expenseId}.decision", now()->addDays(2));

if (! $received) {
    // The wait timed out...
}
```

You may deliver a value from anywhere in your application using the `Workflow` facade's `resume` method:

```php
use Illuminate\Support\Facades\Workflow;

$result = Workflow::resume("expenses.{$expense->id}.decision", 'approved');
```

The `resume` method returns an `Illuminate\Workflow\Resumed` enum case:

<div class="content-list" markdown="1">

- `Resumed::Delivered` - The run was waiting for the value and will be advanced to read it.
- `Resumed::Buffered` - The run owns the token but is not waiting for this value, such as a second click after a decision was already delivered, or a value that arrives before the run reaches its wait. The value is kept until the run asks for it, or discarded when the run finishes.
- `Resumed::NotFound` - No unfinished run owns the token, because it never existed, has not been claimed yet, or its run has finished.

</div>

> [!NOTE]
> `Buffered` does not distinguish an early value from a late one. When the difference matters, such as to tell someone their approval came too late, record the decision in your own model and check it before resuming.

<a name="claiming-tokens"></a>
#### Claiming Tokens

A run normally takes ownership of a custom token when it reaches the wait. When a value may arrive before that, such as a webhook racing the run's first steps, you should claim the token when starting the run so the value is buffered instead of lost:

```php
Workflow::claimToken("payments.{$order->id}.confirmed")->start(new CheckoutOrder($order->id));
```

A token is owned by one unfinished run at a time. Claiming a token owned by another run will throw an `Illuminate\Workflow\Exceptions\TokenOwnedException`.

The `newToken` method generates a token unique to the run, which is useful for one-off approval links. Laravel reserves the generated token immediately and records it for replay. A reply can arrive while the link is still being sent. The token is signed with your application key when generated and remains stable across key rotation. Keep `newToken()` calls in the same order across deployments. However, you should still protect the routes that resume them, such as by using [signed URLs](/docs/{{version}}/urls#signed-urls):

```php
$token = $run->newToken();

$run->do('send approval link', fn () => $this->sendApprovalLink($token));

$decision = $run->waitFor($token);
```

<a name="inboxes"></a>
### Inboxes

To receive several values on a single token, such as a thread of comments, you may open an inbox:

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

Each call to `resume` with the inbox's token adds the next value to the inbox:

```php
Workflow::resume("expenses.{$expense->id}.comments", [
    'action' => 'comment',
    'body' => $request->body,
]);
```

A run may read an inbox at most 1,000 times. Each token accepts at most 1,000 values per run, including buffered messages. Additional calls to `resume` throw a `WorkflowException`. A late message remains available for the next inbox read.

<a name="compensation"></a>
### Compensation

When a later step fails, you may undo earlier steps by catching the exception:

```php
$run->do('reserve stock', fn () => $inventory->reserve($this->orderId));

try {
    $run->do('charge card', fn () => $gateway->charge($this->orderId));
    $run->waitFor("payments.{$this->orderId}.confirmed");
    $run->do('ship', fn () => $shipping->ship($this->orderId));
} catch (\Illuminate\Workflow\Exceptions\StepFailedException $e) {
    $run->do('release stock', fn () => $inventory->release($this->orderId));

    throw $e;
}
```

A sleep, a wait, or a retry delay pauses the workflow without entering `catch` blocks, even `catch (Throwable)`. If the step exhausts its attempts, you can catch `StepFailedException` to compensate for it.

Laravel runs each advance in a fresh PHP Fiber. When the workflow pauses, Laravel discards the Fiber and keeps the journal. PHP still runs `finally` blocks during cleanup, so use them to release local resources. Starting another workflow operation from cleanup or throwing an exception there fails the run. Do not suspend or retain the workflow's Fiber yourself.

Compensated runs may not be retried, since the `workflow:retry` command refuses runs that ran further steps after their failure. Instead, start a new run.

When a run is cancelled, the workflow's `cancelled` method is called with the reason. Since the run has already ended, you should undo its work directly or by dispatching jobs, rather than by using steps:

```php
/**
 * Handle the workflow being cancelled.
 */
public function cancelled(string $reason): void
{
    RefundOrder::dispatch($this->orderId);
}
```

<a name="attributes"></a>
### Attributes

Attributes are indexed string values you may use to find runs. You may set attributes when starting a run or from within the workflow:

```php
use Illuminate\Workflow\Filter;

Workflow::attribute('expense', (string) $expense->id)->start(new ApproveExpense($expense->id));

$run->setAttribute('approver', $manager->email);

Workflow::list(new Filter(attributes: ['expense' => $expense->id]));
```

<a name="starting-workflows"></a>
## Starting Workflows

You may start a workflow using its static `start` method, which accepts the workflow's constructor arguments and returns the run's ID. The `Workflow` facade also allows you to configure the run before starting it:

```php
use App\Workflows\OnboardUser;
use Illuminate\Support\Facades\Workflow;

$id = OnboardUser::start($user->id);

$id = Workflow::onQueue('high')
    ->delay(now()->addHour())
    ->start(new OnboardUser($user->id));
```

<a name="unique-runs"></a>
### Unique Runs

Similar to [unique jobs](/docs/{{version}}/queues#unique-jobs), the `startOnce` method starts a run unless an unfinished run already holds the given key:

```php
$started = Workflow::startOnce("imports.{$file}", new ImportFile($file));

$started->id;      // The ID of the new or existing run...
$started->outcome; // StartOutcome::New or StartOutcome::Existing...
```

> [!WARNING]
> Once a run finishes, including when it fails, its key may be used again. You should guard against repeating finished work, such as charging an order twice, using your own records.

<a name="database-transactions"></a>
### Database Transactions

Runs started or resumed inside a database transaction are written as part of that transaction, and their first advance is dispatched only after the transaction commits. If the transaction is rolled back, the run never existed. To receive this guarantee, keep the workflow tables on the same database connection as your application's data.

Inside `handle`, keep a transaction within a single step. A workflow cannot suspend with a Laravel transaction it opened still in progress. Complete the transaction before waiting for another process:

```php
$run->do('reserve stock', fn () => DB::transaction(
    fn () => $inventory->reserve($this->orderId)
));

$run->waitFor("payments.{$this->orderId}.confirmed");
```

<a name="deploying-workflows"></a>
## Deploying Workflows

Each run stores the name of its workflow. By default, the name is the workflow's class name, so renaming a class would break its in-flight runs. Instead, you should give each workflow a stable name using the `Name` attribute. The `make:workflow` command adds this attribute for you.

Named workflows within your application's `app/Workflows` directory are discovered automatically. You may configure the discovered directories using the `withWorkflows` method in your application's `bootstrap/app.php` file:

```php
->withWorkflows(discover: [
    __DIR__.'/../app/Workflows',
    __DIR__.'/../modules/Billing/Workflows',
])
```

To rename a workflow class that does not have a `Name` attribute, give the new class a `Name` attribute containing the old class name, such as `#[Name('App\Workflows\OnboardUser')]`, so its in-flight runs can still be resolved.

A worker that cannot resolve a workflow during a rolling deployment reports the exception and tries again after one lease. After 10 consecutive unsuccessful attempts the run fails. Set `missing_workflow_tries` in `config/workflow.php` to adjust this limit.

In-flight runs replay your current code, so you should change workflows with care:

<div class="content-list" markdown="1">

- Renaming a completed step causes it to run again under its new name, with a new attempt key. Only rename steps when running them again is safe.
- A new property is not set for runs that started before it existed. Give it an explicit default on the property or promoted constructor parameter. A nullable type alone leaves the property uninitialized.
- As with any queued job, restart your queue workers after deploying.

</div>

<a name="handling-failures"></a>
## Handling Failures

When a step runs out of tries, or the `handle` method throws an exception, the run fails. The exception is reported using your application's [exception handler](/docs/{{version}}/errors), the workflow's `failed` method is called, and an `Illuminate\Workflow\Events\WorkflowFailed` event is dispatched. The `WorkflowStarted`, `WorkflowCompleted`, and `WorkflowCancelled` events are dispatched as well.

A run's status is `waiting` whenever it is not being advanced: while it sleeps, waits for a token, or backs off before retrying a step. The `workflow:show` command displays what a run is waiting for.

Exceptions that retrying cannot fix, such as a deleted model, should fail the step immediately using the attempt's [`fail` method](#step-attempts).

<a name="retrying-failed-runs"></a>
### Retrying Failed Runs

Once you have fixed the cause of a failure, you may retry the run from its failed step using the `workflow:retry` command:

```shell
php artisan workflow:retry 01a260f1-e555-75ba-9ddb-daffbdbae0da
```

The `Illuminate\Workflow\Attributes\PurgeWhenFinished` attribute clears a run's payload once it completes or is cancelled. Failed runs keep their payload so that they may be inspected and retried.

<a name="configuration"></a>
## Configuration

Your application's `config/workflow.php` configuration file defines its workflow stores. Each run is advanced by one worker at a time, which holds the run for a lease. The lease is renewed before each step and extended by the step's timeout, so you should set the store's `lease` option, in seconds, above the duration of your slowest step that does not have a timeout.

<a name="testing"></a>
## Testing

<a name="faking-workflows"></a>
### Faking Workflows

You may use the `Workflow` facade's `fake` method to assert that runs were started or resumed without running them:

```php
use App\Workflows\OnboardUser;
use Illuminate\Support\Facades\Workflow;

Workflow::fake();

OnboardUser::start($user->id);

Workflow::assertStarted(
    OnboardUser::class,
    fn (OnboardUser $workflow) => $workflow->userId === $user->id
);
```

<a name="running-workflows-in-tests"></a>
### Running Workflows in Tests

The `test` method runs a workflow against an in-memory store, allowing you to fake step results and move through time using Laravel's [time travel](/docs/{{version}}/mocking#interacting-with-time) helpers:

```php
$run = Workflow::test(new OnboardUser($user->id), steps: ['count projects' => 0])
    ->assertStepRan('send welcome email')
    ->assertSleeping();

$this->travel(3)->days();

$run->advance()
    ->assertCompleted()
    ->assertStepRan('send tips');
```

The `fastForward` method travels to each wake-up and advances the run until it finishes or waits for a token, skipping sleeps, retry backoff, and wait timeouts:

```php
Workflow::test(new OnboardUser($user->id))->fastForward()->assertCompleted();
```

Start options apply to test runs. While you retain a reference to a test run, the `Workflow` facade uses its in-memory store, so your routes and listeners can resume it:

```php
$run = Workflow::claimToken('expenses.1.decision')->test(new ApproveExpense(1));

$this->get(URL::signedRoute('expenses.approve', ['expense' => 1]))->assertOk();

$run->advance()->assertCompleted();
```

A test run's `newToken` method returns the token generated by the workflow's numbered `newToken` call, so you can resume it:

```php
$run->resume($run->newToken(1), 'approved');
```

<a name="managing-workflows"></a>
## Managing Workflows

Laravel provides several Artisan commands to inspect and manage runs:

```shell
php artisan workflow:list --status=waiting --attribute=expense=42

php artisan workflow:show 01a260f1-e555-75ba-9ddb-daffbdbae0da

php artisan workflow:retry 01a260f1-e555-75ba-9ddb-daffbdbae0da

php artisan workflow:cancel 01a260f1-e555-75ba-9ddb-daffbdbae0da
```
