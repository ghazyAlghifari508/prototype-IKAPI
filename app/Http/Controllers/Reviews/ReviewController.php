<?php

namespace App\Http\Controllers\Reviews;

use App\Http\Controllers\Controller;
use App\Http\Requests\Reviews\StoreReviewRequest;
use App\Models\Order;
use App\Models\User;
use App\Services\Reviews\CreateVerifiedPurchaseReview;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class ReviewController extends Controller
{
    public function store(
        Request $request,
        int $order,
        StoreReviewRequest $formRequest,
        CreateVerifiedPurchaseReview $service,
    ): JsonResponse|RedirectResponse {
        /** @var User $buyer */
        $buyer = $request->user();

        $orderModel = Order::query()
            ->where('id', $order)
            ->where('buyer_user_id', $buyer->id)
            ->firstOrFail();

        $review = $service->execute(
            $buyer,
            $orderModel,
            (int) $formRequest->validated('order_item_id'),
            (int) $formRequest->validated('rating'),
            $formRequest->validated('comment'),
        );

        $review->loadMissing(['book', 'user']);

        $publishedAt = $review->getAttribute('published_at');

        if ($request->expectsJson()) {
            return response()->json([
                'ok' => true,
                'message' => 'Ulasan berhasil dikirim.',
                'data' => [
                    'review_id' => (int) $review->id,
                    'book_id' => (int) $review->book_id,
                    'order_item_id' => (int) $review->order_item_id,
                    'rating' => (int) $review->rating,
                    'comment' => $review->comment,
                    'status' => $review->status->value,
                    'published_at' => $publishedAt instanceof \DateTimeInterface ? $publishedAt->format(\DateTimeInterface::ATOM) : null,
                ],
            ]);
        }

        return redirect()
            ->to(route('orders.show', $orderModel).'#ulasan-pembelian')
            ->with('status', 'Ulasan berhasil dikirim.');
    }
}
