<?php

use App\Support\Fixtures;
use App\Support\Navigation;
use Illuminate\Support\Facades\Route;

/*
| P03/P04 proof-of-pipeline routes. Not product pages, not linked from any navigation; kept out of
| the domain route files so product ownership stays clean. Behavior is unchanged.
*/

/*
| P03/P04 proof-of-pipeline routes. Isolated renders, not product pages, not linked from any navigation.
*/
Route::get('/ui/foundation', function () {
    return view('foundation', [
        'books' => Fixtures::books(),
        'swatches' => [
            'bg-primary' => '#673de6',
            'bg-primary-hover' => '#5025d1',
            'bg-primary-deep' => '#2f1c6a',
            'bg-surface-soft' => '#f5f6ff',
            'bg-surface-neutral' => '#f5f5f6',
            'bg-canvas' => '#ffffff',
            'bg-divider' => '#efeff2',
            'border-border-subtle' => '#e5e7eb',
        ],
        'assetSample' => [
            ['url' => 'assets/ikapi/covers/laskar-aksara-pasundan.jpg', 'alt' => 'Sampul Laskar Aksara Pasundan'],
            ['url' => 'assets/ikapi/events/event-community.jpg', 'alt' => 'Foto kegiatan komunitas'],
            ['url' => 'assets/ikapi/logo-ikapi-jabar.png', 'alt' => 'Logo IKAPI Jawa Barat'],
            ['url' => 'assets/ikapi/ilustration/hero_reading_book_lover.svg', 'alt' => 'Ilustrasi pembaca buku'],
        ],
        'nav' => [
            'buyer' => Navigation::items('buyer'),
            'publisher' => Navigation::items('publisher'),
            'admin' => Navigation::items('admin'),
        ],
    ]);
})->name('ui.foundation');

Route::prefix('ui/shell')->name('ui.shell.')->group(function () {
    Route::get('public', fn () => view('ui.shell-public', ['books' => array_slice(Fixtures::books(), 0, 12)]))->name('public');
    Route::get('auth', fn () => view('ui.shell-auth'))->name('auth');
    Route::get('parity', fn () => view('ui.shell-home-parity'))->name('parity');
    Route::get('publisher', fn () => view('ui.shell-publisher'))->name('publisher');
    Route::get('admin', fn () => view('ui.shell-admin'))->name('admin');
});
