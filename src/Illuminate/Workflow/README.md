# Illuminate Workflow

Durable, multi-step workflows for Laravel. Ported from the workflow engines in [Laravel Go](https://github.com/laravel/go-framework) and [Laravel Rust](https://github.com/laravel/rust-framework).

A workflow lets you write a long-running process as one PHP class. Laravel runs each step once, saves what it returned, and carries the run across sleeps, webhooks, deploys, and worker restarts.

## Defining a workflow

```php
use Illuminate\Workflow\Run;
use Illuminate\Workflow\Workflow;

class OnboardUser extends Workflow
{
    public function __construct(public int $userId)
    {
    }

    public function handle(Run $run): void
    {
        $run->do('send welcome email', fn () => $this->sendWelcomeEmail());

        $run->sleep(3 * 24 * 60 * 60);

        $projects = $run->step('count projects', fn () => $this->countProjects());

        if ($projects > 0) {
            return;
        }

        $run->do('send tips', fn () => $this->sendTips());
    }
}
```

Register workflows when bootstrapping your application:

```php
->withWorkflows([
    OnboardUser::class,
])
```

## Starting and resuming

```php
use Illuminate\Support\Facades\Workflow;

$id = Workflow::start(new OnboardUser(userId: $user->id));

Workflow::resume('expenses.'.$expenseId.'.decision', 'approved');
```

Publish the database tables when using the `database` store:

```bash
php artisan vendor:publish --tag=workflow-migrations
php artisan migrate
```

## Stores

Set `WORKFLOW_STORE=database` (default) or `memory`. The memory store is intended for tests and loses every run when the process exits.
