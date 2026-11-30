<?php

use App\Http\Controllers\Catalog\BookController;
use App\Http\Controllers\Catalog\CatalogController;
use App\Http\Controllers\Catalog\HomeController;
use Illuminate\Support\Facades\Route;

/*
| Public catalog (owner: Vayola). URLs, route names and middleware are identical to the
| former closures in routes/web.php; only the handler location moved (B3 §2).
*/

Route::get('/', [HomeController::class, 'index'])->name('home');
Route::get('/katalog', [CatalogController::class, 'index'])->name('books.index');
Route::get('/buku/{book:slug}', [BookController::class, 'show'])->name('books.show');
Route::get('/buku/{book:slug}/cuplikan', [BookController::class, 'preview'])->name('books.preview');
