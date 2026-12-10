<?php

namespace App\Http\Controllers\Publisher;

use App\Enums\BookStatus;
use App\Enums\EarningStatus;
use App\Enums\OrderStatus;
use App\Enums\ReviewStatus;
use App\Http\Controllers\Controller;
use App\Http\Controllers\Publisher\Concerns\ResolvesPublisherProfile;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\PublisherEarning;
use App\Models\Review;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * Publisher dashboard (view: publisher.dashboard). KPIs, the 30-day sales series, review
 * activity and the latest paid transactions are read from the authenticated publisher's own
 * rows; the view receives one JSON-safe payload and never demo values.
 */
class DashboardController extends Controller
{
    use ResolvesPublisherProfile;

    private const PORTAL_TIMEZONE = 'Asia/Jakarta';

    private const DAILY_WINDOW_DAYS = 30;

    private const RECENT_ORDER_LIMIT = 5;

    public function index(Request $request): View
    {
        $profile = $this->publisherProfile($request);
        $profileId = (int) $profile->id;

        $now = CarbonImmutable::now(self::PORTAL_TIMEZONE);
        $now->locale('id');
        $windowStart = $now->subDays(self::DAILY_WINDOW_DAYS - 1)->startOfDay();
        $windowEnd = $now->endOfDay();

        $bookCounts = DB::table('books')
            ->where('publisher_profile_id', $profileId)
            ->select('status', DB::raw('COUNT(*) as aggregate'))
            ->groupBy('status')
            ->pluck('aggregate', 'status');

        $booksTotal = (int) $bookCounts->sum();
        $booksPublished = (int) ($bookCounts[BookStatus::Published->value] ?? 0);

        $sold = (int) DB::table('order_items')
            ->join('orders', 'orders.id', '=', 'order_items.order_id')
            ->where('order_items.publisher_profile_id', $profileId)
            ->where('orders.status', OrderStatus::Paid->value)
            ->sum('order_items.quantity');

        $revenue = (int) PublisherEarning::query()
            ->where('publisher_profile_id', $profileId)
            ->where('status', '!=', EarningStatus::Reversed->value)
            ->sum('net_amount');

        $balance = (int) PublisherEarning::query()
            ->where('publisher_profile_id', $profileId)
            ->where('status', EarningStatus::Available->value)
            ->sum('net_amount');

        [$daily, $dailyLabels] = $this->dailySeries($profileId, $windowStart, $windowEnd);

        $reviewsTotal = (int) Review::query()
            ->whereHas('book', static fn ($query) => $query->where('publisher_profile_id', $profileId))
            ->where('status', ReviewStatus::Published->value)
            ->count();

        $reviewsReplied = (int) Review::query()
            ->whereHas('book', static fn ($query) => $query->where('publisher_profile_id', $profileId))
            ->where('status', ReviewStatus::Published->value)
            ->whereHas('reply', static fn ($query) => $query->where('publisher_profile_id', $profileId))
            ->count();

        return view('publisher.dashboard', [
            'portal' => [
                'serverBacked' => true,
                'books' => $booksPublished,
                'booksTotal' => $booksTotal,
                'booksSub' => $booksPublished.' judul terbit dari '.$booksTotal.' judul di katalog',
                'sold' => $sold,
                'soldSub' => $sold.' eksemplar terjual pada katalog',
                'revenue' => $revenue,
                'revenueSub' => 'Akumulasi neto setelah bagi hasil platform',
                'balance' => $balance,
                'balanceSub' => 'Dapat diajukan untuk pencairan',
                'daily' => $daily,
                'dailyLabels' => $dailyLabels,
                'updated' => $now->translatedFormat('d M Y, H:i').' WIB',
                'reviews' => [
                    'total' => $reviewsTotal,
                    'replied' => $reviewsReplied,
                    'unreplied' => $reviewsTotal - $reviewsReplied,
                    'responseRate' => $reviewsTotal === 0 ? 0 : (int) round($reviewsReplied / $reviewsTotal * 100),
                ],
                'recentOrders' => $this->recentOrders($profileId),
            ],
        ]);
    }

    /**
     * Quantity sold per day for the current 30-day window, bucketed on the Jakarta calendar day.
     *
     * @return array{0: list<int>, 1: list<string>}
     */
    private function dailySeries(int $profileId, CarbonImmutable $windowStart, CarbonImmutable $windowEnd): array
    {
        $soldPerDay = DB::table('order_items')
            ->join('orders', 'orders.id', '=', 'order_items.order_id')
            ->where('order_items.publisher_profile_id', $profileId)
            ->where('orders.status', OrderStatus::Paid->value)
            ->whereBetween('orders.paid_at', [$windowStart->utc(), $windowEnd->utc()])
            ->groupByRaw("DATE(CONVERT_TZ(orders.paid_at, '+00:00', '+07:00'))")
            ->selectRaw("DATE(CONVERT_TZ(orders.paid_at, '+00:00', '+07:00')) as sold_on, SUM(order_items.quantity) as units")
            ->pluck('units', 'sold_on');

        $daily = [];
        $labels = [];

        for ($offset = 0; $offset < self::DAILY_WINDOW_DAYS; $offset++) {
            $day = $windowStart->addDays($offset);
            $day->locale('id');

            $daily[] = (int) ($soldPerDay[$day->toDateString()] ?? 0);
            $labels[] = $day->translatedFormat('j M');
        }

        return [$daily, $labels];
    }

    /**
     * Latest paid orders that contain at least one item of this publisher.
     *
     * @return array<int, array<string, mixed>>
     */
    private function recentOrders(int $profileId): array
    {
        $orders = Order::query()
            ->where('status', OrderStatus::Paid)
            ->whereHas('items', static fn ($query) => $query->where('order_items.publisher_profile_id', $profileId))
            ->with([
                'items' => static fn ($query) => $query
                    ->where('order_items.publisher_profile_id', $profileId)
                    ->with('book:id,author_name'),
            ])
            ->orderByDesc('paid_at')
            ->orderByDesc('id')
            ->limit(self::RECENT_ORDER_LIMIT)
            ->get();

        return $orders->map(static function (Order $order): array {
            $first = $order->items->first();
            $paidAt = $order->paid_at;
            $local = $paidAt === null ? null : CarbonImmutable::parse((string) $paidAt)->timezone(self::PORTAL_TIMEZONE);

            if ($local !== null) {
                $local->locale('id');
            }

            return [
                'reference' => (string) $order->reference,
                'dateText' => $local === null ? '' : $local->translatedFormat('d M Y, H:i').' WIB',
                'title' => (string) ($first->book_title ?? ''),
                'author' => (string) ($first?->book->author_name ?? ''),
                'format' => 'E-Book',
                'net' => (int) $order->items->sum(static fn (OrderItem $item): int => self::netOf($item)),
                'status' => OrderStatus::Paid->value,
                'statusLabel' => 'Lunas',
            ];
        })->values()->all();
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
