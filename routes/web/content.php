<?php

use App\Http\Controllers\Content\AgendaController;
use Illuminate\Support\Facades\Route;

/*
| Public agenda (management: Lydia, public display: Aprila).
*/

Route::get('/agenda', [AgendaController::class, 'index'])->name('agenda');
Route::get('/agenda/{event}', [AgendaController::class, 'show'])->name('agenda.show');
