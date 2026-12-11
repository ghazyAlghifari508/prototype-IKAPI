<?php

namespace App\Http\Controllers\Content;

use App\Http\Controllers\Controller;
use App\Models\NewsArticle;
use App\Support\Fixtures;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

/**
 * Public agenda list and detail. `{event}` must be one of the prototype ids; anything else is a 404
 * instead of the prototype fallback to ev-1. Owners: Lydia (management), Aprila (public display).
 *
 * The agenda page keeps the prototype events fixture (events are not migrated to MySQL yet), but its
 * news/blog section now reads published `news_articles` rows; the fixture remains only for events.
 */
class AgendaController extends Controller
{
    /** Cover used by the article cards when a news article has no stored cover path. */
    private const DEFAULT_ARTICLE_IMAGE = 'assets/ikapi/events/event-community.jpg';

    public function index(): View
    {
        $fixture = Fixtures::get('agenda');

        return view('buyer.agenda.index', [
            'agenda' => [
                'events' => $fixture['events'],
                'articles' => $this->publishedArticles(),
            ],
        ]);
    }

    /**
     * Published news articles keyed by slug, newest `published_at` first (cap 20), each shaped exactly
     * as the P6 agenda module reads it.
     *
     * @return array<string, array{title: string, category: string, date: string, author: string, image: string, paragraphs: list<string>}>
     */
    private function publishedArticles(): array
    {
        $articles = NewsArticle::query()
            ->published()
            ->with('author:id,name')
            ->orderByDesc('published_at')
            ->orderByDesc('id')
            ->limit(20)
            ->get();

        $shaped = [];

        foreach ($articles as $article) {
            $publishedAt = $article->published_at ?? $article->created_at;
            $date = '';

            if ($publishedAt !== null) {
                $local = CarbonImmutable::parse((string) $publishedAt)->timezone('Asia/Jakarta');
                $local->locale('id');
                $date = $local->translatedFormat('d F Y');
            }

            $cover = (string) ($article->cover_path ?? '');

            $shaped[(string) $article->slug] = [
                'title' => (string) $article->title,
                'category' => 'Berita',
                'date' => $date,
                'author' => (string) ($article->author->name ?? 'Redaksi IKAPI Jawa Barat'),
                'image' => $this->coverUrl($cover),
                'paragraphs' => $this->paragraphs((string) $article->body),
            ];
        }

        return $shaped;
    }

    /**
     * Resolve a public URL for a stored cover path. Administrator uploads store covers on the public
     * disk (`news/<file>`), served through `/storage`; legacy seeded paths are prototype assets.
     */
    private function coverUrl(string $cover): string
    {
        if ($cover === '') {
            return asset(self::DEFAULT_ARTICLE_IMAGE);
        }

        if (str_starts_with($cover, 'news/')) {
            return Storage::disk('public')->url($cover);
        }

        return asset('assets/ikapi/'.$cover);
    }

    /**
     * Split the article body on blank lines, trimming each part and dropping the empties.
     *
     * @return list<string>
     */
    private function paragraphs(string $body): array
    {
        $parts = preg_split('/\R\s*\R/', $body) ?: [];

        $paragraphs = [];

        foreach ($parts as $part) {
            $trimmed = trim($part);

            if ($trimmed !== '') {
                $paragraphs[] = $trimmed;
            }
        }

        return $paragraphs;
    }

    public function show(Request $request, string $event): View
    {
        $events = Fixtures::get('agenda-detail')['events'];

        abort_unless(isset($events[$event]), 404);

        return view('buyer.agenda.show', [
            'event' => $events[$event],
            'eventId' => $event,
            'events' => $events,
            'agenda' => Fixtures::get('agenda'),
        ]);
    }
}
