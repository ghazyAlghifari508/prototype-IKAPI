<?php

use App\Models\Event;
use App\Models\NewsArticle;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;

uses(RefreshDatabase::class);

it('injects published news articles keyed by slug, newest published first', function () {
    NewsArticle::factory()->create([
        'slug' => 'berita-lama',
        'published_at' => CarbonImmutable::now('Asia/Jakarta')->subDays(10),
    ]);
    NewsArticle::factory()->create([
        'slug' => 'berita-baru',
        'published_at' => CarbonImmutable::now('Asia/Jakarta')->subDays(2),
    ]);

    $articles = $this->get('/agenda')->assertOk()->viewData('agenda')['articles'];

    expect($articles)->toHaveKeys(['berita-baru', 'berita-lama'])
        ->and(array_keys($articles))->toBe(['berita-baru', 'berita-lama']);
});

it('excludes draft and archived articles', function () {
    NewsArticle::factory()->create(['slug' => 'terbit']);
    NewsArticle::factory()->draft()->create(['slug' => 'draf']);
    NewsArticle::factory()->archived()->create(['slug' => 'arsip']);

    $articles = $this->get('/agenda')->assertOk()->viewData('agenda')['articles'];

    expect($articles)->toHaveKey('terbit')
        ->and($articles)->not->toHaveKey('draf')
        ->and($articles)->not->toHaveKey('arsip');
});

it('caps the article list at 20 entries', function () {
    NewsArticle::factory()->count(25)->sequence(fn ($sequence) => [
        'slug' => 'berita-'.str_pad((string) $sequence->index, 2, '0', STR_PAD_LEFT),
        'published_at' => CarbonImmutable::now('Asia/Jakarta')->subDays($sequence->index),
    ])->create();

    expect($this->get('/agenda')->assertOk()->viewData('agenda')['articles'])->toHaveCount(20);
});

it('shapes every entry the way the agenda module reads it', function () {
    NewsArticle::factory()->create([
        'slug' => 'bentuk-artikel',
        'title' => 'Judul Artikel',
        'cover_path' => 'events/article-digital-classic.jpg',
        'body' => "Satu.\n\nDua.",
    ]);

    $article = $this->get('/agenda')->assertOk()->viewData('agenda')['articles']['bentuk-artikel'];

    expect($article)->toBe([
        'title' => 'Judul Artikel',
        'category' => 'Berita',
        'date' => CarbonImmutable::parse(NewsArticle::query()->where('slug', 'bentuk-artikel')->value('published_at'))
            ->timezone('Asia/Jakarta')->locale('id')->translatedFormat('d F Y'),
        'author' => 'Redaksi IKAPI Jawa Barat',
        'image' => asset('assets/ikapi/events/article-digital-classic.jpg'),
        'paragraphs' => ['Satu.', 'Dua.'],
    ]);
});

it('uses the default cover when the article has no cover path', function () {
    NewsArticle::factory()->create(['slug' => 'tanpa-cover', 'cover_path' => null]);

    $articles = $this->get('/agenda')->assertOk()->viewData('agenda')['articles'];

    expect($articles['tanpa-cover']['image'])->toBe(asset('assets/ikapi/events/event-community.jpg'));
});

it('serves administrator-uploaded covers from the public storage disk', function () {
    NewsArticle::factory()->create(['slug' => 'unggahan', 'cover_path' => 'news/berita-unggahan.jpg']);

    $articles = $this->get('/agenda')->assertOk()->viewData('agenda')['articles'];

    expect($articles['unggahan']['image'])->toBe(Storage::disk('public')->url('news/berita-unggahan.jpg'));
});

it('splits the body on blank lines, trims each part and drops empties', function () {
    NewsArticle::factory()->create([
        'slug' => 'paragraf',
        'body' => "Paragraf satu.\n\n  Paragraf dua.  \n\n\n\nParagraf tiga.",
    ]);

    $articles = $this->get('/agenda')->assertOk()->viewData('agenda')['articles'];

    expect($articles['paragraf']['paragraphs'])
        ->toBe(['Paragraf satu.', 'Paragraf dua.', 'Paragraf tiga.']);
});

it('formats the date with an Indonesian month name in Asia/Jakarta', function () {
    NewsArticle::factory()->create([
        'slug' => 'tanggal',
        'published_at' => CarbonImmutable::create(2026, 12, 10, 9, 30, 'Asia/Jakarta'),
    ]);

    $articles = $this->get('/agenda')->assertOk()->viewData('agenda')['articles'];

    expect($articles['tanggal']['date'])->toBe('10 Desember 2026');
});

it('uses the author name when present and falls back to Redaksi otherwise', function () {
    $author = User::factory()->create(['name' => 'Ayi R. Kurnia']);

    NewsArticle::factory()->create(['slug' => 'dengan-penulis', 'author_user_id' => $author->id]);
    NewsArticle::factory()->create(['slug' => 'tanpa-penulis', 'author_user_id' => null]);

    $articles = $this->get('/agenda')->assertOk()->viewData('agenda')['articles'];

    expect($articles['dengan-penulis']['author'])->toBe('Ayi R. Kurnia')
        ->and($articles['tanpa-penulis']['author'])->toBe('Redaksi IKAPI Jawa Barat');
});

it('injects published events from the database shaped for the listing, excluding drafts', function () {
    Event::factory()->create([
        'slug' => 'agenda-uji',
        'title' => 'Agenda Uji',
        'starts_at' => '2026-11-18 10:00:00',
        'ends_at' => '2026-11-20 12:30:00',
        'location' => 'Graha IKAPI, Bandung',
        'fee' => 25000,
        'details' => ['category' => 'Lokakarya', 'organizer' => 'Panitia Uji'],
    ]);
    Event::factory()->draft()->create(['slug' => 'agenda-draf']);

    $events = $this->get('/agenda')->assertOk()->viewData('agenda')['events'];

    expect(array_column($events, 'id'))->toBe(['agenda-uji'])
        ->and($events[0]['dates'])->toBe(['2026-11-18', '2026-11-19', '2026-11-20'])
        ->and($events[0]['displayDate'])->toBe('18 November 2026')
        ->and($events[0]['badge'])->toBe('18 NOV')
        ->and($events[0]['category'])->toBe('Lokakarya')
        ->and($events[0]['organizer'])->toBe('Panitia Uji');
});

it('shows a published event detail by slug and 404s unknown or draft slugs', function () {
    Event::factory()->create([
        'slug' => 'agenda-detail-uji',
        'title' => 'Agenda Detail Uji',
        'starts_at' => '2026-11-22 13:30:00',
        'ends_at' => '2026-11-22 16:00:00',
        'location' => 'Aula Uji, Bandung',
        'fee' => 25000,
        'body' => "Paragraf satu.\n\nParagraf dua.",
        'details' => [
            'category' => 'Diskusi Publik',
            'format' => 'Tatap muka',
            'organizer' => 'Panitia Uji',
            'rundown' => [['13:30', 'Pembukaan']],
            'speakers' => [['Narasumber Uji', 'Pembicara']],
            'notes' => ['Bawa catatan.'],
        ],
    ]);
    Event::factory()->draft()->create(['slug' => 'agenda-detail-draf']);

    $response = $this->get('/agenda/agenda-detail-uji')->assertOk();
    $event = $response->viewData('events')['agenda-detail-uji'];

    expect($event['title'])->toBe('Agenda Detail Uji')
        ->and($event['dateText'])->toBe('Minggu, 22 November 2026')
        ->and($event['fee'])->toBe('Rp 25.000')
        ->and($event['description'])->toBe(['Paragraf satu.', 'Paragraf dua.'])
        ->and($event['rundown'])->toBe([['13:30', 'Pembukaan']])
        ->and($event['dateIcs'])->toBe(['20261122T133000', '20261122T160000']);

    $this->get('/agenda/tidak-ada')->assertNotFound();
    $this->get('/agenda/agenda-detail-draf')->assertNotFound();
});

it('renders the newest article card instead of the hardcoded prototype cards', function () {
    NewsArticle::factory()->create([
        'slug' => 'terbaru',
        'title' => 'Judul Terbaru Sekali',
        'published_at' => CarbonImmutable::now('Asia/Jakarta'),
    ]);
    NewsArticle::factory()->create([
        'slug' => 'lama',
        'title' => 'Judul Lama',
        'published_at' => CarbonImmutable::now('Asia/Jakarta')->subDays(30),
    ]);

    $this->get('/agenda')
        ->assertOk()
        ->assertSee('Judul Terbaru Sekali')
        ->assertSee("openArticleModal('terbaru')", false)
        ->assertDontSee("openArticleModal('art-1')", false);
});

it('shows the empty state and hides the grid when there are no articles', function () {
    $this->get('/agenda')
        ->assertOk()
        ->assertSee('id="articles-container" class="grid grid-cols-1 lg:grid-cols-12 gap-8 items-stretch hidden"', false)
        ->assertSee('id="articles-empty-state" class="flex ', false)
        ->assertDontSee("openArticleModal('art-1')", false);
});
