<?php

namespace App\Services\Reviews;

use App\Enums\ReviewStatus;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Review;
use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Persists one review per purchased book. Status/price/purchase evidence is
 * always re-read from the database; browser-supplied eligibility is ignored.
 */
final class CreateVerifiedPurchaseReview
{
    public function __construct(private readonly ReviewEligibility $eligibility) {}

    /**
     * @throws ValidationException
     */
    public function execute(User $buyer, Order $order, int $orderItemId, int $rating, ?string $comment): Review
    {
        $item = OrderItem::query()
            ->where('id', $orderItemId)
            ->where('order_id', $order->id)
            ->first();

        if ($item === null) {
            throw ValidationException::withMessages([
                'order_item_id' => 'Buku tersebut bukan bagian dari pesanan ini.',
            ]);
        }

        if (! $this->eligibility->canReview($buyer, $order, $item)) {
            throw ValidationException::withMessages([
                'review' => 'Ulasan hanya dapat dikirim untuk buku yang telah dibeli dan belum pernah diulas.',
            ]);
        }

        try {
            return DB::transaction(function () use ($buyer, $item, $rating, $comment): Review {
                $existing = Review::query()
                    ->where('user_id', $buyer->id)
                    ->where('book_id', $item->book_id)
                    ->lockForUpdate()
                    ->first();

                if ($existing instanceof Review) {
                    throw ValidationException::withMessages([
                        'review' => 'Kamu sudah pernah mengulas buku ini.',
                    ]);
                }

                $review = Review::query()->create([
                    'user_id' => $buyer->id,
                    'book_id' => $item->book_id,
                    'order_item_id' => $item->id,
                    'rating' => $rating,
                    'comment' => $comment,
                    'published_at' => now(),
                ]);

                $review->forceFill(['status' => ReviewStatus::Published])->save();
                $review->refresh();

                return $review;
            });
        } catch (QueryException $exception) {
            if ((string) $exception->getCode() !== '23000') {
                throw $exception;
            }

            throw ValidationException::withMessages([
                'review' => 'Kamu sudah pernah mengulas buku ini.',
            ]);
        }
    }
}
