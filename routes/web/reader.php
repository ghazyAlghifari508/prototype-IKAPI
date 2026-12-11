<?php

use App\Http\Controllers\Reader\BookmarkController;
use App\Http\Controllers\Reader\ReaderPageController;
use App\Http\Controllers\Reader\ReadingProgressController;
use Illuminate\Support\Facades\Route;

/*
| Web reader (owner: Falih). Entitlement authorization is enforced by the `readBook` gate inside
| the controllers, on top of the existing `auth` + `active` middleware (B7 matrix).
*/

Route::middleware(['auth', 'active'])->group(function (): void {
    Route::get('/akun/perpustakaan/{book}/baca', [ReaderPageController::class, 'show'])->name('reader');
    Route::get('/akun/perpustakaan/{book}/progress', [ReadingProgressController::class, 'show'])->name('reader.progress');
    Route::put('/akun/perpustakaan/{book}/progress', [ReadingProgressController::class, 'update'])->name('reader.progress.update');
    Route::post('/akun/perpustakaan/{book}/penanda', [BookmarkController::class, 'store'])->name('reader.bookmarks.store');
    Route::delete('/akun/perpustakaan/{book}/penanda/{position}', [BookmarkController::class, 'destroy'])->name('reader.bookmarks.destroy');
});
