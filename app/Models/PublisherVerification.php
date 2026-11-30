<?php

namespace App\Models;

use Database\Factories\PublisherVerificationFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PublisherVerification extends Model
{
    /** @use HasFactory<PublisherVerificationFactory> */
    use HasFactory;

    protected $fillable = [
        'publisher_profile_id', 'decision', 'reason', 'reviewed_by_user_id', 'reviewed_at',
    ];

    protected function casts(): array
    {
        return [
            'reviewed_at' => 'datetime',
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
}
