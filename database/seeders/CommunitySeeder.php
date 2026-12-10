<?php

namespace Database\Seeders;

use App\Models\Community;
use App\Models\CommunityReply;
use App\Models\CommunityTopic;
use App\Models\ContentReport;
use App\Models\User;
use Database\Seeders\Development\Support\DevelopmentDataGuard;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;

/**
 * Imports the community fixture (`resources/data/ikapi/community-seed.json`) into the real tables so the
 * administrator directory and discussion moderation work on persisted rows instead of localStorage.
 *
 * Explicit invocation only: `php artisan db:seed --class=CommunitySeeder`. Guarded like every development
 * seeder (non-production, allow-listed database). Idempotent: communities are matched by slug, topics and
 * replies by their stable fixture reference, and the two demo moderation reports are created once per target.
 */
class CommunitySeeder extends Seeder
{
    public function run(): void
    {
        DevelopmentDataGuard::ensure();

        $path = resource_path('data/ikapi/community-seed.json');
        $seed = json_decode((string) File::get($path), true);

        if (! is_array($seed)) {
            $this->command?->error('Community fixture is not readable.');

            return;
        }

        DB::transaction(function () use ($seed): void {
            $communities = [];

            foreach ($seed['communities'] ?? [] as $row) {
                $community = Community::query()->updateOrCreate(
                    ['slug' => (string) $row['id']],
                    [
                        'name' => (string) $row['name'],
                        'focus' => $row['focus'] ?? null,
                        'focus_label' => $row['focusLabel'] ?? null,
                        'location' => $row['location'] ?? null,
                        'photo_path' => $row['photo'] ?? null,
                        'summary' => $row['shortDesc'] ?? null,
                        'description' => $row['fullDesc'] ?? null,
                        'status' => Community::STATUS_ACTIVE,
                    ],
                );

                $communities[$row['id']] = $community->id;
            }

            $topics = [];

            foreach ($seed['topics'] ?? [] as $row) {
                $communityId = $communities[$row['communityId']] ?? null;

                if ($communityId === null) {
                    continue;
                }

                $topic = CommunityTopic::query()->updateOrCreate(
                    ['reference' => (string) $row['id']],
                    [
                        'community_id' => $communityId,
                        'title' => (string) $row['title'],
                        'body' => (string) $row['body'],
                        'author_name' => $row['authorName'] ?? null,
                        'status' => ($row['removed'] ?? false) ? CommunityTopic::STATUS_REMOVED : CommunityTopic::STATUS_PUBLISHED,
                        'created_at' => $row['createdAt'] ?? now(),
                    ],
                );

                $topics[$row['id']] = $topic->id;
            }

            foreach ($seed['replies'] ?? [] as $row) {
                $topicId = $topics[$row['topicId']] ?? null;

                if ($topicId === null) {
                    continue;
                }

                CommunityReply::query()->updateOrCreate(
                    ['reference' => (string) $row['id']],
                    [
                        'topic_id' => $topicId,
                        'body' => (string) $row['body'],
                        'author_name' => $row['authorName'] ?? null,
                        'status' => ($row['removed'] ?? false) ? CommunityReply::STATUS_REMOVED : CommunityReply::STATUS_PUBLISHED,
                        'created_at' => $row['createdAt'] ?? now(),
                    ],
                );
            }

            $reporter = User::query()
                ->where('role', 'buyer')
                ->orderBy('id')
                ->first();

            if ($reporter === null) {
                return;
            }

            $this->demoReport($reporter->id, 'topic', array_values($topics)[0] ?? null, 'spam', 'Uji antrean moderasi diskusi (topik).');
            $this->demoReport($reporter->id, 'reply', CommunityReply::query()->orderBy('id')->value('id'), 'abuse', 'Uji antrean moderasi diskusi (balasan).');
        });

        $this->command?->info('Community dataset is ready.');
    }

    private function demoReport(int $reporterId, string $targetType, ?int $targetId, string $reason, string $details): void
    {
        if ($targetId === null) {
            return;
        }

        ContentReport::query()->firstOrCreate(
            [
                'reporter_user_id' => $reporterId,
                'target_type' => $targetType,
                'target_id' => $targetId,
            ],
            [
                'reason' => $reason,
                'details' => $details,
                'status' => 'pending',
            ],
        );
    }
}
