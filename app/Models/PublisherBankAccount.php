<?php

namespace App\Models;

use Database\Factories\PublisherBankAccountFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PublisherBankAccount extends Model
{
    /** @use HasFactory<PublisherBankAccountFactory> */
    use HasFactory;

    protected $fillable = [
        'publisher_profile_id', 'bank_name', 'account_number', 'account_holder', 'is_primary', 'verified_at',
    ];

    protected $hidden = [
        'account_number',
    ];

    protected function casts(): array
    {
        return [
            'account_number' => 'encrypted',
            'account_holder' => 'encrypted',
            'is_primary' => 'boolean',
            'verified_at' => 'datetime',
        ];
    }

    /** @return BelongsTo<PublisherProfile, $this> */
    public function publisherProfile(): BelongsTo
    {
        return $this->belongsTo(PublisherProfile::class);
    }
}
