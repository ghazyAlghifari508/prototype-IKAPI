<?php

namespace Database\Seeders\Development;

use App\Enums\ReportStatus;
use App\Models\AdminAuditLog;
use App\Models\ContentReport;
use App\Models\Review;
use Carbon\CarbonImmutable;
use Database\Seeders\Development\Concerns\ResolvesDevelopmentRecords;
use Database\Seeders\Development\Support\DevelopmentData;
use Database\Seeders\Development\Support\DevelopmentDataGuard;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

/**
 * Representative administrative audit trail. Reruns check the natural key
 * (actor + action + target) so audit rows never duplicate.
 */
class AdminActivitySeeder extends Seeder
{
    use ResolvesDevelopmentRecords;

    public function run(): void
    {
        DevelopmentDataGuard::ensure();

        $now = DevelopmentData::referenceTime();
        $admin = $this->userByEmail(DevelopmentData::ADMIN_EMAIL);

        DB::transaction(function () use ($now, $admin): void {
            $publisherA = $this->publisherBySlug(DevelopmentData::PUBLISHER_A_SLUG);
            $publisherRejected = $this->publisherBySlug(DevelopmentData::PUBLISHER_REJECTED_SLUG);
            $withdrawalCompleted = $this->withdrawalForPublisher($publisherA, DevelopmentData::WITHDRAWAL_COMPLETED_AMOUNT);
            $withdrawalApproved = $this->withdrawalForPublisher(
                $this->publisherBySlug(DevelopmentData::PUBLISHER_B_SLUG),
                DevelopmentData::WITHDRAWAL_APPROVED_AMOUNT,
            );
            $book = $this->bookBySlug(DevelopmentData::BOOK_TAKEN_DOWN);
            $review = Review::query()
                ->where('book_id', $this->bookBySlug(DevelopmentData::BOOK_BUMI_PARAHYANGAN)->id)
                ->first();
            $report = ContentReport::query()
                ->where('target_type', 'review')
                ->where('status', ReportStatus::Actioned)
                ->first();

            $logs = [
                ['action' => 'publisher.approved', 'target_type' => 'publisher_profile', 'target_id' => $publisherA->id, 'days_ago' => 120, 'meta' => ['note' => 'Development seed: approval history']],
                ['action' => 'publisher.rejected', 'target_type' => 'publisher_profile', 'target_id' => $publisherRejected->id, 'days_ago' => 15, 'meta' => ['note' => 'Development seed: rejected verification']],
                ['action' => 'withdrawal.completed', 'target_type' => 'withdrawal', 'target_id' => $withdrawalCompleted->id, 'days_ago' => 22, 'meta' => ['note' => 'Development seed: completed transfer']],
                ['action' => 'withdrawal.approved', 'target_type' => 'withdrawal', 'target_id' => $withdrawalApproved->id, 'days_ago' => 10, 'meta' => ['note' => 'Development seed: approved withdrawal']],
                ['action' => 'book.taken_down', 'target_type' => 'book', 'target_id' => $book->id, 'days_ago' => 5, 'meta' => ['note' => 'Development seed: moderation action']],
            ];

            if ($review !== null) {
                $logs[] = ['action' => 'review.hidden', 'target_type' => 'review', 'target_id' => $review->id, 'days_ago' => 12, 'meta' => ['note' => 'Development seed: hidden review']];
            }

            if ($report !== null) {
                $logs[] = ['action' => 'content_report.handled', 'target_type' => 'content_report', 'target_id' => $report->id, 'days_ago' => 1, 'meta' => ['note' => 'Development seed: handled report']];
            }

            foreach ($logs as $log) {
                $this->ensureLog($admin->id, $log, $now);
            }
        });
    }

    /**
     * @param  array{action: string, target_type: string, target_id: int, days_ago: int, meta: array<string, string>}  $spec
     */
    private function ensureLog(int $adminId, array $spec, CarbonImmutable $now): void
    {
        $exists = AdminAuditLog::query()
            ->where('actor_user_id', $adminId)
            ->where('action', $spec['action'])
            ->where('target_type', $spec['target_type'])
            ->where('target_id', $spec['target_id'])
            ->exists();

        if ($exists) {
            return;
        }

        AdminAuditLog::factory()->create([
            'actor_user_id' => $adminId,
            'action' => $spec['action'],
            'target_type' => $spec['target_type'],
            'target_id' => $spec['target_id'],
            'meta' => $spec['meta'],
            'created_at' => $now->subDays($spec['days_ago']),
        ]);
    }
}
