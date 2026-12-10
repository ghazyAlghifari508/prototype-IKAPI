<?php

namespace App\Models;

use Database\Factories\CommunityFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Community Literasi directory entry (ADM-5). Status is active|inactive; the administrator directory lists
 * both and can switch the state, while discussion moderation only reads the published topics/replies.
 */
class Community extends Model
{
    /** @use HasFactory<CommunityFactory> */
    use HasFactory;

    public const STATUS_ACTIVE = 'active';

    public const STATUS_INACTIVE = 'inactive';

    protected $fillable = [
        'name', 'slug', 'focus', 'focus_label', 'location', 'photo_path', 'summary', 'description', 'status',
    ];

    /** @return HasMany<CommunityTopic, $this> */
    public function topics(): HasMany
    {
        return $this->hasMany(CommunityTopic::class);
    }

    /**
     * @param  Builder<static>  $query
     * @return Builder<static>
     */
    public function scopeActive(Builder $query): Builder
    {
        return $query->where('status', self::STATUS_ACTIVE);
    }
}
