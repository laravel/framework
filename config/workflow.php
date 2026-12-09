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

    /*
    |--------------------------------------------------------------------------
    | Workflow Stores
    |--------------------------------------------------------------------------
    |
    | Here you may define all of the workflow stores for your application.
    | Keep the database store on the same connection as your application
    | data so runs started within a transaction commit along with it.
    |
    | Supported drivers: "database", "memory"
    |
    */

    'stores' => [

        'database' => [
            'driver' => 'database',
            'connection' => env('DB_WORKFLOW_CONNECTION'),
        ],

        'memory' => [
            'driver' => 'memory',
        ],

    ],

];
