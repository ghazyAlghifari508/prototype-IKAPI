<?php

namespace Database\Factories;

use App\Models\Payment;
use App\Models\PaymentNotification;
use Database\Factories\Concerns\ResolvesFactoryParents;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * Synthetic callback record. signature_verified stays false because no real
 * gateway signature was ever checked; the row documents dev-seed provenance.
 *
 * @extends Factory<PaymentNotification>
 */
class PaymentNotificationFactory extends Factory
{
    use ResolvesFactoryParents;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'payment_id' => Payment::factory()->paid(),
            'provider' => 'midtrans',
            'merchant_reference' => function (array $attributes): string {
                return $this->payment($attributes['payment_id'])->merchant_reference;
            },
            'gateway_status' => 'settlement',
            'gross_amount' => function (array $attributes): int {
                return $this->payment($attributes['payment_id'])->amount;
            },
            'payload_hash' => hash('sha256', 'development-notification|'.Str::uuid()),
            'signature_verified' => false,
            'processing_result' => 'seeded',
            'processed_at' => now(),
        ];
    }
}
