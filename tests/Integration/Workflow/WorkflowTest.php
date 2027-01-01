<?php

namespace Illuminate\Tests\Integration\Workflow;

use Fiber;
use Illuminate\Contracts\Config\Repository as Config;
use Illuminate\Queue\Attributes\Backoff;
use Illuminate\Queue\Attributes\Connection;
use Illuminate\Queue\Attributes\Queue as OnQueue;
use Illuminate\Queue\Attributes\Tries;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Workflow;
use Illuminate\Workflow\Attempt;
use Illuminate\Workflow\Attributes\Name;
use Illuminate\Workflow\DiscoverWorkflows;
use Illuminate\Workflow\Events\WorkflowCompleted;
use Illuminate\Workflow\Events\WorkflowFailed;
use Illuminate\Workflow\Events\WorkflowStarted;
use Illuminate\Workflow\Exceptions\DuplicateOperationException;
use Illuminate\Workflow\Exceptions\InvalidWorkflowException;
use Illuminate\Workflow\Exceptions\LeaseLostException;
use Illuminate\Workflow\Exceptions\StepFailedException;
use Illuminate\Workflow\Exceptions\WorkflowException;
use Illuminate\Workflow\Filter;
use Illuminate\Workflow\Jobs\AdvanceWorkflow;
use Illuminate\Workflow\PendingStart;
use Illuminate\Workflow\Resumed;
use Illuminate\Workflow\Run;
use Illuminate\Workflow\StartOutcome;
use Illuminate\Workflow\Status;
use Illuminate\Workflow\Workflow as BaseWorkflow;
use Illuminate\Workflow\WorkflowManager;
use Orchestra\Testbench\TestCase;
use RuntimeException;
use SplFileInfo;
use Throwable;
use WeakReference;

class WorkflowTest extends TestCase
{
    protected function defineEnvironment($app)
    {
        $app['config']->set('workflow.default', 'memory');
        $app['config']->set('workflow.stores.memory', ['driver' => 'memory']);
        $app['config']->set('queue.default', 'sync');
    }

    protected function tearDown(): void
    {
        CountsInvocations::$invocations = 0;
        DiscoverWorkflows::$guessClassNamesUsingCallback = null;
        WorkflowManager::discoverWorkflowsWithin([]);

        parent::tearDown();
    }

    public function test_test_runs_do_not_leak_their_store_into_application_code()
    {
        $first = Workflow::test(new WaitsForApproval(1));
        $second = Workflow::test(new WaitsForApproval(2));

        $this->assertSame('memory', config('workflow.default'));
        $this->assertSame('testing', Workflow::store()->getName());

        unset($second);
        $this->assertNotNull(Workflow::find($first->id()));

        unset($first);
        $this->assertSame('memory', Workflow::store()->getName());
    }

    public function test_recursive_workflow_inputs_are_rejected()
    {
        $input = [];
        $input['self'] = &$input;

        $this->expectException(WorkflowException::class);
        $this->expectExceptionMessage('recursive');

        Workflow::start(new ArrayInput($input));
    }

    public function test_enums_in_arrays_must_be_stored_by_value()
    {
        $this->expectException(WorkflowException::class);
        $this->expectExceptionMessage('backing value');

        Workflow::start(new ArrayInput([Suit::Hearts]));
    }

    public function test_inherited_private_inputs_and_promoted_defaults_are_restored()
    {
        $serializer = new \Illuminate\Workflow\WorkflowSerializer;

        $input = $serializer->encode(new InheritedInput('Taylor'));

        $this->assertSame('{"name":"Taylor"}', $input);
        $this->assertSame('Taylor', $serializer->decode(InheritedInput::class, $input)->name());
        $this->assertSame('guest', $serializer->decode(InheritedInput::class, '{}')->name());
    }

    public function test_nested_operations_fail_immediately()
    {
        Workflow::test(new WaitsInsideStep)
            ->assertFailed('Cannot start wait [inner] inside step [outer]');
    }

    public function test_an_error_in_finally_is_not_swallowed_during_suspension()
    {
        Workflow::test(new FailsDuringCleanup)->assertFailed('Cleanup failed.');
    }

    public function test_tokens_cannot_buffer_more_values_than_an_inbox_can_read()
    {
        $run = Workflow::test(new WaitsForApproval(1));

        for ($i = 0; $i < Run::INBOX_READS; $i++) {
            Workflow::resume('expenses.1.decision', $i);
        }

        $this->expectException(WorkflowException::class);
        $this->expectExceptionMessage('at most 1000 values');

        Workflow::resume('expenses.1.decision', 'overflow');
    }

    public function test_late_inbox_messages_are_available_to_the_next_read()
    {
        $run = Workflow::test(new ReadsAfterTimeout);

        $this->travel(11)->seconds();

        $run->resume('messages', 'late')->assertOutput([[null, false], 'late']);
    }

    public function test_workflow_runs_to_completion()
    {
        Event::fake([WorkflowStarted::class, WorkflowCompleted::class]);

        $run = Workflow::test(new Greets('Taylor'))
            ->assertCompleted()
            ->assertStepRan('greet')
            ->assertOutput('hello Taylor');

        Event::assertDispatched(WorkflowStarted::class, fn ($event) => $event->runId === $run->id());
        Event::assertDispatched(WorkflowCompleted::class, fn ($event) => $event->output === 'hello Taylor');
    }

    public function test_sleeps_follow_carbon_test_time()
    {
        $run = Workflow::test(new SleepsForAnHour)
            ->assertWaiting()
            ->assertSleeping('nap')
            ->assertStepNotRan('after nap');

        $this->travel(59)->minutes();
        $run->advance()->assertSleeping('nap');

        $this->travel(1)->minutes();
        $run->advance()->assertCompleted()->assertStepRan('after nap');
    }

    public function test_waits_for_resumed_token()
    {
        Workflow::test(new WaitsForApproval(42))
            ->assertWaitingFor('expenses.42.decision')
            ->resume('expenses.42.decision', 'approved')
            ->assertCompleted()
            ->assertOutput('approved');
    }

    public function test_wait_within_times_out()
    {
        $run = Workflow::test(new WaitsBriefly)->assertWaitingFor('reply');

        $this->travel(2)->days();

        $run->advance()->assertCompleted()->assertOutput('timed out');
    }

    public function test_steps_can_be_faked()
    {
        Workflow::test(new Greets('Taylor'), steps: ['greet' => 'faked'])
            ->assertCompleted()
            ->assertOutput('faked');
    }

    public function test_completed_steps_are_not_run_again_on_replay()
    {
        $run = Workflow::test(new CountsInvocations)->assertSleeping();

        $this->travel(1)->hours();
        $run->advance()->assertCompleted()->assertOutput(1);

        $this->assertSame(1, CountsInvocations::$invocations);
    }

    public function test_handle_and_steps_are_resolved_through_the_container()
    {
        $this->app['config']->set('app.name', 'Workflows');

        Workflow::test(new InjectsDependencies)
            ->assertCompleted()
            ->assertOutput(['handle' => 'Workflows', 'step' => 'Workflows', 'attempt' => 1]);
    }

    public function test_steps_are_retried_using_the_workflows_backoff()
    {
        $run = Workflow::test(new FailsOnce)->assertWaiting()->assertStepNotRan('flaky');

        $this->travel(4)->seconds();
        $run->advance()->assertWaiting();

        $this->travel(1)->seconds();
        $run->advance()->assertCompleted()->assertOutput(2);
    }

    public function test_steps_interrupted_by_a_crash_are_retried_once_the_lease_expires()
    {
        $run = Workflow::test(new CrashesOnce(tries: 2))->assertStatus(Status::Running);

        $this->travel(61)->seconds();

        $run->advance()->assertCompleted()->assertOutput(2);
    }

    public function test_steps_interrupted_on_their_final_attempt_fail()
    {
        $run = Workflow::test(new CrashesOnce(tries: 1))->assertStatus(Status::Running);

        $this->travel(61)->seconds();

        $run->advance()->assertFailed('Step [fragile] was interrupted on its final attempt, because its worker stopped or its lease expired.');
    }

    public function test_waiting_does_not_enter_the_compensation_handler()
    {
        CompensatesOnFailure::$log = [];

        $run = Workflow::test(new CompensatesOnFailure)->assertWaitingFor('payment.confirmed');

        $this->assertSame(['charge'], CompensatesOnFailure::$log);

        $run->resume('payment.confirmed', true)->assertCompleted()->assertOutput('shipped');

        $this->assertSame(['charge', 'ship'], CompensatesOnFailure::$log);
    }

    public function test_suspensions_bypass_catch_and_release_the_stack_before_the_next_advance()
    {
        TracksExecution::$events = [];

        $run = Workflow::test(new TracksExecution)->assertSleeping();
        $this->assertSame(['cleanup'], TracksExecution::$events);
        $this->assertNull(TracksExecution::$fiber->get());

        $this->travel(1)->minute();
        $run->advance()->assertWaiting();
        $this->assertSame(['cleanup', 'cleanup'], TracksExecution::$events);
        $this->assertNull(TracksExecution::$fiber->get());

        $run->fastForward()->assertWaitingFor('reply');
        $this->assertSame(['cleanup', 'cleanup', 'cleanup'], TracksExecution::$events);
        $this->assertNull(TracksExecution::$fiber->get());

        $run->resume('reply', 'hello')->assertCompleted()->assertOutput('hello');
        $this->assertSame(['cleanup', 'cleanup', 'cleanup', 'cleanup'], TracksExecution::$events);
    }

    public function test_real_failures_still_reach_a_broad_catch()
    {
        TracksExecution::$events = [];

        Workflow::test(new TracksExecution(fail: true))->fastForward()->assertCompleted()->assertOutput('compensated');

        $this->assertSame(['cleanup', 'cleanup', StepFailedException::class, 'cleanup'], TracksExecution::$events);
    }

    public function test_only_the_workflow_can_suspend_its_own_fiber()
    {
        Workflow::test(new SuspendsDirectly)->assertFailed('suspending the Fiber directly');
        Workflow::test(new SuspendsNestedFiber)->assertFailed('active workflow Fiber');
    }

    public function test_a_retained_fiber_cannot_leave_the_run_waiting()
    {
        try {
            Workflow::test(new RetainsExecutionFiber)->assertFailed('must not retain a reference');
        } finally {
            RetainsExecutionFiber::$fiber = null;
        }
    }

    public function test_cleanup_cannot_dispatch_another_step()
    {
        Workflow::test(new RunsStepDuringCleanup)
            ->assertFailed('active workflow Fiber')
            ->assertStepNotRan('refund');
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

    public function test_workflows_may_only_hold_storable_values()
    {
        $this->expectException(WorkflowException::class);
        $this->expectExceptionMessage('Property [owner] of workflow ['.HoldsObjects::class.'] holds an instance of [stdClass].');

        Workflow::start(new HoldsObjects(Suit::Hearts, new \stdClass));
    }

    public function test_backed_enum_properties_are_restored()
    {
        Workflow::test(new HoldsObjects(Suit::Hearts))->assertCompleted()->assertOutput('H');
    }

    public function test_sleeps_must_end_before_the_year_ten_thousand()
    {
        Workflow::test(new SleepsForever)->assertFailed('Workflow delays must end before the year 10000.');
    }

    public function test_attribute_filters_compare_strings()
    {
        Workflow::withAttributes(['expense' => '5'])->start(new Greets('Taylor'));

        $this->assertCount(1, Workflow::list(new Filter(attributes: ['expense' => 5])));
    }

    public function test_test_runs_may_be_started_with_options()
    {
        $run = Workflow::claimToken('expenses.3.decision')
            ->attribute('expense', '3')
            ->test(new WaitsForApproval(3))
            ->assertAttribute('expense', '3')
            ->assertWaitingFor('expenses.3.decision');

        $this->assertSame(Resumed::Delivered, Workflow::resume('expenses.3.decision', 'approved'));
        $this->assertCount(1, Workflow::list(new Filter(attributes: ['expense' => '3'])));

        $run->advance()->assertCompleted()->assertOutput('approved');
    }

    public function test_test_runs_may_fast_forward_through_sleeps_and_backoff()
    {
        Workflow::test(new FailsOnce)->fastForward()->assertCompleted()->assertOutput(2);
        Workflow::test(new SleepsForAnHour)->fastForward()->assertCompleted()->assertStepRan('after nap');
    }

    public function test_test_runs_expose_generated_tokens()
    {
        $run = Workflow::test(new WaitsForNewToken);

        $run->assertWaitingFor($run->newToken())->resume($run->newToken(), 'hello')->assertOutput('hello');
    }

    public function test_test_runs_honor_start_delays()
    {
        $run = Workflow::delay(3600)->test(new Greets('Taylor'))->assertStepNotRan('greet');

        $this->travel(1)->hour();

        $run->advance()->assertCompleted()->assertStepRan('greet');
    }

    public function test_cancelled_runs_call_the_cancelled_hook()
    {
        RecordsCancellation::$reason = null;

        Workflow::test(new RecordsCancellation)->cancel('account deleted')->assertCancelled();

        $this->assertSame('account deleted', RecordsCancellation::$reason);
    }

    public function test_runs_that_compensated_after_failing_may_not_be_retried()
    {
        $run = Workflow::test(new CompensatesFailedCharge)->assertFailed()->assertStepRan('release stock');

        $this->expectException(WorkflowException::class);
        $this->expectExceptionMessage('reached [release stock] after step [charge] failed');

        $run->retry();
    }

    public function test_generated_tokens_are_signed()
    {
        $run = Workflow::test(new WaitsForNewToken);

        $this->assertMatchesRegularExpression('/^'.preg_quote($run->id(), '/').'\.1\.[0-9a-f]{16}$/', $run->newToken());
    }

    public function test_steps_may_fail_permanently()
    {
        Event::fake([WorkflowFailed::class]);

        Workflow::test(new FailsPermanently)
            ->assertFailed('Card declined.')
            ->assertStepFailed('charge');

        Event::assertDispatched(WorkflowFailed::class, function (WorkflowFailed $event) {
            return $event->exception instanceof StepFailedException
                && $event->exception->step === 'charge'
                && $event->exception->getPrevious()?->getMessage() === 'Card declined.';
        });
    }

    public function test_steps_may_be_released()
    {
        $run = Workflow::test(new ReleasesStep)->assertWaiting();

        $this->travel(29)->seconds();
        $run->advance()->assertWaiting();

        $this->travel(1)->seconds();
        $run->advance()->assertCompleted()->assertOutput(2);
    }

    public function test_releases_count_towards_the_steps_tries()
    {
        $run = Workflow::test(new AlwaysReleases)->assertWaiting();

        $this->travel(30)->seconds();
        $run->advance()->assertWaiting();

        $this->travel(30)->seconds();
        $run->advance()->assertFailed('Step [poll] was released and has been attempted too many times.');
    }

    public function test_duplicate_step_names_fail_the_run()
    {
        Event::fake([WorkflowFailed::class]);

        Workflow::test(new RepeatsStep)->assertFailed('Step [twice] was reached more than once');

        Event::assertDispatched(WorkflowFailed::class, function (WorkflowFailed $event) {
            return $event->exception instanceof DuplicateOperationException
                && $event->exception->name === 'twice';
        });
    }

    public function test_workflows_use_their_queue_attributes()
    {
        Queue::fake();

        Workflow::start(new RoutedWorkflow);

        Queue::assertPushedOn('workflows', AdvanceWorkflow::class);
        Queue::assertPushed(AdvanceWorkflow::class, fn ($job) => $job->connection === 'redis');
    }

    public function test_workflows_can_be_started_statically()
    {
        Workflow::fake();

        Greets::start('Taylor');

        Workflow::assertStarted(Greets::class, fn (Greets $workflow) => $workflow->name === 'Taylor');
    }

    public function test_start_once_deduplicates_unfinished_runs()
    {
        Queue::fake();

        $first = Workflow::startOnce('expenses.7', new WaitsForApproval(7));
        $second = Workflow::startOnce('expenses.7', new WaitsForApproval(7));

        $this->assertSame(StartOutcome::New, $first->outcome);
        $this->assertSame(StartOutcome::Existing, $second->outcome);
        $this->assertSame($first->id, $second->id);
    }

    public function test_named_workflows_are_stored_by_name()
    {
        Queue::fake();

        $id = Workflow::start(new NamedWorkflow);

        $this->assertSame('onboarding', Workflow::find($id)['record']->workflow);
        $this->assertSame(NamedWorkflow::class, Workflow::resolveWorkflow('onboarding'));
    }

    public function test_named_workflows_are_discovered()
    {
        DiscoverWorkflows::guessClassNamesUsing(fn (SplFileInfo $file) => __NAMESPACE__.'\\Fixtures\\'.$file->getBasename('.php'));
        WorkflowManager::discoverWorkflowsWithin([__DIR__.'/Fixtures']);

        $this->assertSame(Fixtures\DiscoveredWorkflow::class, Workflow::resolveWorkflow('discovered'));
    }

    public function test_unknown_workflow_names_throw()
    {
        WorkflowManager::disableWorkflowDiscovery();

        try {
            Workflow::resolveWorkflow('missing');

            $this->fail('Expected an exception.');
        } catch (InvalidWorkflowException $e) {
            $this->assertSame('missing', $e->workflow);
            $this->assertSame('Workflow [missing] could not be resolved.', $e->getMessage());
        }
    }

    public function test_fake_records_starts_resumes_and_cancellations()
    {
        Workflow::fake();

        Workflow::assertNothingStarted();

        Workflow::onQueue('high')->start(new Greets('Taylor'));
        Workflow::startOnce('greeting', new Greets('Abigail'));
        Workflow::resume('expenses.1.decision', 'approved');
        Workflow::cancel('run-id');

        Workflow::assertStarted(Greets::class, 2);
        Workflow::assertStarted(fn (Greets $workflow, PendingStart $pending) => $pending->queue === 'high');
        Workflow::assertStarted(Greets::class, fn ($workflow, $pending, $key) => $key === 'greeting');
        Workflow::assertNotStarted(SleepsForAnHour::class);
        Workflow::assertResumed('expenses.1.decision', 'approved');
        Workflow::assertNotResumed('expenses.2.decision');
        Workflow::assertCancelled('run-id');
    }

    public function test_fake_can_target_specific_workflows()
    {
        Queue::fake();

        Workflow::fake([Greets::class]);

        Workflow::start(new Greets('Taylor'));
        $id = Workflow::start(new SleepsForAnHour);

        Workflow::assertStarted(Greets::class);
        Workflow::assertNotStarted(SleepsForAnHour::class);
        $this->assertNotNull(Workflow::find($id));
    }
}

class Greets extends BaseWorkflow
{
    public function __construct(public string $name)
    {
    }

    public function handle(Run $run): string
    {
        return $run->step('greet', fn () => 'hello '.$this->name);
    }
}

class SleepsForAnHour extends BaseWorkflow
{
    public function handle(Run $run): void
    {
        $run->sleep(3600, 'nap');
        $run->do('after nap', fn () => null);
    }
}

class WaitsForApproval extends BaseWorkflow
{
    public function __construct(public int $expenseId)
    {
    }

    public function handle(Run $run): string
    {
        return $run->waitFor("expenses.{$this->expenseId}.decision");
    }
}

class WaitsBrieflyThenNaps extends BaseWorkflow
{
    public function handle(Run $run): void
    {
        [$reply] = $run->waitWithin('reply', 60);

        $run->setAttribute('reply', $reply ?? 'none');

        $run->sleep(3600);
    }
}

class WaitsBriefly extends BaseWorkflow
{
    public function handle(Run $run): string
    {
        [$reply, $received] = $run->waitWithin('reply', now()->addDay());

        return $received ? $reply : 'timed out';
    }
}

class CountsInvocations extends BaseWorkflow
{
    public static int $invocations = 0;

    public function handle(Run $run): int
    {
        $count = $run->step('count', fn () => ++static::$invocations);

        $run->sleep(60);

        return $count;
    }
}

class InjectsDependencies extends BaseWorkflow
{
    public function handle(Run $run, Config $config): array
    {
        return $run->step('inspect', fn (Config $config, Attempt $attempt) => [
            'handle' => $config->get('app.name'),
            'step' => $config->get('app.name'),
            'attempt' => $attempt->number,
        ]);
    }
}

#[Tries(3), Backoff(5)]
class FailsOnce extends BaseWorkflow
{
    public function handle(Run $run): int
    {
        return $run->step('flaky', function (Attempt $attempt) {
            if ($attempt->number === 1) {
                throw new RuntimeException('Try again.');
            }

            return $attempt->number;
        });
    }
}

class CrashesOnce extends BaseWorkflow
{
    public function __construct(public int $tries)
    {
    }

    public function handle(Run $run): int
    {
        return $run->step('fragile', function (Attempt $attempt) {
            if ($attempt->number === 1) {
                throw new LeaseLostException('worker died');
            }

            return $attempt->number;
        }, tries: $this->tries);
    }
}

class CompensatesOnFailure extends BaseWorkflow
{
    public static array $log = [];

    public function handle(Run $run): string
    {
        $run->do('charge', function () {
            static::$log[] = 'charge';
        });

        try {
            $run->waitFor('payment.confirmed');

            $run->do('ship', function () {
                static::$log[] = 'ship';
            });

            return 'shipped';
        } catch (Throwable $e) {
            static::$log[] = 'caught';

            $run->do('refund', function () {
                static::$log[] = 'refund';
            });

            throw $e;
        }
    }
}

class TracksExecution extends BaseWorkflow
{
    public static array $events = [];

    public static WeakReference $fiber;

    public function __construct(public bool $fail = false)
    {
    }

    public function handle(Run $run): string
    {
        static::$fiber = WeakReference::create(Fiber::getCurrent());

        try {
            $run->sleep(60);

            $run->do('charge', function (Attempt $attempt) {
                if ($attempt->number === 1 || $this->fail) {
                    throw new RuntimeException('Payment declined.');
                }
            }, tries: 2, backoff: 10);

            return $run->waitFor('reply');
        } catch (Throwable $e) {
            static::$events[] = $e::class;

            return 'compensated';
        } finally {
            static::$events[] = 'cleanup';
        }
    }
}

class SuspendsDirectly extends BaseWorkflow
{
    public function handle(Run $run): void
    {
        Fiber::suspend();
    }
}

class SuspendsNestedFiber extends BaseWorkflow
{
    public function handle(Run $run): void
    {
        (new Fiber(fn () => $run->sleep(10)))->start();
    }
}

class RetainsExecutionFiber extends BaseWorkflow
{
    public static ?Fiber $fiber = null;

    public function handle(Run $run): void
    {
        static::$fiber = Fiber::getCurrent();

        $run->sleep(60);
    }
}

class RunsStepDuringCleanup extends BaseWorkflow
{
    public function handle(Run $run): void
    {
        try {
            $run->sleep(10);
        } finally {
            $run->do('refund', fn () => null);
        }
    }
}

enum Suit: string
{
    case Hearts = 'H';
}

class HoldsObjects extends BaseWorkflow
{
    public function __construct(public Suit $suit, public ?object $owner = null)
    {
    }

    public function handle(Run $run): string
    {
        return $run->step('suit', fn () => $this->suit->value);
    }
}

class SleepsForever extends BaseWorkflow
{
    public function handle(Run $run): void
    {
        $run->sleep(PHP_INT_MAX);
    }
}

class WaitsForNewToken extends BaseWorkflow
{
    public function handle(Run $run): string
    {
        return $run->waitFor($run->newToken());
    }
}

class RecordsCancellation extends BaseWorkflow
{
    public static ?string $reason = null;

    public function handle(Run $run): void
    {
        $run->waitFor('never');
    }

    public function cancelled(string $reason): void
    {
        static::$reason = $reason;
    }
}

class CompensatesFailedCharge extends BaseWorkflow
{
    public function handle(Run $run): void
    {
        $run->do('reserve stock', fn () => null);

        try {
            $run->do('charge', fn () => throw new RuntimeException('Card declined.'), tries: 1);
        } catch (Throwable $e) {
            $run->do('release stock', fn () => null);

            throw $e;
        }
    }
}

class FailsPermanently extends BaseWorkflow
{
    public function handle(Run $run): void
    {
        $run->do('charge', fn (Attempt $attempt) => $attempt->fail(new RuntimeException('Card declined.')));
    }
}

class ReleasesStep extends BaseWorkflow
{
    public function handle(Run $run): int
    {
        return $run->step('poll', function (Attempt $attempt) {
            if ($attempt->number === 1) {
                $attempt->release(30);
            }

            return $attempt->number;
        }, tries: 2);
    }
}

class AlwaysReleases extends BaseWorkflow
{
    public function handle(Run $run): void
    {
        $run->do('poll', fn (Attempt $attempt) => $attempt->release(30), tries: 3);
    }
}

class RepeatsStep extends BaseWorkflow
{
    public function handle(Run $run): void
    {
        $run->do('twice', fn () => null);
        $run->do('twice', fn () => null);
    }
}

#[Connection('redis'), OnQueue('workflows')]
class RoutedWorkflow extends BaseWorkflow
{
    public function handle(Run $run): void
    {
        //
    }
}

#[Name('onboarding')]
class NamedWorkflow extends BaseWorkflow
{
    public function handle(Run $run): void
    {
        //
    }
}

class WaitsInsideStep extends BaseWorkflow
{
    public function handle(Run $run): void
    {
        $run->do('outer', fn () => $run->waitFor('inner'));
    }
}

class FailsDuringCleanup extends BaseWorkflow
{
    public function handle(Run $run): void
    {
        try {
            $run->waitFor('decision');
        } finally {
            throw new RuntimeException('Cleanup failed.');
        }
    }
}

class ReadsAfterTimeout extends BaseWorkflow
{
    public function handle(Run $run): array
    {
        $inbox = $run->inbox('messages');

        return [$inbox->nextWithin(10), $inbox->next()];
    }
}

class ArrayInput extends BaseWorkflow
{
    public function __construct(public array $input)
    {
    }
}

abstract class ParentInput extends BaseWorkflow
{
    public function __construct(private readonly string $name = 'guest')
    {
    }

    public function name(): string
    {
        return $this->name;
    }
}

class InheritedInput extends ParentInput
{
}
