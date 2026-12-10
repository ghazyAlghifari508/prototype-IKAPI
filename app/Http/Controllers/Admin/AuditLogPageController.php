<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AdminAuditLog;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;

/**
 * Administrator audit trail (`/admin/log-audit`, ADM-8).
 *
 * Reads the append-only `admin_audit_logs` table (single writer: App\Services\Admin\AdminAudit) joined
 * to the acting administrator, newest first, with the page filters applied server-side. The page itself
 * is server-rendered; the module in resources/js only wires the shared shell and submits the filter form.
 */
class AuditLogPageController extends Controller
{
    /**
     * Labels for the action codes the administrator features can write; unknown codes render raw.
     *
     * @var array<string, string>
     */
    private const ACTION_LABELS = [
        'report.dismissed' => 'Laporan Diabaikan',
        'report.actioned' => 'Laporan Ditindak',
        'book.taken_down' => 'Buku Dinonaktifkan',
        'book.restored' => 'Buku Diaktifkan',
        'review.hidden' => 'Ulasan Disembunyikan',
        'review.restored' => 'Ulasan Dipulihkan',
        'review.removed' => 'Ulasan Dihapus',
        'publisher.approved' => 'Penerbit Disetujui',
        'publisher.rejected' => 'Penerbit Ditolak',
        'user.deactivated' => 'Akun Dinonaktifkan',
    ];

    private const PER_PAGE = 25;

    public function index(Request $request): View
    {
        $validated = $request->validate([
            'action' => ['nullable', 'string', 'max:50'],
            'target_type' => ['nullable', 'string', 'max:30'],
            'q' => ['nullable', 'string', 'max:100'],
            'from' => ['nullable', 'date_format:Y-m-d'],
            'to' => ['nullable', 'date_format:Y-m-d'],
        ]);

        $filters = [
            'action' => $validated['action'] ?? null,
            'target_type' => $validated['target_type'] ?? null,
            'q' => $validated['q'] ?? null,
            'from' => $validated['from'] ?? null,
            'to' => $validated['to'] ?? null,
        ];

        return view('admin.audit-log', [
            'logs' => $this->query($filters)->paginate(self::PER_PAGE)->withQueryString(),
            'filters' => $filters,
            'actions' => AdminAuditLog::query()->distinct()->orderBy('action')->pluck('action')->all(),
            'targetTypes' => AdminAuditLog::query()
                ->whereNotNull('target_type')
                ->distinct()
                ->orderBy('target_type')
                ->pluck('target_type')
                ->all(),
            'actionLabels' => self::ACTION_LABELS,
        ]);
    }

    /**
     * @param  array{action: string|null, target_type: string|null, q: string|null, from: string|null, to: string|null}  $filters
     * @return Builder<AdminAuditLog>
     */
    private function query(array $filters): Builder
    {
        $query = AdminAuditLog::query()
            ->join('users', 'users.id', '=', 'admin_audit_logs.actor_user_id')
            ->select([
                'admin_audit_logs.id',
                'admin_audit_logs.action',
                'admin_audit_logs.target_type',
                'admin_audit_logs.target_id',
                'admin_audit_logs.meta',
                'admin_audit_logs.created_at',
                'users.name as actor_name',
                'users.email as actor_email',
            ]);

        if ($filters['action'] !== null) {
            $query->where('admin_audit_logs.action', $filters['action']);
        }

        if ($filters['target_type'] !== null) {
            $query->where('admin_audit_logs.target_type', $filters['target_type']);
        }

        if ($filters['q'] !== null) {
            $term = $filters['q'];
            $like = '%'.addcslashes($term, '\\%_').'%';

            $query->where(function (Builder $inner) use ($term, $like): void {
                $inner->where('users.name', 'like', $like)
                    ->orWhere('users.email', 'like', $like);

                if (ctype_digit($term)) {
                    $inner->orWhere('admin_audit_logs.target_id', (int) $term);
                }
            });
        }

        if ($filters['from'] !== null) {
            $query->where('admin_audit_logs.created_at', '>=', $this->jakartaBoundary($filters['from'], false));
        }

        if ($filters['to'] !== null) {
            $query->where('admin_audit_logs.created_at', '<=', $this->jakartaBoundary($filters['to'], true));
        }

        return $query
            ->orderByDesc('admin_audit_logs.created_at')
            ->orderByDesc('admin_audit_logs.id');
    }

    /**
     * Inclusive `Asia/Jakarta` day boundary converted to the stored (UTC) timestamp.
     */
    private function jakartaBoundary(string $date, bool $endOfDay): CarbonImmutable
    {
        $moment = CarbonImmutable::createFromFormat('Y-m-d', $date, 'Asia/Jakarta')->startOfDay();

        return ($endOfDay ? $moment->endOfDay() : $moment)->utc();
    }
}
