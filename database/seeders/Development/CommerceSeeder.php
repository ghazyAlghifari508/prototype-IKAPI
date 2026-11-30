<?php

namespace Database\Seeders\Development;

use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Models\Book;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Payment;
use App\Models\PaymentNotification;
use Carbon\CarbonImmutable;
use Database\Seeders\Development\Concerns\ResolvesDevelopmentRecords;
use Database\Seeders\Development\Support\DevelopmentData;
use Database\Seeders\Development\Support\DevelopmentDataGuard;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

/**
 * Connected order + payment scenarios (COM-01..COM-08).
 *
 * Every amount is derived from the persisted order items; nothing is random.
 * paid() payment state never runs fulfillment: entitlements and earnings are
 * created explicitly by LibrarySeeder and FinanceSeeder from the same order
 * items. Platform fee / service fee stay at 0 because D-12 is unapproved.
 */
class CommerceSeeder extends Seeder
{
    use ResolvesDevelopmentRecords;

    public function run(): void
    {
        DevelopmentDataGuard::ensure();

        $now = DevelopmentData::referenceTime();

        DB::transaction(function () use ($now): void {
            foreach ($this->orders() as $spec) {
                $buyer = $this->userByEmail($spec['buyer']);
                $items = $this->resolveItems($spec['items']);
                $subtotal = array_sum(array_column($items, 'subtotal'));

                $timestamps = $this->orderTimestamps($spec, $now, $subtotal);

                $order = Order::query()->where('reference', $spec['reference'])->first();

                if ($order === null) {
                    $order = Order::factory()->create([
                        'reference' => $spec['reference'],
                        'buyer_user_id' => $buyer->id,
                        ...$timestamps,
                    ]);
                } else {
                    if ($order->buyer_user_id !== $buyer->id) {
                        $this->conflict(sprintf(
                            'Order [%s] belongs to buyer #%d, expected #%d. Refusing to adopt it.',
                            $spec['reference'],
                            $order->buyer_user_id,
                            $buyer->id,
                        ));
                    }

                    if ($order->total !== $timestamps['total']) {
                        $this->warn(sprintf(
                            'Order [%s] already has total %d (dataset expects %d); preserving the developer-modified record.',
                            $spec['reference'],
                            $order->total,
                            $timestamps['total'],
                        ));
                    }
                }

                $this->ensureItems($order, $items, $spec);

                foreach ($spec['payments'] as $paymentSpec) {
                    $this->ensurePayment($order, $paymentSpec, $now);
                }
            }

            $this->ensurePaidNotification();
        });
    }

    /**
     * @param  array<int, array{book: string, unit_price: ?int}>  $itemSpecs
     * @return array<int, array{book: Book, unit_price: int, quantity: int, subtotal: int}>
     */
    private function resolveItems(array $itemSpecs): array
    {
        $items = [];

        foreach ($itemSpecs as $itemSpec) {
            $book = $this->bookBySlug($itemSpec['book']);
            $unitPrice = $itemSpec['unit_price'] ?? $book->price;
            $quantity = 1;

            $items[] = [
                'book' => $book,
                'unit_price' => $unitPrice,
                'quantity' => $quantity,
                'subtotal' => ($unitPrice * $quantity),
            ];
        }

        return $items;
    }

    /**
     * @param  array<string, mixed>  $spec
     * @return array<string, mixed>
     */
    private function orderTimestamps(array $spec, CarbonImmutable $now, int $subtotal): array
    {
        $createdAt = $now->subDays($spec['created_days_ago']);
        $paidAt = $spec['paid_days_ago'] === null ? null : $now->subDays($spec['paid_days_ago']);
        $cancelledAt = $spec['cancelled_days_ago'] === null ? null : $now->subDays($spec['cancelled_days_ago']);

        if ($spec['expires_in_hours'] !== null) {
            $expiresAt = $now->addHours($spec['expires_in_hours']);
        } elseif ($spec['expires_days_ago'] !== null) {
            $expiresAt = $now->subDays($spec['expires_days_ago']);
        } else {
            $expiresAt = $paidAt?->addHours(24);
        }

        return [
            'status' => $spec['status'],
            'subtotal' => $subtotal,
            'discount_total' => 0,
            'service_fee' => 0,
            'total' => $subtotal,
            'currency' => 'IDR',
            'payment_expires_at' => $expiresAt,
            'paid_at' => $paidAt,
            'cancelled_at' => $cancelledAt,
            'created_at' => $createdAt,
            'updated_at' => $createdAt,
        ];
    }

    /**
     * @param  array<int, array{book: Book, unit_price: int, quantity: int, subtotal: int}>  $items
     * @param  array<string, mixed>  $spec
     */
    private function ensureItems(Order $order, array $items, array $spec): void
    {
        foreach ($items as $item) {
            $book = $item['book'];

            $existing = OrderItem::query()
                ->where('order_id', $order->id)
                ->where('book_id', $book->id)
                ->first();

            if ($existing !== null) {
                if ($existing->publisher_profile_id !== $book->publisher_profile_id) {
                    $this->conflict(sprintf(
                        'Order item %s/%s has publisher #%d, expected #%d.',
                        $spec['reference'],
                        $book->slug,
                        $existing->publisher_profile_id,
                        $book->publisher_profile_id,
                    ));
                }

                if ($existing->unit_price !== $item['unit_price']) {
                    $this->warn(sprintf(
                        'Order item %s/%s already has unit price %d (dataset expects %d); preserving the developer-modified record.',
                        $spec['reference'],
                        $book->slug,
                        $existing->unit_price,
                        $item['unit_price'],
                    ));
                }

                continue;
            }

            OrderItem::factory()->create([
                'order_id' => $order->id,
                'book_id' => $book->id,
                'publisher_profile_id' => $book->publisher_profile_id,
                'book_title' => $book->title,
                'book_slug' => $book->slug,
                'unit_price' => $item['unit_price'],
                'quantity' => $item['quantity'],
                'discount_amount' => 0,
                'subtotal' => $item['subtotal'],
                'platform_fee_amount' => null,
                'publisher_earning_amount' => null,
                'created_at' => $order->created_at,
                'updated_at' => $order->created_at,
            ]);
        }
    }

    /**
     * @param  array<string, mixed>  $spec
     */
    private function ensurePayment(Order $order, array $spec, CarbonImmutable $now): void
    {
        $payment = Payment::query()->where('merchant_reference', $spec['reference'])->first();

        if ($payment !== null) {
            if ($payment->order_id !== $order->id) {
                $this->conflict(sprintf(
                    'Payment [%s] belongs to order #%d, expected #%d.',
                    $spec['reference'],
                    $payment->order_id,
                    $order->id,
                ));
            }

            return;
        }

        $createdAt = $spec['created_days_ago'] === null
            ? $order->created_at
            : $now->subDays($spec['created_days_ago']);

        $expiresAt = $spec['expires_in_hours'] !== null
            ? $now->addHours($spec['expires_in_hours'])
            : ($spec['expires_days_ago'] !== null ? $now->subDays($spec['expires_days_ago']) : null);

        $paidAt = $spec['paid_days_ago'] === null ? null : $now->subDays($spec['paid_days_ago']);
        $verifiedAt = $spec['verified_days_ago'] === null ? null : $now->subDays($spec['verified_days_ago']);

        Payment::factory()->create([
            'order_id' => $order->id,
            'provider' => 'midtrans',
            'merchant_reference' => $spec['reference'],
            'gateway_transaction_id' => null,
            'method' => $spec['method'],
            'amount' => (int) $order->total,
            'currency' => 'IDR',
            'status' => $spec['status'],
            'gateway_status' => $spec['gateway_status'],
            'expires_at' => $expiresAt,
            'paid_at' => $paidAt,
            'last_verified_at' => $verifiedAt,
            'created_at' => $createdAt,
            'updated_at' => $createdAt,
        ]);
    }

    /**
     * One synthetic callback record documenting that a paid payment row came
     * from development seeding. signature_verified stays false: no gateway
     * signature was verified and this is not a real Midtrans transaction.
     */
    private function ensurePaidNotification(): void
    {
        $payment = $this->paymentByReference(DevelopmentData::PAYMENT_PAID);
        $hash = hash('sha256', 'development-notification|DEV-NOTIF-0001');

        PaymentNotification::query()->firstOrCreate(
            ['payload_hash' => $hash],
            [
                'payment_id' => $payment->id,
                'provider' => 'midtrans',
                'merchant_reference' => $payment->merchant_reference,
                'gateway_status' => 'settlement',
                'gross_amount' => $payment->amount,
                'signature_verified' => false,
                'processing_result' => 'seeded',
                'processed_at' => $payment->paid_at,
            ],
        );
    }

    /**
     * @return array<int, array{
     *     reference: string,
     *     buyer: string,
     *     status: OrderStatus,
     *     created_days_ago: int,
     *     paid_days_ago: ?int,
     *     cancelled_days_ago: ?int,
     *     expires_in_hours: ?int,
     *     expires_days_ago: ?int,
     *     items: array<int, array{book: string, unit_price: ?int}>,
     *     payments: array<int, array{
     *         reference: string,
     *         status: PaymentStatus,
     *         method: string,
     *         gateway_status: string,
     *         created_days_ago: ?int,
     *         paid_days_ago: ?int,
     *         verified_days_ago: ?int,
     *         expires_in_hours: ?int,
     *         expires_days_ago: ?int
     *     }>
     * }>
     */
    private function orders(): array
    {
        return [
            [
                'reference' => DevelopmentData::ORDER_AWAITING,
                'buyer' => DevelopmentData::BUYER_A_EMAIL,
                'status' => OrderStatus::AwaitingPayment,
                'created_days_ago' => 1,
                'paid_days_ago' => null,
                'cancelled_days_ago' => null,
                'expires_in_hours' => 24,
                'expires_days_ago' => null,
                'items' => [['book' => DevelopmentData::BOOK_KEUANGAN_UMKM, 'unit_price' => null]],
                'payments' => [[
                    'reference' => DevelopmentData::PAYMENT_PENDING,
                    'status' => PaymentStatus::Pending,
                    'method' => 'bca_va',
                    'gateway_status' => 'pending',
                    'created_days_ago' => 1,
                    'paid_days_ago' => null,
                    'verified_days_ago' => null,
                    'expires_in_hours' => 24,
                    'expires_days_ago' => null,
                ]],
            ],
            [
                'reference' => DevelopmentData::ORDER_PAID,
                'buyer' => DevelopmentData::BUYER_A_EMAIL,
                'status' => OrderStatus::Paid,
                'created_days_ago' => 30,
                'paid_days_ago' => 29,
                'cancelled_days_ago' => null,
                'expires_in_hours' => null,
                'expires_days_ago' => null,
                'items' => [['book' => DevelopmentData::BOOK_LASKAR, 'unit_price' => null]],
                'payments' => [[
                    'reference' => DevelopmentData::PAYMENT_PAID,
                    'status' => PaymentStatus::Paid,
                    'method' => 'qris',
                    'gateway_status' => 'settlement',
                    'created_days_ago' => 30,
                    'paid_days_ago' => 29,
                    'verified_days_ago' => 29,
                    'expires_in_hours' => null,
                    'expires_days_ago' => 28,
                ]],
            ],
            [
                'reference' => DevelopmentData::ORDER_FAILED,
                'buyer' => DevelopmentData::BUYER_A_EMAIL,
                'status' => OrderStatus::AwaitingPayment,
                'created_days_ago' => 2,
                'paid_days_ago' => null,
                'cancelled_days_ago' => null,
                'expires_in_hours' => 2,
                'expires_days_ago' => null,
                'items' => [['book' => DevelopmentData::BOOK_ANTOLOGI_PUISI, 'unit_price' => null]],
                'payments' => [[
                    'reference' => DevelopmentData::PAYMENT_FAILED,
                    'status' => PaymentStatus::Failed,
                    'method' => 'gopay',
                    'gateway_status' => 'deny',
                    'created_days_ago' => 2,
                    'paid_days_ago' => null,
                    'verified_days_ago' => 1,
                    'expires_in_hours' => null,
                    'expires_days_ago' => 1,
                ]],
            ],
            [
                'reference' => DevelopmentData::ORDER_EXPIRED,
                'buyer' => DevelopmentData::BUYER_A_EMAIL,
                'status' => OrderStatus::Expired,
                'created_days_ago' => 6,
                'paid_days_ago' => null,
                'cancelled_days_ago' => null,
                'expires_in_hours' => null,
                'expires_days_ago' => 5,
                'items' => [['book' => DevelopmentData::BOOK_FILSAFAT, 'unit_price' => null]],
                'payments' => [[
                    'reference' => DevelopmentData::PAYMENT_EXPIRED,
                    'status' => PaymentStatus::Expired,
                    'method' => 'mandiri_bill',
                    'gateway_status' => 'expire',
                    'created_days_ago' => 6,
                    'paid_days_ago' => null,
                    'verified_days_ago' => null,
                    'expires_in_hours' => null,
                    'expires_days_ago' => 5,
                ]],
            ],
            [
                'reference' => DevelopmentData::ORDER_CANCELLED,
                'buyer' => DevelopmentData::BUYER_A_EMAIL,
                'status' => OrderStatus::Cancelled,
                'created_days_ago' => 5,
                'paid_days_ago' => null,
                'cancelled_days_ago' => 5,
                'expires_in_hours' => null,
                'expires_days_ago' => 4,
                'items' => [['book' => DevelopmentData::BOOK_KAMUS_SUNDA, 'unit_price' => null]],
                'payments' => [[
                    'reference' => DevelopmentData::PAYMENT_CANCELLED,
                    'status' => PaymentStatus::Cancelled,
                    'method' => 'bca_va',
                    'gateway_status' => 'cancel',
                    'created_days_ago' => 5,
                    'paid_days_ago' => null,
                    'verified_days_ago' => null,
                    'expires_in_hours' => null,
                    'expires_days_ago' => 4,
                ]],
            ],
            [
                'reference' => DevelopmentData::ORDER_RETRY,
                'buyer' => DevelopmentData::BUYER_A_EMAIL,
                'status' => OrderStatus::AwaitingPayment,
                'created_days_ago' => 3,
                'paid_days_ago' => null,
                'cancelled_days_ago' => null,
                'expires_in_hours' => 2,
                'expires_days_ago' => null,
                'items' => [['book' => DevelopmentData::BOOK_METODOLOGI, 'unit_price' => null]],
                'payments' => [
                    [
                        'reference' => DevelopmentData::PAYMENT_RETRY_FAILED,
                        'status' => PaymentStatus::Failed,
                        'method' => 'gopay',
                        'gateway_status' => 'failure',
                        'created_days_ago' => 3,
                        'paid_days_ago' => null,
                        'verified_days_ago' => 2,
                        'expires_in_hours' => null,
                        'expires_days_ago' => 2,
                    ],
                    [
                        'reference' => DevelopmentData::PAYMENT_RETRY_EXPIRED,
                        'status' => PaymentStatus::Expired,
                        'method' => 'qris',
                        'gateway_status' => 'expire',
                        'created_days_ago' => 2,
                        'paid_days_ago' => null,
                        'verified_days_ago' => null,
                        'expires_in_hours' => null,
                        'expires_days_ago' => 1,
                    ],
                    [
                        'reference' => DevelopmentData::PAYMENT_RETRY_PENDING,
                        'status' => PaymentStatus::Pending,
                        'method' => 'bca_va',
                        'gateway_status' => 'pending',
                        'created_days_ago' => 1,
                        'paid_days_ago' => null,
                        'verified_days_ago' => null,
                        'expires_in_hours' => 2,
                        'expires_days_ago' => null,
                    ],
                ],
            ],
            [
                'reference' => DevelopmentData::ORDER_MULTI_PUBLISHER,
                'buyer' => DevelopmentData::BUYER_A_EMAIL,
                'status' => OrderStatus::Paid,
                'created_days_ago' => 11,
                'paid_days_ago' => 10,
                'cancelled_days_ago' => null,
                'expires_in_hours' => null,
                'expires_days_ago' => null,
                'items' => [
                    ['book' => DevelopmentData::BOOK_JEJAK_SEJARAH, 'unit_price' => DevelopmentData::HISTORICAL_BOOK_PRICE],
                    ['book' => DevelopmentData::BOOK_PENDIDIKAN_KARAKTER, 'unit_price' => null],
                ],
                'payments' => [[
                    'reference' => DevelopmentData::PAYMENT_MULTI_PUBLISHER,
                    'status' => PaymentStatus::Paid,
                    'method' => 'qris',
                    'gateway_status' => 'settlement',
                    'created_days_ago' => 11,
                    'paid_days_ago' => 10,
                    'verified_days_ago' => 10,
                    'expires_in_hours' => null,
                    'expires_days_ago' => 9,
                ]],
            ],
            [
                'reference' => DevelopmentData::ORDER_OTHER_BUYER,
                'buyer' => DevelopmentData::BUYER_B_EMAIL,
                'status' => OrderStatus::Paid,
                'created_days_ago' => 16,
                'paid_days_ago' => 15,
                'cancelled_days_ago' => null,
                'expires_in_hours' => null,
                'expires_days_ago' => null,
                'items' => [['book' => DevelopmentData::BOOK_BUMI_PARAHYANGAN, 'unit_price' => null]],
                'payments' => [[
                    'reference' => DevelopmentData::PAYMENT_OTHER_BUYER,
                    'status' => PaymentStatus::Paid,
                    'method' => 'mandiri_bill',
                    'gateway_status' => 'settlement',
                    'created_days_ago' => 16,
                    'paid_days_ago' => 15,
                    'verified_days_ago' => 15,
                    'expires_in_hours' => null,
                    'expires_days_ago' => 14,
                ]],
            ],
            [
                'reference' => DevelopmentData::ORDER_AVAILABLE_EARNING,
                'buyer' => DevelopmentData::BUYER_A_EMAIL,
                'status' => OrderStatus::Paid,
                'created_days_ago' => 4,
                'paid_days_ago' => 3,
                'cancelled_days_ago' => null,
                'expires_in_hours' => null,
                'expires_days_ago' => null,
                'items' => [['book' => DevelopmentData::BOOK_WIRAUSAHA, 'unit_price' => null]],
                'payments' => [[
                    'reference' => DevelopmentData::PAYMENT_AVAILABLE_EARNING,
                    'status' => PaymentStatus::Paid,
                    'method' => 'bca_va',
                    'gateway_status' => 'settlement',
                    'created_days_ago' => 4,
                    'paid_days_ago' => 3,
                    'verified_days_ago' => 3,
                    'expires_in_hours' => null,
                    'expires_days_ago' => 2,
                ]],
            ],
            [
                'reference' => DevelopmentData::ORDER_SECOND_REVIEW,
                'buyer' => DevelopmentData::BUYER_B_EMAIL,
                'status' => OrderStatus::Paid,
                'created_days_ago' => 21,
                'paid_days_ago' => 20,
                'cancelled_days_ago' => null,
                'expires_in_hours' => null,
                'expires_days_ago' => null,
                'items' => [['book' => DevelopmentData::BOOK_LASKAR, 'unit_price' => null]],
                'payments' => [[
                    'reference' => DevelopmentData::PAYMENT_SECOND_REVIEW,
                    'status' => PaymentStatus::Paid,
                    'method' => 'gopay',
                    'gateway_status' => 'settlement',
                    'created_days_ago' => 21,
                    'paid_days_ago' => 20,
                    'verified_days_ago' => 20,
                    'expires_in_hours' => null,
                    'expires_days_ago' => 19,
                ]],
            ],
        ];
    }
}
