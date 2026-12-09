<?php

namespace Tests\Feature\Reviews\Concerns;

use App\Enums\PaymentStatus;
use App\Models\Book;
use App\Models\BookEntitlement;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Payment;
use App\Models\PublisherProfile;
use App\Models\User;

trait CreatesPurchases
{
    /**
     * @return array{order: Order, item: OrderItem, payment: Payment}
     */
    protected function finalizedPurchase(
        User $buyer,
        Book $book,
        PublisherProfile $publisher,
        int $unitPrice = 45000,
    ): array {
        $order = Order::factory()->paid()->withTotals($unitPrice)->create([
            'buyer_user_id' => $buyer->id,
        ]);

        $item = OrderItem::factory()->create([
            'order_id' => $order->id,
            'book_id' => $book->id,
            'publisher_profile_id' => $publisher->id,
            'book_title' => $book->title,
            'book_slug' => $book->slug,
            'unit_price' => $unitPrice,
            'quantity' => 1,
            'discount_amount' => 0,
            'subtotal' => $unitPrice,
        ]);

        $payment = Payment::factory()->paid()->create([
            'order_id' => $order->id,
            'amount' => $order->total,
            'status' => PaymentStatus::Paid,
        ]);

        BookEntitlement::factory()->create([
            'user_id' => $buyer->id,
            'book_id' => $book->id,
            'order_item_id' => $item->id,
        ]);

        return ['order' => $order, 'item' => $item, 'payment' => $payment];
    }
}
