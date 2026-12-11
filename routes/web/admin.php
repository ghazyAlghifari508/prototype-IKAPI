<?php

use App\Http\Controllers\Admin\AuditLogPageController;
use App\Http\Controllers\Admin\AuthPageController;
use App\Http\Controllers\Admin\CatalogPageController;
use App\Http\Controllers\Admin\CommunityAdminController;
use App\Http\Controllers\Admin\CommunityPageController;
use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\DiscussionModerationPageController;
use App\Http\Controllers\Admin\ModerationController;
use App\Http\Controllers\Admin\MonitoringPageController;
use App\Http\Controllers\Admin\NewsPageController;
use App\Http\Controllers\Admin\PayoutPageController;
use App\Http\Controllers\Admin\PublisherApplicationController;
use App\Http\Controllers\Admin\ReviewModerationPageController;
use App\Http\Controllers\Admin\UserPageController;
use App\Http\Controllers\Admin\WithdrawalReviewController;
use Illuminate\Support\Facades\Route;

/*
| Administrator portal (owners: Devina for accounts, Lydia for catalog/content/finance).
| Prefix, names and middleware unchanged.
*/

Route::prefix('admin')->name('admin.')->group(function () {
    Route::middleware(['auth', 'role:admin'])->group(function () {
        Route::get('/', [DashboardController::class, 'index'])->name('dashboard');
        Route::get('/pengguna', [UserPageController::class, 'index'])->name('users');
        Route::post('/pengguna/{profile}/setujui', [PublisherApplicationController::class, 'approve'])->name('users.approve');
        Route::post('/pengguna/{profile}/tolak', [PublisherApplicationController::class, 'reject'])->name('users.reject');
        Route::post('/pengguna/{user}/nonaktifkan', [PublisherApplicationController::class, 'deactivate'])->name('users.deactivate');
        Route::get('/katalog', [CatalogPageController::class, 'index'])->name('catalog');
        Route::get('/moderasi-ulasan', [ReviewModerationPageController::class, 'index'])->name('review-moderation');
        Route::get('/monitoring', [MonitoringPageController::class, 'index'])->name('monitoring');
        Route::get('/monitoring/ekspor', [MonitoringPageController::class, 'export'])->name('monitoring.export');
        Route::get('/pencairan', [PayoutPageController::class, 'index'])->name('payouts');
        Route::post('/pencairan/{withdrawal}/proses', [WithdrawalReviewController::class, 'process'])->name('payouts.process');
        Route::post('/pencairan/{withdrawal}/setujui', [WithdrawalReviewController::class, 'approve'])->name('payouts.approve');
        Route::post('/pencairan/{withdrawal}/tolak', [WithdrawalReviewController::class, 'reject'])->name('payouts.reject');
        Route::post('/pencairan/{withdrawal}/selesaikan', [WithdrawalReviewController::class, 'complete'])->name('payouts.complete');
        Route::get('/log-audit', [AuditLogPageController::class, 'index'])->name('audit-log');
        Route::post('/laporan/{report}/abaikan', [ModerationController::class, 'dismissReport'])->name('reports.dismiss');
        Route::post('/laporan/{report}/tindak', [ModerationController::class, 'actionReport'])->name('reports.action');
        Route::post('/buku/{book}/nonaktifkan', [ModerationController::class, 'takeDownBook'])->name('books.takedown');
        Route::post('/buku/{book}/aktifkan', [ModerationController::class, 'restoreBook'])->name('books.restore');
        Route::post('/ulasan/{review}/sembunyikan', [ModerationController::class, 'hideReview'])->name('reviews.hide');
        Route::post('/ulasan/{review}/pulihkan', [ModerationController::class, 'restoreReview'])->name('reviews.restore');
        Route::post('/ulasan/{review}/hapus', [ModerationController::class, 'removeReview'])->name('reviews.remove');
        Route::get('/berita', [NewsPageController::class, 'index'])->name('news');
        Route::post('/berita', [NewsPageController::class, 'store'])->name('news.store');
        Route::put('/berita/{article}', [NewsPageController::class, 'update'])->name('news.update');
        Route::post('/berita/{article}/terbitkan', [NewsPageController::class, 'publish'])->name('news.publish');
        Route::post('/berita/{article}/tarik', [NewsPageController::class, 'unpublish'])->name('news.unpublish');
        Route::delete('/berita/{article}', [NewsPageController::class, 'destroy'])->name('news.destroy');
        Route::get('/berita/{article}/pratinjau', [NewsPageController::class, 'preview'])->name('news.preview');
        Route::get('/komunitas', [CommunityPageController::class, 'index'])->name('communities');
        Route::post('/komunitas/{community}/aktifkan', [CommunityAdminController::class, 'activate'])->name('communities.activate');
        Route::post('/komunitas/{community}/nonaktifkan', [CommunityAdminController::class, 'deactivate'])->name('communities.deactivate');
        Route::post('/topik/{topic}/sembunyikan', [ModerationController::class, 'hideTopic'])->name('topics.hide');
        Route::post('/topik/{topic}/pulihkan', [ModerationController::class, 'restoreTopic'])->name('topics.restore');
        Route::post('/topik/{topic}/hapus', [ModerationController::class, 'removeTopic'])->name('topics.remove');
        Route::post('/balasan/{reply}/sembunyikan', [ModerationController::class, 'hideReply'])->name('replies.hide');
        Route::post('/balasan/{reply}/pulihkan', [ModerationController::class, 'restoreReply'])->name('replies.restore');
        Route::post('/balasan/{reply}/hapus', [ModerationController::class, 'removeReply'])->name('replies.remove');
        Route::get('/moderasi-diskusi', [DiscussionModerationPageController::class, 'index'])->name('discussion-moderation');
    });

    Route::middleware('guest')->get('/masuk', [AuthPageController::class, 'show'])->name('login');
});
