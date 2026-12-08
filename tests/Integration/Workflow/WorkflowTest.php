<?php

namespace Illuminate\Tests\Integration\Workflow;

use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Queue;
use Illuminate\Workflow\Events\RunCompleted;
use Illuminate\Workflow\Jobs\AdvanceWorkflow;
use Illuminate\Workflow\Run;
use Illuminate\Workflow\Status;
use Illuminate\Workflow\Stores\MemoryStore;
use Illuminate\Workflow\Workflow;
use Illuminate\Workflow\WorkflowManager;
use Orchestra\Testbench\TestCase;

class WorkflowTest extends TestCase
{
    protected function defineEnvironment($app)
    {
        $app['config']->set('workflow.store', 'memory');
        $app['config']->set('queue.default', 'sync');
    }

    public function test_workflow_runs_steps_to_completion()
    {
        Event::fake([RunCompleted::class]);

        $manager = $this->app->make(WorkflowManager::class);
        $manager->register(CompletesImmediately::class);

        $id = $manager->start(new CompletesImmediately(name: 'Taylor'));

        $found = $manager->find($id);

        $this->assertNotNull($found);
        $this->assertSame(Status::Completed, $found['record']->status);
        $this->assertSame('"hello Taylor"', $found['record']->output);
        $this->assertCount(1, $found['entries']);
        $this->assertSame('greet', $found['entries'][0]->name);

        Event::assertDispatched(RunCompleted::class, fn ($event) => $event->runId === $id);
    }

    public function test_workflow_sleeps_and_resumes()
    {
        Queue::fake();

        $manager = $this->app->make(WorkflowManager::class);
        $manager->register(SleepsThenFinishes::class);

        $id = $manager->start(new SleepsThenFinishes);

        // Sync queue was faked, so drive the first advance manually.
        $manager->advance($id);

        $found = $manager->find($id);

        $this->assertSame(Status::Waiting, $found['record']->status);
        $this->assertNotNull($found['record']->wakeAt);

        // Complete the sleep by advancing after wake time via replacement clock:
        // record the sleep as due by claiming and advancing with empty journal wake.
        $store = $manager->store();
        $this->assertInstanceOf(MemoryStore::class, $store);

        // Force wake_at into the past by releasing isn't exposed; instead call
        // advance again after manually adjusting via a second advance once wake passed.
        // Memory store suspends until wakeAt; claim while waiting with expired wake works
        // when status is waiting and lease free — but step/sleep checks wakeAt.
        // For the test, re-record sleep entry as completed by advancing after setting wake.
        $entries = $store->entries($id);
        $this->assertSame('sleep', $entries[0]->kind->value);

        // Directly complete by waiting until wake — use advance with the sleep already
        // pending; MemoryStore claim works. Run.sleep will see wakeAt in future and
        // re-suspend. So set the entry wake_at to the past through store record after claim.
        $claim = $store->claim($id, 60);
        $this->assertSame('claimed', strtolower($claim->state->name));

        $entry = $claim->entries[0];
        $entry->wakeAt = new \DateTimeImmutable('-1 second');
        $store->record($id, $claim->lease, $entry);
        $store->release(
            $id,
            $claim->lease,
            new \Illuminate\Workflow\Outcome(Status::Waiting, wakeAt: new \DateTimeImmutable('-1 second')),
            new \DateTimeImmutable,
        );

        $manager->advance($id);

        $found = $manager->find($id);

        $this->assertSame(Status::Completed, $found['record']->status);
        $this->assertTrue(
            collect($found['entries'])->contains(fn ($e) => $e->name === 'after sleep')
        );
    }

    public function test_wait_for_token_and_resume()
    {
        Queue::fake();

        $manager = $this->app->make(WorkflowManager::class);
        $manager->register(WaitsForApproval::class);

        $id = $manager->start(new WaitsForApproval(expenseId: 42));
        $manager->advance($id);

        $found = $manager->find($id);
        $this->assertSame(Status::Waiting, $found['record']->status);

        $resumed = $manager->resume('expenses.42.decision', 'approved');
        $this->assertSame('delivered', $resumed->value);

        // Resume schedules an advance job under the fake queue.
        Queue::assertPushed(AdvanceWorkflow::class);

        $manager->advance($id);

        $found = $manager->find($id);
        $this->assertSame(Status::Completed, $found['record']->status);
        $this->assertSame('"approved"', $found['record']->output);
    }

    public function test_start_once_deduplicates_unfinished_runs()
    {
        Queue::fake();

        $manager = $this->app->make(WorkflowManager::class);
        $manager->register(WaitsForApproval::class);

        $first = $manager->startOnce('expenses.7', new WaitsForApproval(expenseId: 7));
        $this->assertSame('new', $first->outcome->value);

        $second = $manager->startOnce('expenses.7', new WaitsForApproval(expenseId: 7));
        $this->assertSame('existing', $second->outcome->value);
        $this->assertSame($first->id, $second->id);
    }

    public function test_step_results_are_replayed_on_later_advances()
    {
        Queue::fake();

        CompletesWithCounter::$invocations = 0;

        $manager = $this->app->make(WorkflowManager::class);
        $manager->register(CompletesWithCounter::class);

        $id = $manager->start(new CompletesWithCounter);
        $manager->advance($id);

        $this->assertSame(1, CompletesWithCounter::$invocations);
        $this->assertSame(Status::Completed, $manager->find($id)['record']->status);

        // Advancing a completed run is a no-op.
        $manager->advance($id);
        $this->assertSame(1, CompletesWithCounter::$invocations);
    }
}

class CompletesImmediately extends Workflow
{
    public function __construct(public string $name)
    {
    }

    public function handle(Run $run): string
    {
        return $run->step('greet', fn () => 'hello '.$this->name);
    }
}

class SleepsThenFinishes extends Workflow
{
    public function handle(Run $run): void
    {
        $run->sleep(3600, 'nap');
        $run->do('after sleep', fn () => null);
    }
}

class WaitsForApproval extends Workflow
{
    public function __construct(public int $expenseId)
    {
    }

    public function handle(Run $run): string
    {
        return $run->waitFor('expenses.'.$this->expenseId.'.decision');
    }
}

class CompletesWithCounter extends Workflow
{
    public static int $invocations = 0;

    public function handle(Run $run): int
    {
        return $run->step('count', function () {
            return ++static::$invocations;
        });
    }
}
