<?php

namespace App\Http\Controllers\Community;

use App\Enums\AccountStatus;
use App\Http\Controllers\Controller;
use App\Models\Community;
use App\Models\CommunityReply;
use App\Models\CommunityTopic;
use App\Models\User;
use App\Support\Fixtures;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;

/**
 * P07 - Community Literasi public reads: directory, profile, discussion room, topic and the reply-to-comment page.
 *
 * Every row comes from MySQL (communities, community_topics, community_replies). Only published topics and
 * replies are public; an unknown or inactive community, a topic of another community and a reply of another
 * topic are 404 instead of silently rendering the first row. The views stay as they are and add
 * `window.IKAPI_P7_DATA` with the field names the ported module already renders, so the frontend reads the
 * server rows instead of the demo localStorage stores.
 */
class CommunityController extends Controller
{
    /** Cover used when a community has no uploaded photo. */
    private const DEFAULT_PHOTO = '/assets/ikapi/events/event-community.jpg';

    /** The profile page previews only the latest discussions. */
    private const PROFILE_TOPIC_LIMIT = 5;

    public function index(): View
    {
        $stats = $this->activityStats();

        $ranked = [];
        foreach (Community::query()->active()->get() as $community) {
            $ranked[] = [
                'community' => $community,
                'activity' => (string) ($stats[$community->id]['lastActivityAt'] ?? ''),
                'created' => (string) $community->created_at,
            ];
        }

        /* Newest activity first; a community without published discussion ranks after the active ones. */
        usort($ranked, static fn (array $a, array $b): int => [$b['activity'], $b['created']] <=> [$a['activity'], $a['created']]);

        $communities = [];
        foreach ($ranked as $entry) {
            $communities[] = $this->communityPayload($entry['community'], $stats);
        }

        return view('buyer.community.index', [
            'portal' => $this->portal('directory', $communities),
        ]);
    }

    public function show(string $community): View
    {
        $row = $this->resolveCommunity($community);
        $stats = $this->activityStats($row->id);
        $topics = $this->publishedTopics($row, self::PROFILE_TOPIC_LIMIT);

        return view('buyer.community.show', [
            'communityId' => $row->slug,
            'topicCount' => $stats[$row->id]['topicCount'] ?? 0,
            'portal' => $this->portal(
                'profile',
                [$this->communityPayload($row, $stats)],
                $this->topicsPayload($topics->all(), (string) $row->slug),
            ),
        ]);
    }

    public function discussion(string $community): View
    {
        $row = $this->resolveCommunity($community);
        $stats = $this->activityStats($row->id);

        return view('buyer.community.discussion', [
            'communityId' => $row->slug,
            'portal' => $this->portal(
                'room',
                [$this->communityPayload($row, $stats)],
                $this->topicsPayload($this->publishedTopics($row)->all(), (string) $row->slug),
            ),
        ]);
    }

    /**
     * One topic inside one community. A topic reference that exists in another community is a 404 on purpose:
     * the page would otherwise open under the wrong heading.
     */
    public function topic(string $community, string $topic): View
    {
        $row = $this->resolveCommunity($community);
        $topicRow = $this->resolveTopic($row, $topic);
        $stats = $this->activityStats($row->id);

        return view('buyer.community.topic', [
            'communityId' => $row->slug,
            'topicId' => $topicRow->reference,
            'portal' => $this->portal(
                'topic',
                [$this->communityPayload($row, $stats)],
                $this->topicsPayload([$topicRow], (string) $row->slug),
                $this->repliesPayload($this->publishedReplies($topicRow), (string) $row->slug, (string) $topicRow->reference),
            ),
        ]);
    }

    /**
     * Reply-to-comment page. The target reply must be published and belong to the topic in the URL, otherwise
     * 404. `reply` is optional because the same page also serves the "target comment is gone" state.
     */
    public function reply(string $community, string $topic, ?string $reply = null): View
    {
        $row = $this->resolveCommunity($community);
        $topicRow = $this->resolveTopic($row, $topic);
        $stats = $this->activityStats($row->id);

        if ($reply !== null) {
            /* A reply of another topic, or a hidden/removed one, is a 404: the URL points at the wrong thread. */
            $topicRow->replies()->published()->where('reference', $reply)->firstOrFail();
        }

        return view('buyer.community.reply', [
            'communityId' => $row->slug,
            'topicId' => $topicRow->reference,
            'replyId' => $reply,
            'portal' => $this->portal(
                'reply',
                [$this->communityPayload($row, $stats)],
                $this->topicsPayload([$topicRow], (string) $row->slug),
                $this->repliesPayload($this->publishedReplies($topicRow), (string) $row->slug, (string) $topicRow->reference),
            ),
        ]);
    }

    private function resolveCommunity(string $slug): Community
    {
        return Community::query()->active()->where('slug', $slug)->firstOrFail();
    }

    /**
     * The published topic of the URL, carrying its published reply count like the topic lists do.
     */
    private function resolveTopic(Community $community, string $reference): CommunityTopic
    {
        return $community->topics()
            ->published()
            ->withCount(['replies as reply_count' => static fn ($reply) => $reply->published()])
            ->where('reference', $reference)
            ->firstOrFail();
    }

    /**
     * Published topics of one community, newest first, each carrying its published reply count.
     *
     * @return Collection<int, CommunityTopic>
     */
    private function publishedTopics(Community $community, int $limit = 0): Collection
    {
        $query = $community->topics()
            ->published()
            ->withCount(['replies as reply_count' => static fn ($reply) => $reply->published()])
            ->orderByDesc('created_at')
            ->orderByDesc('id');

        if ($limit > 0) {
            $query->limit($limit);
        }

        return $query->get();
    }

    /**
     * Published replies of one topic, oldest first: the order the thread renders in.
     *
     * @return Collection<int, CommunityReply>
     */
    private function publishedReplies(CommunityTopic $topic): Collection
    {
        return $topic->replies()->published()->orderBy('created_at')->orderBy('id')->get();
    }

    /**
     * Published topic/reply counts and the newest activity stamp per community (published rows only).
     *
     * @return array<int, array{topicCount: int, replyCount: int, lastActivityAt: ?string}>
     */
    private function activityStats(?int $communityId = null): array
    {
        $rows = DB::table('community_topics as topics')
            ->leftJoin('community_replies as replies', function ($join): void {
                $join->on('replies.topic_id', '=', 'topics.id')
                    ->where('replies.status', CommunityReply::STATUS_PUBLISHED);
            })
            ->where('topics.status', CommunityTopic::STATUS_PUBLISHED)
            ->when($communityId !== null, static fn ($query) => $query->where('topics.community_id', $communityId))
            ->groupBy('topics.community_id')
            ->selectRaw('topics.community_id as community_id')
            ->selectRaw('count(distinct topics.id) as topic_count')
            ->selectRaw('count(replies.id) as reply_count')
            ->selectRaw('max(coalesce(replies.created_at, topics.created_at)) as last_activity')
            ->get();

        $stats = [];
        foreach ($rows as $row) {
            $stats[(int) $row->community_id] = [
                'topicCount' => (int) $row->topic_count,
                'replyCount' => (int) $row->reply_count,
                'lastActivityAt' => $row->last_activity === null ? null : (string) $row->last_activity,
            ];
        }

        return $stats;
    }

    /**
     * Newest published activity of every given topic, keyed by topic id (used for "Aktivitas Terakhir").
     *
     * @param  array<int, int>  $topicIds
     * @return array<int, string>
     */
    private function lastActivityByTopic(array $topicIds): array
    {
        if ($topicIds === []) {
            return [];
        }

        $rows = CommunityReply::query()
            ->published()
            ->whereIn('topic_id', $topicIds)
            ->groupBy('topic_id')
            ->selectRaw('topic_id')
            ->selectRaw('max(created_at) as last_activity')
            ->get();

        $out = [];
        foreach ($rows as $row) {
            $out[(int) $row->topic_id] = (string) $row->getAttribute('last_activity');
        }

        return $out;
    }

    /**
     * @param  array<int, array<string, mixed>>  $communities
     * @param  array<int, array<string, mixed>>  $topics
     * @param  array<int, array<string, mixed>>  $replies
     * @return array<string, mixed>
     */
    private function portal(string $page, array $communities, array $topics = [], array $replies = []): array
    {
        $candidate = auth()->user();
        $account = $candidate instanceof User && $candidate->status === AccountStatus::Active ? $candidate : null;

        return [
            'page' => $page,
            'authenticated' => $account !== null,
            'user' => $account === null
                ? null
                : ['id' => (int) $account->id, 'name' => (string) $account->name],
            'loginUrl' => Route::has('login') ? route('login') : null,
            'endpoints' => $this->endpoints(),
            'communities' => $communities,
            'topics' => $topics,
            'replies' => $replies,
        ];
    }

    /**
     * Write endpoints as templates; the module substitutes __community__ / __topic__ / __reply__.
     *
     * @return array<string, string>
     */
    private function endpoints(): array
    {
        return [
            'topicStore' => route('community.topics.store', ['community' => '__community__']),
            'replyStore' => route('community.replies.store', ['community' => '__community__', 'topic' => '__topic__']),
            'topicReport' => route('community.topics.report', ['community' => '__community__', 'topic' => '__topic__']),
            'replyReport' => route('community.replies.report', ['community' => '__community__', 'topic' => '__topic__', 'reply' => '__reply__']),
        ];
    }

    /**
     * @param  array<int, array{topicCount: int, replyCount: int, lastActivityAt: ?string}>  $stats
     * @return array<string, mixed>
     */
    private function communityPayload(Community $community, array $stats): array
    {
        $stat = $stats[$community->id] ?? ['topicCount' => 0, 'replyCount' => 0, 'lastActivityAt' => null];
        [$activityAt] = $this->stamp($stat['lastActivityAt']);

        return [
            'id' => (string) $community->slug,
            'name' => (string) $community->name,
            'focus' => (string) ($community->focus ?? ''),
            'focusLabel' => (string) ($community->focus_label ?? $community->focus ?? ''),
            'location' => (string) ($community->location ?? ''),
            'shortDesc' => (string) ($community->summary ?? ''),
            'fullDesc' => (string) ($community->description ?? ''),
            'photo' => $community->photo_path === null || $community->photo_path === ''
                ? self::DEFAULT_PHOTO
                : (string) $community->photo_path,
            'photoAlt' => 'Foto kegiatan '.$community->name,
            'focusPoints' => $this->focusPoints((string) $community->slug),
            'status' => (string) $community->status,
            'topicCount' => (int) $stat['topicCount'],
            'replyCount' => (int) $stat['replyCount'],
            'lastActivityAt' => $activityAt,
        ];
    }

    /**
     * @param  array<int, CommunityTopic>  $topics
     * @return array<int, array<string, mixed>>
     */
    private function topicsPayload(array $topics, string $community): array
    {
        $ids = array_map(static fn (CommunityTopic $topic): int => (int) $topic->id, $topics);
        $lastActivity = $this->lastActivityByTopic($ids);

        $out = [];
        foreach ($topics as $topic) {
            $out[] = $this->topicPayload($topic, $community, $lastActivity[$topic->id] ?? null);
        }

        return $out;
    }

    /**
     * @return array<string, mixed>
     */
    private function topicPayload(CommunityTopic $topic, string $community, ?string $lastActivityAt): array
    {
        [$createdAt, $dateText] = $this->stamp($topic->created_at);
        [$activityAt] = $this->stamp($lastActivityAt);

        return [
            'id' => (string) $topic->reference,
            'reference' => (string) $topic->reference,
            'communityId' => $community,
            'title' => (string) $topic->title,
            'body' => (string) $topic->body,
            'authorName' => $this->authorName($topic->author_name),
            'createdAt' => $createdAt,
            'dateText' => $dateText,
            'replyCount' => (int) $topic->getAttribute('reply_count'),
            'lastActivityAt' => $activityAt,
        ];
    }

    /**
     * The reply graph of one topic. A published reply whose parent is not public keeps no parent reference, so
     * the module never paints a "Membalas" label for a hidden comment.
     *
     * @param  Collection<int, CommunityReply>  $replies
     * @return array<int, array<string, mixed>>
     */
    private function repliesPayload(Collection $replies, string $community, string $topic): array
    {
        $referenceById = [];
        foreach ($replies as $reply) {
            $referenceById[$reply->id] = (string) $reply->reference;
        }

        $out = [];
        foreach ($replies as $reply) {
            [$createdAt, $dateText] = $this->stamp($reply->created_at);

            $out[] = [
                'reference' => (string) $reply->reference,
                'body' => (string) $reply->body,
                'authorName' => $this->authorName($reply->author_name),
                'createdAt' => $createdAt,
                'dateText' => $dateText,
                'parentReference' => $reply->parent_id === null ? null : ($referenceById[$reply->parent_id] ?? null),
                'communityId' => $community,
                'topicId' => $topic,
            ];
        }

        return $out;
    }

    /**
     * Asia/Jakarta stamp: ISO for sorting and relative text, plus the label the module prints.
     *
     * @return array{0: ?string, 1: string}
     */
    private function stamp(mixed $value): array
    {
        if ($value === null || $value === '') {
            return [null, ''];
        }

        $local = CarbonImmutable::parse((string) $value)->timezone('Asia/Jakarta');
        $local->locale('id');

        return [$local->toIso8601String(), $local->translatedFormat('d M Y, H:i').' WIB'];
    }

    private function authorName(?string $name): string
    {
        $trimmed = $name === null ? '' : trim($name);

        return $trimmed === '' ? 'Anggota komunitas' : $trimmed;
    }

    /**
     * Curated "Fokus dan Aktivitas" bullets of a community. They are presentation content with no column of
     * their own, so they are read from the same fixture the community rows were seeded from, keyed by slug.
     *
     * @return array<int, string>
     */
    private function focusPoints(string $slug): array
    {
        foreach (Fixtures::get('community-seed')['communities'] ?? [] as $row) {
            if (! is_array($row) || ($row['id'] ?? null) !== $slug) {
                continue;
            }

            $points = $row['focusPoints'] ?? [];

            return is_array($points)
                ? array_values(array_filter($points, static fn ($point): bool => is_string($point) && $point !== ''))
                : [];
        }

        return [];
    }
}
