<?php

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\Feature\Database\Concerns\CreatesSchemaFixtures;

uses(RefreshDatabase::class, CreatesSchemaFixtures::class);

it('rejects duplicate earnings for one order item', function () {
    $buyer = $this->makeUser();
    $publisher = $this->makePublisher();
    $book = $this->makeBook($publisher);
    $order = $this->makeOrder($buyer);
    $item = $this->makeOrderItem($order, $book, $publisher);

    DB::table('publisher_earnings')->insert([
        'publisher_profile_id' => $publisher,
        'order_item_id' => $item,
        'gross_amount' => 45000,
        'platform_fee_amount' => 0,
        'net_amount' => 45000,
    ]);

    $this->assertDatabaseConstraint(
        fn () => DB::table('publisher_earnings')->insert([
            'publisher_profile_id' => $publisher,
            'order_item_id' => $item,
            'gross_amount' => 45000,
            'platform_fee_amount' => 0,
            'net_amount' => 45000,
        ]),
        'publisher_earnings_order_item_id_unique',
    );
});

it('rejects earnings whose net amount does not match gross minus fee', function () {
    $buyer = $this->makeUser();
    $publisher = $this->makePublisher();
    $book = $this->makeBook($publisher);
    $order = $this->makeOrder($buyer);
    $item = $this->makeOrderItem($order, $book, $publisher);

    $this->assertDatabaseConstraint(
        fn () => DB::table('publisher_earnings')->insert([
            'publisher_profile_id' => $publisher,
            'order_item_id' => $item,
            'gross_amount' => 45000,
            'platform_fee_amount' => 5000,
            'net_amount' => 45000,
        ]),
        'chk_publisher_earnings_net_formula',
    );
});

it('prevents deleting an order item that already has earnings', function () {
    $buyer = $this->makeUser();
    $publisher = $this->makePublisher();
    $book = $this->makeBook($publisher);
    $order = $this->makeOrder($buyer);
    $item = $this->makeOrderItem($order, $book, $publisher);
    DB::table('publisher_earnings')->insert([
        'publisher_profile_id' => $publisher,
        'order_item_id' => $item,
        'gross_amount' => 45000,
        'net_amount' => 45000,
    ]);

    $this->assertDatabaseConstraint(
        fn () => DB::table('order_items')->where('id', $item)->delete(),
        'publisher_earnings_order_item_id_foreign',
    );
});

it('creates withdrawals in the requested state by default', function () {
    $publisher = $this->makePublisher();
    $id = $this->makeWithdrawal($publisher);

    expect(DB::table('withdrawals')->where('id', $id)->value('status'))->toBe('requested');
});

it('cascades withdrawal status history with the withdrawal', function () {
    $publisher = $this->makePublisher();
    $withdrawal = $this->makeWithdrawal($publisher);
    DB::table('withdrawal_status_histories')->insert([
        'withdrawal_id' => $withdrawal,
        'to_status' => 'requested',
    ]);

    DB::table('withdrawals')->where('id', $withdrawal)->delete();

    expect(DB::table('withdrawal_status_histories')->where('withdrawal_id', $withdrawal)->count())->toBe(0);
});

it('rejects an event whose end precedes its start', function () {
    $this->assertDatabaseConstraint(
        fn () => DB::table('events')->insert([
            'title' => 'Agenda Test',
            'slug' => 'agenda-test',
            'starts_at' => '2026-11-29 10:00:00',
            'ends_at' => '2026-11-29 09:00:00',
        ]),
        'chk_events_schedule_order',
    );
});

it('rejects invalid reading progress percentages', function () {
    $buyer = $this->makeUser();
    $publisher = $this->makePublisher();
    $book = $this->makeBook($publisher);

    $this->assertDatabaseConstraint(
        fn () => DB::table('reading_progress')->insert([
            'user_id' => $buyer,
            'book_id' => $book,
            'progress_percent' => 101,
        ]),
        'chk_reading_progress_percent_range',
    );
});

it('rejects invalid book discount percentages', function () {
    $publisher = $this->makePublisher();

    $this->assertDatabaseConstraint(
        fn () => DB::table('books')->insert([
            'publisher_profile_id' => $publisher,
            'title' => 'Diskon Test',
            'slug' => 'diskon-test',
            'author_name' => 'Penulis',
            'price' => 45000,
            'discount_percent' => 101,
        ]),
        'chk_books_discount_range',
    );
});
