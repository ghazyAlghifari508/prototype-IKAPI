<?php

namespace App\Providers;

use App\Contracts\Payments\PaymentGateway;
use App\Services\Payments\MidtransPaymentGateway;
use Illuminate\Contracts\Foundation\Application;
use Illuminate\Support\ServiceProvider;

class PaymentServiceProvider extends ServiceProvider
{
    /**
     * Resolve the configured gateway lazily; no network or credential
     * requirement at application bootstrap.
     */
    public function register(): void
    {
        $this->app->singleton(PaymentGateway::class, static function (Application $app): PaymentGateway {
            /** @var array<string, mixed> $config */
            $config = (array) $app->make('config')->get('services.midtrans', []);

            return new MidtransPaymentGateway($config);
        });
    }
}
