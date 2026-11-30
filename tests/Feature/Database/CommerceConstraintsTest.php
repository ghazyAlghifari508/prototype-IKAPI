<?php

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\Feature\Database\Concerns\CreatesSchemaFixtures;

uses(RefreshDatabase::class, CreatesSchemaFixtures::class);

it('rejects duplicate order references', function () {
    $buyer = $this->makeUser();
    $this->makeOrder($buyer, 'IKP-20261129-999');

    $this->assertDatabaseConstraint(
        fn () => $this->makeOrder($buyer, 'IKP-20261129-999'),
        'orders_reference_unique',
    );
});

it('rejects duplicate payment merchant references', function () {
    $buyer = $this->makeUser();
    $order = $this->makeOrder($buyer);
    $this->makePayment($order, 'MID-DUP-001');

    $this->assertDatabaseConstraint(
        fn () => $this->makePayment($order, 'MID-DUP-001'),
        'payments_merchant_reference_unique',
    );
});

it('rejects the same book twice in one order', function () {
    $buyer = $this->makeUser();
    $publisher = $this->makePublisher();
    $book = $this->makeBook($publisher);
    $order = $this->makeOrder($buyer);
    $this->makeOrderItem($order, $book, $publisher);

    $this->assertDatabaseConstraint(
        fn () => $this->makeOrderItem($order, $book, $publisher),
        'order_items_order_id_book_id_unique',
    );
});

it('rejects duplicate entitlement per buyer and book', function () {
    $buyer = $this->makeUser();
    $publisher = $this->makePublisher();
    $book = $this->makeBook($publisher);
    DB::table('book_entitlements')->insert([
        'user_id' => $buyer,
        'book_id' => $book,
        'granted_at' => now(),
    ]);

    $this->assertDatabaseConstraint(
        fn () => DB::table('book_entitlements')->insert([
            'user_id' => $buyer,
            'book_id' => $book,
            'granted_at' => now(),
        ]),
        'book_entitlements_user_id_book_id_unique',
    );
});

it('rejects duplicate review per buyer and book', function () {
    $buyer = $this->makeUser();
    $publisher = $this->makePublisher();
    $book = $this->makeBook($publisher);
    DB::table('reviews')->insert(['user_id' => $buyer, 'book_id' => $book, 'rating' => 4]);

    $this->assertDatabaseConstraint(
        fn () => DB::table('reviews')->insert(['user_id' => $buyer, 'book_id' => $book, 'rating' => 5]),
        'reviews_user_id_book_id_unique',
    );
});

it('rejects a rating outside the 1 to 5 range', function () {
    $buyer = $this->makeUser();
    $publisher = $this->makePublisher();
    $book = $this->makeBook($publisher);

    $this->assertDatabaseConstraint(
        fn () => DB::table('reviews')->insert(['user_id' => $buyer, 'book_id' => $book, 'rating' => 6]),
        'chk_reviews_rating_range',
    );
});

it('rejects a non positive order item quantity', function () {
    $buyer = $this->makeUser();
    $publisher = $this->makePublisher();
    $book = $this->makeBook($publisher);
    $order = $this->makeOrder($buyer);

    $this->assertDatabaseConstraint(
        fn () => DB::table('order_items')->insert([
            'order_id' => $order,
            'book_id' => $book,
            'publisher_profile_id' => $publisher,
            'book_title' => 'Buku Test',
            'book_slug' => 'buku-test',
            'unit_price' => 45000,
            'quantity' => 0,
            'subtotal' => 0,
        ]),
        'chk_order_items_quantity_positive',
    );
});

it('rejects a non positive payment amount', function () {
    $buyer = $this->makeUser();
    $order = $this->makeOrder($buyer);

    $this->assertDatabaseConstraint(
        fn () => DB::table('payments')->insert([
            'order_id' => $order,
            'merchant_reference' => 'MID-ZERO-001',
            'method' => 'qris',
            'amount' => 0,
        ]),
        'chk_payments_amount_positive',
    );
});

it('rejects the same book twice in one cart', function () {
    $buyer = $this->makeUser();
    $publisher = $this->makePublisher();
    $book = $this->makeBook($publisher);
    $cart = DB::table('carts')->insertGetId(['user_id' => $buyer]);
    DB::table('cart_items')->insert(['cart_id' => $cart, 'book_id' => $book, 'added_at' => now()]);

    $this->assertDatabaseConstraint(
        fn () => DB::table('cart_items')->insert(['cart_id' => $cart, 'book_id' => $book, 'added_at' => now()]),
        'cart_items_cart_id_book_id_unique',
    );
});

it('rejects duplicate book category links', function () {
    $publisher = $this->makePublisher();
    $book = $this->makeBook($publisher);
    $category = $this->makeCategory('sejarah');
    DB::table('book_categories')->insert(['book_id' => $book, 'category_id' => $category]);

    $this->assertDatabaseConstraint(
        fn () => DB::table('book_categories')->insert(['book_id' => $book, 'category_id' => $category]),
        'book_categories_book_id_category_id_unique',
    );
});

it('rejects duplicate bookmark positions for the same book', function () {
    $buyer = $this->makeUser();
    $publisher = $this->makePublisher();
    $book = $this->makeBook($publisher);
    DB::table('bookmarks')->insert(['user_id' => $buyer, 'book_id' => $book, 'position' => '41']);

    $this->assertDatabaseConstraint(
        fn () => DB::table('bookmarks')->insert(['user_id' => $buyer, 'book_id' => $book, 'position' => '41']),
        'bookmarks_user_id_book_id_position_unique',
    );
});
