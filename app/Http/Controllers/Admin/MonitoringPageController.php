<?php

namespace App\Http\Controllers\Admin;

use App\Enums\BookStatus;
use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Enums\PublisherStatus;
use App\Enums\ReportStatus;
use App\Enums\WithdrawalStatus;
use App\Http\Controllers\Controller;
use App\Models\Book;
use App\Models\BuyerProfile;
use App\Models\ContentReport;
use App\Models\Order;
use App\Models\PublisherProfile;
use App\Models\Withdrawal;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Administrator portal page (view: admin.monitoring). Revenue, transaction and publisher data come
 * from the domain tables; the payload ships every supported period so the preset buttons switch
 * client-side without another request.
 */
class MonitoringPageController extends Controller
{
    /** @var list<string> */
    private const PERIODS = ['14', '30', '90', 'semua'];

    private const TRANSACTION_LIMIT = 200;

    /** @var list<string> */
    private const OPEN_WITHDRAWAL_STATUSES = [
        WithdrawalStatus::Requested->value,
        WithdrawalStatus::UnderReview->value,
    ];

    public function index(): View
    {
        $now = CarbonImmutable::now('Asia/Jakarta');

        $periods = [];
        foreach (self::PERIODS as $key) {
            [$start, $end] = $this->boundaries($key, $now);
            $buckets = $this->dailyBuckets($start, $end);

            $periods[$key] = [
                'totals' => $this->totals($start, $end, $buckets),
                'daily' => $this->daily($start, $end, $buckets),
                'transactions' => $this->transactions($start, $end, null, self::TRANSACTION_LIMIT),
            ];
        }

        return view('admin.monitoring', ['portal' => [
            'serverBacked' => true,
            'periods' => $periods,
            'publishers' => $this->publishers(),
            'endpoints' => [
                'export' => route('admin.monitoring.export', [
                    'periode' => '__PERIODE__',
                    'publisher' => '__PUBLISHER__',
                ]),
            ],
        ]]);
    }

    public function export(Request $request): StreamedResponse
    {
        $data = $request->validate([
            'periode' => ['nullable', 'in:14,30,90,semua'],
            'publisher' => ['nullable', 'integer'],
        ]);

        $period = $data['periode'] ?? '14';
        $publisherId = isset($data['publisher']) && (int) $data['publisher'] > 0
            ? (int) $data['publisher']
            : null;

        [$start, $end] = $this->boundaries($period, CarbonImmutable::now('Asia/Jakarta'));
        $rows = $this->transactions($start, $end, $publisherId, null);

        return response()->streamDownload(function () use ($rows): void {
            $handle = fopen('php://output', 'w');
            if ($handle === false) {
                return;
            }

            fwrite($handle, $this->csvLine(['Tanggal', 'ID Transaksi', 'Buku', 'Penerbit', 'Metode Bayar', 'Nominal', 'Status']));

            foreach ($rows as $row) {
                fwrite($handle, $this->csvLine([
                    $row['dateText'],
                    $row['reference'],
                    $row['book'],
                    $row['publisher'],
                    $row['method'],
                    (string) $row['amount'],
                    $row['status'],
                ]));
            }

            fclose($handle);
        }, 'monitoring-'.$period.'.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    /**
     * @return array{0: CarbonImmutable, 1: CarbonImmutable}
     */
    private function boundaries(string $period, CarbonImmutable $now): array
    {
        $end = $now->endOfDay();

        if ($period === 'semua') {
            $earliest = Order::query()
                ->where('status', OrderStatus::Paid->value)
                ->min('paid_at');

            $start = $earliest === null
                ? $now->startOfDay()
                : CarbonImmutable::parse((string) $earliest)->timezone('Asia/Jakarta')->startOfDay();

            return [$start, $end];
        }

        return [$now->startOfDay()->subDays(((int) $period) - 1), $end];
    }

    /**
     * @param  array<string, array{revenue: int, orders: int}>  $buckets
     * @return array{revenue: int, orders: int, users: int, books: int, publishers: int, reports: int, payouts: int}
     */
    private function totals(CarbonImmutable $start, CarbonImmutable $end, array $buckets): array
    {
        $revenue = 0;
        $orders = 0;

        foreach ($buckets as $bucket) {
            $revenue += $bucket['revenue'];
            $orders += $bucket['orders'];
        }

        [$startUtc, $endUtc] = $this->databaseRange($start, $end);

        return [
            'revenue' => $revenue,
            'orders' => $orders,
            'users' => BuyerProfile::query()->whereBetween('created_at', [$startUtc, $endUtc])->count(),
            'books' => Book::query()->where('status', BookStatus::Published->value)->count(),
            'publishers' => PublisherProfile::query()->where('status', PublisherStatus::Approved->value)->count(),
            'reports' => ContentReport::query()->where('status', ReportStatus::Pending->value)->count(),
            'payouts' => Withdrawal::query()->whereIn('status', self::OPEN_WITHDRAWAL_STATUSES)->count(),
        ];
    }

    /**
     * @param  array<string, array{revenue: int, orders: int}>  $buckets
     * @return list<array{date: string, dateText: string, revenue: int, orders: int}>
     */
    private function daily(CarbonImmutable $start, CarbonImmutable $end, array $buckets): array
    {
        $points = [];
        $cursor = $start->startOfDay();
        $last = $end->startOfDay();

        while ($cursor->lessThanOrEqualTo($last)) {
            $key = $cursor->format('Y-m-d');
            $bucket = $buckets[$key] ?? ['revenue' => 0, 'orders' => 0];

            $cursor->locale('id');

            $points[] = [
                'date' => $key,
                'dateText' => $cursor->translatedFormat('d M Y'),
                'revenue' => $bucket['revenue'],
                'orders' => $bucket['orders'],
            ];

            $cursor = $cursor->addDay();
        }

        return $points;
    }

    /**
     * Paid revenue grouped by Jakarta calendar day. The offset is applied in SQL so the whole
     * history is never loaded into PHP; Asia/Jakarta has no daylight saving time.
     *
     * @return array<string, array{revenue: int, orders: int}>
     */
    private function dailyBuckets(CarbonImmutable $start, CarbonImmutable $end): array
    {
        $offset = intdiv((int) CarbonImmutable::now('Asia/Jakarta')->utcOffset(), 3600);

        $rows = $this->periodQuery($start, $end)
            ->selectRaw('DATE(DATE_ADD(paid_at, INTERVAL ? HOUR)) as day, COUNT(*) as orders_count, SUM(total) as revenue_sum', [$offset])
            ->groupBy('day')
            ->orderBy('day')
            ->get();

        $buckets = [];
        foreach ($rows as $row) {
            $buckets[(string) $row->getAttribute('day')] = [
                'revenue' => (int) $row->getAttribute('revenue_sum'),
                'orders' => (int) $row->getAttribute('orders_count'),
            ];
        }

        return $buckets;
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function transactions(CarbonImmutable $start, CarbonImmutable $end, ?int $publisherId, ?int $limit): array
    {
        $query = $this->periodQuery($start, $end)
            ->with([
                'items' => fn ($items) => $items->orderBy('id'),
                'items.publisherProfile:id,publisher_name',
                'payments' => fn ($payments) => $payments->where('status', PaymentStatus::Paid->value)->orderByDesc('paid_at'),
            ])
            ->latest('paid_at');

        if ($publisherId !== null) {
            $query->whereHas('items', fn ($items) => $items->where('publisher_profile_id', $publisherId));
        }

        if ($limit !== null) {
            $query->limit($limit);
        }

        return array_values($query->get()->map(fn (Order $order): array => $this->transactionRow($order))->all());
    }

    /**
     * @return array<string, mixed>
     */
    private function transactionRow(Order $order): array
    {
        $item = $order->items->first();
        $paidAt = $order->paid_at;
        $local = $paidAt === null ? null : CarbonImmutable::parse((string) $paidAt)->timezone('Asia/Jakarta');

        if ($local !== null) {
            $local->locale('id');
        }

        $payment = $order->payments->first();
        $publisherId = $item?->publisher_profile_id;

        return [
            'reference' => (string) $order->reference,
            'at' => $local?->toIso8601String(),
            'date' => $local === null ? '' : $local->format('Y-m-d'),
            'dateText' => $local === null ? '-' : $local->translatedFormat('d M Y, H:i').' WIB',
            'book' => (string) ($item->book_title ?? '-'),
            'publisher' => (string) ($item?->publisherProfile->publisher_name ?? '-'),
            'publisher_id' => $publisherId === null ? null : (int) $publisherId,
            'method' => $payment === null ? '-' : (string) $payment->method,
            'amount' => (int) $order->total,
            'status' => 'Berhasil',
        ];
    }

    /**
     * @return list<array{id: int, name: string}>
     */
    private function publishers(): array
    {
        $profiles = PublisherProfile::query()
            ->where('status', PublisherStatus::Approved->value)
            ->orderBy('publisher_name')
            ->get(['id', 'publisher_name']);

        return array_values($profiles->map(static fn (PublisherProfile $profile): array => [
            'id' => (int) $profile->id,
            'name' => (string) $profile->publisher_name,
        ])->all());
    }

    /**
     * @return Builder<Order>
     */
    private function periodQuery(CarbonImmutable $start, CarbonImmutable $end): Builder
    {
        return Order::query()
            ->where('status', OrderStatus::Paid->value)
            ->whereBetween('paid_at', $this->databaseRange($start, $end));
    }

    /**
     * @return array{0: CarbonImmutable, 1: CarbonImmutable}
     */
    private function databaseRange(CarbonImmutable $start, CarbonImmutable $end): array
    {
        $timezone = (string) config('app.timezone');

        return [$start->setTimezone($timezone), $end->setTimezone($timezone)];
    }

    /**
     * @param  list<string>  $fields
     */
    private function csvLine(array $fields): string
    {
        return implode(',', array_map(
            static fn (string $field): string => '"'.str_replace('"', '""', $field).'"',
            $fields,
        ))."\r\n";
    }
}
