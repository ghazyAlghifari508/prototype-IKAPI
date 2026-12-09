<?php

namespace App\Support\Payments;

/**
 * Server-controlled switch for the isolated demo payment simulator.
 *
 * It cannot be enabled from the browser: only configuration/env selects it,
 * production is hard-off, and only local/testing environments qualify.
 */
final class PrototypePaymentMode
{
    public static function enabled(): bool
    {
        if (app()->isProduction()) {
            return false;
        }

        if (strtolower(trim((string) config('payments.mode', 'midtrans'))) !== 'prototype') {
            return false;
        }

        /** @var array<int, string> $environments */
        $environments = (array) config('payments.prototype_environments', []);

        return in_array((string) app()->environment(), $environments, true);
    }
}
