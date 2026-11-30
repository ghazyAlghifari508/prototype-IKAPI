<?php

use App\Http\Controllers\Library\LibraryPageController;
use Illuminate\Support\Facades\Route;

/*
| Personal library (owner: Devina; consumers: Aprila, Falih).
*/

Route::middleware(['auth', 'active'])
    ->get('/akun/perpustakaan', [LibraryPageController::class, 'index'])
    ->name('library');
