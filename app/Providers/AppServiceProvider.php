<?php

namespace App\Providers;

use App\Enums\EntitlementStatus;
use App\Http\Requests\Auth\LoginRequest;
use App\Models\Book;
use App\Models\BookEntitlement;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        $this->configureDefaults();
        $this->configureRateLimiting();
        $this->configureAuthorization();
    }

    /**
     * Entitlement-based reading capability shared by reader/library features.
     * The canonical source is an active `book_entitlements` row for the actor.
     */
    protected function configureAuthorization(): void
    {
        Gate::define('readBook', function (User $user, Book $book): bool {
            return BookEntitlement::query()
                ->where('user_id', $user->id)
                ->where('book_id', $book->id)
                ->where('status', EntitlementStatus::Active)
                ->exists();
        });
    }

    /**
     * Shared failed-login limiter: per submitted email and client IP.
     * Registration submits and the IKAPI member suggestion lookup are limited per client IP.
     */
    protected function configureRateLimiting(): void
    {
        RateLimiter::for('login', function (Request $request) {
            return Limit::perMinute(LoginRequest::MAX_ATTEMPTS)
                ->by(LoginRequest::throttleKey($request));
        });

        RateLimiter::for('register', function (Request $request) {
            return Limit::perMinute(10)->by('register|'.$request->ip());
        });

        RateLimiter::for('password-reset', function (Request $request) {
            return Limit::perMinute(10)->by('password-reset|'.$request->ip());
        });

        RateLimiter::for('google-link', function (Request $request) {
            return Limit::perMinute(5)->by('google-link|'.$request->ip());
        });

        RateLimiter::for('oauth', function (Request $request) {
            return Limit::perMinute(20)->by('oauth|'.$request->ip());
        });

        RateLimiter::for('ikapi-members', function (Request $request) {
            return Limit::perMinute(60)->by('ikapi-members|'.$request->ip());
        });
    }

    /**
     * Configure default behaviors for production-ready applications.
     */
    protected function configureDefaults(): void
    {
        Date::use(CarbonImmutable::class);

        DB::prohibitDestructiveCommands(
            app()->isProduction(),
        );
    }
}
