<?php

namespace App\Models;

use Database\Factories\IkapiMemberFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

/**
 * Registry entry of an IKAPI member publisher. A publisher application must quote a number from this
 * registry; the registry also feeds the suggestion list of the registration form.
 */
class IkapiMember extends Model
{
    /** @use HasFactory<IkapiMemberFactory> */
    use HasFactory;

    public const STATUS_ACTIVE = 'active';

    protected $fillable = [
        'member_number', 'publisher_name', 'city', 'status',
    ];

    /**
     * @param  Builder<static>  $query
     * @return Builder<static>
     */
    public function scopeActive(Builder $query): Builder
    {
        return $query->where('status', self::STATUS_ACTIVE);
    }

    /**
     * Whether a publisher profile already claims this member number.
     */
    public function isClaimed(): bool
    {
        return PublisherProfile::query()->where('ikapi_member_number', $this->member_number)->exists();
    }
}
