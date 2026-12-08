<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Default Workflow Store
    |--------------------------------------------------------------------------
    |
    | This option controls the default store used to persist workflow runs and
    | their journals. The "database" store is intended for production. Use the
    | "memory" store in tests; it loses every run when the process exits.
    |
    */

    'store' => env('WORKFLOW_STORE', 'database'),

    /*
    |--------------------------------------------------------------------------
    | Workflow Database Connection
    |--------------------------------------------------------------------------
    |
    | When using the database store, you may specify a database connection that
    | should be used to persist workflow tables. When null, the default
    | connection is used.
    |
    */

    'connection' => env('DB_WORKFLOW_CONNECTION'),

    /*
    |--------------------------------------------------------------------------
    | Workflow Table Prefix
    |--------------------------------------------------------------------------
    |
    | This prefix is prepended to the workflow table names (workflow_runs,
    | workflow_steps, workflow_waits, workflow_resumes, and
    | workflow_attributes) when using the database store.
    |
    */

    'prefix' => env('WORKFLOW_TABLE_PREFIX', ''),

];
