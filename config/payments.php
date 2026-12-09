<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Payment mode
    |--------------------------------------------------------------------------
    |
    | `midtrans` uses the actual Sandbox gateway and webhook verification.
    | `prototype` completes purchases locally for demo environments and never
    | contacts Midtrans. Prototype mode is hard-disabled in production and only
    | allowed in the environments below.
    |
    */

    'mode' => env('IKAPI_PAYMENT_MODE', 'midtrans'),

    'prototype_environments' => ['local', 'testing'],

];
