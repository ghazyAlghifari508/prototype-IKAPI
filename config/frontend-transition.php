<?php

/*
|--------------------------------------------------------------------------
| Frontend transition (B9)
|--------------------------------------------------------------------------
|
| The prototype demo modules (localStorage identity, simulated payment success, demo portals) may run
| only as an explicit development preview. Production is hard-disabled by App\Support\Frontend\DemoPreview,
| so neither a browser input nor FRONTEND_DEMO_PREVIEW can enable fake success there.
|
| FRONTEND_DEMO_PREVIEW: empty = environment default (local/testing on, others off);
| true/false = explicit choice outside production.
|
*/

$environment = (string) env('APP_ENV', 'production');
$preview = env('FRONTEND_DEMO_PREVIEW');
$default = in_array($environment, ['local', 'testing'], true);

return [

    'demo_preview' => $preview === null || $preview === ''
        ? $default
        : filter_var($preview, FILTER_VALIDATE_BOOL),

];
