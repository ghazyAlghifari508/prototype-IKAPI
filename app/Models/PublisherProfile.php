<?php

namespace App\Models;

use App\Enums\PublisherStatus;
use Database\Factories\PublisherProfileFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * @property PublisherStatus $status
 */
class PublisherProfile extends Model
{
    /** @use HasFactory<PublisherProfileFactory> */
    use HasFactory;

    protected $fillable = [
        'publisher_name', 'slug', 'pic_name', 'phone', 'address', 'ikapi_member_number', 'logo_path',
    ];

    protected function casts(): array
    {
        return [
            'status' => PublisherStatus::class,
            'approved_at' => 'datetime',
        ];
    }

    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /** @return HasMany<PublisherVerification, $this> */
    public function verifications(): HasMany
    {
        return $this->hasMany(PublisherVerification::class);
    }

    /** @return HasMany<PublisherBankAccount, $this> */
    public function bankAccounts(): HasMany
    {
        return $this->hasMany(PublisherBankAccount::class);
    }

    /** @return HasMany<Book, $this> */
    public function books(): HasMany
    {
        return $this->hasMany(Book::class);
    }

    /** @return HasMany<OrderItem, $this> */
    public function orderItems(): HasMany
    {
        return $this->hasMany(OrderItem::class);
    }

    /** @return HasMany<PublisherEarning, $this> */
    public function earnings(): HasMany
    {
        return $this->hasMany(PublisherEarning::class);
    }

    /** @return HasMany<Withdrawal, $this> */
    public function withdrawals(): HasMany
    {
        return $this->hasMany(Withdrawal::class);
    }

    /** @return HasMany<ReviewReply, $this> */
    public function reviewReplies(): HasMany
    {
        return $this->hasMany(ReviewReply::class);
    }

    /**
     * @param  Builder<static>  $query
     * @return Builder<static>
     */
    public function scopeApproved(Builder $query): Builder
    {
        return $query->where('status', PublisherStatus::Approved);
    }
}
