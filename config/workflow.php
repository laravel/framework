<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Default Workflow Store
    |--------------------------------------------------------------------------
    |
    | This option controls the default store used to persist workflow runs
    | and their journals. The store should be durable in production, so
    | the "database" store is the default. Use "memory" only in tests.
    |
    */

    'default' => env('WORKFLOW_STORE', 'database'),

    // Allow workers from a previous deployment time to restart.
    'missing_workflow_tries' => 10,

    /*
    |--------------------------------------------------------------------------
    | Workflow Stores
    |--------------------------------------------------------------------------
    |
    | Here you may define all of the workflow stores for your application.
    | Keep the database store on the same connection as your application
    | data so runs started within a transaction commit along with it.
    |
    | The "lease" is the number of seconds a worker holds a run before
    | another worker may take it over. It is renewed before each step
    | and extended by the step's timeout, so set it above your slowest
    | step that has no timeout.
    |
    | Supported drivers: "database", "memory"
    |
    */

    'stores' => [

        'database' => [
            'driver' => 'database',
            'connection' => env('DB_WORKFLOW_CONNECTION'),
            'lease' => 60,
        ],

        'memory' => [
            'driver' => 'memory',
        ],

    ],

];
