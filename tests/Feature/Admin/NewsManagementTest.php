<?php

use App\Enums\ContentStatus;
use App\Models\AdminAuditLog;
use App\Models\NewsArticle;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->admin = User::factory()->admin()->create(['name' => 'Admin Redaksi']);
});

/**
 * Valid create payload (title 5..200, body at least 40 characters).
 *
 * @param  array<string, mixed>  $overrides
 * @return array<string, mixed>
 */
function newsManagementPayload(array $overrides = []): array
{
    return array_merge([
        'title' => 'Berita Uji Coba Literasi',
        'excerpt' => 'Ringkasan berita uji coba.',
        'body' => 'Paragraf pertama berita uji coba yang cukup panjang untuk lolos validasi server.',
    ], $overrides);
}

it('lists articles newest first with counts and endpoints for the news module', function () {
    $published = NewsArticle::factory()->create([
        'title' => 'Penerbit Daerah Naik Kelas',
        'slug' => 'penerbit-daerah-naik-kelas',
        'status' => ContentStatus::Published,
        'published_at' => now()->subDay(),
        'cover_path' => 'events/article-digital-classic.jpg',
        'author_user_id' => $this->admin->id,
        'created_at' => now()->subDays(3),
    ]);

    $draft = NewsArticle::factory()->draft()->create([
        'title' => 'Draft Belum Terbit',
        'slug' => 'draft-belum-terbit',
        'cover_path' => null,
        'author_user_id' => null,
        'created_at' => now()->subHour(),
    ]);

    $this->actingAs($this->admin)
        ->get(route('admin.news'))
        ->assertOk()
        ->assertViewIs('admin.news')
        ->assertSee('Kelola Berita')
        ->assertSee('Draft Belum Terbit')
        /* The page contract the module reads: window.IKAPI_P9 selects it, IKAPI_P9_DATA feeds it. */
        ->assertSee('window.IKAPI_P9 = { page: ', false)
        ->assertSee('window.IKAPI_P9_DATA = {', false)
        ->assertViewHas('portal', function (array $portal) use ($published, $draft): bool {
            $rows = $portal['articles'];

            expect($portal['serverBacked'])->toBeTrue()
                ->and($portal['counts'])->toBe(['draft' => 1, 'published' => 1, 'all' => 2])
                ->and($rows)->toHaveCount(2)
                ->and($rows[0]['id'])->toBe($draft->id)
                ->and($rows[0]['title'])->toBe('Draft Belum Terbit')
                ->and($rows[0]['slug'])->toBe('draft-belum-terbit')
                ->and($rows[0]['status'])->toBe('draft')
                ->and($rows[0]['statusLabel'])->toBe('Draft')
                ->and($rows[0]['author'])->toBe('Redaksi')
                ->and($rows[0]['publishedAt'])->toBeNull()
                ->and($rows[0]['cover'])->toBe('')
                ->and($rows[0]['coverUrl'])->toBe('')
                ->and($rows[0]['dateText'])->toMatch('/^\d{2} \p{L}{3} \d{4}, \d{2}:\d{2} WIB$/u')
                ->and($rows[1]['id'])->toBe($published->id)
                ->and($rows[1]['status'])->toBe('published')
                ->and($rows[1]['statusLabel'])->toBe('Terbit')
                ->and($rows[1]['author'])->toBe('Admin Redaksi')
                ->and($rows[1]['publishedAt'])->not->toBeNull()
                ->and($rows[1]['cover'])->toBe('events/article-digital-classic.jpg')
                ->and($rows[1]['coverUrl'])->toBe(asset('assets/ikapi/events/article-digital-classic.jpg'))
                ->and($portal['endpoints'])->toHaveKeys(['store', 'update', 'publish', 'unpublish', 'destroy', 'preview'])
                ->and($portal['endpoints']['update'])->toContain('__ID__')
                ->and($portal['endpoints']['store'])->toBe(route('admin.news.store'));

            return true;
        });
});

it('renders an empty article list instead of demo rows', function () {
    $this->actingAs($this->admin)
        ->get(route('admin.news'))
        ->assertOk()
        ->assertViewHas('portal', fn (array $portal): bool => $portal['articles'] === []
            && $portal['counts'] === ['draft' => 0, 'published' => 0, 'all' => 0]);
});

it('creates a draft article with a unique slug and records the decision', function () {
    NewsArticle::factory()->create([
        'title' => 'Berita Uji Coba Literasi',
        'slug' => 'berita-uji-coba-literasi',
    ]);

    $this->actingAs($this->admin)
        ->postJson(route('admin.news.store'), newsManagementPayload())
        ->assertCreated()
        ->assertJsonPath('ok', true)
        ->assertJsonPath('data.article.status', 'draft')
        ->assertJsonPath('data.article.statusLabel', 'Draft')
        ->assertJsonPath('data.article.slug', 'berita-uji-coba-literasi-2')
        ->assertJsonPath('data.article.publishedAt', null)
        ->assertJsonPath('data.article.author', 'Admin Redaksi')
        ->assertJsonPath('data.article.excerpt', 'Ringkasan berita uji coba.');

    $article = NewsArticle::query()->where('slug', 'berita-uji-coba-literasi-2')->firstOrFail();

    expect($article->status)->toBe(ContentStatus::Draft)
        ->and($article->published_at)->toBeNull()
        ->and($article->cover_path)->toBeNull()
        ->and($article->author_user_id)->toBe($this->admin->id)
        ->and(AdminAuditLog::query()
            ->where('action', 'news.created')
            ->where('target_type', 'news_article')
            ->where('target_id', $article->id)
            ->exists())->toBeTrue();
});

it('rejects an article payload that breaks the field rules', function () {
    $this->actingAs($this->admin)
        ->postJson(route('admin.news.store'), ['title' => 'abc', 'body' => 'terlalu pendek'])
        ->assertStatus(422)
        ->assertJsonValidationErrors(['title', 'body']);

    expect(NewsArticle::query()->count())->toBe(0);

    $this->actingAs($this->admin)
        ->post(route('admin.news.store'), newsManagementPayload([
            'cover' => UploadedFile::fake()->create('dokumen.pdf', 20, 'application/pdf'),
        ]), ['Accept' => 'application/json'])
        ->assertStatus(422)
        ->assertJsonValidationErrors('cover');
});

it('updates an article, rebuilds the slug and ignores injected status fields', function () {
    $article = NewsArticle::factory()->draft()->create([
        'title' => 'Judul Awal Berita',
        'slug' => 'judul-awal-berita',
        'author_user_id' => $this->admin->id,
    ]);

    $this->actingAs($this->admin)
        ->putJson(route('admin.news.update', $article), [
            'title' => 'Judul Baru Berita Literasi',
            'body' => 'Isi berita yang sudah diperbarui dan cukup panjang untuk lolos validasi server.',
            'status' => 'published',
            'published_at' => '2020-01-01 00:00:00',
        ])
        ->assertOk()
        ->assertJsonPath('data.article.slug', 'judul-baru-berita-literasi')
        ->assertJsonPath('data.article.status', 'draft')
        ->assertJsonPath('data.article.publishedAt', null);

    $fresh = $article->refresh();

    expect($fresh->title)->toBe('Judul Baru Berita Literasi')
        ->and($fresh->slug)->toBe('judul-baru-berita-literasi')
        ->and($fresh->body)->toBe('Isi berita yang sudah diperbarui dan cukup panjang untuk lolos validasi server.')
        ->and($fresh->status)->toBe(ContentStatus::Draft)
        ->and($fresh->published_at)->toBeNull()
        ->and(AdminAuditLog::query()
            ->where('action', 'news.updated')
            ->where('target_id', $article->id)
            ->exists())->toBeTrue();
});

it('keeps the slug stable when the new title is already taken', function () {
    NewsArticle::factory()->create([
        'title' => 'Berita Seputar Literasi Sunda',
        'slug' => 'berita-seputar-literasi-sunda',
    ]);

    $article = NewsArticle::factory()->draft()->create([
        'title' => 'Judul Awal Berita',
        'slug' => 'judul-awal-berita',
    ]);

    $this->actingAs($this->admin)
        ->putJson(route('admin.news.update', $article), ['title' => 'Berita Seputar Literasi Sunda'])
        ->assertOk()
        ->assertJsonPath('data.article.title', 'Berita Seputar Literasi Sunda')
        ->assertJsonPath('data.article.slug', 'judul-awal-berita');
});

it('publishes and unpublishes an article and refuses the invalid transitions', function () {
    $article = NewsArticle::factory()->draft()->create([
        'title' => 'Berita Siap Terbit',
        'slug' => 'berita-siap-terbit',
    ]);

    $this->actingAs($this->admin)
        ->postJson(route('admin.news.publish', $article))
        ->assertOk()
        ->assertJsonPath('data.article.status', 'published')
        ->assertJsonPath('data.article.statusLabel', 'Terbit');

    $fresh = $article->refresh();

    expect($fresh->published_at)->not->toBeNull()
        ->and(AdminAuditLog::query()
            ->where('action', 'news.published')
            ->where('target_id', $fresh->id)
            ->exists())->toBeTrue();

    $this->actingAs($this->admin)
        ->postJson(route('admin.news.publish', $fresh))
        ->assertStatus(409)
        ->assertJsonPath('code', 'invalid_state');

    $this->actingAs($this->admin)
        ->postJson(route('admin.news.unpublish', $fresh))
        ->assertOk()
        ->assertJsonPath('data.article.status', 'draft')
        ->assertJsonPath('data.article.publishedAt', null);

    expect($fresh->refresh()->published_at)->toBeNull()
        ->and(AdminAuditLog::query()
            ->where('action', 'news.unpublished')
            ->where('target_id', $fresh->id)
            ->exists())->toBeTrue();

    $this->actingAs($this->admin)
        ->postJson(route('admin.news.unpublish', $fresh))
        ->assertStatus(409)
        ->assertJsonPath('code', 'invalid_state');
});

it('refuses deleting a published article but deletes a draft permanently', function () {
    $published = NewsArticle::factory()->create([
        'title' => 'Berita Live Tidak Boleh Hilang',
        'slug' => 'berita-live-tidak-boleh-hilang',
    ]);
    $draft = NewsArticle::factory()->draft()->create([
        'title' => 'Draft Boleh Dihapus',
        'slug' => 'draft-boleh-dihapus',
    ]);

    $this->actingAs($this->admin)
        ->deleteJson(route('admin.news.destroy', $published))
        ->assertStatus(409)
        ->assertJsonPath('code', 'invalid_state');

    expect(NewsArticle::query()->whereKey($published->id)->exists())->toBeTrue()
        ->and(AdminAuditLog::query()->where('action', 'news.deleted')->exists())->toBeFalse();

    $this->actingAs($this->admin)
        ->deleteJson(route('admin.news.destroy', $draft))
        ->assertOk()
        ->assertJsonPath('ok', true);

    expect(NewsArticle::query()->whereKey($draft->id)->exists())->toBeFalse()
        ->and(AdminAuditLog::query()
            ->where('action', 'news.deleted')
            ->where('target_id', $draft->id)
            ->exists())->toBeTrue();
});

it('stores an uploaded cover on the public disk and replaces it on update', function () {
    Storage::fake('public');

    $created = $this->actingAs($this->admin)
        ->post(route('admin.news.store'), newsManagementPayload([
            'cover' => UploadedFile::fake()->image('sampul-berita.jpg', 800, 450),
        ]), ['Accept' => 'application/json'])
        ->assertCreated()
        ->assertJsonPath('ok', true);

    $article = NewsArticle::query()->latest('id')->firstOrFail();
    $path = (string) $article->cover_path;

    expect($path)->toStartWith('news/')
        ->and(Storage::disk('public')->exists($path))->toBeTrue()
        ->and($created->json('data.article.cover'))->toBe($path)
        ->and($created->json('data.article.coverUrl'))->toBe(Storage::disk('public')->url($path));

    /* The module client updates through POST + `_method` spoofing, so the same path is exercised here. */
    $updated = $this->actingAs($this->admin)
        ->post(route('admin.news.update', $article), [
            '_method' => 'PUT',
            'cover' => UploadedFile::fake()->image('sampul-baru.png', 400, 300),
        ], ['Accept' => 'application/json'])
        ->assertOk();

    $replaced = (string) $article->refresh()->cover_path;

    expect($replaced)->toStartWith('news/')
        ->and($replaced)->not->toBe($path)
        ->and(Storage::disk('public')->exists($replaced))->toBeTrue()
        ->and($updated->json('data.article.cover'))->toBe($replaced)
        ->and(AdminAuditLog::query()->where('action', 'news.updated')->where('target_id', $article->id)->exists())->toBeTrue();
});

it('renders the preview page for a draft article with public typography', function () {
    $article = NewsArticle::factory()->draft()->create([
        'title' => 'Draft Pratinjau Berita',
        'slug' => 'draft-pratinjau-berita',
        'excerpt' => 'Ringkasan pratinjau berita.',
        'body' => "Paragraf satu pratinjau berita.\n\nParagraf dua pratinjau berita.",
        'cover_path' => 'events/article-school-literacy.jpg',
        'author_user_id' => $this->admin->id,
    ]);

    $this->actingAs($this->admin)
        ->get(route('admin.news.preview', $article))
        ->assertOk()
        ->assertViewIs('admin.news-preview')
        ->assertSee('Draft Pratinjau Berita')
        ->assertSee('Ringkasan pratinjau berita.')
        ->assertSee('Paragraf satu pratinjau berita.')
        ->assertSee('Paragraf dua pratinjau berita.')
        ->assertSee('Admin Redaksi')
        ->assertSee('Kembali')
        ->assertViewHas('preview', fn (array $preview): bool => $preview['backUrl'] === route('admin.news')
            && $preview['isPublished'] === false
            && $preview['paragraphs'] === ['Paragraf satu pratinjau berita.', 'Paragraf dua pratinjau berita.']
            && $preview['coverUrl'] === asset('assets/ikapi/events/article-school-literacy.jpg'));
});

it('denies guests and non-administrators on every news endpoint', function () {
    $article = NewsArticle::factory()->draft()->create([
        'title' => 'Berita Terkunci',
        'slug' => 'berita-terkunci',
    ]);

    $this->get(route('admin.news'))->assertRedirect(route('login'));
    $this->get(route('admin.news.preview', $article))->assertRedirect(route('login'));

    $buyer = User::factory()->buyer()->create();

    $this->actingAs($buyer)->get(route('admin.news'))->assertForbidden();
    $this->actingAs($buyer)->get(route('admin.news.preview', $article))->assertForbidden();
    $this->actingAs($buyer)->postJson(route('admin.news.store'), newsManagementPayload())->assertForbidden();
    $this->actingAs($buyer)->putJson(route('admin.news.update', $article), ['title' => 'Judul Selundupan'])->assertForbidden();
    $this->actingAs($buyer)->postJson(route('admin.news.publish', $article))->assertForbidden();
    $this->actingAs($buyer)->postJson(route('admin.news.unpublish', $article))->assertForbidden();
    $this->actingAs($buyer)->deleteJson(route('admin.news.destroy', $article))->assertForbidden();

    expect($article->refresh()->title)->toBe('Berita Terkunci')
        ->and(AdminAuditLog::query()->count())->toBe(0);
});
