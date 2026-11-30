<?php

use App\Http\Controllers\Admin\DashboardController as AdminDashboardController;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\Cart\CartPageController;
use App\Http\Controllers\Catalog\CatalogController;
use App\Http\Controllers\Publisher\DashboardController as PublisherDashboardController;
use Illuminate\Support\Facades\Route;

function productRouteMap(): array
{
    $map = [];

    foreach (Route::getRoutes() as $route) {
        $name = (string) $route->getName();
        $uri = $route->uri();

        if ($name === '' || str_starts_with($uri, 'storage/') || $uri === 'up') {
            continue;
        }

        $key = implode('|', [implode('|', $route->methods()), $uri, $name, implode(',', $route->gatherMiddleware())]);
        $map[$key] = true;
    }

    return $map;
}

it('keeps every product route URL, name and middleware from the pre-B9 baseline', function () {
    $baseline = json_decode((string) file_get_contents(__DIR__.'/fixtures/route-baseline.json'), true);
    $expected = [];

    foreach ($baseline as $route) {
        $expected[implode('|', [
            $route['method'],
            $route['uri'],
            $route['name'],
            implode(',', $route['middleware']),
        ])] = true;
    }

    $current = productRouteMap();

    expect(array_keys(array_diff_key($expected, $current)))->toBe([])
        ->and(array_keys(array_diff_key($current, $expected)))->toBe([]);
});

it('does not register duplicate route names', function () {
    $names = [];

    foreach (Route::getRoutes() as $route) {
        $name = (string) $route->getName();
        if ($name === '') {
            continue;
        }
        $names[$name] = ($names[$name] ?? 0) + 1;
    }

    expect(array_keys(array_filter($names, fn (int $count) => $count > 1)))->toBe([]);
});

it('routes the extracted page handlers to domain controllers', function () {
    expect(ltrim((string) Route::getRoutes()->getByName('cart')->getActionName(), '\\'))
        ->toBe(CartPageController::class.'@index')
        ->and(ltrim((string) Route::getRoutes()->getByName('books.index')->getActionName(), '\\'))
        ->toBe(CatalogController::class.'@index')
        ->and(ltrim((string) Route::getRoutes()->getByName('publisher.dashboard')->getActionName(), '\\'))
        ->toBe(PublisherDashboardController::class.'@index')
        ->and(ltrim((string) Route::getRoutes()->getByName('admin.dashboard')->getActionName(), '\\'))
        ->toBe(AdminDashboardController::class.'@index')
        ->and(ltrim((string) Route::getRoutes()->getByName('login.store')->getActionName(), '\\'))
        ->toBe(LoginController::class.'@store');
});

it('keeps authentication and authorization middleware on protected domains', function () {
    $middleware = fn (string $name): array => Route::getRoutes()->getByName($name)->gatherMiddleware();

    expect($middleware('cart'))->toContain('auth', 'active')
        ->and($middleware('reader'))->toContain('auth', 'active')
        ->and($middleware('publisher.dashboard'))->toContain('auth', 'role:publisher', 'publisher.approved')
        ->and($middleware('admin.dashboard'))->toContain('auth', 'role:admin')
        ->and($middleware('logout'))->toContain('auth')
        ->and($middleware('login.store'))->toContain('guest', 'throttle:login')
        ->and($middleware('books.index'))->not->toContain('auth')
        ->and($middleware('home'))->not->toContain('auth');
});
