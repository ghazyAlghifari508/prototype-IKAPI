<?php

namespace App\Models;

use App\Enums\Gender;
use App\Support\AvatarPresets;
use Database\Factories\BuyerProfileFactory;
use Illuminate\Database\Eloquent\Casts\Attribute;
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
     * MySQL normalises JSON object keys by length, so the raw column order is
     * not stable. Always expose the canonical onboarding order.
     *
     * @return Attribute<array{categories: list<string>, styles: list<string>, duration: string|null}|null, never>
     */
    protected function readingPreferences(): Attribute
    {
        return Attribute::make(
            get: function (mixed $value): ?array {
                $data = is_string($value) ? json_decode($value, true) : $value;

                if (! is_array($data)) {
                    return null;
                }

                return [
                    'categories' => array_values((array) ($data['categories'] ?? [])),
                    'styles' => array_values((array) ($data['styles'] ?? [])),
                    'duration' => $data['duration'] ?? null,
                ];
            },
        );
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
            return route('profile.avatar').'?v='.($this->updated_at->timestamp ?? 0);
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
