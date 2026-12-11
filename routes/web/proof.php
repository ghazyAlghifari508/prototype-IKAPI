<?php

use App\Models\Book;
use App\Services\Catalog\CatalogQuery;
use App\Support\Navigation;
use Illuminate\Support\Facades\Route;

/*
| P03/P04 proof-of-pipeline routes. Not product pages, not linked from any navigation; kept out of
| the domain route files so product ownership stays clean. Behavior is unchanged.
*/
$proofBooks = static function (CatalogQuery $catalog): array {
    $books = Book::query()
        ->published()
        ->with([
            'publisherProfile:id,publisher_name',
            'categories:id,name',
        ])
        ->withAvg(['reviews as rating_avg' => fn ($query) => $query->visible()], 'rating')
        ->withCount(['reviews as reviews_count' => fn ($query) => $query->visible()])
        ->orderBy('title')
        ->limit(12)
        ->get();

    return $books->map(fn (Book $book): array => $catalog->bookRow($book))->values()->all();
};

/*
| P03/P04 proof-of-pipeline routes. Isolated renders, not product pages, not linked from any navigation.
*/
Route::get('/ui/foundation', function (CatalogQuery $catalog) use ($proofBooks) {
    return view('foundation', [
        'books' => $proofBooks($catalog),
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

Route::prefix('ui/shell')->name('ui.shell.')->group(function () use ($proofBooks) {
    Route::get('public', fn (CatalogQuery $catalog) => view('ui.shell-public', ['books' => $proofBooks($catalog)]))->name('public');
    Route::get('auth', fn () => view('ui.shell-auth'))->name('auth');
    Route::get('parity', fn () => view('ui.shell-home-parity'))->name('parity');
    Route::get('publisher', fn () => view('ui.shell-publisher'))->name('publisher');
    Route::get('admin', fn () => view('ui.shell-admin'))->name('admin');
});
