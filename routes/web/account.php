<?php

use App\Http\Controllers\Account\HelpPageController;
use App\Http\Controllers\Account\ProfilePageController;
use App\Http\Controllers\Account\RegionController;
use Illuminate\Support\Facades\Route;

/*
| Buyer account pages (owner: Fadli). URLs, names and middleware unchanged.
*/

Route::middleware(['auth', 'active'])->group(function () {
    Route::get('/akun/profil', [ProfilePageController::class, 'show'])->name('profile.show');
    Route::get('/akun/pengaturan', [ProfilePageController::class, 'settings'])->name('profile.settings');
    Route::put('/akun/profil', [ProfilePageController::class, 'update'])->name('profile.update');
    Route::get('/akun/profil/foto', [ProfilePageController::class, 'avatar'])->name('profile.avatar');

    // Cascading address selector (Kabupaten/Kota -> Kecamatan -> Desa/Kelurahan), read-only reference data.
    Route::get('/wilayah/kabupaten-kota', [RegionController::class, 'regencies'])->name('regions.regencies');
    Route::get('/wilayah/kabupaten-kota/{regency}/kecamatan', [RegionController::class, 'districts'])
        ->where('regency', '[0-9]{2,15}')
        ->name('regions.districts');
    Route::get('/wilayah/kecamatan/{district}/desa', [RegionController::class, 'villages'])
        ->where('district', '[0-9]{2,15}')
        ->name('regions.villages');
    Route::get('/wilayah/desa/{village}/kode-pos', [RegionController::class, 'postalCodes'])
        ->where('village', '[0-9]{2,15}')
        ->name('regions.postal-codes');
});

Route::middleware('auth')->group(function () {
    Route::get('/akun/bantuan', [HelpPageController::class, 'show'])->name('help');
    Route::get('/akun/bantuan/chatbot', [HelpPageController::class, 'chatbot'])->name('help.chatbot');
});
