<?php

namespace Database\Factories\Concerns;

use App\Models\Book;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Payment;
use App\Models\Review;
use Illuminate\Database\Eloquent\Model;
use RuntimeException;

/**
 * Narrow cross-model lookups used inside factory definitions. A missing or
 * mistyped parent fails loudly instead of producing a half-connected record.
 */
trait ResolvesFactoryParents
{
    protected function book(int|string $id): Book
    {
        return $this->requireModel(Book::query()->find($id), Book::class, "book #{$id}");
    }

    protected function order(int|string $id): Order
    {
        return $this->requireModel(Order::query()->find($id), Order::class, "order #{$id}");
    }

    protected function orderItem(int|string $id): OrderItem
    {
        return $this->requireModel(OrderItem::query()->find($id), OrderItem::class, "order item #{$id}");
    }

    protected function payment(int|string $id): Payment
    {
        return $this->requireModel(Payment::query()->find($id), Payment::class, "payment #{$id}");
    }

    protected function review(int|string $id): Review
    {
        return $this->requireModel(Review::query()->find($id), Review::class, "review #{$id}");
    }

    /**
     * @template TModel of Model
     *
     * @param  class-string<TModel>  $class
     * @return TModel
     */
    private function requireModel(?Model $model, string $class, string $label): Model
    {
        if (! $model instanceof $class) {
            throw new RuntimeException("Factory dependency [{$label}] is missing.");
        }

        return $model;
    }
}
