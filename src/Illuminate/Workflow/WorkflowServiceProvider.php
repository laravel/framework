<?php

namespace Illuminate\Workflow;

use Illuminate\Contracts\Support\DeferrableProvider;
use Illuminate\Support\ServiceProvider;

class WorkflowServiceProvider extends ServiceProvider implements DeferrableProvider
{
    /**
     * Register the service provider.
     */
    public function register(): void
    {
        $this->app->singleton(WorkflowManager::class, fn ($app) => new WorkflowManager($app));

        $this->app->alias(WorkflowManager::class, 'workflow');
    }

    /**
     * Get the services provided by the provider.
     *
     * @return array<int, string>
     */
    public function provides(): array
    {
        return [WorkflowManager::class, 'workflow'];
    }
}
