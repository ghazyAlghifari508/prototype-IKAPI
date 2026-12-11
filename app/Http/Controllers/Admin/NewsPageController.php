<?php

namespace App\Http\Controllers\Admin;

use App\Enums\ContentStatus;
use App\Http\Controllers\Controller;
use App\Models\NewsArticle;
use App\Models\User;
use App\Services\Admin\AdminAudit;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * Administrator news/blog management (Kelola Berita).
 *
 * OWNER: news-management task — implements listing, create, edit, publish/unpublish, delete and preview
 * over `news_articles` (title, slug, excerpt, body, cover_path, status draft|published, published_at).
 * Every decision records an `App\Services\Admin\AdminAudit` row.
 *
 * The listing is read once (cap 200) and filtered, searched and sorted client-side by
 * resources/js/ikapi/p9/news.js, so no page in this module hits the database twice.
 */
class NewsPageController extends Controller
{
    /** Hard cap on articles handed to the client module; the table is client-filtered. */
    private const LIST_LIMIT = 200;

    /** Covers are stored on the `public` disk below this prefix. */
    private const COVER_DIRECTORY = 'news';

    public function __construct(private readonly AdminAudit $audit) {}

    public function index(Request $request): View
    {
        $articles = NewsArticle::query()
            ->with('author:id,name')
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->limit(self::LIST_LIMIT)
            ->get();

        /* One grouped count instead of three: the tabs read all three figures at once. */
        $byStatus = NewsArticle::query()
            ->selectRaw('status, count(*) as aggregate')
            ->groupBy('status')
            ->pluck('aggregate', 'status');

        return view('admin.news', [
            'portal' => [
                'serverBacked' => true,
                'articles' => $articles->map(fn (NewsArticle $article): array => $this->article($article))->values()->all(),
                'counts' => [
                    'draft' => (int) ($byStatus[ContentStatus::Draft->value] ?? 0),
                    'published' => (int) ($byStatus[ContentStatus::Published->value] ?? 0),
                    'all' => (int) $byStatus->sum(),
                ],
                'endpoints' => $this->endpoints(),
            ],
        ]);
    }

    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'title' => ['required', 'string', 'min:5', 'max:200'],
            'excerpt' => ['nullable', 'string', 'max:500'],
            'body' => ['required', 'string', 'min:40'],
            'cover' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
        ]);

        $admin = $this->admin($request);
        $cover = $this->storeCover($request->file('cover'));

        $article = DB::transaction(function () use ($admin, $data, $cover): NewsArticle {
            $article = NewsArticle::query()->create([
                'title' => $data['title'],
                'slug' => $this->uniqueSlug($data['title']),
                'excerpt' => $data['excerpt'] ?? null,
                'body' => $data['body'],
                'cover_path' => $cover,
                'status' => ContentStatus::Draft,
                'author_user_id' => $admin->id,
                'published_at' => null,
            ]);

            $this->record($admin, 'news.created', $article);

            return $article;
        });

        return response()->json([
            'ok' => true,
            'message' => 'Berita "'.$article->title.'" dibuat sebagai draft.',
            'data' => ['article' => $this->article($article)],
        ], 201);
    }

    public function update(Request $request, NewsArticle $article): JsonResponse
    {
        $data = $request->validate([
            'title' => ['sometimes', 'required', 'string', 'min:5', 'max:200'],
            'excerpt' => ['nullable', 'string', 'max:500'],
            'body' => ['sometimes', 'required', 'string', 'min:40'],
            'cover' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
        ]);

        $admin = $this->admin($request);
        $cover = $this->storeCover($request->file('cover'));

        DB::transaction(function () use ($admin, $article, $data, $cover): void {
            $title = array_key_exists('title', $data) ? $data['title'] : $article->title;

            if (array_key_exists('title', $data) && $data['title'] !== $article->title) {
                /* Slug stays stable unless the new title yields a slug no other article uses. */
                $slug = $this->slugFor($data['title']);

                if ($slug !== null && $slug !== $article->slug) {
                    $article->slug = $slug;
                }
            }

            $article->title = $title;

            if (array_key_exists('excerpt', $data)) {
                $article->excerpt = $data['excerpt'];
            }

            if (array_key_exists('body', $data)) {
                $article->body = $data['body'];
            }

            if ($cover !== null) {
                $article->cover_path = $cover;
            }

            $article->save();

            $this->record($admin, 'news.updated', $article);
        });

        return response()->json([
            'ok' => true,
            'message' => 'Perubahan berita "'.$article->title.'" disimpan.',
            'data' => ['article' => $this->article($article)],
        ]);
    }

    public function publish(Request $request, NewsArticle $article): JsonResponse
    {
        if ($article->status !== ContentStatus::Draft) {
            return $this->invalidState('Artikel ini sudah terbit.');
        }

        $admin = $this->admin($request);

        DB::transaction(function () use ($admin, $article): void {
            $article->status = ContentStatus::Published;
            $article->published_at = now();
            $article->save();

            $this->record($admin, 'news.published', $article);
        });

        return response()->json([
            'ok' => true,
            'message' => 'Berita "'.$article->title.'" diterbitkan.',
            'data' => ['article' => $this->article($article)],
        ]);
    }

    public function unpublish(Request $request, NewsArticle $article): JsonResponse
    {
        if ($article->status !== ContentStatus::Published) {
            return $this->invalidState('Artikel ini belum terbit.');
        }

        $admin = $this->admin($request);

        DB::transaction(function () use ($admin, $article): void {
            $article->status = ContentStatus::Draft;
            $article->published_at = null;
            $article->save();

            $this->record($admin, 'news.unpublished', $article);
        });

        return response()->json([
            'ok' => true,
            'message' => 'Berita "'.$article->title.'" ditarik kembali menjadi draft.',
            'data' => ['article' => $this->article($article)],
        ]);
    }

    public function destroy(Request $request, NewsArticle $article): JsonResponse
    {
        if ($article->status === ContentStatus::Published) {
            return $this->invalidState('Artikel yang sudah terbit tidak dapat dihapus. Tarik kembali menjadi draft terlebih dahulu.');
        }

        $admin = $this->admin($request);
        $id = (int) $article->id;
        $title = (string) $article->title;

        DB::transaction(function () use ($admin, $article): void {
            $article->delete();

            $this->record($admin, 'news.deleted', $article);
        });

        return response()->json([
            'ok' => true,
            'message' => 'Berita "'.$title.'" dihapus permanen.',
            'data' => ['id' => $id],
        ]);
    }

    public function preview(Request $request, NewsArticle $article): View
    {
        $article->loadMissing('author:id,name');

        return view('admin.news-preview', [
            'preview' => [
                'id' => (int) $article->id,
                'title' => (string) $article->title,
                'excerpt' => (string) ($article->excerpt ?? ''),
                'paragraphs' => $this->paragraphs((string) $article->body),
                'coverUrl' => $this->coverUrl($article->cover_path),
                'author' => $this->authorName($article),
                'status' => $article->status->value,
                'dateText' => $this->dateText($article),
                'isPublished' => $article->status === ContentStatus::Published,
                'backUrl' => route('admin.news'),
            ],
        ]);
    }

    /**
     * Response for a transition that does not apply to the article's current status.
     */
    private function invalidState(string $message): JsonResponse
    {
        return response()->json([
            'ok' => false,
            'code' => 'invalid_state',
            'message' => $message,
        ], 409);
    }

    private function admin(Request $request): User
    {
        /** @var User $admin */
        $admin = $request->user();

        return $admin;
    }

    private function record(User $admin, string $action, NewsArticle $article): void
    {
        $this->audit->record($admin, $action, 'news_article', (int) $article->id, [
            'article_id' => (int) $article->id,
            'title' => (string) $article->title,
        ]);
    }

    /**
     * @return array<string, string>
     */
    private function endpoints(): array
    {
        return [
            'store' => route('admin.news.store'),
            'update' => route('admin.news.update', ['article' => '__ID__']),
            'publish' => route('admin.news.publish', ['article' => '__ID__']),
            'unpublish' => route('admin.news.unpublish', ['article' => '__ID__']),
            'destroy' => route('admin.news.destroy', ['article' => '__ID__']),
            'preview' => route('admin.news.preview', ['article' => '__ID__']),
        ];
    }

    /**
     * One article as the P9 news module reads it.
     *
     * @return array{
     *     id: int, title: string, slug: string, excerpt: string, body: string,
     *     cover: string, coverUrl: string, status: string, statusLabel: string,
     *     author: string, publishedAt: string|null, dateText: string, updatedAt: string|null
     * }
     */
    private function article(NewsArticle $article): array
    {
        $article->loadMissing('author:id,name');

        return [
            'id' => (int) $article->id,
            'title' => (string) $article->title,
            'slug' => (string) $article->slug,
            'excerpt' => (string) ($article->excerpt ?? ''),
            'body' => (string) $article->body,
            'cover' => (string) ($article->cover_path ?? ''),
            'coverUrl' => $this->coverUrl($article->cover_path),
            'status' => $article->status->value,
            'statusLabel' => $this->statusLabel($article->status),
            'author' => $this->authorName($article),
            'publishedAt' => $article->published_at === null
                ? null
                : CarbonImmutable::parse((string) $article->published_at)->toIso8601String(),
            'dateText' => $this->dateText($article),
            'updatedAt' => $article->updated_at === null
                ? null
                : CarbonImmutable::parse((string) $article->updated_at)->toIso8601String(),
        ];
    }

    private function statusLabel(ContentStatus $status): string
    {
        return match ($status) {
            ContentStatus::Published => 'Terbit',
            ContentStatus::Archived => 'Arsip',
            ContentStatus::Draft => 'Draft',
        };
    }

    private function authorName(NewsArticle $article): string
    {
        $name = trim((string) ($article->author->name ?? ''));

        return $name === '' ? 'Redaksi' : $name;
    }

    /**
     * Publication date for the table: `published_at` when the article is live, its creation date otherwise.
     */
    private function dateText(NewsArticle $article): string
    {
        $moment = $article->published_at ?? $article->created_at;

        if ($moment === null) {
            return '';
        }

        $local = CarbonImmutable::parse((string) $moment)->timezone('Asia/Jakarta');
        $local->locale('id');

        return $local->translatedFormat('d M Y, H:i').' WIB';
    }

    /**
     * Absolute URL for a stored cover path. Uploads live on the `public` disk (`news/...`); the older
     * seeded covers are prototype assets below `assets/ikapi/`.
     */
    private function coverUrl(?string $path): string
    {
        $path = trim((string) $path);

        if ($path === '') {
            return '';
        }

        if (str_starts_with($path, self::COVER_DIRECTORY.'/')) {
            return Storage::disk('public')->url($path);
        }

        return asset('assets/ikapi/'.$path);
    }

    private function storeCover(mixed $cover): ?string
    {
        if (! $cover instanceof UploadedFile) {
            return null;
        }

        $path = $cover->store(self::COVER_DIRECTORY, 'public');

        return is_string($path) && $path !== '' ? $path : null;
    }

    /**
     * Slug derived from the title that no other article owns, or null when the title cannot be slugged.
     */
    private function slugFor(string $title): ?string
    {
        $base = Str::slug($title);

        if ($base === '') {
            return null;
        }

        return NewsArticle::query()->where('slug', $base)->exists() ? null : $base;
    }

    /**
     * Slug for a new article: the title's slug, suffixed `-2`, `-3`, … while it is taken.
     */
    private function uniqueSlug(string $title): string
    {
        $base = Str::slug($title);

        if ($base === '') {
            $base = 'berita';
        }

        $slug = $base;
        $suffix = 2;

        while (NewsArticle::query()->where('slug', $slug)->exists()) {
            $slug = $base.'-'.$suffix;
            $suffix++;
        }

        return $slug;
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
