<?php

use App\Models\AdminAuditLog;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

/**
 * Writes one audit row; `$at` is an `Asia/Jakarta` wall-clock string.
 *
 * @param  array<string, mixed>  $meta
 */
function auditTrailRow(
    User $actor,
    string $action,
    ?string $at = null,
    ?string $targetType = null,
    ?int $targetId = null,
    array $meta = [],
): AdminAuditLog {
    $log = AdminAuditLog::query()->create([
        'actor_user_id' => $actor->id,
        'action' => $action,
        'target_type' => $targetType,
        'target_id' => $targetId,
        'meta' => $meta,
    ]);

    if ($at !== null) {
        $log->forceFill(['created_at' => CarbonImmutable::parse($at, 'Asia/Jakarta')->utc()])->save();
    }

    return $log;
}

beforeEach(function () {
    $this->admin = User::factory()->admin()->create([
        'name' => 'Admin Pengawas',
        'email' => 'admin.pengawas@example.test',
    ]);
});

it('lists the audit trail newest first with actor, action, target and meta', function () {
    auditTrailRow($this->admin, 'publisher.approved', '2026-12-01 09:30:00', 'publisher_profile', 42, ['publisher_name' => 'PT Uji']);
    auditTrailRow($this->admin, 'review.removed', '2026-12-02 10:15:00', 'review', 7);

    $this->actingAs($this->admin)
        ->get(route('admin.audit-log'))
        ->assertOk()
        ->assertViewIs('admin.audit-log')
        ->assertSee('Admin Pengawas')
        ->assertSee('admin.pengawas@example.test')
        ->assertSee('Penerbit Disetujui')
        ->assertSee('publisher.approved')
        ->assertSee('publisher_profile #42')
        ->assertSee('publisher_name')
        ->assertSee('PT Uji')
        ->assertSee('02 Des 2026, 10:15 WIB')
        ->assertViewHas('logs', function ($logs): bool {
            $rows = $logs->getCollection();

            return $logs->total() === 2
                && $rows->first()->action === 'review.removed'
                && $rows->first()->actor_email === 'admin.pengawas@example.test';
        });
});

it('narrows the table with the exact action filter', function () {
    auditTrailRow($this->admin, 'publisher.approved', '2026-12-01 09:30:00', 'publisher_profile', 42);
    auditTrailRow($this->admin, 'publisher.approved.legacy', '2026-12-01 10:30:00', 'publisher_profile', 43);
    auditTrailRow($this->admin, 'review.removed', '2026-12-02 10:15:00', 'review', 7);

    $this->actingAs($this->admin)
        ->get(route('admin.audit-log', ['action' => 'review.removed']))
        ->assertOk()
        ->assertSee('Ulasan Dihapus')
        ->assertDontSee('publisher_profile #42')
        ->assertDontSee('publisher_profile #43')
        ->assertViewHas('filters', fn (array $filters): bool => $filters['action'] === 'review.removed')
        ->assertViewHas('logs', fn ($logs): bool => $logs->total() === 1
            && $logs->getCollection()->pluck('action')->all() === ['review.removed']);
});

it('filters by target type', function () {
    auditTrailRow($this->admin, 'book.taken_down', '2026-12-01 09:30:00', 'book', 11);
    auditTrailRow($this->admin, 'review.hidden', '2026-12-01 10:30:00', 'review', 22);

    $this->actingAs($this->admin)
        ->get(route('admin.audit-log', ['target_type' => 'review']))
        ->assertOk()
        ->assertSee('review #22')
        ->assertDontSee('book #11')
        ->assertViewHas('logs', fn ($logs): bool => $logs->total() === 1);
});

it('matches the actor name and email with the q filter', function () {
    $other = User::factory()->admin()->create(['name' => 'Admin Lain', 'email' => 'lain@example.test']);
    auditTrailRow($this->admin, 'book.taken_down', '2026-12-01 09:30:00', 'book', 11);
    auditTrailRow($other, 'review.hidden', '2026-12-01 10:30:00', 'review', 22);

    $this->actingAs($this->admin)
        ->get(route('admin.audit-log', ['q' => 'admin.pengawas@example.test']))
        ->assertOk()
        ->assertSee('Admin Pengawas')
        ->assertDontSee('Admin Lain')
        ->assertViewHas('logs', fn ($logs): bool => $logs->total() === 1
            && $logs->getCollection()->first()->action === 'book.taken_down');
});

it('matches a target id with the q filter', function () {
    $other = User::factory()->admin()->create(['name' => 'Admin Lain', 'email' => 'lain@example.test']);
    auditTrailRow($this->admin, 'book.taken_down', '2026-12-01 09:30:00', 'book', 777);
    auditTrailRow($other, 'book.taken_down', '2026-12-01 10:30:00', 'book', 888);

    $this->actingAs($this->admin)
        ->get(route('admin.audit-log', ['q' => '777']))
        ->assertOk()
        ->assertViewHas('logs', fn ($logs): bool => $logs->total() === 1
            && $logs->getCollection()->first()->target_id === 777);
});

it('applies the from/to range inclusively in Asia/Jakarta', function () {
    auditTrailRow($this->admin, 'publisher.approved', '2026-11-30 23:59:59', 'publisher_profile', 1);
    auditTrailRow($this->admin, 'publisher.approved', '2026-12-01 00:00:00', 'publisher_profile', 2);
    auditTrailRow($this->admin, 'publisher.approved', '2026-12-10 23:59:59', 'publisher_profile', 3);
    auditTrailRow($this->admin, 'publisher.approved', '2026-12-11 00:00:00', 'publisher_profile', 4);

    $this->actingAs($this->admin)
        ->get(route('admin.audit-log', ['from' => '2026-12-01', 'to' => '2026-12-10']))
        ->assertOk()
        ->assertSee('publisher_profile #2')
        ->assertSee('publisher_profile #3')
        ->assertDontSee('publisher_profile #1')
        ->assertDontSee('publisher_profile #4')
        ->assertViewHas('logs', fn ($logs): bool => $logs->total() === 2);
});

it('paginates the trail at 25 rows per page and keeps the query string', function () {
    foreach (range(1, 30) as $index) {
        auditTrailRow(
            $this->admin,
            'review.hidden',
            '2026-12-'.str_pad((string) ($index % 28 + 1), 2, '0', STR_PAD_LEFT).' 08:00:00',
            'review',
            $index,
        );
    }

    $this->actingAs($this->admin)
        ->get(route('admin.audit-log', ['action' => 'review.hidden']))
        ->assertOk()
        ->assertSee('page=2', false)
        ->assertViewHas('logs', fn ($logs): bool => $logs->total() === 30
            && $logs->count() === 25
            && $logs->perPage() === 25
            && $logs->currentPage() === 1
            && str_contains($logs->url(1), 'action=review.hidden'));

    $this->actingAs($this->admin)
        ->get(route('admin.audit-log', ['action' => 'review.hidden', 'page' => 2]))
        ->assertOk()
        ->assertViewHas('logs', fn ($logs): bool => $logs->total() === 30
            && $logs->count() === 5
            && $logs->currentPage() === 2
            && $logs->lastPage() === 2);
});

it('offers the distinct actions and target types and labels the known codes', function () {
    auditTrailRow($this->admin, 'review.removed', '2026-12-01 09:30:00', 'review', 1);
    auditTrailRow($this->admin, 'publisher.approved', '2026-12-02 09:30:00', 'publisher_profile', 2);
    auditTrailRow($this->admin, 'publisher.approved', '2026-12-03 09:30:00');

    $this->actingAs($this->admin)
        ->get(route('admin.audit-log'))
        ->assertOk()
        ->assertViewHas('actions', fn (array $actions): bool => $actions === ['publisher.approved', 'review.removed'])
        ->assertViewHas('targetTypes', fn (array $types): bool => $types === ['publisher_profile', 'review'])
        ->assertViewHas('actionLabels', fn (array $labels): bool => $labels['review.removed'] === 'Ulasan Dihapus'
            && $labels['publisher.approved'] === 'Penerbit Disetujui');
});

it('shows the raw code when the action label is unknown', function () {
    auditTrailRow($this->admin, 'legacy.renamed', '2026-12-01 09:30:00', 'book', 5);

    $this->actingAs($this->admin)
        ->get(route('admin.audit-log'))
        ->assertOk()
        ->assertSee('legacy.renamed');
});

it('renders the empty state when no audit rows exist', function () {
    $this->actingAs($this->admin)
        ->get(route('admin.audit-log'))
        ->assertOk()
        ->assertSee('Belum Ada Catatan Audit')
        ->assertViewHas('logs', fn ($logs): bool => $logs->total() === 0)
        ->assertViewHas('actions', fn (array $actions): bool => $actions === [])
        ->assertViewHas('targetTypes', fn (array $types): bool => $types === []);
});

it('renders the filtered empty state when no row matches the filters', function () {
    auditTrailRow($this->admin, 'book.taken_down', '2026-12-01 09:30:00', 'book', 9);

    $this->actingAs($this->admin)
        ->get(route('admin.audit-log', ['action' => 'review.removed']))
        ->assertOk()
        ->assertSee('Belum Ada Catatan Audit')
        ->assertSee('Tidak ada catatan yang cocok dengan filter yang dipilih.')
        ->assertViewHas('logs', fn ($logs): bool => $logs->total() === 0);
});

it('rejects malformed filter input', function () {
    $this->actingAs($this->admin)
        ->get(route('admin.audit-log', ['from' => '01-12-2026']))
        ->assertRedirect()
        ->assertSessionHasErrors('from');
});

it('forbids a buyer from the audit trail', function () {
    $buyer = User::factory()->buyer()->create();

    $this->actingAs($buyer)->get(route('admin.audit-log'))->assertForbidden();
});

it('redirects a guest to the login page', function () {
    $this->get(route('admin.audit-log'))->assertRedirect(route('login'));
});
