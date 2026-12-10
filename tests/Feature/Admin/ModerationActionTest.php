<?php

use App\Enums\BookStatus;
use App\Enums\ReportStatus;
use App\Enums\ReviewStatus;
use App\Models\AdminAuditLog;
use App\Models\Book;
use App\Models\ContentReport;
use App\Models\Review;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->admin = User::factory()->admin()->create();
});

it('dismisses a pending report and records the audit trail', function () {
    $book = Book::factory()->published()->create();
    $report = ContentReport::factory()->forBook($book)->create();

    $this->actingAs($this->admin)
        ->postJson(route('admin.reports.dismiss', ['report' => $report->id]))
        ->assertOk()
        ->assertJsonPath('data.report.status', ReportStatus::Dismissed->value);

    $report->refresh();

    expect($report->status)->toBe(ReportStatus::Dismissed)
        ->and($report->handled_by_user_id)->toBe($this->admin->id)
        ->and($report->handled_at)->not->toBeNull()
        ->and($book->refresh()->status)->toBe(BookStatus::Published)
        ->and(AdminAuditLog::query()->where('action', 'report.dismissed')->where('target_id', $report->id)->count())->toBe(1);
});

it('actions a book report by taking the book down', function () {
    $book = Book::factory()->published()->create();
    $report = ContentReport::factory()->forBook($book)->create();

    $this->actingAs($this->admin)
        ->postJson(route('admin.reports.action', ['report' => $report->id]), ['note' => 'Berkas rusak.'])
        ->assertOk()
        ->assertJsonPath('data.report.status', ReportStatus::Actioned->value)
        ->assertJsonPath('data.target_status', BookStatus::TakenDown->value);

    expect($book->refresh()->status)->toBe(BookStatus::TakenDown)
        ->and($report->refresh()->status)->toBe(ReportStatus::Actioned);

    $audit = AdminAuditLog::query()->where('action', 'report.actioned')->where('target_id', $report->id)->firstOrFail();

    expect($audit->meta['note'])->toBe('Berkas rusak.');
});

it('actions a review report by removing the review', function () {
    $review = Review::factory()->create();
    $report = ContentReport::factory()->forReview($review)->create();

    $this->actingAs($this->admin)
        ->postJson(route('admin.reports.action', ['report' => $report->id]))
        ->assertOk()
        ->assertJsonPath('data.target_status', ReviewStatus::Removed->value);

    expect($review->refresh()->status)->toBe(ReviewStatus::Removed);
});

it('refuses to handle a report twice and rejects unknown target types', function () {
    $book = Book::factory()->published()->create();
    $report = ContentReport::factory()->forBook($book)->create();

    $this->actingAs($this->admin)->postJson(route('admin.reports.dismiss', ['report' => $report->id]))->assertOk();
    $this->actingAs($this->admin)->postJson(route('admin.reports.dismiss', ['report' => $report->id]))->assertStatus(409);
    $this->actingAs($this->admin)->postJson(route('admin.reports.action', ['report' => $report->id]))->assertStatus(409);

    $unknown = ContentReport::factory()->create(['target_type' => 'event', 'target_id' => 1]);

    $this->actingAs($this->admin)
        ->postJson(route('admin.reports.action', ['report' => $unknown->id]))
        ->assertStatus(422);

    expect($unknown->refresh()->status)->toBe(ReportStatus::Pending);
});

it('takes a book down and restores it directly', function () {
    $book = Book::factory()->published()->create();

    $this->actingAs($this->admin)
        ->postJson(route('admin.books.takedown', ['book' => $book->id]))
        ->assertOk()
        ->assertJsonPath('data.book.status', BookStatus::TakenDown->value);

    expect($book->refresh()->status)->toBe(BookStatus::TakenDown);

    $this->actingAs($this->admin)
        ->postJson(route('admin.books.takedown', ['book' => $book->id]))
        ->assertStatus(409);

    $this->actingAs($this->admin)
        ->postJson(route('admin.books.restore', ['book' => $book->id]))
        ->assertOk()
        ->assertJsonPath('data.book.status', BookStatus::Published->value);

    expect($book->refresh()->status)->toBe(BookStatus::Published)
        ->and(AdminAuditLog::query()->where('action', 'book.taken_down')->count())->toBe(1)
        ->and(AdminAuditLog::query()->where('action', 'book.restored')->count())->toBe(1);
});

it('hides, restores and removes a review', function () {
    $review = Review::factory()->create();

    $this->actingAs($this->admin)->postJson(route('admin.reviews.hide', ['review' => $review->id]))->assertOk();
    expect($review->refresh()->status)->toBe(ReviewStatus::Hidden);
    $this->actingAs($this->admin)->postJson(route('admin.reviews.hide', ['review' => $review->id]))->assertStatus(409);

    $this->actingAs($this->admin)->postJson(route('admin.reviews.restore', ['review' => $review->id]))->assertOk();
    expect($review->refresh()->status)->toBe(ReviewStatus::Published);

    $this->actingAs($this->admin)->postJson(route('admin.reviews.remove', ['review' => $review->id]))->assertOk();
    expect($review->refresh()->status)->toBe(ReviewStatus::Removed)
        ->and(AdminAuditLog::query()->where('target_type', 'review')->count())->toBe(3);
});

it('forbids buyers and guests from moderating content', function () {
    $book = Book::factory()->published()->create();
    $report = ContentReport::factory()->forBook($book)->create();

    $this->postJson(route('admin.reports.dismiss', ['report' => $report->id]))->assertUnauthorized();

    $this->actingAs(User::factory()->buyer()->create())
        ->postJson(route('admin.reports.dismiss', ['report' => $report->id]))
        ->assertForbidden();

    expect($report->refresh()->status)->toBe(ReportStatus::Pending);
});
