<?php

use App\Http\Controllers\Reader\BookFileController;
use App\Http\Controllers\Reader\ReaderPageController;
use App\Http\Controllers\Reader\ReadingStateController;
use Illuminate\Support\Facades\Route;

/*
| Web reader (owner: Falih). Entitlement authorization is enforced by the PIC implementation;
| the reader route keeps its existing `auth` + `active` middleware (B7 matrix).
*/

Route::middleware(['auth', 'active'])
    ->get('/akun/perpustakaan/{book}/baca', [ReaderPageController::class, 'show'])
    ->name('reader');

/*
| Protected e-book file. Same middleware as the reader; the entitlement check itself is in
| ReaderAccess, so the file is never reachable through a public URL.
*/
Route::middleware(['auth', 'active'])
    ->get('/akun/perpustakaan/{book}/berkas', [BookFileController::class, 'show'])
    ->name('reader.file');

/*
| C-14 reading state: progress and bookmarks. Each call re-checks the active entitlement.
*/
Route::middleware(['auth', 'active'])->group(function () {
    Route::put('/akun/perpustakaan/{book}/progres', [ReadingStateController::class, 'saveProgress'])
        ->name('reader.progress.save');
    Route::post('/akun/perpustakaan/{book}/penanda', [ReadingStateController::class, 'storeBookmark'])
        ->name('reader.bookmarks.store');
    Route::delete('/akun/perpustakaan/{book}/penanda/{bookmark}', [ReadingStateController::class, 'destroyBookmark'])
        ->whereNumber('bookmark')
        ->name('reader.bookmarks.destroy');
});
