<?php

namespace App\Models;

use Database\Factories\OrderItemFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class OrderItem extends Model
{
    /** @use HasFactory<OrderItemFactory> */
    use HasFactory;

    protected $fillable = [
        'order_id', 'book_id', 'publisher_profile_id', 'book_title', 'book_slug', 'unit_price', 'quantity', 'discount_amount', 'subtotal', 'platform_fee_amount', 'publisher_earning_amount',
    ];

    protected function casts(): array
    {
        return [
            'unit_price' => 'integer',
            'quantity' => 'integer',
            'discount_amount' => 'integer',
            'subtotal' => 'integer',
            'platform_fee_amount' => 'integer',
            'publisher_earning_amount' => 'integer',
        ];
    }

    /** @return BelongsTo<Order, $this> */
    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    /** @return BelongsTo<Book, $this> */
    public function book(): BelongsTo
    {
        return $this->belongsTo(Book::class);
    }

    /** @return BelongsTo<PublisherProfile, $this> */
    public function publisherProfile(): BelongsTo
    {
        return $this->belongsTo(PublisherProfile::class);
    }

    /** @return HasMany<BookEntitlement, $this> */
    public function entitlements(): HasMany
    {
        return $this->hasMany(BookEntitlement::class);
    }

    /** @return HasOne<PublisherEarning, $this> */
    public function earning(): HasOne
    {
        return $this->hasOne(PublisherEarning::class);
    }

    /** @return HasMany<Review, $this> */
    public function reviews(): HasMany
    {
        return $this->hasMany(Review::class);
    }
}
