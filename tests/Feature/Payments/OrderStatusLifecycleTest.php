<?php

use App\Contracts\Payments\PaymentGateway;
use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Exceptions\Payments\PaymentGatewayException;
use App\Models\Book;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Payment;
use App\Models\PublisherProfile;
use App\Models\User;
use App\Services\Payments\GatewayInitiation;
use App\Services\Payments\PaymentSessionStore;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\Fakes\FakePaymentGateway;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->fake = new FakePaymentGateway;
    $this->app->instance(PaymentGateway::class, $this->fake);

    $this->buyer = User::factory()->buyer()->create();
    $this->publisher = PublisherProfile::factory()->create();

    $this->order = Order::factory()->create([
        'buyer_user_id' => $this->buyer->id,
        'status' => OrderStatus::AwaitingPayment,
        'subtotal' => 80000,
        'discount_total' => 0,
        'service_fee' => 0,
        'total' => 80000,
        'currency' => 'IDR',
        'payment_expires_at' => now()->addDay(),
    ]);

    $book = Book::factory()->published()->create([
        'publisher_profile_id' => $this->publisher->id,
        'title' => 'Buku Status',
        'slug' => 'buku-status-'.uniqid(),
        'price' => 80000,
        'discount_percent' => 0,
        'file_path' => 'ebooks/status.pdf',
    ]);

    $this->item = OrderItem::factory()->create([
        'order_id' => $this->order->id,
        'book_id' => $book->id,
        'publisher_profile_id' => $this->publisher->id,
        'book_title' => 'Buku Status',
        'book_slug' => $book->slug,
        'unit_price' => 80000,
        'quantity' => 1,
        'discount_amount' => 0,
        'subtotal' => 80000,
    ]);

    $this->makePayment = function (array $overrides = []): Payment {
        return Payment::factory()->create(array_merge([
            'order_id' => $this->order->id,
            'provider' => 'midtrans',
            'merchant_reference' => 'IKP-STAT-'.uniqid().'-P01',
            'method' => 'va_bca',
            'amount' => 80000,
            'currency' => 'IDR',
            'status' => PaymentStatus::Pending,
            'gateway_status' => 'pending',
            'gateway_transaction_id' => null,
        ], $overrides));
    };
});

it('returns a buyer-owned order with items and payment summary', function () {
    ($this->makePayment)();

    $response = $this->actingAs($this->buyer)->getJson('/akun/pesanan/'.$this->order->id)->assertOk();

    expect($response->json('data.reference'))->toBe($this->order->reference)
        ->and($response->json('data.status'))->toBe('awaiting_payment')
        ->and($response->json('data.total'))->toBe(80000)
        ->and($response->json('data.item_count'))->toBe(1)
        ->and($response->json('data.items.0.book_title'))->toBe('Buku Status')
        ->and($response->json('data.items.0.subtotal'))->toBe(80000)
        ->and($response->json('data.payment.payment_status'))->toBe('pending')
        ->and($response->json('data.actions.can_resume_payment'))->toBeTrue()
        ->and($response->json('data.payment'))->not->toHaveKey('token');
});

it('hides foreign orders with a scoped not-found result', function () {
    $other = User::factory()->buyer()->create();

    $this->actingAs($other)->getJson('/akun/pesanan/'.$this->order->id)->assertNotFound();
});

it('denies guest, publisher and admin access', function () {
    $this->getJson('/akun/pesanan/'.$this->order->id)->assertUnauthorized();

    $publisher = User::factory()->publisher()->create();
    $this->actingAs($publisher)->getJson('/akun/pesanan/'.$this->order->id)->assertForbidden();

    $admin = User::factory()->admin()->create();
    $this->actingAs($admin)->getJson('/akun/pesanan/'.$this->order->id)->assertForbidden();
});

it('selects the canonical paid attempt instead of the newest failed attempt', function () {
    $failedA = ($this->makePayment)();
    $failedA->status = PaymentStatus::Failed;
    $failedA->gateway_status = 'deny';
    $failedA->save();

    $paid = ($this->makePayment)();
    $paid->status = PaymentStatus::Paid;
    $paid->gateway_status = 'settlement';
    $paid->paid_at = now();
    $paid->save();

    $failedB = ($this->makePayment)();
    $failedB->status = PaymentStatus::Failed;
    $failedB->gateway_status = 'deny';
    $failedB->save();

    $this->order->status = OrderStatus::Paid;
    $this->order->paid_at = now();
    $this->order->save();

    $data = $this->actingAs($this->buyer)->getJson('/akun/pesanan/'.$this->order->id)->assertOk()->json('data');

    expect($data['payment']['payment_id'])->toBe($paid->id)
        ->and($data['payment']['payment_status'])->toBe('paid')
        ->and($data['invoice_eligible'])->toBeTrue()
        ->and($data['requires_review'])->toBeFalse();
});

it('flags conflicting successful attempts for review', function () {
    foreach ([1, 2] as $ignored) {
        $payment = ($this->makePayment)();
        $payment->status = PaymentStatus::Paid;
        $payment->gateway_status = 'settlement';
        $payment->paid_at = now();
        $payment->save();
    }

    $this->order->status = OrderStatus::Paid;
    $this->order->paid_at = now();
    $this->order->save();

    $data = $this->actingAs($this->buyer)->getJson('/akun/pesanan/'.$this->order->id)->assertOk()->json('data');

    expect($data['requires_review'])->toBeTrue()
        ->and($data['payment_state'])->toBe('conflicting_successful_attempts');
});

it('presents deferred verified success as awaiting finalization without a resumable session', function () {
    $payment = ($this->makePayment)(['gateway_status' => 'settlement']);

    $store = app(PaymentSessionStore::class);
    $store->put($payment, $this->order->refresh(), new GatewayInitiation((string) $payment->merchant_reference, 'cached-token', 'https://app.sandbox.midtrans.com/x'));

    $data = $this->actingAs($this->buyer)->getJson('/akun/pesanan/'.$this->order->id)->assertOk()->json('data');

    expect($data['payment_state'])->toBe('awaiting_finalization')
        ->and($data['actions']['can_resume_payment'])->toBeFalse()
        ->and($data['actions']['can_retry_payment'])->toBeFalse()
        ->and($data['invoice_eligible'])->toBeFalse();

    $show = $this->actingAs($this->buyer)->getJson('/keranjang/pembayaran/'.$payment->id)->assertOk();

    expect($show->json('data.session_availability'))->toBeFalse()
        ->and($show->json('data.session.token'))->toBeNull();
});

it('represents an order without payment and allows retry while payable', function () {
    $data = $this->actingAs($this->buyer)->getJson('/akun/pesanan/'.$this->order->id)->assertOk()->json('data');

    expect($data['payment'])->toBeNull()
        ->and($data['payment_state'])->toBe('no_payment')
        ->and($data['actions']['can_retry_payment'])->toBeTrue()
        ->and($data['actions']['can_refresh_status'])->toBeFalse();
});

it('preserves historical item snapshots after catalog changes', function () {
    $book = $this->item->book;
    $book->update(['title' => 'Judul Baru', 'price' => 999000, 'slug' => 'judul-baru']);
    ($this->makePayment)();

    $data = $this->actingAs($this->buyer)->getJson('/akun/pesanan/'.$this->order->id)->assertOk()->json('data');

    expect($data['items'][0]['book_title'])->toBe('Buku Status')
        ->and($data['items'][0]['unit_price'])->toBe(80000)
        ->and($data['items'][0]['subtotal'])->toBe(80000);
});

it('does not mutate business data when reading order status repeatedly', function () {
    ($this->makePayment)();

    $counts = fn (): array => [
        'orders' => DB::table('orders')->count(),
        'payments' => DB::table('payments')->count(),
        'entitlements' => DB::table('book_entitlements')->count(),
        'earnings' => DB::table('publisher_earnings')->count(),
    ];

    $before = $counts();

    $this->actingAs($this->buyer)->getJson('/akun/pesanan/'.$this->order->id)->assertOk();
    $this->actingAs($this->buyer)->getJson('/akun/pesanan/'.$this->order->id)->assertOk();

    expect($counts())->toBe($before);
});

it('blocks a new session when verified success evidence is pending finalization', function () {
    $payment = ($this->makePayment)(['gateway_status' => 'settlement']);

    $this->actingAs($this->buyer)->postJson('/keranjang/pembayaran', [
        'order_id' => $this->order->id,
        'method' => 'va_bca',
    ])->assertStatus(409)->assertJsonPath('code', 'awaiting_finalization');

    expect(Payment::query()->count())->toBe(1)
        ->and($this->fake->initiateCalls)->toBe(0)
        ->and($payment->refresh()->status)->toBe(PaymentStatus::Pending);
});

it('does not downgrade a paid payment through a late initiation failure', function () {
    $payment = ($this->makePayment)();
    $payment->status = PaymentStatus::Paid;
    $payment->gateway_status = 'settlement';
    $payment->paid_at = now();
    $payment->save();

    $this->order->status = OrderStatus::Paid;
    $this->order->paid_at = now();
    $this->order->save();
    $this->fake->initiationError = PaymentGatewayException::configuration('missing key');

    $this->actingAs($this->buyer)->postJson('/keranjang/pembayaran', [
        'order_id' => $this->order->id,
        'method' => 'va_bca',
    ])->assertStatus(409)->assertJsonPath('code', 'order_not_payable');

    expect($payment->refresh()->status)->toBe(PaymentStatus::Paid)
        ->and($this->order->refresh()->status)->toBe(OrderStatus::Paid);
});

it('records a definitive failure when a new attempt is safely reserved', function () {
    $this->fake->initiationError = PaymentGatewayException::configuration('missing key');

    $this->actingAs($this->buyer)->postJson('/keranjang/pembayaran', [
        'order_id' => $this->order->id,
        'method' => 'va_bca',
    ])->assertStatus(502);

    $payment = Payment::query()->firstOrFail();

    expect($payment->status)->toBe(PaymentStatus::Failed)
        ->and($payment->gateway_status)->toBe('configuration_error');
});

it('keeps a usable session for a normal pending attempt', function () {
    $payment = ($this->makePayment)();

    $store = app(PaymentSessionStore::class);
    $store->put($payment, $this->order->refresh(), new GatewayInitiation((string) $payment->merchant_reference, 'usable-token', 'https://app.sandbox.midtrans.com/x'));

    $show = $this->actingAs($this->buyer)->getJson('/keranjang/pembayaran/'.$payment->id)->assertOk();

    expect($show->json('data.session_availability'))->toBeTrue()
        ->and($show->json('data.session.token'))->toBe('usable-token');
});
