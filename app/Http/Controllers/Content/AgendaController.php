<?php

namespace App\Http\Controllers\Content;

use App\Http\Controllers\Controller;
use App\Models\Event;
use App\Models\NewsArticle;
use App\Models\User;
use Carbon\Carbon;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\Storage;

/**
 * Public agenda list and detail, backed by published `events` and `news_articles` rows.
 * `{event}` is the event slug; drafts/archived/unknown slugs are a 404.
 *
 * Event display times are stored as Asia/Jakarta wall time, matching the seeded
 * canonical agenda (`EventSeeder`), so they are formatted without a timezone shift.
 */
class AgendaController extends Controller
{
    /** Cover used by the article cards when a news article has no stored cover path. */
    private const DEFAULT_ARTICLE_IMAGE = 'assets/ikapi/events/event-community.jpg';

    public function index(): View
    {
        return view('buyer.agenda.index', [
            'agenda' => [
                'events' => $this->publishedEvents(),
                'articles' => $this->publishedArticles(),
            ],
        ]);
    }

    public function show(string $event): View
    {
        $model = Event::query()
            ->published()
            ->with('creator:id,name')
            ->where('slug', $event)
            ->firstOrFail();

        $events = [];

        foreach ($this->publishedEventModels() as $published) {
            $events[(string) $published->slug] = $this->shapeEventDetail($published);
        }

        return view('buyer.agenda.show', [
            'event' => $this->shapeEventDetail($model),
            'eventId' => (string) $model->slug,
            'events' => $events,
            'agenda' => [
                'events' => $this->publishedEvents(),
                'articles' => $this->publishedArticles(),
            ],
        ]);
    }

    /**
     * Published events in start order, shaped for the agenda listing module and cards.
     *
     * @return list<array<string, mixed>>
     */
    private function publishedEvents(): array
    {
        return array_values($this->publishedEventModels()
            ->map(fn (Event $event): array => $this->shapeEventListItem($event))
            ->all());
    }

    /** @return Collection<int, Event> */
    private function publishedEventModels(): Collection
    {
        return Event::query()
            ->published()
            ->with('creator:id,name')
            ->orderBy('starts_at')
            ->orderBy('id')
            ->get();
    }

    /**
     * Listing shape consumed by `resources/js/ikapi/p6/agenda/index.js` (`eventsData`),
     * plus the fields the Blade cards render directly.
     *
     * @return array<string, mixed>
     */
    private function shapeEventListItem(Event $event): array
    {
        $details = is_array($event->details) ? $event->details : [];
        $start = $this->localStart($event);
        $end = $event->ends_at !== null ? Carbon::parse($event->ends_at) : $start->copy();
        $end->locale('id');

        $dates = [];
        for ($day = $start->copy()->startOfDay(); $day->lte($end->copy()->startOfDay()); $day = $day->addDay()) {
            $dates[] = $day->format('Y-m-d');
        }

        return [
            'id' => (string) $event->slug,
            'slug' => (string) $event->slug,
            'title' => (string) $event->title,
            'dates' => $dates,
            'displayDate' => $start->translatedFormat('d F Y'),
            'badge' => strtoupper($start->translatedFormat('d M')),
            'time' => $start->format('H:i')." \u{2013} ".$end->format('H:i').' WIB',
            'startIcs' => $start->format('Ymd\THis'),
            'endIcs' => $end->format('Ymd\THis'),
            'location' => (string) ($event->location ?? ''),
            'organizer' => $this->organizer($event, $details),
            'category' => (string) ($details['category'] ?? 'Agenda'),
            'image' => $this->coverUrl((string) ($event->cover_path ?? '')),
        ];
    }

    /**
     * Detail shape consumed by `resources/js/ikapi/p6/agenda/show.js` (`EVENTS[slug]`).
     *
     * @return array<string, mixed>
     */
    private function shapeEventDetail(Event $event): array
    {
        $details = is_array($event->details) ? $event->details : [];
        $start = $this->localStart($event);
        $end = $event->ends_at !== null ? Carbon::parse($event->ends_at) : $start->copy();
        $end->locale('id');

        $paragraphs = $this->paragraphs((string) ($event->body ?? ''));

        if ($paragraphs === [] && filled($event->description)) {
            $paragraphs = [(string) $event->description];
        }

        $fee = (int) $event->fee;

        return [
            'title' => (string) $event->title,
            'category' => (string) ($details['category'] ?? 'Agenda'),
            'format' => (string) ($details['format'] ?? $this->inferFormat((string) ($event->location ?? ''))),
            'dateText' => $start->translatedFormat('l, d F Y'),
            'dateIcs' => [
                $start->format('Ymd\THis'),
                $end->format('Ymd\THis'),
            ],
            'time' => $start->format('H:i').' - '.$end->format('H:i').' WIB',
            'location' => (string) ($event->location ?? ''),
            'organizer' => $this->organizer($event, $details),
            'fee' => $fee === 0 ? 'Gratis' : 'Rp '.number_format($fee, 0, ',', '.'),
            'cover' => $this->coverUrl((string) ($event->cover_path ?? '')),
            'description' => $paragraphs,
            'rundown' => array_values(is_array($details['rundown'] ?? null) ? $details['rundown'] : []),
            'speakers' => array_values(is_array($details['speakers'] ?? null) ? $details['speakers'] : []),
            'notes' => array_values(is_array($details['notes'] ?? null) ? $details['notes'] : []),
        ];
    }

    private function localStart(Event $event): Carbon
    {
        $start = Carbon::parse($event->starts_at);
        $start->locale('id');

        return $start;
    }

    /**
     * @param  array<string, mixed>  $details
     */
    private function organizer(Event $event, array $details): string
    {
        if (filled($details['organizer'] ?? null)) {
            return (string) $details['organizer'];
        }

        $creator = $event->creator;

        return $creator instanceof User && filled($creator->name)
            ? (string) $creator->name
            : 'IKAPI Jawa Barat';
    }

    private function inferFormat(string $location): string
    {
        return preg_match('/daring|zoom|online|hybrid/i', $location) === 1 ? 'Daring' : 'Tatap muka';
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
}
