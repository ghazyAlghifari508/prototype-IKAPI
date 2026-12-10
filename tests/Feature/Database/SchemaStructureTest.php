<?php

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\Feature\Database\Concerns\CreatesSchemaFixtures;

uses(RefreshDatabase::class, CreatesSchemaFixtures::class);

it('has all framework and finalized business tables', function () {
    $tables = [
        // framework
        'users', 'password_reset_tokens', 'sessions', 'cache', 'cache_locks',
        'jobs', 'job_batches', 'failed_jobs', 'migrations',
        // identity & publisher
        'buyer_profiles', 'publisher_profiles', 'publisher_verifications', 'publisher_bank_accounts',
        // catalog
        'categories', 'books', 'book_categories',
        // cart
        'carts', 'cart_items',
        // orders & payment
        'orders', 'order_items', 'payments', 'payment_notifications',
        // library & reader
        'book_entitlements', 'reading_progress', 'bookmarks',
        // reviews & moderation
        'reviews', 'review_replies', 'content_reports', 'admin_audit_logs',
        // finance
        'publisher_earnings', 'withdrawals', 'withdrawal_status_histories',
        // content
        'events', 'news_articles',
        // community literasi (ADM-5/ADM-6)
        'communities', 'community_topics', 'community_replies',
    ];

    foreach ($tables as $table) {
        expect(DB::getSchemaBuilder()->hasTable($table))->toBeTrue("Missing table: {$table}");
    }
});

it('keeps deferred tables out of the schema', function () {
    foreach (['reading_preferences', 'reading_preference_categories', 'community_members', 'book_view_histories', 'event_registrations'] as $table) {
        expect(DB::getSchemaBuilder()->hasTable($table))->toBeFalse("Deferred table must not exist: {$table}");
    }
});

it('adds role and status to users with safe defaults', function () {
    expect(DB::getSchemaBuilder()->hasColumns('users', ['role', 'status']))->toBeTrue();

    $role = DB::selectOne("
        SELECT column_default AS def, column_type AS ctype FROM information_schema.columns
        WHERE table_schema = DATABASE() AND table_name = 'users' AND column_name = 'role'
    ");
    $status = DB::selectOne("
        SELECT column_default AS def, column_type AS ctype FROM information_schema.columns
        WHERE table_schema = DATABASE() AND table_name = 'users' AND column_name = 'status'
    ");

    expect($role->def)->toBe('buyer')
        ->and($status->def)->toBe('active')
        ->and($role->ctype)->toBe('varchar(20)');
});

it('uses integer money columns instead of floating point', function () {
    $rows = DB::select("
        SELECT table_name AS t, column_name AS c, data_type AS dt, column_type AS ct
        FROM information_schema.columns
        WHERE table_schema = DATABASE()
          AND column_name IN ('price', 'total', 'subtotal', 'amount', 'net_amount', 'gross_amount', 'service_fee')
    ");

    expect($rows)->not->toBeEmpty();

    foreach ($rows as $row) {
        expect($row->dt)->toBe('int', "{$row->t}.{$row->c} must be integer")
            ->and($row->ct)->toContain('unsigned');
    }

    $float = DB::selectOne("
        SELECT COUNT(*) AS c FROM information_schema.columns
        WHERE table_schema = DATABASE() AND data_type IN ('float', 'double', 'decimal')
    ");
    expect((int) $float->c)->toBe(0);
});

it('uses InnoDB and utf8mb4_unicode_ci for business tables', function () {
    $rows = DB::select("
        SELECT table_name AS t, engine AS eng, table_collation AS coll FROM information_schema.tables
        WHERE table_schema = DATABASE() AND table_name IN ('books', 'orders', 'payments', 'withdrawals', 'reviews')
    ");

    expect($rows)->toHaveCount(5);

    foreach ($rows as $row) {
        expect($row->eng)->toBe('InnoDB')
            ->and($row->coll)->toBe('utf8mb4_unicode_ci');
    }
});

it('creates the books fulltext index for catalog search', function () {
    $indexes = DB::select("
        SELECT DISTINCT index_name AS name FROM information_schema.statistics
        WHERE table_schema = DATABASE() AND table_name = 'books' AND index_type = 'FULLTEXT'
    ");

    expect(array_column($indexes, 'name'))->toContain('books_title_author_fulltext');
});
