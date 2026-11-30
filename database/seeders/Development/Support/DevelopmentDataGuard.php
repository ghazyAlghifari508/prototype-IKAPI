<?php

namespace Database\Seeders\Development\Support;

use RuntimeException;

/**
 * Shared safety boundary for every development seeder.
 *
 * It is called by the central DevelopmentSeeder and by each domain seeder, so
 * invoking a nested seeder directly cannot bypass it. It refuses to run unless
 * all of the following are true:
 *
 *   1. the application environment is explicitly allowed (local/testing),
 *   2. the default connection is the application MySQL connection,
 *   3. DB_URL is empty (so host/database below are the effective target),
 *   4. the host is local,
 *   5. the database is a dedicated `_test` database or explicitly allow-listed.
 *
 * All checks happen before any write.
 */
final class DevelopmentDataGuard
{
    public static function ensure(): void
    {
        $environment = (string) app()->environment();
        $allowedEnvironments = (array) config('development-data.environments', []);

        if (app()->isProduction() || ! in_array($environment, $allowedEnvironments, true)) {
            throw new RuntimeException(sprintf(
                'Refusing to seed development data in environment [%s]. Allowed: %s.',
                $environment,
                implode(', ', $allowedEnvironments),
            ));
        }

        $connectionName = (string) config('database.default');

        if ($connectionName !== (string) config('development-data.connection', 'mysql')) {
            throw new RuntimeException(sprintf(
                'Refusing to seed development data on connection [%s]; only [%s] is allowed.',
                $connectionName,
                (string) config('development-data.connection', 'mysql'),
            ));
        }

        $connection = (array) config("database.connections.{$connectionName}", []);
        $url = (string) ($connection['url'] ?? '');

        if ($url !== '') {
            throw new RuntimeException(
                'Refusing to seed development data while DB_URL is set. Configure DB_HOST/DB_DATABASE explicitly.',
            );
        }

        $host = (string) ($connection['host'] ?? '');
        $database = (string) ($connection['database'] ?? '');
        $allowedHosts = (array) config('development-data.hosts', []);

        if (! in_array($host, $allowedHosts, true)) {
            throw new RuntimeException(sprintf(
                'Refusing to seed development data on host [%s]. Allowed: %s.',
                $host,
                implode(', ', $allowedHosts),
            ));
        }

        if ($database === '') {
            throw new RuntimeException('Refusing to seed development data without an explicit database name.');
        }

        $suffix = (string) config('development-data.test_database_suffix', '_test');
        $allowedDatabases = (array) config('development-data.allowed_databases', []);

        if (! str_ends_with($database, $suffix) && ! in_array($database, $allowedDatabases, true)) {
            throw new RuntimeException(sprintf(
                'Refusing to seed development data into database [%s]. '.
                'Use a dedicated database ending in [%s], or allow-list this local database explicitly with DEVELOPMENT_SEED_ALLOWED_DATABASES.',
                $database,
                $suffix,
            ));
        }
    }
}
