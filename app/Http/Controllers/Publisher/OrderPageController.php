<?php

namespace App\Http\Controllers\Publisher;

use App\Enums\OrderStatus;
use App\Http\Controllers\Controller;
use App\Http\Controllers\Publisher\Concerns\ResolvesPublisherProfile;
use App\Models\Order;
use App\Models\OrderItem;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;

/**
 * Publisher "Pesanan Masuk" page (view: publisher.orders). Rows are the newest orders that contain
 * at least one item of the authenticated publisher; only that publisher's lines are exposed.
 */
class OrderPageController extends Controller
{
    use ResolvesPublisherProfile;

    private const PORTAL_TIMEZONE = 'Asia/Jakarta';

    /** Newest orders kept for the client-side search/filter/pagination. */
    private const ORDER_LIMIT = 200;

    private const FALLBACK_COVER = 'covers/B01.jpg';

    public function index(Request $request): View
    {
        $profile = $this->publisherProfile($request);
        $profileId = (int) $profile->id;

        $orders = Order::query()
            ->whereHas('items', static fn ($query) => $query->where('order_items.publisher_profile_id', $profileId))
            ->with([
                'buyer:id,name',
                'items' => static fn ($query) => $query
                    ->where('order_items.publisher_profile_id', $profileId)
                    ->orderBy('order_items.id')
                    ->with('book:id,author_name,cover_path'),
            ])
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->limit(self::ORDER_LIMIT)
            ->get();

        $rows = $orders->map(static function (Order $order): array {
            $items = $order->items->map(static function (OrderItem $item): array {
                return [
                    'title' => (string) $item->book_title,
                    'author' => (string) $item->book->author_name,
                    'qty' => (int) $item->quantity,
                    'net' => self::netOf($item),
                ];
            })->values()->all();

            $first = $items[0] ?? ['title' => '', 'author' => '', 'qty' => 0, 'net' => 0];
            $placed = $order->created_at;
            $local = $placed === null ? null : CarbonImmutable::parse((string) $placed)->timezone(self::PORTAL_TIMEZONE);

            if ($local !== null) {
                $local->locale('id');
            }

            $coverPath = (string) ($order->items->first()?->book->cover_path ?: self::FALLBACK_COVER);

            return [
                'id' => (string) $order->reference,
                'reference' => (string) $order->reference,
                'date' => $local === null ? '' : $local->format('Y-m-d'),
                'dateText' => $local === null ? '' : $local->translatedFormat('d M Y, H:i').' WIB',
                'buyer' => (string) $order->buyer->name,
                'status' => $order->status->value,
                'statusLabel' => self::statusLabel($order->status),
                'book' => $first['title'],
                'author' => $first['author'],
                'cover' => asset('assets/ikapi/'.$coverPath),
                'qty' => (int) $order->items->sum('quantity'),
                'net' => (int) array_sum(array_column($items, 'net')),
                'total' => (int) $order->total,
                'items' => $items,
                'invoice' => route('publisher.invoice', ['order' => $order->reference]),
            ];
        })->values()->all();

        return view('publisher.orders', [
            'portal' => [
                'serverBacked' => true,
                'orders' => $rows,
                'today' => CarbonImmutable::now(self::PORTAL_TIMEZONE)->toDateString(),
                'capped' => $orders->count() >= self::ORDER_LIMIT,
                'limit' => self::ORDER_LIMIT,
            ],
        ]);
    }

    private static function statusLabel(OrderStatus $status): string
    {
        return match ($status) {
            OrderStatus::AwaitingPayment => 'Menunggu Pembayaran',
            OrderStatus::Paid => 'Lunas',
            OrderStatus::Cancelled => 'Dibatalkan',
            OrderStatus::Expired => 'Kedaluwarsa',
        };
    }

    /**
     * Publisher share of one order line: the stored snapshot when the fee policy filled it,
     * otherwise the line subtotal minus the platform fee (the amount publisher_earnings records).
     */
    private static function netOf(OrderItem $item): int
    {
        if ($item->publisher_earning_amount !== null) {
            return (int) $item->publisher_earning_amount;
        }

        return (int) $item->subtotal - ($item->platform_fee_amount === null ? 0 : (int) $item->platform_fee_amount);
    }
}
