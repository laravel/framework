<?php

namespace Illuminate\Workflow;

use Illuminate\Support\MultipleInstanceManager;
use Illuminate\Workflow\Contracts\Store;
use Illuminate\Workflow\Exceptions\InvalidWorkflowException;
use Illuminate\Workflow\Exceptions\WorkflowNotFoundException;
use Illuminate\Workflow\Stores\DatabaseStore;
use Illuminate\Workflow\Stores\MemoryStore;
use Illuminate\Workflow\Testing\TestRun;
use WeakMap;

use function Illuminate\Support\enum_value;

/**
 * @mixin \Illuminate\Workflow\Engine
 */
class WorkflowManager extends MultipleInstanceManager
{
    /**
     * Indicates if workflows should be discovered.
     */
    protected static bool $shouldDiscoverWorkflows = true;

    /**
     * The configured workflow discovery paths.
     *
     * @var iterable<int, string>|null
     */
    protected static $workflowDiscoveryPaths;

    /**
     * The registered workflow classes, keyed by workflow name.
     *
     * @var array<string, class-string<\Illuminate\Workflow\Workflow>>
     */
    protected array $workflows = [];

    /**
     * Indicates if workflow discovery has already run.
     */
    protected bool $discovered = false;

    /**
     * Test runs sharing the temporary in-memory store.
     *
     * @var \WeakMap<\Illuminate\Workflow\Testing\TestRun, bool>|null
     */
    protected ?WeakMap $testRuns = null;

    /**
     * Get a workflow engine for the given store.
     *
     * @param  \UnitEnum|string|null  $name
     */
    public function store($name = null): Engine
    {
        return $this->instance(enum_value($name));
    }

    /**
     * Register one or more workflow classes.
     *
     * @param  class-string<\Illuminate\Workflow\Workflow>  ...$workflows
     * @return $this
     */
    public function register(string ...$workflows): static
    {
        foreach ($workflows as $workflow) {
            if (! is_subclass_of($workflow, Workflow::class)) {
                throw InvalidWorkflowException::notAWorkflow($workflow);
            }

            $name = Definition::nameOf($workflow);

            if (isset($this->workflows[$name]) && $this->workflows[$name] !== $workflow) {
                throw InvalidWorkflowException::duplicateName($name, $this->workflows[$name], $workflow);
            }

            $this->workflows[$name] = $workflow;
        }

        return $this;
    }

    /**
     * Get the registered workflow classes, keyed by workflow name.
     *
     * @return array<string, class-string<\Illuminate\Workflow\Workflow>>
     */
    public function workflows(): array
    {
        $this->discover();

        return $this->workflows;
    }

    /**
     * Read the definition of the given workflow, registering its class.
     */
    public function define(Workflow $workflow): Definition
    {
        $this->register($workflow::class);

        return Definition::for($workflow);
    }

    /**
     * Resolve the workflow class for the given workflow name.
     *
     * @return class-string<\Illuminate\Workflow\Workflow>
     *
     * @throws \Illuminate\Workflow\Exceptions\WorkflowNotFoundException
     */
    public function resolveWorkflow(string $name): string
    {
        if (isset($this->workflows[$name])) {
            return $this->workflows[$name];
        }

        if (class_exists($name) && is_subclass_of($name, Workflow::class) && Definition::nameOf($name) === $name) {
            return $this->workflows[$name] = $name;
        }

        if ($this->discovered) {
            $this->discovered = false;
        }

        $this->discover();

        return $this->workflows[$name] ?? throw new WorkflowNotFoundException($name);
    }

    /**
     * Run the workflow against an in-memory store for testing.
     *
     * The in-memory store becomes the default store, so application code that resumes
     * tokens or lists runs during the test reaches the run under test.
     *
     * @param  array<string, mixed>  $steps  Fake step outputs keyed by step name.
     */
    public function test(Workflow $workflow, array $steps = [], ?PendingStart $pending = null): TestRun
    {
        $this->testRuns ??= new WeakMap;

        if (! count($this->testRuns)) {
            $this->instances[TestRun::STORE] = (new Engine(
                TestRun::STORE, new MemoryStore, $this, $this->app, $this->app['events']
            ))->withoutScheduling();
        }

        $engine = $this->instances[TestRun::STORE];

        $run = new TestRun($engine, $engine->dispatchStart($pending ?? $engine->newPendingStart(), $workflow), $steps);

        $this->testRuns[$run] = true;

        return $run->advance();
    }

    /**
     * Discover workflows within the configured paths, once.
     */
    protected function discover(): void
    {
        if ($this->discovered || ! static::$shouldDiscoverWorkflows) {
            return;
        }

        $this->discovered = true;

        $this->register(...DiscoverWorkflows::within(
            static::$workflowDiscoveryPaths ?? [$this->app->path('Workflows')],
            $this->app->basePath(),
        ));
    }

    /**
     * Set the paths that should be searched when discovering workflows.
     *
     * @param  iterable<int, string>  $paths
     */
    public static function discoverWorkflowsWithin(iterable $paths): void
    {
        static::$shouldDiscoverWorkflows = true;
        static::$workflowDiscoveryPaths = is_array($paths) ? $paths : iterator_to_array($paths, false);
    }

    /**
     * Disable workflow discovery.
     */
    public static function disableWorkflowDiscovery(): void
    {
        static::$shouldDiscoverWorkflows = false;
    }

    /**
     * Create an instance of the database workflow store.
     *
     * @param  array<string, mixed>  $config
     */
    protected function createDatabaseDriver(array $config): DatabaseStore
    {
        return new DatabaseStore($this->app['db']->connection($config['connection'] ?? null));
    }

    /**
     * Create an instance of the memory workflow store.
     *
     * @param  array<string, mixed>  $config
     */
    protected function createMemoryDriver(array $config): MemoryStore
    {
        return new MemoryStore;
    }

    /**
     * Resolve the given store into a workflow engine.
     *
     * @param  string  $name
     * @return \Illuminate\Workflow\Engine
     */
    protected function resolve($name)
    {
        $store = parent::resolve($name);

        if ($store instanceof Engine) {
            return $store;
        }

        if (! $store instanceof Store) {
            throw new InvalidWorkflowException($name, "Workflow store [{$name}] must implement [".Store::class.'].');
        }

        return new Engine(
            $name, $store, $this, $this->app, $this->app['events'],
            (int) ($this->getInstanceConfig($name)['lease'] ?? Engine::LEASE_SECONDS),
        );
    }

    /**
     * Get the default store name.
     *
     * @return string
     */
    public function getDefaultInstance()
    {
        if ($this->testRuns && count($this->testRuns)) {
            return TestRun::STORE;
        }

        return $this->config->get('workflow.default') ?? 'database';
    }

    /**
     * Set the default store name.
     *
     * @param  string  $name
     * @return void
     */
    public function setDefaultInstance($name)
    {
        $this->config->set('workflow.default', $name);
    }

    /**
     * Get the store configuration.
     *
     * @param  string  $name
     * @return array|null
     */
    public function getInstanceConfig($name)
    {
        return $this->config->get("workflow.stores.{$name}");
    }
}
