<?php

use App\Http\Middleware\EnsureAccountIsActive;
use App\Http\Middleware\EnsurePublisherIsApproved;
use App\Http\Middleware\EnsureUserHasRole;
use App\Support\Http\FriendlyFormErrors;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->validateCsrfTokens(except: [
            'webhooks/midtrans',
        ]);

        $middleware->alias([
            'active' => EnsureAccountIsActive::class,
            'role' => EnsureUserHasRole::class,
            'publisher.approved' => EnsurePublisherIsApproved::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        // "Too many attempts" (429) and "page expired" (419) become a normal alert on the form instead of an error page.
        $exceptions->render(fn (HttpExceptionInterface $e, Request $request) => FriendlyFormErrors::render($e, $request));
    })->create();
