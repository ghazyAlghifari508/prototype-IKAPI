<?php

use App\Http\Controllers\Reader\ReaderPageController;
use Illuminate\Support\Facades\Route;

/*
| Web reader (owner: Falih). Entitlement authorization is enforced by the PIC implementation;
| the reader route keeps its existing `auth` + `active` middleware (B7 matrix).
*/

Route::middleware(['auth', 'active'])
    ->get('/akun/perpustakaan/{book}/baca', [ReaderPageController::class, 'show'])
    ->name('reader');
