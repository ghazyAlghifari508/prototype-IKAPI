<?php

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\Feature\Database\Concerns\CreatesSchemaFixtures;

uses(RefreshDatabase::class, CreatesSchemaFixtures::class);

it('rejects an order item that references a missing order', function () {
    $publisher = $this->makePublisher();
    $book = $this->makeBook($publisher);

    $this->assertDatabaseConstraint(
        fn () => DB::table('order_items')->insert([
            'order_id' => 999999,
            'book_id' => $book,
            'publisher_profile_id' => $publisher,
            'book_title' => 'Buku Test',
            'book_slug' => 'buku-test',
            'unit_price' => 45000,
            'subtotal' => 45000,
        ]),
        'order_items_order_id_foreign',
    );
});

it('rejects a payment that references a missing order', function () {
    $this->assertDatabaseConstraint(
        fn () => DB::table('payments')->insert([
            'order_id' => 999999,
            'merchant_reference' => 'MID-ORPHAN-001',
            'method' => 'qris',
            'amount' => 45000,
        ]),
        'payments_order_id_foreign',
    );
});

it('prevents deleting a publisher that owns books', function () {
    $publisher = $this->makePublisher();
    $this->makeBook($publisher);

    $this->assertDatabaseConstraint(
        fn () => DB::table('publisher_profiles')->where('id', $publisher)->delete(),
        'books_publisher_profile_id_foreign',
    );
});

it('prevents deleting an order that has items', function () {
    $buyer = $this->makeUser();
    $publisher = $this->makePublisher();
    $book = $this->makeBook($publisher);
    $order = $this->makeOrder($buyer);
    $this->makeOrderItem($order, $book, $publisher);

    $this->assertDatabaseConstraint(
        fn () => DB::table('orders')->where('id', $order)->delete(),
        'order_items_order_id_foreign',
    );
});

it('prevents deleting a user with order history', function () {
    $buyer = $this->makeUser();
    $this->makeOrder($buyer);

    $this->assertDatabaseConstraint(
        fn () => DB::table('users')->where('id', $buyer)->delete(),
        'orders_buyer_user_id_foreign',
    );
});

it('prevents deleting a book referenced by order history', function () {
    $buyer = $this->makeUser();
    $publisher = $this->makePublisher();
    $book = $this->makeBook($publisher);
    $order = $this->makeOrder($buyer);
    $this->makeOrderItem($order, $book, $publisher);

    $this->assertDatabaseConstraint(
        fn () => DB::table('books')->where('id', $book)->delete(),
        'order_items_book_id_foreign',
    );
});

it('cascades review deletion to its publisher reply', function () {
    $buyer = $this->makeUser();
    $publisher = $this->makePublisher();
    $book = $this->makeBook($publisher);
    $review = DB::table('reviews')->insertGetId([
        'user_id' => $buyer,
        'book_id' => $book,
        'rating' => 5,
    ]);
    DB::table('review_replies')->insert([
        'review_id' => $review,
        'publisher_profile_id' => $publisher,
        'body' => 'Terima kasih.',
    ]);

    DB::table('reviews')->where('id', $review)->delete();

    expect(DB::table('review_replies')->where('review_id', $review)->count())->toBe(0);
});

it('cascades cart deletion to its items', function () {
    $buyer = $this->makeUser();
    $publisher = $this->makePublisher();
    $book = $this->makeBook($publisher);
    $cart = DB::table('carts')->insertGetId(['user_id' => $buyer]);
    DB::table('cart_items')->insert([
        'cart_id' => $cart,
        'book_id' => $book,
        'added_at' => now(),
    ]);

    DB::table('carts')->where('id', $cart)->delete();

    expect(DB::table('cart_items')->where('cart_id', $cart)->count())->toBe(0);
});
