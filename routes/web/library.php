<?php

use App\Http\Controllers\Library\LibraryPageController;
use App\Http\Controllers\Library\LibraryProgressController;
use Illuminate\Support\Facades\Route;

/*
| Personal library (owner: Devina; consumers: Aprila, Falih). Rows come from the buyer's active
| book entitlements; progress comes from reading_progress.
*/

Route::middleware(['auth', 'active'])->group(function (): void {
    Route::get('/akun/perpustakaan', [LibraryPageController::class, 'index'])->name('library');
    Route::get('/akun/perpustakaan/progress', [LibraryProgressController::class, 'index'])->name('library.progress');
});
