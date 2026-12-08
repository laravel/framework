<?php

namespace Illuminate\Support\Facades;

use Illuminate\Workflow\WorkflowManager;

/**
 * @method static \Illuminate\Workflow\WorkflowManager register(class-string<\Illuminate\Workflow\Workflow>|\Illuminate\Workflow\Workflow ...$workflows)
 * @method static \Illuminate\Workflow\Contracts\Store store()
 * @method static \Illuminate\Workflow\WorkflowManager extend(string $driver, \Closure $callback)
 * @method static \Illuminate\Workflow\WorkflowManager fake(callable|null $callback = null)
 * @method static string start(\Illuminate\Workflow\Workflow $workflow)
 * @method static \Illuminate\Workflow\Started startOnce(string $key, \Illuminate\Workflow\Workflow $workflow)
 * @method static \Illuminate\Workflow\PendingStart onConnection(?string $connection)
 * @method static \Illuminate\Workflow\PendingStart onQueue(?string $queue)
 * @method static \Illuminate\Workflow\PendingStart delay(int $seconds)
 * @method static \Illuminate\Workflow\PendingStart delayUntil(\DateTimeInterface $time)
 * @method static \Illuminate\Workflow\PendingStart attribute(string $name, string $value)
 * @method static \Illuminate\Workflow\PendingStart purgeWhenFinished()
 * @method static \Illuminate\Workflow\PendingStart claimToken(string $token)
 * @method static \Illuminate\Workflow\Resumed resume(string $token, mixed $value)
 * @method static array{record: \Illuminate\Workflow\RunRecord, entries: array<\Illuminate\Workflow\Entry>}|null find(string $id)
 * @method static bool cancel(string $id, string $reason = '')
 * @method static bool retry(string $id)
 * @method static int recover()
 * @method static void advance(string $id, array $replacements = [])
 * @method static void wake(string $id)
 *
 * @see \Illuminate\Workflow\WorkflowManager
 */
class Workflow extends Facade
{
    /**
     * Get the registered name of the component.
     *
     * @return string
     */
    protected static function getFacadeAccessor()
    {
        return WorkflowManager::class;
    }
}
