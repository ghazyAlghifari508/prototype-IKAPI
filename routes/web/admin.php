<?php

use App\Http\Controllers\Admin\AuthPageController;
use App\Http\Controllers\Admin\CatalogPageController;
use App\Http\Controllers\Admin\CommunityPageController;
use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\MonitoringPageController;
use App\Http\Controllers\Admin\PayoutPageController;
use App\Http\Controllers\Admin\ReviewModerationPageController;
use App\Http\Controllers\Admin\UserPageController;
use Illuminate\Support\Facades\Route;

/*
| Administrator portal (owners: Devina for accounts, Lydia for catalog/content/finance).
| Prefix, names and middleware unchanged.
*/

Route::prefix('admin')->name('admin.')->group(function () {
    Route::middleware(['auth', 'role:admin'])->group(function () {
        Route::get('/', [DashboardController::class, 'index'])->name('dashboard');
        Route::get('/pengguna', [UserPageController::class, 'index'])->name('users');
        Route::get('/katalog', [CatalogPageController::class, 'index'])->name('catalog');
        Route::get('/moderasi-ulasan', [ReviewModerationPageController::class, 'index'])->name('review-moderation');
        Route::get('/monitoring', [MonitoringPageController::class, 'index'])->name('monitoring');
        Route::get('/pencairan', [PayoutPageController::class, 'index'])->name('payouts');
        Route::get('/komunitas', [CommunityPageController::class, 'index'])->name('communities');
        Route::get('/moderasi-diskusi', [CommunityPageController::class, 'discussionModeration'])->name('discussion-moderation');
    });

    Route::middleware('guest')->get('/masuk', [AuthPageController::class, 'show'])->name('login');
});
