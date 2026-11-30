<?php

namespace App\Models;

use App\Enums\EarningStatus;
use Database\Factories\PublisherEarningFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property EarningStatus $status
 */
class PublisherEarning extends Model
{
    /** @use HasFactory<PublisherEarningFactory> */
    use HasFactory;

    protected $fillable = [
        'publisher_profile_id', 'order_item_id', 'gross_amount', 'platform_fee_amount', 'net_amount', 'available_at',
    ];

    protected function casts(): array
    {
        return [
            'status' => EarningStatus::class,
            'gross_amount' => 'integer',
            'platform_fee_amount' => 'integer',
            'net_amount' => 'integer',
            'available_at' => 'datetime',
        ];
    }

    /** @return BelongsTo<PublisherProfile, $this> */
    public function publisherProfile(): BelongsTo
    {
        return $this->belongsTo(PublisherProfile::class);
    }

    /** @return BelongsTo<OrderItem, $this> */
    public function orderItem(): BelongsTo
    {
        return $this->belongsTo(OrderItem::class);
    }

    /** @return BelongsTo<Withdrawal, $this> */
    public function withdrawal(): BelongsTo
    {
        return $this->belongsTo(Withdrawal::class);
    }

    /**
     * @param  Builder<static>  $query
     * @return Builder<static>
     */
    public function scopeAvailable(Builder $query): Builder
    {
        return $query->where('status', EarningStatus::Available);
    }

    /**
     * @param  Builder<static>  $query
     * @return Builder<static>
     */
    public function scopeForPublisher(Builder $query, int $publisherId): Builder
    {
        return $query->where('publisher_profile_id', $publisherId);
    }
}
