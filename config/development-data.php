<?php

/*
|--------------------------------------------------------------------------
| Development data seeding (B8)
|--------------------------------------------------------------------------
|
| These values only affect explicit `db:seed --class=DevelopmentSeeder`
| runs. The default DatabaseSeeder never reads them, so a production
| `db:seed` cannot create development accounts.
|
| DevelopmentSeeder creates three local accounts (admin, buyer, publisher)
| with the fixed password `password`. It refuses to run outside local/testing
| or against anything but an allow-listed local MySQL database.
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

];
