<?php

namespace App\Http\Controllers\Admin;

use App\Enums\BookStatus;
use App\Enums\OrderStatus;
use App\Enums\PublisherStatus;
use App\Enums\ReportStatus;
use App\Enums\WithdrawalStatus;
use App\Http\Controllers\Controller;
use App\Models\Book;
use App\Models\ContentReport;
use App\Models\Order;
use App\Models\PublisherProfile;
use App\Models\Withdrawal;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;

/**
 * Administrator portal page (view: admin.dashboard). The KPI cards, the
 * operational queue and the activity feed are read from the domain tables;
 * the demo toggle in the header still previews the empty/error states.
 */
class DashboardController extends Controller
{
    private const WITHDRAWAL_QUEUE_STATUSES = [
        WithdrawalStatus::Requested->value,
        WithdrawalStatus::UnderReview->value,
    ];

    public function index(): View
    {
        return view('admin.dashboard', [
            'dashboard' => $this->dashboardData(),
        ]);
    }

    /**
     * @return array{kpi: array{revenue: int, paid: int, books: int, publishers: int}, queue: array<int, array{category: string, count: int, unit: string, detail: string, cta: string, href: string}>, activity: array<int, array{id: string, buyer: string, qty: int, amount: int, at: string}>}
     */
    private function dashboardData(): array
    {
        $paidOrders = Order::query()->where('status', OrderStatus::Paid->value);

        return [
            'kpi' => [
                'revenue' => (int) (clone $paidOrders)->sum('total'),
                'paid' => (clone $paidOrders)->count(),
                'books' => Book::query()->where('status', BookStatus::Published->value)->count(),
                'publishers' => PublisherProfile::query()->where('status', PublisherStatus::Approved->value)->count(),
            ],
            'queue' => $this->queue(),
            'activity' => $this->activity(),
        ];
    }

    /**
     * @return array<int, array{category: string, count: int, unit: string, detail: string, cta: string, href: string}>
     */
    private function queue(): array
    {
        $queue = [];

        $pendingPublishers = PublisherProfile::query()
            ->where('status', PublisherStatus::Pending->value);

        if (($count = (clone $pendingPublishers)->count()) > 0) {
            $names = (clone $pendingPublishers)
                ->latest()
                ->limit(2)
                ->pluck('publisher_name')
                ->all();

            $queue[] = [
                'category' => 'Pendaftaran Penerbit',
                'count' => $count,
                'unit' => 'menunggu',
                'detail' => $names === [] ? 'Pengajuan penerbit baru' : implode(', ', $names),
                'cta' => 'Tinjau Akun',
                'href' => route('admin.users'),
            ];
        }

        $pendingWithdrawals = Withdrawal::query()->whereIn('status', self::WITHDRAWAL_QUEUE_STATUSES);

        if (($count = (clone $pendingWithdrawals)->count()) > 0) {
            $amount = (int) (clone $pendingWithdrawals)->sum('amount');

            $queue[] = [
                'category' => 'Pengajuan Pencairan',
                'count' => $count,
                'unit' => 'pengajuan',
                'detail' => 'Rp '.number_format($amount, 0, ',', '.'),
                'cta' => 'Tinjau Pencairan',
                'href' => route('admin.payouts'),
            ];
        }

        $bookReports = $this->pendingReports('book');

        if (($count = (clone $bookReports)->count()) > 0) {
            $latestTargetId = (clone $bookReports)->latest()->value('target_id');
            $title = $latestTargetId === null ? null : Book::query()->whereKey($latestTargetId)->value('title');

            $queue[] = [
                'category' => 'Laporan Buku',
                'count' => $count,
                'unit' => 'laporan',
                'detail' => $title === null ? 'Laporan pembaca menunggu pemeriksaan' : $title.' — laporan pembaca',
                'cta' => 'Periksa Buku',
                'href' => route('admin.catalog'),
            ];
        }

        $reviewReports = $this->pendingReports('review');

        if (($count = (clone $reviewReports)->count()) > 0) {
            $queue[] = [
                'category' => 'Laporan Komentar & Ulasan',
                'count' => $count,
                'unit' => 'laporan',
                'detail' => 'Ulasan pembeli menunggu pemeriksaan',
                'cta' => 'Tinjau Laporan',
                'href' => route('admin.review-moderation'),
            ];
        }

        return $queue;
    }

    /**
     * @return array<int, array{id: string, buyer: string, qty: int, amount: int, at: string}>
     */
    private function activity(): array
    {
        return Order::query()
            ->where('status', OrderStatus::Paid->value)
            ->with(['buyer:id,name'])
            ->withSum('items', 'quantity')
            ->latest('paid_at')
            ->limit(5)
            ->get()
            ->map(function (Order $order): array {
                $paidAt = $order->paid_at;
                $local = $paidAt === null ? null : CarbonImmutable::parse((string) $paidAt)->timezone('Asia/Jakarta');

                if ($local !== null) {
                    $local->locale('id');
                }

                return [
                    'id' => $order->reference,
                    'buyer' => $order->buyer->name,
                    'qty' => (int) ($order->items_sum_quantity ?? 0),
                    'amount' => (int) $order->total,
                    'at' => $local === null ? '-' : $local->translatedFormat('d M Y, H:i').' WIB',
                ];
            })
            ->all();
    }

    /**
     * @return Builder<ContentReport>
     */
    private function pendingReports(string $targetType): Builder
    {
        return ContentReport::query()
            ->where('target_type', $targetType)
            ->where('status', ReportStatus::Pending->value);
    }
}
