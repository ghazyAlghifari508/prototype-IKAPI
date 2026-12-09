<?php

use App\Contracts\Payments\PaymentGateway;
use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Exceptions\Payments\PaymentGatewayException;
use App\Models\Book;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\PublisherProfile;
use App\Models\User;
use App\Services\Payments\MidtransPaymentGateway;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Tests\Fakes\FakePaymentGateway;

uses(RefreshDatabase::class);

function midtransConfig(array $overrides = []): array
{
    return array_merge([
        'merchant_id' => 'G-test',
        'server_key' => 'fake-server-key',
        'client_key' => 'Mid-client-test',
        'signature_secret_key' => 'sig-secret-test',
        'is_production' => false,
        'snap_base_url' => 'https://app.sandbox.midtrans.com',
        'api_base_url' => 'https://api.sandbox.midtrans.com',
        'connect_timeout' => 5,
        'timeout' => 15,
    ], $overrides);
}

function fakeSnapSuccess(): void
{
    Http::fake([
        'app.sandbox.midtrans.com/snap/v1/transactions' => Http::response([
            'token' => 'snap-token-123',
            'redirect_url' => 'https://app.sandbox.midtrans.com/snap/v4/redirection/snap-token-123',
        ], 201),
    ]);
}

beforeEach(function () {
    Http::preventStrayRequests();

    $this->gateway = new MidtransPaymentGateway(midtransConfig());

    $this->makeOrder = function (array $overrides = []): Order {
        $buyer = User::factory()->buyer()->create();

        return Order::factory()->create(array_merge([
            'buyer_user_id' => $buyer->id,
            'status' => OrderStatus::AwaitingPayment,
            'subtotal' => 80000,
            'discount_total' => 0,
            'service_fee' => 0,
            'total' => 80000,
            'currency' => 'IDR',
            'payment_expires_at' => now()->addDay(),
        ], $overrides));
    };

    $this->makeItem = function (Order $order, array $overrides = []): OrderItem {
        $publisher = PublisherProfile::factory()->create();
        $book = Book::factory()->published()->create([
            'publisher_profile_id' => $publisher->id,
            'title' => 'Buku Gateway',
            'slug' => 'buku-gateway-'.uniqid(),
            'price' => 80000,
            'discount_percent' => 0,
            'file_path' => 'ebooks/buku-gateway.pdf',
        ]);

        return OrderItem::factory()->create(array_merge([
            'order_id' => $order->id,
            'book_id' => $book->id,
            'publisher_profile_id' => $publisher->id,
            'book_title' => 'Buku Gateway',
            'book_slug' => $book->slug,
            'unit_price' => 80000,
            'quantity' => 1,
            'discount_amount' => 0,
            'subtotal' => 80000,
        ], $overrides));
    };
});

it('binds the configured gateway through the container', function () {
    config(['services.midtrans' => midtransConfig()]);

    expect(app(PaymentGateway::class))->toBeInstanceOf(MidtransPaymentGateway::class);
});

it('creates a sandbox Snap transaction with the persisted order amount', function () {
    fakeSnapSuccess();
    $order = ($this->makeOrder)();

    $result = $this->gateway->initiate($order, 'IKP-SBX-0001', 'va_bca');

    expect($result->merchantReference)->toBe('IKP-SBX-0001')
        ->and($result->token)->toBe('snap-token-123')
        ->and($result->redirectUrl)->toContain('app.sandbox.midtrans.com')
        ->and($result->gatewayTransactionId)->toBeNull();

    Http::assertSent(function ($request) {
        return $request->url() === 'https://app.sandbox.midtrans.com/snap/v1/transactions'
            && $request->method() === 'POST'
            && $request->data()['transaction_details']['order_id'] === 'IKP-SBX-0001'
            && $request->data()['transaction_details']['gross_amount'] === 80000
            && $request->data()['enabled_payments'] === ['bca_va'];
    });
});

it('uses Basic Auth with the server key', function () {
    fakeSnapSuccess();
    $order = ($this->makeOrder)();

    $this->gateway->initiate($order, 'IKP-SBX-AUTH', 'va_bca');

    Http::assertSent(fn ($request) => $request->hasHeader('Authorization', 'Basic '.base64_encode('fake-server-key:')));
});

it('rejects initiation when the order is not awaiting payment or already expired', function (array $overrides, string $code) {
    fakeSnapSuccess();
    $order = ($this->makeOrder)($overrides);

    expect(fn () => $this->gateway->initiate($order, 'IKP-SBX-BAD', 'va_bca'))
        ->toThrow(PaymentGatewayException::class);

    try {
        $this->gateway->initiate($order, 'IKP-SBX-BAD', 'va_bca');
    } catch (PaymentGatewayException $exception) {
        expect($exception->errorCode)->toBe($code);
    }

    Http::assertNothingSent();
})->with([
    'paid order' => [['status' => OrderStatus::Paid], 'invalid_order'],
    'expired deadline' => [['payment_expires_at' => now()->subMinute()], 'invalid_order'],
]);

it('rejects invalid amounts and currencies before any request', function (array $overrides) {
    fakeSnapSuccess();
    $order = ($this->makeOrder)($overrides);

    expect(fn () => $this->gateway->initiate($order, 'IKP-SBX-AMT', 'va_bca'))
        ->toThrow(PaymentGatewayException::class);

    Http::assertNothingSent();
})->with([
    'zero total' => [['total' => 0]],
    'non-IDR' => [['currency' => 'USD']],
]);

it('rejects unsupported methods and invalid references without a request', function (string $reference, string $method) {
    fakeSnapSuccess();
    $order = ($this->makeOrder)();

    expect(fn () => $this->gateway->initiate($order, $reference, $method))
        ->toThrow(PaymentGatewayException::class);

    Http::assertNothingSent();
})->with([
    'unsupported method' => ['IKP-SBX-OK', 'alfamart'],
    'space in reference' => ['IKP SBX BAD', 'va_bca'],
    'too long reference' => [str_repeat('A', 51), 'va_bca'],
]);

it('fails with a controlled configuration error when the server key is missing', function () {
    $gateway = new MidtransPaymentGateway(midtransConfig(['server_key' => '']));
    $order = ($this->makeOrder)();

    try {
        $gateway->initiate($order, 'IKP-SBX-CFG', 'va_bca');
    } catch (PaymentGatewayException $exception) {
        expect($exception->errorCode)->toBe('configuration_error');
    }

    Http::assertNothingSent();
});

it('blocks outbound payment operations in production mode', function () {
    $gateway = new MidtransPaymentGateway(midtransConfig(['is_production' => true]));
    $order = ($this->makeOrder)();

    try {
        $gateway->initiate($order, 'IKP-SBX-PROD', 'va_bca');
    } catch (PaymentGatewayException $exception) {
        expect($exception->errorCode)->toBe('production_blocked');
    }

    Http::assertNothingSent();
});

it('keeps the persisted order total authoritative instead of current catalog price', function () {
    fakeSnapSuccess();
    $order = ($this->makeOrder)(['subtotal' => 50000, 'total' => 50000]);
    $item = ($this->makeItem)($order, ['unit_price' => 50000, 'subtotal' => 50000]);
    $item->book->update(['price' => 990000]);

    $this->gateway->initiate($order, 'IKP-SBX-PRICE', 'va_bca');

    Http::assertSent(fn ($request) => $request->data()['transaction_details']['gross_amount'] === 50000);
});

it('rejects a success response without token or with an untrusted redirect host', function (array $payload) {
    Http::fake([
        'app.sandbox.midtrans.com/snap/v1/transactions' => Http::response($payload, 201),
    ]);
    $order = ($this->makeOrder)();

    try {
        $this->gateway->initiate($order, 'IKP-SBX-RESP', 'va_bca');
    } catch (PaymentGatewayException $exception) {
        expect($exception->errorCode)->toBe('invalid_response');
    }
})->with([
    'missing token' => [['redirect_url' => 'https://app.sandbox.midtrans.com/x']],
    'evil host' => [['token' => 'tok', 'redirect_url' => 'https://evil.example/x']],
]);

it('represents provider timeouts as an unknown outcome', function () {
    Http::fake(fn () => throw new ConnectionException('cURL error 28: Operation timed out'));
    $order = ($this->makeOrder)();

    try {
        $this->gateway->initiate($order, 'IKP-SBX-TIMEOUT', 'va_bca');
    } catch (PaymentGatewayException $exception) {
        expect($exception->errorCode)->toBe('unknown_outcome');
    }
});

it('maps provider HTTP failures to typed outcomes', function (int $status, string $code) {
    Http::fake(['app.sandbox.midtrans.com/snap/v1/transactions' => Http::response(['status_code' => (string) $status], $status)]);
    $order = ($this->makeOrder)();

    try {
        $this->gateway->initiate($order, 'IKP-SBX-HTTP', 'va_bca');
    } catch (PaymentGatewayException $exception) {
        expect($exception->errorCode)->toBe($code);
    }
})->with([
    'unauthorized' => [401, 'authentication_failed'],
    'forbidden' => [403, 'permission_denied'],
    'rate limited' => [429, 'rate_limited'],
    'server error' => [500, 'provider_unavailable'],
    'duplicate reference' => [406, 'duplicate_reference'],
]);

it('retrieves and normalizes settlement status evidence', function () {
    Http::fake([
        'api.sandbox.midtrans.com/v2/IKP-SBX-STATUS/status' => Http::response([
            'order_id' => 'IKP-SBX-STATUS',
            'transaction_id' => 'tx-123',
            'transaction_status' => 'settlement',
            'status_code' => '200',
            'gross_amount' => '125000.00',
            'fraud_status' => 'accept',
            'payment_type' => 'bank_transfer',
            'settlement_time' => '2026-11-30 10:00:00',
        ], 200),
    ]);

    $status = $this->gateway->fetchStatus('IKP-SBX-STATUS');

    expect($status->rawStatus)->toBe('settlement')
        ->and($status->normalizedStatus)->toBe(PaymentStatus::Paid)
        ->and($status->grossAmount)->toBe(125000)
        ->and($status->gatewayTransactionId)->toBe('tx-123')
        ->and($status->paidAt)->not->toBeNull();

    Http::assertSent(fn ($request) => $request->method() === 'GET'
        && $request->url() === 'https://api.sandbox.midtrans.com/v2/IKP-SBX-STATUS/status');
});

it('does not treat a missing Snap status as failed or paid', function () {
    Http::fake(['api.sandbox.midtrans.com/v2/IKP-SBX-NOTFOUND/status' => Http::response([], 404)]);

    try {
        $this->gateway->fetchStatus('IKP-SBX-NOTFOUND');
    } catch (PaymentGatewayException $exception) {
        expect($exception->errorCode)->toBe('status_not_found');
    }
});

it('treats a body-level 404 status as not found instead of invalid', function () {
    Http::fake([
        'api.sandbox.midtrans.com/v2/IKP-SBX-BODY404/status' => Http::response([
            'status_code' => '404',
            'status_message' => "Transaction doesn't exist.",
            'id' => 'IKP-SBX-BODY404',
        ], 200),
    ]);

    try {
        $this->gateway->fetchStatus('IKP-SBX-BODY404');
    } catch (PaymentGatewayException $exception) {
        expect($exception->errorCode)->toBe('status_not_found');
    }
});

it('rejects a status response whose order_id does not match the requested reference', function () {
    Http::fake([
        'api.sandbox.midtrans.com/v2/IKP-SBX-MISMATCH/status' => Http::response([
            'order_id' => 'OTHER-REFERENCE',
            'transaction_status' => 'settlement',
            'gross_amount' => '10000.00',
        ], 200),
    ]);

    try {
        $this->gateway->fetchStatus('IKP-SBX-MISMATCH');
    } catch (PaymentGatewayException $exception) {
        expect($exception->errorCode)->toBe('invalid_response');
    }
});

it('rejects malformed provider amounts', function () {
    Http::fake([
        'api.sandbox.midtrans.com/v2/IKP-SBX-BADAMT/status' => Http::response([
            'order_id' => 'IKP-SBX-BADAMT',
            'transaction_status' => 'settlement',
            'gross_amount' => '125000.75',
        ], 200),
    ]);

    try {
        $this->gateway->fetchStatus('IKP-SBX-BADAMT');
    } catch (PaymentGatewayException $exception) {
        expect($exception->errorCode)->toBe('invalid_response');
    }
});

it('does not force capture or unknown statuses into paid', function (array $payload, ?PaymentStatus $expected) {
    Http::fake([
        'api.sandbox.midtrans.com/v2/IKP-SBX-CAP/status' => Http::response(array_merge([
            'order_id' => 'IKP-SBX-CAP',
            'gross_amount' => '10000.00',
        ], $payload), 200),
    ]);

    expect($this->gateway->fetchStatus('IKP-SBX-CAP')->normalizedStatus)->toBe($expected);
})->with([
    'capture accepted' => [['transaction_status' => 'capture', 'fraud_status' => 'accept'], PaymentStatus::Paid],
    'capture challenged' => [['transaction_status' => 'capture', 'fraud_status' => 'challenge'], null],
    'unknown status' => [['transaction_status' => 'refunded'], null],
]);

it('verifies notifications with the signature secret key', function () {
    $secret = 'sig-secret-test';
    $orderId = 'IKP-SBX-NOTIF';
    $statusCode = '200';
    $gross = '80000.00';
    $signature = hash('sha512', $orderId.$statusCode.$gross.$secret);

    $result = $this->gateway->verifyNotification([
        'order_id' => $orderId,
        'status_code' => $statusCode,
        'gross_amount' => $gross,
        'transaction_status' => 'settlement',
        'signature_key' => $signature,
    ]);

    expect($result->valid)->toBeTrue()
        ->and($result->grossAmount)->toBe($gross)
        ->and($result->transactionStatus)->toBe('settlement');
});

it('rejects a notification signed with the server key instead of the signature secret', function () {
    $orderId = 'IKP-SBX-NOTIF2';
    $statusCode = '200';
    $gross = '80000.00';
    $signature = hash('sha512', $orderId.$statusCode.$gross.'fake-server-key');

    $result = $this->gateway->verifyNotification([
        'order_id' => $orderId,
        'status_code' => $statusCode,
        'gross_amount' => $gross,
        'transaction_status' => 'settlement',
        'signature_key' => $signature,
    ]);

    expect($result->valid)->toBeFalse();
});

it('rejects malformed notifications', function () {
    expect(fn () => $this->gateway->verifyNotification(['order_id' => 'X']))
        ->toThrow(PaymentGatewayException::class);
});

it('does not mutate business data during gateway operations', function () {
    fakeSnapSuccess();
    $order = ($this->makeOrder)();

    $counts = fn (): array => [
        'payments' => DB::table('payments')->count(),
        'payment_notifications' => DB::table('payment_notifications')->count(),
        'entitlements' => DB::table('book_entitlements')->count(),
        'earnings' => DB::table('publisher_earnings')->count(),
        'orders' => DB::table('orders')->count(),
    ];

    $before = $counts();

    $this->gateway->initiate($order, 'IKP-SBX-SAFE', 'va_bca');
    $this->gateway->verifyNotification([
        'order_id' => 'IKP-SBX-SAFE',
        'status_code' => '200',
        'gross_amount' => '80000.00',
        'transaction_status' => 'settlement',
        'signature_key' => hash('sha512', 'IKP-SBX-SAFE20080000.00sig-secret-test'),
    ]);

    expect($counts())->toBe($before);
});

it('provides a deterministic test double without network calls', function () {
    Http::preventStrayRequests();
    $fake = new FakePaymentGateway;
    $order = ($this->makeOrder)();

    $result = $fake->initiate($order, 'IKP-SBX-FAKE', 'va_bca');

    expect($result->token)->toBe('fake-snap-token')
        ->and($fake->initiateCalls)->toBe(1)
        ->and($fake->fetchStatus('IKP-SBX-FAKE')->rawStatus)->toBe('pending');
});
