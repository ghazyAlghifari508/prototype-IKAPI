<?php

namespace App\Models;

use App\Enums\EntitlementStatus;
use Database\Factories\BookEntitlementFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class BookEntitlement extends Model
{
    /** @use HasFactory<BookEntitlementFactory> */
    use HasFactory;

    protected $fillable = [
        'user_id', 'book_id', 'order_item_id', 'granted_at',
    ];

    protected function casts(): array
    {
        return [
            'status' => EntitlementStatus::class,
            'granted_at' => 'datetime',
            'revoked_at' => 'datetime',
        ];
    }

    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /** @return BelongsTo<Book, $this> */
    public function book(): BelongsTo
    {
        return $this->belongsTo(Book::class);
    }

    /** @return BelongsTo<OrderItem, $this> */
    public function orderItem(): BelongsTo
    {
        return $this->belongsTo(OrderItem::class);
    }

    /**
     * @param  Builder<static>  $query
     * @return Builder<static>
     */
    public function scopeActive(Builder $query): Builder
    {
        return $query->where('status', EntitlementStatus::Active);
    }
}
