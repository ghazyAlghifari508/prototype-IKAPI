<?php

namespace App\Support\Frontend;

/**
 * Server-controlled development-preview switch (B9).
 *
 * The prototype demo modules (localStorage identity, simulated payment status, demo portals) may run
 * only when this returns true. Production is hard-off regardless of configuration, so no browser
 * input or exported environment variable can enable fake success in a production deployment.
 *
 * This is a UI-preview switch, not an authorization mechanism: B7 middleware/policies still decide
 * every protected request.
 */
final class DemoPreview
{
    public static function enabled(): bool
    {
        if (app()->isProduction()) {
            return false;
        }

        return config('frontend-transition.demo_preview') === true;
    }
}
