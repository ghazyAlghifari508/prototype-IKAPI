<?php

use App\Enums\BookStatus;
use App\Models\Book;
use App\Models\Category;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\PublisherProfile;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

uses(RefreshDatabase::class);

/**
 * @return array{0: User, 1: PublisherProfile}
 */
function publisherBooksFixture(): array
{
    $user = User::factory()->publisher()->create();
    $profile = PublisherProfile::factory()->approved()->create([
        'user_id' => $user->id,
        'publisher_name' => 'PT Kiblat Buku Utama',
        'slug' => 'pt-kiblat-buku-utama-'.$user->id,
    ]);

    return [$user, $profile];
}

it('lists the real catalogue of the approved publisher with categories and sold counts', function () {
    [$user, $profile] = publisherBooksFixture();
    [, $other] = publisherBooksFixture();

    $novel = Category::factory()->create(['name' => 'Novel']);
    $sejarah = Category::factory()->create(['name' => 'Sejarah']);

    $older = Book::factory()->published()->create([
        'publisher_profile_id' => $profile->id,
        'title' => 'Buku Lama',
        'slug' => 'buku-lama',
        'created_at' => now()->subDay(),
    ]);
    $older->categories()->attach($sejarah->id);

    $newer = Book::factory()->draft()->create([
        'publisher_profile_id' => $profile->id,
        'title' => 'Buku Baru',
        'slug' => 'buku-baru',
        'cover_path' => 'covers/baru.jpg',
    ]);
    $newer->categories()->attach($novel->id);

    Book::factory()->published()->create(['publisher_profile_id' => $other->id]);

    $order = Order::factory()->paid()->create(['subtotal' => 150000, 'total' => 150000]);
    OrderItem::factory()->create([
        'order_id' => $order->id,
        'book_id' => $newer->id,
        'publisher_profile_id' => $profile->id,
        'quantity' => 3,
        'unit_price' => 50000,
        'subtotal' => 150000,
    ]);

    $this->actingAs($user)
        ->get(route('publisher.books'))
        ->assertOk()
        ->assertViewIs('publisher.books')
        ->assertSee('window.IKAPI_P8_DATA', false)
        ->assertViewHas('portal', function (array $portal) use ($novel, $newer, $older): bool {
            $books = collect($portal['books']);

            return $portal['serverBacked'] === true
                && $portal['profile']['name'] === 'PT Kiblat Buku Utama'
                && $portal['endpoints']['store'] === route('publisher.books.store')
                && $books->count() === 2
                && $books->pluck('id')->all() === [$newer->id, $older->id]
                && $books->firstWhere('id', $newer->id)['sold'] === 3
                && $books->firstWhere('id', $newer->id)['status'] === 'draft'
                && $books->firstWhere('id', $newer->id)['categories'] === ['Novel']
                && $books->firstWhere('id', $older->id)['sold'] === 0
                && $books->firstWhere('id', $older->id)['categories'] === ['Sejarah']
                && str_contains($books->firstWhere('id', $newer->id)['cover'], '/storage/covers/baru.jpg')
                && collect($portal['categories'])->contains(
                    fn (array $category): bool => $category['id'] === $novel->id && $category['name'] === 'Novel'
                );
        });
});

it('renders the empty catalogue of a publisher without books instead of demo rows', function () {
    [$user] = publisherBooksFixture();

    $this->actingAs($user)
        ->get(route('publisher.books'))
        ->assertOk()
        ->assertViewHas('portal', fn (array $portal): bool => $portal['books'] === []);
});

it('creates a draft book with a unique slug and stores the uploads on the right disks', function () {
    Storage::fake('public');
    Storage::fake('local');

    [$user, $profile] = publisherBooksFixture();

    Book::factory()->create([
        'publisher_profile_id' => $profile->id,
        'title' => 'Buku Uji',
        'slug' => 'buku-uji',
    ]);

    $category = Category::factory()->create();

    $response = $this->actingAs($user)->post(route('publisher.books.store'), [
        'title' => 'Buku Uji',
        'author_name' => 'Ayi R. Kurnia',
        'price' => '45000',
        'discount_percent' => '10',
        'description' => 'Deskripsi buku uji.',
        'isbn' => '9786021234567',
        'page_count' => '120',
        'category_ids' => [$category->id],
        'cover' => UploadedFile::fake()->image('sampul.jpg', 400, 600),
        'file' => UploadedFile::fake()->create('buku-uji.pdf', 120, 'application/pdf'),
    ], ['Accept' => 'application/json']);

    $response->assertOk()
        ->assertJsonPath('ok', true)
        ->assertJsonPath('data.book.status', 'draft')
        ->assertJsonPath('data.book.slug', 'buku-uji-2')
        ->assertJsonPath('data.book.price', 45000);

    $book = Book::query()->where('slug', 'buku-uji-2')->firstOrFail();

    expect($book->publisher_profile_id)->toBe($profile->id)
        ->and($book->author_name)->toBe('Ayi R. Kurnia')
        ->and($book->discount_percent)->toBe(10)
        ->and($book->page_count)->toBe(120)
        ->and($book->status)->toBe(BookStatus::Draft)
        ->and($book->published_at)->toBeNull()
        ->and($book->categories()->pluck('categories.id')->all())->toBe([$category->id])
        ->and($book->cover_path)->toStartWith('covers/')
        ->and($book->file_path)->toStartWith('books/')
        ->and($response->json('data.book'))->not->toHaveKey('file_path');

    Storage::disk('public')->assertExists($book->cover_path);
    Storage::disk('local')->assertExists($book->file_path);
});

it('updates an owned book and rejects an invalid payload', function () {
    [$user, $profile] = publisherBooksFixture();

    $book = Book::factory()->draft()->create([
        'publisher_profile_id' => $profile->id,
        'title' => 'Judul Awal',
        'slug' => 'judul-awal',
        'author_name' => 'Penulis Awal',
        'price' => 30000,
    ]);

    $this->actingAs($user)
        ->putJson(route('publisher.books.update', ['book' => $book->id]), [
            'title' => 'Judul Baru',
            'price' => 40000,
            'discount_percent' => 15,
        ])
        ->assertOk()
        ->assertJsonPath('data.book.title', 'Judul Baru')
        ->assertJsonPath('data.book.price', 40000)
        ->assertJsonPath('data.book.discount', 15);

    $book->refresh();

    expect($book->author_name)->toBe('Penulis Awal')
        ->and($book->slug)->toBe('judul-baru');

    $this->actingAs($user)
        ->putJson(route('publisher.books.update', ['book' => $book->id]), [
            'title' => '',
            'price' => -1,
            'discount_percent' => 140,
        ])
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['title', 'price', 'discount_percent']);

    expect($book->refresh()->title)->toBe('Judul Baru');
});

it('refuses books owned by another publisher', function () {
    [$user, $profile] = publisherBooksFixture();
    [, $other] = publisherBooksFixture();

    $foreign = Book::factory()->published()->create([
        'publisher_profile_id' => $other->id,
        'title' => 'Buku Penerbit Lain',
        'slug' => 'buku-penerbit-lain',
    ]);

    $this->actingAs($user)
        ->putJson(route('publisher.books.update', ['book' => $foreign->id]), ['title' => 'Diambil Alih'])
        ->assertForbidden();

    $this->actingAs($user)
        ->postJson(route('publisher.books.publish', ['book' => $foreign->id]))
        ->assertForbidden();

    $this->actingAs($user)
        ->postJson(route('publisher.books.unpublish', ['book' => $foreign->id]))
        ->assertForbidden();

    expect($foreign->refresh()->title)->toBe('Buku Penerbit Lain')
        ->and($foreign->status)->toBe(BookStatus::Published)
        ->and($profile->books()->count())->toBe(0);
});

it('publishes only drafts with a positive price and unpublishes published books', function () {
    [$user, $profile] = publisherBooksFixture();

    $book = Book::factory()->draft()->create([
        'publisher_profile_id' => $profile->id,
        'title' => 'Buku Status',
        'slug' => 'buku-status',
        'price' => 0,
    ]);

    $this->actingAs($user)
        ->postJson(route('publisher.books.publish', ['book' => $book->id]))
        ->assertStatus(422)
        ->assertJsonPath('ok', false);

    expect($book->refresh()->status)->toBe(BookStatus::Draft);

    $book->forceFill(['price' => 55000])->save();

    $this->actingAs($user)
        ->postJson(route('publisher.books.publish', ['book' => $book->id]))
        ->assertOk()
        ->assertJsonPath('data.book.status', 'published');

    $book->refresh();

    expect($book->status)->toBe(BookStatus::Published)
        ->and($book->published_at)->not->toBeNull();

    $this->actingAs($user)
        ->postJson(route('publisher.books.publish', ['book' => $book->id]))
        ->assertStatus(409)
        ->assertJsonPath('code', 'invalid_state');

    $this->actingAs($user)
        ->postJson(route('publisher.books.unpublish', ['book' => $book->id]))
        ->assertOk()
        ->assertJsonPath('data.book.status', 'taken_down');

    $this->actingAs($user)
        ->postJson(route('publisher.books.unpublish', ['book' => $book->id]))
        ->assertStatus(409);
});

it('forbids guests and buyers from managing the catalogue', function () {
    $this->get(route('publisher.books'))->assertRedirect(route('login'));

    [$user, $profile] = publisherBooksFixture();

    $this->postJson(route('publisher.books.store'), [])->assertUnauthorized();

    $buyer = User::factory()->buyer()->create();

    $this->actingAs($buyer)->get(route('publisher.books'))->assertForbidden();

    $this->actingAs($user)->postJson(route('publisher.books.store'), [
        'title' => '',
        'author_name' => '',
        'price' => 'bukan angka',
    ])->assertUnprocessable()->assertJsonValidationErrors(['title', 'author_name', 'price']);

    expect($profile->books()->count())->toBe(0);
});
