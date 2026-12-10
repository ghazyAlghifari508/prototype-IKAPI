<?php

namespace App\Http\Controllers\Publisher;

use App\Enums\BookStatus;
use App\Enums\OrderStatus;
use App\Http\Controllers\Controller;
use App\Http\Controllers\Publisher\Concerns\ResolvesPublisherProfile;
use App\Http\Requests\Publisher\StoreBookRequest;
use App\Http\Requests\Publisher\UpdateBookRequest;
use App\Models\Book;
use App\Models\Category;
use App\Models\OrderItem;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * Publisher portal "Kelola Buku" (view: publisher.books).
 *
 * Catalogue rows, categories and every mutation are scoped to the authenticated publisher
 * profile: ids in the request are never trusted, a book owned by another profile is a 403,
 * and `file_path` never leaves the server.
 */
class BookPageController extends Controller
{
    use ResolvesPublisherProfile;

    public function index(Request $request): View
    {
        $profile = $this->publisherProfile($request);

        $books = Book::query()
            ->where('publisher_profile_id', $profile->id)
            ->with('categories:id,name')
            ->withSum(['orderItems as sold_quantity' => $this->paidItems()], 'quantity')
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->get();

        return view('publisher.books', [
            'portal' => [
                'serverBacked' => true,
                'profile' => ['name' => (string) $profile->publisher_name],
                'books' => $books->map(fn (Book $book): array => $this->present($book))->values()->all(),
                'categories' => $this->categories(),
                'endpoints' => $this->endpoints(),
            ],
        ]);
    }

    public function store(StoreBookRequest $request): JsonResponse
    {
        $profile = $this->publisherProfile($request);
        $data = $request->validated();

        $book = DB::transaction(function () use ($request, $profile, $data): Book {
            $book = new Book;
            $book->publisher_profile_id = $profile->id;
            $book->slug = $this->uniqueSlug((string) $data['title']);
            $book->status = BookStatus::Draft;
            $book->published_at = null;

            $this->applyAttributes($book, $data);
            $this->applyUploads($book, $request);
            $book->save();

            $this->syncCategories($book, $data);

            return $book;
        });

        return $this->bookSaved('Buku '.$book->title.' ditambahkan ke katalog.', $book);
    }

    public function update(UpdateBookRequest $request, Book $book): JsonResponse
    {
        $profile = $this->publisherProfile($request);

        abort_unless((int) $book->publisher_profile_id === (int) $profile->id, 403);

        $data = $request->validated();

        DB::transaction(function () use ($book, $request, $data): void {
            $previousTitle = (string) $book->title;

            $this->applyAttributes($book, $data);

            if (array_key_exists('title', $data) && (string) $book->title !== $previousTitle) {
                $book->slug = $this->uniqueSlug((string) $book->title, (int) $book->id);
            }

            $this->applyUploads($book, $request);
            $book->save();

            $this->syncCategories($book, $data);
        });

        return $this->bookSaved('Buku '.$book->title.' diperbarui.', $book);
    }

    public function publish(Request $request, Book $book): JsonResponse
    {
        $profile = $this->publisherProfile($request);

        abort_unless((int) $book->publisher_profile_id === (int) $profile->id, 403);

        if ($book->status !== BookStatus::Draft) {
            return $this->invalidState('Hanya buku berstatus draft yang dapat diterbitkan.');
        }

        if ((int) $book->price <= 0) {
            return response()->json([
                'ok' => false,
                'code' => 'invalid_price',
                'message' => 'Harga buku harus lebih dari 0 sebelum diterbitkan.',
            ], 422);
        }

        $book->status = BookStatus::Published;
        $book->published_at = now();
        $book->save();

        return $this->bookSaved('Buku '.$book->title.' diterbitkan.', $book);
    }

    public function unpublish(Request $request, Book $book): JsonResponse
    {
        $profile = $this->publisherProfile($request);

        abort_unless((int) $book->publisher_profile_id === (int) $profile->id, 403);

        if ($book->status !== BookStatus::Published) {
            return $this->invalidState('Hanya buku yang sudah terbit yang dapat dihentikan publikasinya.');
        }

        $book->status = BookStatus::TakenDown;
        $book->save();

        return $this->bookSaved('Publikasi buku '.$book->title.' dihentikan.', $book);
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private function applyAttributes(Book $book, array $data): void
    {
        if (array_key_exists('title', $data)) {
            $book->title = (string) $data['title'];
        }

        if (array_key_exists('author_name', $data)) {
            $book->author_name = (string) $data['author_name'];
        }

        if (array_key_exists('price', $data)) {
            $book->price = max(0, (int) $data['price']);
        }

        if (array_key_exists('discount_percent', $data)) {
            $book->discount_percent = $data['discount_percent'] === null ? 0 : max(0, min(100, (int) $data['discount_percent']));
        }

        if (array_key_exists('description', $data)) {
            $book->description = $data['description'] === null ? null : (string) $data['description'];
        }

        if (array_key_exists('isbn', $data)) {
            $book->isbn = $data['isbn'] === null ? null : (string) $data['isbn'];
        }

        if (array_key_exists('page_count', $data)) {
            $book->page_count = $data['page_count'] === null ? null : max(0, (int) $data['page_count']);
        }
    }

    /**
     * Covers live on the public disk, e-book files on the private local disk. A replaced file is
     * left in place: the path may be referenced by another row and orphans beat data loss.
     */
    private function applyUploads(Book $book, Request $request): void
    {
        $cover = $request->file('cover');

        if ($cover instanceof UploadedFile) {
            $book->cover_path = (string) $cover->store('covers', 'public');
        }

        $file = $request->file('file');

        if ($file instanceof UploadedFile) {
            $book->file_path = (string) $file->store('books', 'local');
        }
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private function syncCategories(Book $book, array $data): void
    {
        if (! array_key_exists('category_ids', $data)) {
            return;
        }

        $book->categories()->sync(array_map('intval', (array) $data['category_ids']));
    }

    /**
     * @return array<string, mixed>
     */
    private function present(Book $book): array
    {
        $cover = $book->cover_path;
        $sold = $book->getAttribute('sold_quantity');

        return [
            'id' => (int) $book->id,
            'title' => (string) $book->title,
            'author' => (string) $book->author_name,
            'price' => (int) $book->price,
            'discount' => (int) $book->discount_percent,
            'sold' => $sold === null ? $this->soldCount($book) : (int) $sold,
            'status' => $book->status->value,
            'cover' => $cover === null || $cover === ''
                ? asset('assets/ikapi/covers/B01.jpg')
                : (string) Storage::disk('public')->url($cover),
            'slug' => (string) $book->slug,
            'description' => $book->description,
            'isbn' => $book->isbn,
            'page_count' => $book->page_count === null ? null : (int) $book->page_count,
            'categories' => $book->categories->pluck('name')->values()->all(),
        ];
    }

    private function soldCount(Book $book): int
    {
        return (int) $book->orderItems()
            ->whereHas('order', fn (Builder $query): Builder => $query->where('status', OrderStatus::Paid))
            ->sum('quantity');
    }

    /**
     * Restrict an order-item aggregate to items belonging to paid orders.
     *
     * @return \Closure(Builder<OrderItem>): Builder<OrderItem>
     */
    private function paidItems(): \Closure
    {
        return fn (Builder $query): Builder => $query->whereHas(
            'order',
            fn (Builder $order): Builder => $order->where('status', OrderStatus::Paid),
        );
    }

    private function uniqueSlug(string $title, ?int $ignoreId = null): string
    {
        $base = Str::limit(Str::slug($title), 200, '');

        if ($base === '') {
            $base = 'buku';
        }

        $slug = $base;
        $suffix = 1;

        while (Book::query()
            ->where('slug', $slug)
            ->when($ignoreId !== null, fn (Builder $query): Builder => $query->whereKeyNot($ignoreId))
            ->exists()) {
            $suffix++;
            $slug = $base.'-'.$suffix;
        }

        return $slug;
    }

    /**
     * @return array<int, array{id: int, name: string}>
     */
    private function categories(): array
    {
        return Category::query()
            ->orderBy('name')
            ->get(['id', 'name'])
            ->map(fn (Category $category): array => [
                'id' => (int) $category->id,
                'name' => (string) $category->name,
            ])
            ->values()
            ->all();
    }

    /**
     * @return array<string, string>
     */
    private function endpoints(): array
    {
        return [
            'index' => route('publisher.books'),
            'store' => route('publisher.books.store'),
            'update' => route('publisher.books.update', ['book' => '__ID__']),
            'publish' => route('publisher.books.publish', ['book' => '__ID__']),
            'unpublish' => route('publisher.books.unpublish', ['book' => '__ID__']),
        ];
    }

    private function bookSaved(string $message, Book $book): JsonResponse
    {
        $book->loadMissing('categories:id,name');

        return response()->json([
            'ok' => true,
            'message' => $message,
            'data' => ['book' => $this->present($book)],
        ]);
    }

    private function invalidState(string $message): JsonResponse
    {
        return response()->json([
            'ok' => false,
            'code' => 'invalid_state',
            'message' => $message,
        ], 409);
    }
}
