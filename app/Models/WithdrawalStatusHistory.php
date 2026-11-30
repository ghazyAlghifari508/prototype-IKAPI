<?php

namespace App\Models;

use App\Enums\WithdrawalStatus;
use Database\Factories\WithdrawalStatusHistoryFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class WithdrawalStatusHistory extends Model
{
    /** @use HasFactory<WithdrawalStatusHistoryFactory> */
    use HasFactory;

    protected $fillable = [
        'withdrawal_id', 'from_status', 'to_status', 'actor_user_id', 'reason',
    ];

    public const UPDATED_AT = null;

    protected function casts(): array
    {
        return [
            'from_status' => WithdrawalStatus::class,
            'to_status' => WithdrawalStatus::class,
            'created_at' => 'datetime',
        ];
    }

    /** @return BelongsTo<Withdrawal, $this> */
    public function withdrawal(): BelongsTo
    {
        return $this->belongsTo(Withdrawal::class);
    }

    /** @return BelongsTo<User, $this> */
    public function actor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'actor_user_id');
    }
}
