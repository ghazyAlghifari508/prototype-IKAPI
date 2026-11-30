<?php

use App\Http\Controllers\Community\CommunityController;
use Illuminate\Support\Facades\Route;

/*
| Community Literasi (unassigned until the ownership decision, B2 D-29). URLs, names and middleware
| unchanged; the controller moved into the Community namespace per B3 §2 without behavior change.
*/

Route::prefix('komunitas')->name('community')->group(function () {
    Route::get('/', [CommunityController::class, 'index']);
    Route::get('/{community}', [CommunityController::class, 'show'])->name('.show');
    Route::get('/{community}/diskusi', [CommunityController::class, 'discussion'])->name('.discussion');
    Route::get('/{community}/diskusi/{topic}', [CommunityController::class, 'topic'])->name('.topic');
    Route::get('/{community}/diskusi/{topic}/balas/{reply?}', [CommunityController::class, 'reply'])->name('.reply');
});
