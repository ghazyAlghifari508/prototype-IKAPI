<?php

namespace App\Models;

use Database\Factories\PaymentNotificationFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PaymentNotification extends Model
{
    /** @use HasFactory<PaymentNotificationFactory> */
    use HasFactory;

    protected $fillable = [
        'payment_id', 'provider', 'merchant_reference', 'gateway_status', 'gross_amount', 'payload_hash', 'signature_verified', 'processing_result', 'processed_at',
    ];

    public const UPDATED_AT = null;

    protected function casts(): array
    {
        return [
            'gross_amount' => 'integer',
            'signature_verified' => 'boolean',
            'processed_at' => 'datetime',
            'created_at' => 'datetime',
        ];
    }

    /** @return BelongsTo<Payment, $this> */
    public function payment(): BelongsTo
    {
        return $this->belongsTo(Payment::class);
    }
}
