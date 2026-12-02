<?php

namespace App\Models;

use App\Enums\Gender;
use App\Support\AvatarPresets;
use Database\Factories\BuyerProfileFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property Gender|null $gender
 * @property array<string, mixed>|null $reading_preferences
 */
class BuyerProfile extends Model
{
    /** @use HasFactory<BuyerProfileFactory> */
    use HasFactory;

    protected $fillable = [
        'phone', 'avatar_path', 'avatar_preset', 'address',
        'gender', 'birth_date', 'regency_code', 'district_code', 'village_code', 'postal_code', 'address_detail',
        'reading_preferences', 'onboarding_completed_at',
    ];

    protected function casts(): array
    {
        return [
            'gender' => Gender::class,
            'birth_date' => 'date',
            'reading_preferences' => 'array',
            'onboarding_completed_at' => 'datetime',
        ];
    }

    /**
     * Public-facing URL of the buyer's avatar: a built-in preset or the privately stored upload (streamed by an
     * authenticated route). Null when neither is set, so callers fall back to initials.
     */
    public function avatarUrl(): ?string
    {
        if (AvatarPresets::isValid($this->avatar_preset)) {
            return AvatarPresets::url($this->avatar_preset);
        }

        if ($this->avatar_path) {
            return route('profile.avatar').'?v='.($this->updated_at?->timestamp ?? 0);
        }

        return null;
    }

    public function hasCompletedOnboarding(): bool
    {
        return $this->onboarding_completed_at !== null;
    }

    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /** @return BelongsTo<Region, $this> */
    public function regency(): BelongsTo
    {
        return $this->belongsTo(Region::class, 'regency_code', 'code');
    }

    /** @return BelongsTo<Region, $this> */
    public function district(): BelongsTo
    {
        return $this->belongsTo(Region::class, 'district_code', 'code');
    }

    /** @return BelongsTo<Region, $this> */
    public function village(): BelongsTo
    {
        return $this->belongsTo(Region::class, 'village_code', 'code');
    }
}
