<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use App\Enums\AccountStatus;
use App\Enums\UserRole;
use App\Notifications\ResetPasswordNotification;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

/**
 * @property UserRole $role
 * @property AccountStatus $status
 */
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    /**
     * The attributes that are mass assignable.
     *
     * `role` and `status` are intentionally excluded: they are trusted
     * attributes changed only by explicit administrative operations (B3 C-24).
     *
     * @var list<string>
     */
    protected $fillable = [
        'name',
        'email',
        'password',
    ];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var list<string>
     */
    protected $hidden = [
        'password',
        'remember_token',
        'google_id',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'role' => UserRole::class,
            'status' => AccountStatus::class,
        ];
    }

    /**
     * Reset email in Indonesian (see App\Notifications\ResetPasswordNotification).
     *
     * @param  string  $token
     */
    public function sendPasswordResetNotification($token): void
    {
        $this->notify(new ResetPasswordNotification($token));
    }

    public function isActive(): bool
    {
        return $this->status === AccountStatus::Active;
    }

    /** @return HasOne<BuyerProfile, $this> */
    public function buyerProfile(): HasOne
    {
        return $this->hasOne(BuyerProfile::class);
    }

    /** @return HasOne<PublisherProfile, $this> */
    public function publisherProfile(): HasOne
    {
        return $this->hasOne(PublisherProfile::class);
    }

    /** @return HasOne<Cart, $this> */
    public function cart(): HasOne
    {
        return $this->hasOne(Cart::class);
    }

    /** @return HasMany<Order, $this> */
    public function orders(): HasMany
    {
        return $this->hasMany(Order::class, 'buyer_user_id');
    }

    /** @return HasMany<BookEntitlement, $this> */
    public function entitlements(): HasMany
    {
        return $this->hasMany(BookEntitlement::class);
    }

    /** @return HasMany<Review, $this> */
    public function reviews(): HasMany
    {
        return $this->hasMany(Review::class);
    }

    /** @return HasMany<ContentReport, $this> */
    public function contentReports(): HasMany
    {
        return $this->hasMany(ContentReport::class, 'reporter_user_id');
    }

    /** @return HasMany<PublisherVerification, $this> */
    public function reviewedPublisherVerifications(): HasMany
    {
        return $this->hasMany(PublisherVerification::class, 'reviewed_by_user_id');
    }

    /** @return HasMany<Withdrawal, $this> */
    public function reviewedWithdrawals(): HasMany
    {
        return $this->hasMany(Withdrawal::class, 'reviewed_by_user_id');
    }
}
