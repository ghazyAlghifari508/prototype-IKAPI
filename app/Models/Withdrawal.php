<?php

namespace App\Models;

use App\Enums\WithdrawalStatus;
use Database\Factories\WithdrawalFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * @property WithdrawalStatus $status
 */
class Withdrawal extends Model
{
    /** @use HasFactory<WithdrawalFactory> */
    use HasFactory;

    protected $fillable = [
        'publisher_profile_id', 'amount', 'bank_name', 'bank_account_number', 'bank_account_holder', 'requested_at', 'reviewed_by_user_id', 'reviewed_at', 'rejection_reason', 'completed_at', 'proof_path',
    ];

    protected $hidden = [
        'bank_account_number', 'proof_path',
    ];

    protected function casts(): array
    {
        return [
            'status' => WithdrawalStatus::class,
            'amount' => 'integer',
            'bank_account_number' => 'encrypted',
            'bank_account_holder' => 'encrypted',
            'requested_at' => 'datetime',
            'reviewed_at' => 'datetime',
            'completed_at' => 'datetime',
        ];
    }

    /** @return BelongsTo<PublisherProfile, $this> */
    public function publisherProfile(): BelongsTo
    {
        return $this->belongsTo(PublisherProfile::class);
    }

    /** @return BelongsTo<User, $this> */
    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewed_by_user_id');
    }

    /** @return HasMany<WithdrawalStatusHistory, $this> */
    public function histories(): HasMany
    {
        return $this->hasMany(WithdrawalStatusHistory::class);
    }

    /** @return HasMany<PublisherEarning, $this> */
    public function earnings(): HasMany
    {
        return $this->hasMany(PublisherEarning::class);
    }

    /**
     * @param  Builder<static>  $query
     * @return Builder<static>
     */
    public function scopeForPublisher(Builder $query, int $publisherId): Builder
    {
        return $query->where('publisher_profile_id', $publisherId);
    }

    /**
     * @param  Builder<static>  $query
     * @return Builder<static>
     */
    public function scopeWithStatus(Builder $query, WithdrawalStatus $status): Builder
    {
        return $query->where('status', $status);
    }
}
