<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Community;
use App\Models\CommunityReply;
use App\Models\CommunityTopic;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\View\View;

/**
 * Administrator community directory (ADM-5). Rows come from MySQL: each community carries the count of
 * its published topics and replies plus the newest published activity, ordered most recent first. Activate
 * and deactivate are the only state changes and are handled by CommunityAdminController.
 */
class CommunityPageController extends Controller
{
    public function index(): View
    {
        $communities = Community::query()
            ->with([
                'topics' => fn ($query) => $query
                    ->where('status', CommunityTopic::STATUS_PUBLISHED)
                    ->with(['replies' => fn ($replies) => $replies->where('status', CommunityReply::STATUS_PUBLISHED)]),
            ])
            ->get();

        $rows = $communities->map(function (Community $community): array {
            $latest = null;
            $topicCount = 0;
            $replyCount = 0;

            foreach ($community->topics as $topic) {
                $topicCount++;
                $latest = $this->newestActivity($latest, $topic->created_at);

                foreach ($topic->replies as $reply) {
                    $replyCount++;
                    $latest = $this->newestActivity($latest, $reply->created_at);
                }
            }

            $created = $this->toImmutable($community->created_at);

            return [
                'activity' => $latest,
                'created' => $created,
                'payload' => [
                    'id' => (int) $community->id,
                    'name' => (string) $community->name,
                    'slug' => (string) $community->slug,
                    'focus' => (string) $community->focus,
                    'focusLabel' => (string) $community->focus_label,
                    'location' => (string) $community->location,
                    'shortDesc' => (string) $community->summary,
                    'fullDesc' => (string) ($community->description ?? ''),
                    'photo' => (string) ($community->photo_path ?? ''),
                    'photoAlt' => 'Foto ilustrasi kegiatan komunitas',
                    'status' => (string) $community->status,
                    'topicCount' => $topicCount,
                    'replyCount' => $replyCount,
                    'lastActivity' => $this->formatDate($latest),
                    'createdAt' => $this->formatDate($created),
                ],
            ];
        });

        $ordered = $rows->sort(function (array $a, array $b): int {
            $activity = $this->recentFirst($a['activity'], $b['activity']);

            if ($activity !== 0) {
                return $activity;
            }

            return $this->recentFirst($a['created'], $b['created']);
        })->pluck('payload')->values()->all();

        return view('admin.communities', [
            'communities' => $ordered,
            'endpoints' => [
                'activate' => route('admin.communities.activate', ['community' => '__ID__']),
                'deactivate' => route('admin.communities.deactivate', ['community' => '__ID__']),
            ],
        ]);
    }

    private function newestActivity(?CarbonImmutable $current, mixed $candidate): ?CarbonImmutable
    {
        $instant = $this->toImmutable($candidate);

        if ($instant === null) {
            return $current;
        }

        if ($current === null || $instant->greaterThan($current)) {
            return $instant;
        }

        return $current;
    }

    private function toImmutable(mixed $value): ?CarbonImmutable
    {
        if ($value === null) {
            return null;
        }

        return CarbonImmutable::parse((string) $value);
    }

    /** Order two instants most recent first; rows without an instant go last. */
    private function recentFirst(?CarbonImmutable $a, ?CarbonImmutable $b): int
    {
        if ($a === null && $b === null) {
            return 0;
        }

        if ($a === null) {
            return 1;
        }

        if ($b === null) {
            return -1;
        }

        return $b->getTimestamp() <=> $a->getTimestamp();
    }

    private function formatDate(?CarbonImmutable $date): string
    {
        if ($date === null) {
            return '-';
        }

        $local = CarbonImmutable::parse((string) $date)->timezone('Asia/Jakarta');
        $local->locale('id');

        return $local->translatedFormat('d M Y');
    }
}
