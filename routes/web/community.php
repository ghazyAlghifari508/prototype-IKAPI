<?php

use App\Http\Controllers\Community\CommunityController;
use App\Http\Controllers\Community\CommunityPostController;
use Illuminate\Support\Facades\Route;

/*
| Community Literasi. Reads render from MySQL (communities, community_topics, community_replies); the
| writes require an active account and land in the same tables so the administrator queue sees them.
| URLs, names and middleware of the read routes are unchanged (B2 D-29 schema now exists).
*/

Route::prefix('komunitas')->name('community')->group(function () {
    Route::get('/', [CommunityController::class, 'index']);
    Route::get('/{community}', [CommunityController::class, 'show'])->name('.show');
    Route::get('/{community}/diskusi', [CommunityController::class, 'discussion'])->name('.discussion');
    Route::get('/{community}/diskusi/{topic}', [CommunityController::class, 'topic'])->name('.topic');
    Route::get('/{community}/diskusi/{topic}/balas/{reply?}', [CommunityController::class, 'reply'])->name('.reply');

    Route::middleware(['auth', 'active'])->group(function () {
        Route::post('/{community:slug}/diskusi', [CommunityPostController::class, 'storeTopic'])->name('.topics.store');
        Route::post('/{community:slug}/diskusi/{topic:reference}/balas', [CommunityPostController::class, 'storeReply'])->name('.replies.store');
        Route::post('/{community:slug}/diskusi/{topic:reference}/lapor', [CommunityPostController::class, 'reportTopic'])->name('.topics.report');
        Route::post('/{community:slug}/diskusi/{topic:reference}/balasan/{reply:reference}/lapor', [CommunityPostController::class, 'reportReply'])->name('.replies.report');
    });
});
