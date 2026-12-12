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
use Illuminate\Workflow\Entry;
use Illuminate\Workflow\Exceptions\LeaseLostException;
use Illuminate\Workflow\Exceptions\StepFailedException;
use Illuminate\Workflow\Exceptions\WorkflowException;
use Illuminate\Workflow\Exceptions\WorkflowNotFoundException;
use Illuminate\Workflow\Jobs\AdvanceWorkflow;
use Illuminate\Workflow\Jobs\RecoverWorkflow;
use Illuminate\Workflow\Kind;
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

    public function test_suspending_in_a_transaction_rolls_back_and_fails_the_run()
    {
        Queue::fake();
        Exceptions::fake();

        $id = Workflow::start(new WaitsInTransaction);
        Workflow::advance($id);

        $run = Workflow::find($id);
        $this->assertSame(Status::Failed, $run['record']->status);
        $this->assertStringContainsString('Cannot suspend a workflow inside a database transaction', $run['record']->error);
        $this->assertEmpty($run['entries']);
        $this->assertDatabaseCount('workflow_waits', 0);
        $this->assertSame(0, DB::transactionLevel());
        $this->assertFalse(DB::getPdo()->inTransaction());
    }

    public function test_manual_transactions_are_cleaned_up_without_rolling_back_the_callers_transaction()
    {
        Queue::fake();
        Exceptions::fake();

        DB::transaction(function () {
            $id = Workflow::start(new LeavesTransactionOpen);
            Workflow::advance($id);

            $this->assertSame(Status::Failed, Workflow::find($id)['record']->status);
            $this->assertStringContainsString('Cannot suspend', Workflow::find($id)['record']->error);
            $this->assertSame(1, DB::transactionLevel());
            $this->assertTrue(DB::getPdo()->inTransaction());

            $next = Workflow::start(new CommitsBeforeWaiting);
            Workflow::advance($next);
            $this->assertSame(Status::Waiting, Workflow::find($next)['record']->status);
            $this->assertSame(1, DB::transactionLevel());
        });

        $this->assertFalse(DB::getPdo()->inTransaction());
    }

    public function test_cleanup_cannot_leave_a_transaction_open_on_another_connection()
    {
        Queue::fake();
        Exceptions::fake();

        config(['database.connections.secondary' => config('database.connections.testing')]);

        $id = Workflow::start(new OpensTransactionDuringCleanup);
        Workflow::advance($id);

        $this->assertSame(Status::Failed, Workflow::find($id)['record']->status);
        $this->assertStringContainsString('left a database transaction open', Workflow::find($id)['record']->error);
        $this->assertSame(0, DB::connection('secondary')->transactionLevel());
        $this->assertFalse(DB::connection('secondary')->getPdo()->inTransaction());
    }

    public function test_sync_queue_leaves_delayed_work_for_recovery()
    {
        config(['queue.default' => 'sync']);

        $id = Workflow::delay(3600)->start(new Greets('Taylor'));

        $this->assertSame(Status::Pending, Workflow::find($id)['record']->status);

        $this->travel(62)->minutes();
        Workflow::recover();

        $this->assertSame(Status::Completed, Workflow::find($id)['record']->status);
    }

    public function test_sync_queue_does_not_recursively_wake_a_held_run()
    {
        config(['queue.default' => 'sync']);

        $id = Queue::fakeFor(fn () => Workflow::start(new Greets('Taylor')));
        Workflow::store()->getStore()->claim($id, 60);

        $jobs = 0;

        Queue::before(function () use (&$jobs) {
            $this->assertLessThan(2, ++$jobs);
        });

        Workflow::wake($id);

        $this->assertSame(Status::Running, Workflow::find($id)['record']->status);
    }

    public function test_generated_tokens_buffer_replies_during_the_sending_step()
    {
        Queue::fake();

        $id = Workflow::start(new ReceivesImmediateReply);
        Workflow::advance($id);

        $this->assertSame('"approved"', Workflow::find($id)['record']->output);
    }

    public function test_generated_tokens_survive_key_rotation()
    {
        Queue::fake();

        $id = Workflow::start(new WaitsForNewToken);
        Workflow::advance($id);
        $token = Run::tokenFor($id, 1);

        config(['app.key' => 'rotated']);

        $this->assertSame(Resumed::Delivered, Workflow::resume($token, 'approved'));
        Workflow::advance($id);

        $this->assertSame('"approved"', Workflow::find($id)['record']->output);
    }

    public function test_wait_deadlines_use_arrival_time_even_when_workers_are_late()
    {
        Queue::fake();

        foreach ([9 => '[true,true]', 11 => '[null,false]'] as $delay => $expected) {
            $id = Workflow::start(new WaitsTenSeconds);
            Workflow::advance($id);

            $this->travel($delay)->seconds();
            Workflow::resume('decision', true);
            $this->travel(5)->seconds();
            Workflow::advance($id);

            $this->assertSame($expected, Workflow::find($id)['record']->output);
        }
    }

    public function test_failed_compensation_also_prevents_retry()
    {
        Queue::fake();
        Exceptions::fake();

        $id = Workflow::start(new FailsToCompensate);
        Workflow::advance($id);

        $this->expectException(WorkflowException::class);
        $this->expectExceptionMessage('reached [undo] after step [charge] failed');

        Workflow::retry($id);
    }

    public function test_a_cancelled_worker_cannot_record_more_steps()
    {
        Queue::fake();

        $id = Workflow::start(new Greets('Taylor'));
        $store = Workflow::store()->getStore();
        $claim = $store->claim($id, 60);
        Workflow::cancel($id);

        $this->expectException(LeaseLostException::class);

        $store->record($id, $claim->lease, new Entry(Kind::Step, 'stale', Status::Completed));
    }

    public function test_failed_attribute_writes_roll_back_the_run_and_its_tokens()
    {
        Queue::fake();

        DB::listen(function ($query) {
            if (str_contains($query->sql, 'insert into "workflow_attributes"')) {
                throw new RuntimeException('invalid attribute');
            }
        });

        try {
            Workflow::claimToken('approval')->attribute('key', 'value')->start(new Greets('Taylor'));
            $this->fail('Expected the attribute insert to fail.');
        } catch (RuntimeException $e) {
            $this->assertStringContainsString('invalid attribute', $e->getMessage());
        }

        $this->assertDatabaseCount('workflow_runs', 0);
        $this->assertDatabaseCount('workflow_waits', 0);
        Queue::assertNothingPushed();
    }

    public function test_recovery_streams_only_scheduling_fields()
    {
        Queue::fake();

        for ($i = 0; $i < 201; $i++) {
            Workflow::start(new Greets('Taylor'));
        }

        $this->travel(2)->minutes();

        $runs = Workflow::store()->getStore()->overdue(now());

        foreach ($runs as $run) {
            $this->assertSame(['id', 'connection', 'queue'], array_keys((array) $run));
            break;
        }
        $this->assertSame(201, Workflow::recover());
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

    public function test_permanently_missing_workflows_stop_retrying()
    {
        Queue::fake();
        Exceptions::fake();

        config(['workflow.missing_workflow_tries' => 2]);

        $id = Workflow::start(new Greets('Taylor'));
        DB::table('workflow_runs')->where('id', $id)->update(['workflow' => 'missing']);

        Workflow::advance($id);
        $this->assertSame(Status::Waiting, Workflow::find($id)['record']->status);

        $this->travel(1)->minute();
        Workflow::advance($id);
        $this->assertSame(Status::Failed, Workflow::find($id)['record']->status);
    }

    public function test_cancellation_reports_an_unavailable_workflow()
    {
        Queue::fake();
        Exceptions::fake();

        $id = Workflow::start(new Greets('Taylor'));
        DB::table('workflow_runs')->where('id', $id)->update(['workflow' => 'missing']);

        $this->assertTrue(Workflow::cancel($id));
        Exceptions::assertReported(WorkflowNotFoundException::class);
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

        $this->assertSame(1, Workflow::recover());
        $this->assertSame(0, Workflow::recover());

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

class ReceivesImmediateReply extends BaseWorkflow
{
    public function handle(Run $run): string
    {
        $token = $run->newToken();

        $run->do('send', fn () => Workflow::resume($token, 'approved'));

        return $run->waitFor($token);
    }
}

class WaitsTenSeconds extends BaseWorkflow
{
    public function handle(Run $run): array
    {
        return $run->waitWithin('decision', 10);
    }
}

class FailsToCompensate extends BaseWorkflow
{
    public function handle(Run $run): void
    {
        try {
            $run->do('charge', fn () => throw new RuntimeException('declined'), tries: 1);
        } catch (StepFailedException) {
            $run->do('undo', fn () => throw new RuntimeException('offline'), tries: 1);
        }
    }
}

class WaitsInTransaction extends BaseWorkflow
{
    public function handle(Run $run): void
    {
        DB::transaction(fn () => $run->waitFor('payment'));
    }
}

class LeavesTransactionOpen extends BaseWorkflow
{
    public function handle(Run $run): void
    {
        DB::beginTransaction();

        $run->sleep(60);
    }
}

class CommitsBeforeWaiting extends BaseWorkflow
{
    public function handle(Run $run): void
    {
        $run->step('read', fn () => DB::transaction(fn () => DB::scalar('select 1')));

        $run->sleep(60);
    }
}

class OpensTransactionDuringCleanup extends BaseWorkflow
{
    public function handle(Run $run): void
    {
        try {
            $run->sleep(60);
        } finally {
            DB::connection('secondary')->beginTransaction();
        }
    }
}
