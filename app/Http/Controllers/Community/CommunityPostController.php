<?php

namespace App\Http\Controllers\Community;

use App\Http\Controllers\Controller;
use App\Models\Community;
use App\Models\CommunityReply;
use App\Models\CommunityTopic;
use App\Models\ContentReport;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

/**
 * Buyer-facing community writes: start a topic, reply to a topic (or to a reply) and report content.
 *
 * Every write is scoped to the community in the URL (which must be active) and to the authenticated
 * active account; ids come from route bindings, never from the payload. Reports land in
 * `content_reports` with `target_type` topic|reply so the administrator queue (ADM-6) picks them up.
 */
class CommunityPostController extends Controller
{
    private const REASONS = ['spam', 'abuse', 'hate', 'privacy', 'other'];

    public function storeTopic(Request $request, Community $community): JsonResponse
    {
        $this->assertActive($community);

        $data = $request->validate([
            'title' => ['required', 'string', 'min:5', 'max:150'],
            'body' => ['required', 'string', 'min:10', 'max:5000'],
        ]);

        $user = $request->user();

        $topic = $community->topics()->create([
            'user_id' => $user?->id,
            'reference' => 'TPC-'.Str::upper(Str::random(8)),
            'title' => $data['title'],
            'body' => $data['body'],
            'author_name' => $user?->name,
            'status' => CommunityTopic::STATUS_PUBLISHED,
        ]);

        return response()->json([
            'ok' => true,
            'message' => 'Topik diskusi dibuat.',
            'data' => [
                'topic' => ['id' => $topic->id, 'reference' => $topic->reference, 'title' => $topic->title],
                'url' => route('community.topic', ['community' => $community->slug, 'topic' => $topic->reference]),
            ],
        ], 201);
    }

    public function storeReply(Request $request, Community $community, CommunityTopic $topic): JsonResponse
    {
        $this->assertActive($community);
        $this->assertTopic($community, $topic);

        $data = $request->validate([
            'body' => ['required', 'string', 'min:2', 'max:5000'],
            'parent' => ['nullable', 'string', 'max:50'],
        ]);

        $parent = null;

        if (isset($data['parent'])) {
            $parent = CommunityReply::query()
                ->where('topic_id', $topic->id)
                ->where('reference', $data['parent'])
                ->first();

            abort_if($parent === null, 422, 'Balasan induk tidak ditemukan pada topik ini.');
        }

        $user = $request->user();

        $reply = $topic->replies()->create([
            'parent_id' => $parent?->id,
            'user_id' => $user?->id,
            'reference' => 'RPL-'.Str::upper(Str::random(8)),
            'body' => $data['body'],
            'author_name' => $user?->name,
            'status' => CommunityReply::STATUS_PUBLISHED,
        ]);

        return response()->json([
            'ok' => true,
            'message' => 'Balasan dikirim.',
            'data' => ['reply' => ['id' => $reply->id, 'reference' => $reply->reference]],
        ], 201);
    }

    public function reportTopic(Request $request, Community $community, CommunityTopic $topic): JsonResponse
    {
        $this->assertActive($community);
        $this->assertTopic($community, $topic);

        return $this->recordReport($request, 'topic', $topic->id, $topic->title);
    }

    public function reportReply(Request $request, Community $community, CommunityTopic $topic, CommunityReply $reply): JsonResponse
    {
        $this->assertActive($community);
        $this->assertTopic($community, $topic);

        abort_unless($reply->topic_id === $topic->id, 404);

        return $this->recordReport($request, 'reply', $reply->id, Str::limit($reply->body, 80));
    }

    private function recordReport(Request $request, string $targetType, int $targetId, ?string $label): JsonResponse
    {
        $data = $request->validate([
            'reason' => ['required', 'string', 'in:'.implode(',', self::REASONS)],
            'details' => ['nullable', 'string', 'max:500'],
        ]);

        $report = ContentReport::query()->firstOrCreate(
            [
                'reporter_user_id' => $request->user()?->id,
                'target_type' => $targetType,
                'target_id' => $targetId,
            ],
            [
                'reason' => $data['reason'],
                'details' => $data['details'] ?? null,
                'status' => 'pending',
            ],
        );

        return response()->json([
            'ok' => true,
            'message' => $report->wasRecentlyCreated
                ? 'Laporan diterima dan akan ditinjau admin IKAPI.'
                : 'Laporan untuk konten ini sudah pernah kamu kirim.',
            'data' => ['report' => ['id' => $report->id, 'status' => 'pending', 'label' => $label]],
        ]);
    }

    private function assertActive(Community $community): void
    {
        abort_unless($community->status === Community::STATUS_ACTIVE, 404);
    }

    private function assertTopic(Community $community, CommunityTopic $topic): void
    {
        abort_unless($topic->community_id === $community->id, 404);
        abort_unless($topic->status === CommunityTopic::STATUS_PUBLISHED, 404);
    }
}
