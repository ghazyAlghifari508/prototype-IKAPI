<?php

/*
|--------------------------------------------------------------------------
| Development data seeding (B8)
|--------------------------------------------------------------------------
|
| These values only affect explicit `db:seed --class=DevelopmentSeeder`
| runs. The default DatabaseSeeder never reads them, so a production
| `db:seed` cannot create development accounts or synthetic transactions.
|
| DEVELOPMENT_SEED_PASSWORD is deliberately required and deliberately absent
| from the committed .env. Set it in your local .env (never commit a value).
|
| DEVELOPMENT_SEED_ALLOWED_DATABASES is a comma-separated allow-list for
| non-test local databases. A database name ending in `_test` is accepted
| automatically; everything else needs explicit opt-in.
|
*/

return [

    // Application environments where synthetic development records may exist.
    'environments' => ['local', 'testing'],

    // Only the application MySQL connection is supported by the guard.
    'connection' => 'mysql',

    // Development seeding is local-only unless the guard is changed on purpose.
    'hosts' => ['127.0.0.1', 'localhost', '::1'],

    // Dedicated disposable databases are recognised by this suffix.
    'test_database_suffix' => '_test',

    // Explicit opt-in list from DEVELOPMENT_SEED_ALLOWED_DATABASES.
    'allowed_databases' => array_values(array_filter(array_map(
        'trim',
        explode(',', (string) env('DEVELOPMENT_SEED_ALLOWED_DATABASES', '')),
    ))),

    // Required local-only password for every development account.
    'password' => env('DEVELOPMENT_SEED_PASSWORD'),

    // Explicit, destructive credential reset. Off by default: reruns never
    // overwrite a password that a team member changed.
    'reset_credentials' => filter_var(
        env('DEVELOPMENT_SEED_RESET_CREDENTIALS', false),
        FILTER_VALIDATE_BOOL,
    ),

    // Optional frozen anchor (ISO-8601). Null means "now" at first run.
    'reference_time' => env('DEVELOPMENT_SEED_REFERENCE_TIME'),

];
