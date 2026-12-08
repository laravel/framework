<?php

namespace Illuminate\Workflow;

use Illuminate\Support\ServiceProvider;

class WorkflowServiceProvider extends ServiceProvider
{
    /**
     * Register the service provider.
     */
    public function register(): void
    {
        $this->mergeConfigFrom(__DIR__.'/config/workflow.php', 'workflow');

        $this->app->singleton(WorkflowManager::class, function ($app) {
            return new WorkflowManager($app);
        });

        $this->app->alias(WorkflowManager::class, 'workflow');
    }

    /**
     * Bootstrap the application services.
     */
    public function boot(): void
    {
        if ($this->app->runningInConsole()) {
            $this->publishes([
                __DIR__.'/config/workflow.php' => $this->app->configPath('workflow.php'),
            ], 'workflow-config');

            $this->publishes([
                __DIR__.'/database/migrations/2026_01_01_000000_create_workflow_tables.php' => $this->app->databasePath('migrations/2026_01_01_000000_create_workflow_tables.php'),
            ], 'workflow-migrations');
        }
    }
}
