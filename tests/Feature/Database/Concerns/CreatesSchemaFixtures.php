<?php

namespace Tests\Feature\Database\Concerns;

use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;

/**
 * Minimal schema fixtures inserted through the query builder.
 *
 * B5 models/factories do not exist yet, so database tests construct the
 * minimum valid rows required to exercise constraints. These are test-local
 * records only and must not be turned into application seeders.
 */
trait CreatesSchemaFixtures
{
    protected function makeUser(string $email = 'buyer@test.local'): int
    {
        return (int) DB::table('users')->insertGetId([
            'name' => 'Test User',
            'email' => $email,
            'password' => '$2y$10$testschemafixturehashonlynotarealpassword',
        ]);
    }

    protected function makePublisher(?int $userId = null, string $slug = 'penerbit-test'): int
    {
        return (int) DB::table('publisher_profiles')->insertGetId([
            'user_id' => $userId ?? $this->makeUser('publisher@test.local'),
            'publisher_name' => 'Penerbit Test',
            'slug' => $slug,
        ]);
    }

    protected function makeCategory(string $slug = 'sastra'): int
    {
        return (int) DB::table('categories')->insertGetId([
            'name' => ucfirst($slug),
            'slug' => $slug,
        ]);
    }

    protected function makeBook(int $publisherId, string $slug = 'buku-test'): int
    {
        return (int) DB::table('books')->insertGetId([
            'publisher_profile_id' => $publisherId,
            'title' => 'Buku Test',
            'slug' => $slug,
            'author_name' => 'Penulis Test',
            'price' => 45000,
        ]);
    }

    protected function makeOrder(int $buyerId, string $reference = 'IKP-20261129-001'): int
    {
        return (int) DB::table('orders')->insertGetId([
            'reference' => $reference,
            'buyer_user_id' => $buyerId,
            'subtotal' => 45000,
            'total' => 45000,
        ]);
    }

    protected function makeOrderItem(int $orderId, int $bookId, int $publisherId): int
    {
        return (int) DB::table('order_items')->insertGetId([
            'order_id' => $orderId,
            'book_id' => $bookId,
            'publisher_profile_id' => $publisherId,
            'book_title' => 'Buku Test',
            'book_slug' => 'buku-test',
            'unit_price' => 45000,
            'subtotal' => 45000,
        ]);
    }

    protected function makePayment(int $orderId, string $reference = 'MID-TEST-001'): int
    {
        return (int) DB::table('payments')->insertGetId([
            'order_id' => $orderId,
            'merchant_reference' => $reference,
            'method' => 'qris',
            'amount' => 45000,
        ]);
    }

    protected function makeWithdrawal(int $publisherId): int
    {
        return (int) DB::table('withdrawals')->insertGetId([
            'publisher_profile_id' => $publisherId,
            'amount' => 100000,
            'bank_name' => 'BCA',
            'bank_account_number' => 'encrypted-placeholder',
            'bank_account_holder' => 'encrypted-placeholder',
            'requested_at' => now(),
        ]);
    }

    /**
     * Assert that the callback is rejected by the named database constraint.
     */
    protected function assertDatabaseConstraint(callable $callback, string $constraint): void
    {
        try {
            $callback();
        } catch (QueryException $e) {
            expect($e->getMessage())->toContain($constraint);

            return;
        }

        throw new \RuntimeException("Expected database constraint [{$constraint}] was not violated.");
    }
}
