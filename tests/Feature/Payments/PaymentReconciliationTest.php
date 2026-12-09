<?php

use App\Contracts\Payments\PaymentGateway;
use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Exceptions\Payments\PaymentGatewayException;
use App\Models\Order;
use App\Models\Payment;
use App\Models\PaymentNotification;
use App\Models\User;
use App\Services\Payments\GatewayStatus;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Fakes\FakePaymentGateway;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->fake = new FakePaymentGateway;
    $this->app->instance(PaymentGateway::class, $this->fake);

    $this->buyer = User::factory()->buyer()->create();
    $this->order = Order::factory()->create([
        'buyer_user_id' => $this->buyer->id,
        'status' => OrderStatus::AwaitingPayment,
        'subtotal' => 80000,
        'total' => 80000,
        'currency' => 'IDR',
        'payment_expires_at' => now()->addDay(),
    ]);

    $this->reference = 'IKP-RECON-'.uniqid().'-P01';

    $this->payment = Payment::factory()->create([
        'order_id' => $this->order->id,
        'provider' => 'midtrans',
        'merchant_reference' => $this->reference,
        'method' => 'va_bca',
        'amount' => 80000,
        'currency' => 'IDR',
        'status' => PaymentStatus::Pending,
        'gateway_status' => 'pending',
        'gateway_transaction_id' => null,
    ]);

    $this->fake->status = new GatewayStatus(
        merchantReference: $this->reference,
        gatewayTransactionId: 'tx-recon',
        rawStatus: 'settlement',
        normalizedStatus: PaymentStatus::Paid,
        grossAmount: 80000,
        fraudStatus: 'accept',
        statusCode: '200',
        paymentType: 'bank_transfer',
    );
});

it('refreshes a buyer-owned payment with verified settlement evidence', function () {
    $response = $this->actingAs($this->buyer)
        ->postJson('/keranjang/pembayaran/'.$this->payment->id.'/refresh')
        ->assertOk();

    expect($response->json('data.gateway_status'))->toBe('settlement')
        ->and($response->json('data.payment_status'))->toBe('pending')
        ->and($response->json('data.processing_outcome'))->toBe('deferred_success')
        ->and($response->json('data.deferred'))->toBeTrue()
        ->and($this->payment->refresh()->last_verified_at)->not->toBeNull()
        ->and($this->order->refresh()->status)->toBe(OrderStatus::AwaitingPayment)
        ->and(PaymentNotification::query()->count())->toBe(0);
});

it('denies refresh for another buyer', function () {
    $other = User::factory()->buyer()->create();

    $this->actingAs($other)
        ->postJson('/keranjang/pembayaran/'.$this->payment->id.'/refresh')
        ->assertForbidden();
});

it('denies guest refresh', function () {
    $this->postJson('/keranjang/pembayaran/'.$this->payment->id.'/refresh')->assertUnauthorized();
});

it('refuses to reconcile synthetic seed payments', function () {
    $this->payment->merchant_reference = 'MID-SEED-REFERENCE';
    $this->payment->save();

    $this->actingAs($this->buyer)
        ->postJson('/keranjang/pembayaran/'.$this->payment->id.'/refresh')
        ->assertStatus(409)
        ->assertJsonPath('code', 'payment_not_reconcilable');
});

it('reports pending provider status without mutation', function () {
    $this->fake->statusError = PaymentGatewayException::statusNotFound($this->reference);

    $this->actingAs($this->buyer)
        ->postJson('/keranjang/pembayaran/'.$this->payment->id.'/refresh')
        ->assertStatus(409)
        ->assertJsonPath('code', 'status_pending');

    expect($this->payment->refresh()->status)->toBe(PaymentStatus::Pending);
});

it('reconciles a specific payment through the artisan command', function () {
    $this->artisan('payments:reconcile', ['--payment' => $this->payment->id])
        ->expectsOutputToContain('deferred_success')
        ->assertSuccessful();

    expect($this->payment->refresh()->gateway_status)->toBe('settlement')
        ->and($this->payment->status)->toBe(PaymentStatus::Pending)
        ->and(PaymentNotification::query()->count())->toBe(0);
});

it('skips synthetic payments in the reconciliation command', function () {
    $this->payment->merchant_reference = 'MID-LEGACY-REF';
    $this->payment->save();

    $this->artisan('payments:reconcile', ['--payment' => $this->payment->id])
        ->expectsOutputToContain('not provider-initiated')
        ->assertSuccessful();

    expect($this->payment->refresh()->gateway_status)->toBe('pending');
});
