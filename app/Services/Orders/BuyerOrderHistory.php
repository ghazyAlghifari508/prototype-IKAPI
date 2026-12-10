<?php

namespace App\Services\Orders;

use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Models\Order;
use App\Models\Payment;
use App\Models\User;
use App\Support\Payments\PaymentMethodLabel;
use Carbon\CarbonImmutable;

/**
 * Buyer-owned order history summaries for the existing Riwayat Pesanan UI.
 *
 * Read-only. Prices come from persisted order snapshots, never the current
 * catalog.
 */
final class BuyerOrderHistory
{
    /**
     * @return array{orders: array<int, array<string, mixed>>, counts: array<string, int>, filter: string}
     */
    public function build(User $buyer, ?string $filter = null): array
    {
        $orders = Order::query()
            ->where('buyer_user_id', $buyer->id)
            ->with([
                'items.book:id,slug,author_name,cover_path',
                'items.reviews' => fn ($query) => $query->where('user_id', $buyer->id),
                'payments',
            ])
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->get();

        $summaries = $orders
            ->map(fn (Order $order): array => $this->summarize($order))
            ->values()
            ->all();

        $counts = [
            'all' => count($summaries),
            'success' => 0,
            'pending' => 0,
            'failed' => 0,
            'expired' => 0,
        ];

        foreach ($summaries as $summary) {
            $counts[$summary['status']]++;
        }

        $active = $filter !== null && isset($counts[$filter]) ? $filter : 'all';

        return [
            'orders' => array_values(array_filter(
                $summaries,
                static fn (array $summary): bool => $active === 'all' || $summary['status'] === $active,
            )),
            'counts' => $counts,
            'filter' => $active,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function summarize(Order $order): array
    {
        $status = $this->uiStatus($order);
        $firstItem = $order->items->first();
        $reviewed = $order->items->filter(
            static fn ($item): bool => $item->reviews->isNotEmpty(),
        )->count();
        $totalItems = $order->items->count();
        $paid = $order->status === OrderStatus::Paid
            && $order->paid_at !== null
            && $order->payments->where('status', PaymentStatus::Paid)->count() === 1;

        $pendingPayment = $order->payments
            ->filter(static fn (Payment $payment): bool => $payment->status === PaymentStatus::Pending)
            ->sortByDesc('id')
            ->first();

        $deadlineOpen = $order->payment_expires_at === null
            || ! CarbonImmutable::parse((string) $order->payment_expires_at)->isPast();

        $resumable = $order->status === OrderStatus::AwaitingPayment
            && $pendingPayment instanceof Payment
            && $deadlineOpen
            && ! in_array((string) $pendingPayment->gateway_status, ['settlement', 'capture'], true);

        return [
            'id' => (string) $order->reference,
            'order_id' => (int) $order->id,
            'date' => $this->date($order->created_at),
            'status' => $status,
            'statusLabel' => $this->label($status),
            'paymentMethod' => PaymentMethodLabel::for($this->method($order)),
            'is_simulated' => $order->payments->contains(static fn (Payment $payment): bool => (string) $payment->provider === 'prototype'),
            'subtotal' => (int) $order->subtotal,
            'discount_total' => (int) $order->discount_total,
            'service_fee' => (int) $order->service_fee,
            'total' => (int) $order->total,
            'item_count' => $totalItems,
            'books' => $order->items->map(static fn ($item): array => [
                'id' => (int) $item->book_id,
                'title' => (string) $item->book_title,
                'author' => (string) ($item->book->author_name ?? ''),
                'price' => (int) $item->unit_price,
                'cover' => (string) ($item->book->cover_path ?? ''),
                'reviewed' => $item->reviews->isNotEmpty(),
            ])->values()->all(),
            'reviewed_count' => $reviewed,
            'review_progress' => $this->reviewProgress($reviewed, $totalItems),
            'can_review' => $paid && $reviewed < $totalItems,
            'all_reviewed' => $totalItems > 0 && $reviewed === $totalItems,
            'can_resume_payment' => $resumable,
            'can_continue_payment' => $resumable || ($order->status === OrderStatus::AwaitingPayment && $deadlineOpen),
            'continue_url' => $resumable
                ? route('cart').'?payment='.(int) $pendingPayment->id
                : ($order->status === OrderStatus::AwaitingPayment && $deadlineOpen
                    ? route('cart').'?order='.(int) $order->id
                    : null),
            'detail_url' => route('orders.show', $order->id),
            'review_url' => route('orders.show', $order->id).'#ulasan-pembelian',
            'first_book_slug' => (string) ($firstItem?->book->slug ?? ''),
        ];
    }

    private function uiStatus(Order $order): string
    {
        if ($order->status === OrderStatus::Paid) {
            return 'success';
        }

        if ($order->status === OrderStatus::Expired || $order->status === OrderStatus::Cancelled) {
            return 'expired';
        }

        $latest = $order->payments->sortByDesc('id')->first();

        if ($latest instanceof Payment) {
            if ($latest->status === PaymentStatus::Failed) {
                return 'failed';
            }

            if (in_array($latest->status, [PaymentStatus::Expired, PaymentStatus::Cancelled], true)) {
                return 'expired';
            }
        }

        return 'pending';
    }

    private function method(Order $order): ?string
    {
        $payments = $order->payments->sortByDesc('id');

        $paid = $payments->firstWhere('status', PaymentStatus::Paid);
        if ($paid instanceof Payment) {
            return (string) $paid->method;
        }

        $pending = $payments->firstWhere('status', PaymentStatus::Pending);
        if ($pending instanceof Payment) {
            return (string) $pending->method;
        }

        $latest = $payments->first();

        return $latest instanceof Payment ? (string) $latest->method : null;
    }

    private function label(string $status): string
    {
        return match ($status) {
            'success' => 'Pembayaran Berhasil',
            'pending' => 'Menunggu Pembayaran',
            'failed' => 'Pembayaran Gagal',
            default => 'Kedaluwarsa',
        };
    }

    private function reviewProgress(int $reviewed, int $total): string
    {
        if ($total <= 1) {
            return $reviewed === 1 ? 'Sudah diulas' : 'Belum diulas';
        }

        return $reviewed.' dari '.$total.' buku telah diulas';
    }

    private function date(mixed $value): string
    {
        if ($value === null) {
            return '';
        }

        /** @var CarbonImmutable $date */
        $date = CarbonImmutable::parse((string) $value)
            ->timezone('Asia/Jakarta')
            ->locale('id');

        return $date->translatedFormat('d F Y, H:i').' WIB';
    }
}
