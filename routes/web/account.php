<?php

use App\Http\Controllers\Account\HelpPageController;
use App\Http\Controllers\Account\ProfilePageController;
use Illuminate\Support\Facades\Route;

/*
| Buyer account pages (owner: Fadli). URLs, names and middleware unchanged.
*/

Route::middleware(['auth', 'active'])->group(function () {
    Route::get('/akun/profil', [ProfilePageController::class, 'show'])->name('profile.show');
    Route::get('/akun/pengaturan', [ProfilePageController::class, 'settings'])->name('profile.settings');
});

Route::middleware('auth')->group(function () {
    Route::get('/akun/bantuan', [HelpPageController::class, 'show'])->name('help');
    Route::get('/akun/bantuan/chatbot', [HelpPageController::class, 'chatbot'])->name('help.chatbot');
});
