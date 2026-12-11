<?php

namespace Illuminate\Tests\Integration\Workflow;

use Carbon\CarbonImmutable;
use Illuminate\Queue\Attributes\Tries;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Exceptions;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Workflow;
use Illuminate\Workflow\Attributes\PurgeWhenFinished;
use Illuminate\Workflow\Exceptions\StepFailedException;
use Illuminate\Workflow\Exceptions\WorkflowNotFoundException;
use Illuminate\Workflow\Jobs\AdvanceWorkflow;
use Illuminate\Workflow\Jobs\RecoverWorkflow;
use Illuminate\Workflow\Resumed;
use Illuminate\Workflow\Run;
use Illuminate\Workflow\Status;
use Illuminate\Workflow\Workflow as BaseWorkflow;
use Illuminate\Workflow\WorkflowManager;
use Orchestra\Testbench\TestCase;
use RuntimeException;

class DatabaseWorkflowTest extends TestCase
{
    protected function defineEnvironment($app)
    {
        $app['config']->set('database.default', 'testing');
        $app['config']->set('workflow.default', 'database');
        $app['config']->set('workflow.stores.database', ['driver' => 'database', 'connection' => null]);
    }

    protected function defineDatabaseMigrations()
    {
        $this->artisan('make:workflow-table')->assertSuccessful();

        $this->loadMigrationsFrom(database_path('migrations'));
    }

    protected function tearDown(): void
    {
        foreach (File::glob(database_path('migrations/*_create_workflows_table.php')) as $migration) {
            File::delete($migration);
        }

        parent::tearDown();
    }

    public function test_runs_advance_through_the_database_store()
    {
        Queue::fake();

        $id = Workflow::start(new WaitsForApproval(1));

        Queue::assertPushed(AdvanceWorkflow::class, fn ($job) => $job->runId === $id && $job->store === 'database');

        Workflow::advance($id);

        $this->assertSame(Status::Waiting, Workflow::find($id)['record']->status);
        $this->assertSame(Resumed::Delivered, Workflow::resume('expenses.1.decision', 'approved'));

        Workflow::advance($id);

        $record = Workflow::find($id)['record'];

        $this->assertSame(Status::Completed, $record->status);
        $this->assertSame('"approved"', $record->output);
        $this->assertSame('{"expenseId":1}', $record->input);
    }

    public function test_runs_started_in_a_rolled_back_transaction_are_discarded()
    {
        $this->app['config']->set('queue.default', 'sync');

        $advanced = 0;

        Queue::before(function () use (&$advanced) {
            $advanced++;
        });

        try {
            DB::transaction(function () {
                Workflow::start(new WaitsForApproval(2));

                throw new RuntimeException('Rolled back.');
            });
        } catch (RuntimeException) {
            //
        }

        $this->assertSame(0, $advanced);
        $this->assertSame(0, DB::table('workflow_runs')->count());
    }

    public function test_runs_advance_after_the_transaction_commits()
    {
        $this->app['config']->set('queue.default', 'sync');

        $id = DB::transaction(function () {
            $id = Workflow::start(new WaitsForApproval(3));

            $this->assertSame(Status::Pending, Workflow::find($id)['record']->status);

            return $id;
        });

        $this->assertSame(Status::Waiting, Workflow::find($id)['record']->status);
    }

    public function test_commands_manage_runs()
    {
        Queue::fake();

        $id = Workflow::start(new WaitsForApproval(4));

        $other = Workflow::attribute('expense', '4')->start(new WaitsForApproval(5));

        Workflow::advance($other);

        $this->artisan('workflow:list')->expectsOutputToContain($id)->assertSuccessful();
        $this->artisan('workflow:list', ['--attribute' => ['expense=4']])
            ->expectsOutputToContain('expense=4')
            ->doesntExpectOutputToContain($id)
            ->assertSuccessful();
        $this->artisan('workflow:list', ['--attribute' => ['expense']])->assertFailed();
        $this->artisan('workflow:show', ['id' => $id])->expectsOutputToContain(WaitsForApproval::class)->assertSuccessful();
        $this->artisan('workflow:show', ['id' => $other])->expectsOutputToContain('expenses.5.decision')->assertSuccessful();
        $this->artisan('workflow:cancel', ['id' => $other])->assertSuccessful();
        $this->artisan('workflow:recover')->expectsOutputToContain('Scheduled 0 overdue workflow runs.')->assertSuccessful();

        $this->travel(2)->minutes();

        $this->artisan('workflow:recover')->expectsOutputToContain('Scheduled 1 overdue workflow run.')->assertSuccessful();
        $this->artisan('workflow:cancel', ['id' => $id])->assertSuccessful();

        $this->assertSame(Status::Cancelled, Workflow::find($id)['record']->status);

        $this->travel(2)->days();

        $this->artisan('workflow:prune', ['--hours' => 'abc'])->assertFailed();
        $this->artisan('workflow:prune')->expectsOutputToContain('2 finished workflow runs deleted.')->assertSuccessful();

        $this->assertNull(Workflow::find($id));
    }

    public function test_advance_jobs_that_arrive_early_reschedule_the_wake_up()
    {
        Queue::fake();

        $this->freezeSecond();

        $id = Workflow::start(new NapsBriefly);

        Queue::pushed(AdvanceWorkflow::class)->last()->handle($this->app->make(WorkflowManager::class));

        $wakeUp = Queue::pushed(AdvanceWorkflow::class)->last();

        $this->assertSame(now()->addSeconds(30)->getTimestamp(), $wakeUp->wakeAt);

        $this->travel(29)->seconds();

        $wakeUp->handle($this->app->make(WorkflowManager::class));

        $this->assertSame(Status::Waiting, Workflow::find($id)['record']->status);
        $this->assertCount(3, Queue::pushed(AdvanceWorkflow::class));
        $this->assertSame($wakeUp->wakeAt, Queue::pushed(AdvanceWorkflow::class)->last()->wakeAt);

        (new AdvanceWorkflow($id, 'database'))->handle($this->app->make(WorkflowManager::class));

        $this->assertCount(3, Queue::pushed(AdvanceWorkflow::class));

        $this->travel(1)->seconds();

        $wakeUp->handle($this->app->make(WorkflowManager::class));

        $this->assertSame(Status::Completed, Workflow::find($id)['record']->status);
    }

    public function test_the_lease_is_renewed_to_cover_each_step()
    {
        $this->app['config']->set('queue.default', 'sync');
        $this->app['config']->set('workflow.stores.database.lease', 30);

        $this->freezeSecond();

        $id = Workflow::start(new ReadsItsLease);

        $this->assertSame(
            ['quick' => now()->addSeconds(30)->getTimestamp(), 'slow' => now()->addSeconds(150)->getTimestamp()],
            Workflow::find($id)['record']->output === null ? null : json_decode(Workflow::find($id)['record']->output, true),
        );
    }

    public function test_resumes_report_whether_the_run_was_waiting_for_the_value()
    {
        Queue::fake();

        $id = Workflow::claimToken('expenses.8.decision')->start(new WaitsForApproval(8));

        $this->assertSame(Resumed::Buffered, Workflow::resume('expenses.8.decision', 'early'));

        Workflow::advance($id);

        $this->assertSame('"early"', Workflow::find($id)['record']->output);
        $this->assertSame(Resumed::NotFound, Workflow::resume('expenses.8.decision', 'late'));

        $id = Workflow::start(new WaitsBrieflyThenNaps);

        Workflow::advance($id);

        $this->assertSame(Resumed::Delivered, Workflow::resume('reply', 'approve'));
        $this->assertSame(Resumed::Buffered, Workflow::resume('reply', 'reject'));

        Workflow::advance($id);

        $this->assertSame('approve', Workflow::find($id)['record']->attributes['reply']);
        $this->assertSame(Resumed::Buffered, Workflow::resume('reply', 'after'));
    }

    public function test_runs_of_unknown_workflows_are_retried_later()
    {
        Queue::fake();
        Exceptions::fake();

        $this->freezeSecond();

        $id = Workflow::start(new WaitsForApproval(9));

        DB::table('workflow_runs')->where('id', $id)->update(['workflow' => 'deployed-later']);

        Workflow::advance($id);

        $record = Workflow::find($id)['record'];

        $this->assertSame(Status::Waiting, $record->status);
        $this->assertEquals(now()->addMinute(), $record->wakeAt);

        Exceptions::assertReported(fn (WorkflowNotFoundException $e) => $e->workflow === 'deployed-later');

        DB::table('workflow_runs')->where('id', $id)->update(['workflow' => WaitsForApproval::class]);

        $this->travel(1)->minute();

        Workflow::advance($id);

        $this->assertSame(Status::Waiting, Workflow::find($id)['record']->status);
        $this->assertSame(Resumed::Delivered, Workflow::resume('expenses.9.decision', 'approved'));
    }

    public function test_purged_runs_keep_their_data_until_they_succeed()
    {
        $this->app['config']->set('queue.default', 'sync');

        Exceptions::fake();

        FailsUntilFixed::$fixed = false;

        $id = Workflow::start(new FailsUntilFixed('secret'));

        $record = Workflow::find($id)['record'];

        $this->assertSame(Status::Failed, $record->status);
        $this->assertSame('{"payload":"secret"}', $record->input);
        $this->assertStringEndsWith('failed: Not fixed yet.', $record->error);

        Exceptions::assertReported(fn (StepFailedException $e) => $e->getPrevious()->getMessage() === 'Not fixed yet.');

        FailsUntilFixed::$fixed = true;

        $this->assertTrue(Workflow::retry($id));

        $record = Workflow::find($id)['record'];

        $this->assertSame(Status::Completed, $record->status);
        $this->assertTrue($record->purged());
    }

    public function test_recovery_does_not_queue_duplicate_jobs_while_one_is_pending()
    {
        Queue::fake();

        Workflow::start(new WaitsForApproval(10));

        $this->travel(2)->minutes();

        Workflow::recover();
        Workflow::recover();

        Queue::assertPushed(RecoverWorkflow::class, 1);
    }

    public function test_wake_times_are_stored_in_the_application_timezone()
    {
        Queue::fake();

        $timezone = date_default_timezone_get();

        date_default_timezone_set('America/New_York');

        try {
            $wakeAt = CarbonImmutable::now('UTC')->addHour()->startOfSecond();

            $id = Workflow::start(new SleepsUntil($wakeAt->toIso8601String()));

            Workflow::advance($id);

            $record = Workflow::find($id)['record'];

            $this->assertSame(Status::Waiting, $record->status);
            $this->assertSame($wakeAt->getTimestamp(), $record->wakeAt->getTimestamp());
            $this->assertSame('America/New_York', $record->wakeAt->getTimezone()->getName());
        } finally {
            date_default_timezone_set($timezone);
        }
    }
}

class ReadsItsLease extends BaseWorkflow
{
    public function handle(Run $run): array
    {
        $lease = fn () => CarbonImmutable::parse(DB::table('workflow_runs')->where('id', $run->id())->value('leased_until'))->getTimestamp();

        return [
            'quick' => $run->step('quick', $lease),
            'slow' => $run->step('slow', $lease, timeout: 120),
        ];
    }
}

#[PurgeWhenFinished, Tries(1)]
class FailsUntilFixed extends BaseWorkflow
{
    public static bool $fixed = false;

    public function __construct(public string $payload)
    {
    }

    public function handle(Run $run): void
    {
        $run->do('fragile', fn () => static::$fixed ?: throw new RuntimeException('Not fixed yet.'));
    }
}

class NapsBriefly extends BaseWorkflow
{
    public function handle(Run $run): void
    {
        $run->sleep(30);
    }
}

class SleepsUntil extends BaseWorkflow
{
    public function __construct(public string $until)
    {
    }

    public function handle(Run $run): void
    {
        $run->sleepUntil(CarbonImmutable::parse($this->until));
    }
}
