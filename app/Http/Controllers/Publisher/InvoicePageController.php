<?php

namespace App\Http\Controllers\Publisher;

use App\Enums\OrderStatus;
use App\Http\Controllers\Controller;
use App\Http\Controllers\Publisher\Concerns\ResolvesPublisherProfile;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\PublisherProfile;
use App\Support\Payments\PaymentMethodLabel;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\Request;

/**
 * Publisher invoice sheet (view: publisher.invoice).
 *
 * An order is only visible to a publisher that actually sold something in it: the order is
 * resolved by id or reference through its own order items, and an unknown or foreign order is
 * a 404. Without a parameter the most recent such order is shown; with none the page keeps its
 * empty state instead of demo numbers.
 */
class InvoicePageController extends Controller
{
    use ResolvesPublisherProfile;

    public function show(Request $request, ?string $order = null): View
    {
        $profile = $this->publisherProfile($request);

        $resolved = $order === null || $order === ''
            ? $this->latestOrder($profile)
            : $this->resolveOrder($profile, $order);

        return view('publisher.invoice', [
            'orderId' => $resolved?->reference,
            'portal' => [
                'serverBacked' => true,
                'invoice' => $resolved === null ? null : $this->invoice($resolved, $profile),
                'emptyIllustration' => asset('assets/ikapi/ilustration/notfoundil.png'),
            ],
        ]);
    }

    private function latestOrder(PublisherProfile $profile): ?Order
    {
        return $this->ownedOrders($profile)
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->first();
    }

    private function resolveOrder(PublisherProfile $profile, string $order): Order
    {
        $query = $this->ownedOrders($profile);

        if (ctype_digit($order)) {
            $query->whereKey((int) $order);
        } else {
            $query->where('reference', $order);
        }

        $resolved = $query->first();

        abort_if($resolved === null, 404);

        return $resolved;
    }

    /**
     * @return Builder<Order>
     */
    private function ownedOrders(PublisherProfile $profile): Builder
    {
        return Order::query()->whereHas(
            'items',
            fn (Builder $items): Builder => $items->where('publisher_profile_id', $profile->id),
        );
    }

    /**
     * @return array<string, mixed>
     */
    private function invoice(Order $order, PublisherProfile $profile): array
    {
        /** @var Collection<int, OrderItem> $items */
        $items = OrderItem::query()
            ->where('order_id', $order->id)
            ->where('publisher_profile_id', $profile->id)
            ->with(['book:id,title,author_name', 'earning:id,order_item_id,net_amount'])
            ->orderBy('id')
            ->get();

        $gross = 0;
        $fee = 0;
        $net = 0;
        $rows = [];

        foreach ($items as $item) {
            $line = (int) $item->subtotal;
            $lineFee = $item->platform_fee_amount === null ? null : (int) $item->platform_fee_amount;
            $lineNet = $item->earning !== null
                ? (int) $item->earning->net_amount
                : ($item->publisher_earning_amount === null ? null : (int) $item->publisher_earning_amount);

            if ($lineNet === null) {
                $lineNet = $line - ($lineFee ?? 0);
            }

            if ($lineFee === null) {
                $lineFee = $line - $lineNet;
            }

            $gross += $line;
            $fee += $lineFee;
            $net += $lineNet;

            $rows[] = [
                'title' => (string) $item->book_title,
                'author' => (string) ($item->book->author_name ?? ''),
                'qty' => (int) $item->quantity,
                'unitPrice' => (int) $item->unit_price,
                'subtotal' => $line,
            ];
        }

        $payment = $order->payments()->orderByDesc('id')->first();

        return [
            'number' => 'INV/'.$order->reference,
            'order' => (string) $order->reference,
            'reference' => (string) $order->reference,
            'paidAt' => $order->paid_at === null
                ? null
                : CarbonImmutable::parse((string) $order->paid_at)->timezone('Asia/Jakarta')->toIso8601String(),
            'date' => CarbonImmutable::parse((string) ($order->paid_at ?? $order->created_at))
                ->timezone('Asia/Jakarta')
                ->format('Y-m-d'),
            'method' => $payment === null ? '—' : PaymentMethodLabel::for((string) $payment->method),
            'status' => $this->statusLabel($order),
            'currency' => (string) $order->currency,
            'buyer' => (string) ($order->buyer->name ?? ''),
            'gross' => $gross,
            'fee' => $fee,
            'net' => $net,
            'publisher' => [
                'name' => (string) $profile->publisher_name,
                'memberNo' => (string) ($profile->ikapi_member_number ?? ''),
                'address' => (string) ($profile->address ?? ''),
                'email' => (string) ($profile->user->email ?? ''),
            ],
            'items' => $rows,
        ];
    }

    private function statusLabel(Order $order): string
    {
        if ($order->paid_at !== null) {
            return 'Lunas';
        }

        return match ($order->status) {
            OrderStatus::AwaitingPayment => 'Menunggu Pembayaran',
            OrderStatus::Cancelled => 'Dibatalkan',
            OrderStatus::Expired => 'Kedaluwarsa',
            OrderStatus::Paid => 'Lunas',
        };
    }
}
