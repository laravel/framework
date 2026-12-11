<?php

namespace Illuminate\Support\Facades;

use Illuminate\Support\Testing\Fakes\WorkflowFake;

/**
 * @method static \Illuminate\Workflow\Engine store(\UnitEnum|string|null $name = null)
 * @method static \Illuminate\Workflow\WorkflowManager register(string ...$workflows)
 * @method static array workflows()
 * @method static string resolveWorkflow(string $name)
 * @method static \Illuminate\Workflow\Testing\TestRun test(\Illuminate\Workflow\Workflow $workflow, array $steps = [], \Illuminate\Workflow\PendingStart|null $pending = null)
 * @method static \Illuminate\Workflow\WorkflowManager extend(string $name, \Closure $callback)
 * @method static string start(\Illuminate\Workflow\Workflow $workflow)
 * @method static \Illuminate\Workflow\Started startOnce(string $key, \Illuminate\Workflow\Workflow $workflow)
 * @method static \Illuminate\Workflow\PendingStart onConnection(string|null $connection)
 * @method static \Illuminate\Workflow\PendingStart onQueue(string|null $queue)
 * @method static \Illuminate\Workflow\PendingStart delay(\DateTimeInterface|\DateInterval|int|null $delay)
 * @method static \Illuminate\Workflow\PendingStart attribute(string $name, string $value)
 * @method static \Illuminate\Workflow\PendingStart withAttributes(array $attributes)
 * @method static \Illuminate\Workflow\PendingStart purgeWhenFinished(bool $purge = true)
 * @method static \Illuminate\Workflow\PendingStart claimToken(string $token)
 * @method static \Illuminate\Workflow\Resumed resume(string $token, mixed $value)
 * @method static array{record: \Illuminate\Workflow\RunRecord, entries: array<\Illuminate\Workflow\Entry>}|null find(string $id)
 * @method static array list(\Illuminate\Workflow\Filter $filter = new \Illuminate\Workflow\Filter)
 * @method static bool cancel(string $id, string $reason = '')
 * @method static bool retry(string $id)
 * @method static int recover()
 * @method static int prune(\DateTimeInterface $before)
 * @method static void advance(string $id, array $replacements = [])
 * @method static void wake(string $id, int|null $scheduledFor = null)
 * @method static void assertStarted(string|\Closure $workflow, callable|int|null $callback = null)
 * @method static void assertStartedTimes(string $workflow, int $times = 1)
 * @method static void assertNotStarted(string|\Closure $workflow, callable|null $callback = null)
 * @method static void assertNothingStarted()
 * @method static void assertResumed(string $token, mixed $value = null)
 * @method static void assertNotResumed(string $token)
 * @method static void assertNothingResumed()
 * @method static void assertCancelled(string $id)
 * @method static \Illuminate\Support\Collection started(string $workflow, callable|null $callback = null)
 * @method static bool hasStarted(string $workflow)
 *
 * @see \Illuminate\Workflow\WorkflowManager
 * @see \Illuminate\Workflow\Engine
 * @see \Illuminate\Support\Testing\Fakes\WorkflowFake
 */
class Workflow extends Facade
{
    /**
     * Replace the bound instance with a fake.
     *
     * @param  array<int, class-string>|class-string  $workflowsToFake
     * @return \Illuminate\Support\Testing\Fakes\WorkflowFake
     */
    public static function fake($workflowsToFake = [])
    {
        $manager = static::isFake()
            ? static::getFacadeRoot()->manager
            : static::getFacadeRoot();

        return tap(new WorkflowFake($manager, $workflowsToFake), function ($fake) {
            static::swap($fake);
        });
    }

    /**
     * Get the registered name of the component.
     *
     * @return string
     */
    protected static function getFacadeAccessor()
    {
        return 'workflow';
    }
}
