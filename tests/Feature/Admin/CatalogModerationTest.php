<?php

use App\Models\Book;
use App\Models\ContentReport;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\PublisherProfile;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->admin = User::factory()->admin()->create();
});

it('serves only pending book reports with their book, publisher and format', function () {
    $publisher = PublisherProfile::factory()->approved()->create([
        'publisher_name' => 'PT Uji Katalog',
        'ikapi_member_number' => '042/JBA/2018',
    ]);

    $book = Book::factory()->published()->create([
        'publisher_profile_id' => $publisher->id,
        'title' => 'Sang Pemimpi Uji',
        'author_name' => 'Andrea Uji',
        'isbn' => '978-602-291-001-5',
        'price' => 89000,
        'page_count' => 320,
        'file_path' => 'books/berkas-uji.pdf',
    ]);

    $report = ContentReport::factory()->forBook($book)->create([
        'reason' => 'broken_file',
        'details' => 'Beberapa halaman tidak dapat dimuat.',
    ]);

    ContentReport::factory()->forBook($book)->actioned()->create();
    ContentReport::factory()->forBook($book)->dismissed()->create();
    ContentReport::factory()->create(['target_type' => 'review', 'target_id' => 1]);

    $response = $this->actingAs($this->admin)
        ->get(route('admin.catalog'))
        ->assertOk()
        ->assertViewIs('admin.catalog');

    $portal = $response->viewData('portal');

    expect($portal['reports'])->toHaveCount(1);

    $row = $portal['reports'][0];

    expect($row['reportId'])->toBe($report->id)
        ->and($row['id'])->toBe('LPR-'.str_pad((string) $report->id, 4, '0', STR_PAD_LEFT))
        ->and($row['bookId'])->toBe($book->id)
        ->and($row['book'])->toBe('Sang Pemimpi Uji')
        ->and($row['author'])->toBe('Andrea Uji')
        ->and($row['isbn'])->toBe('978-602-291-001-5')
        ->and($row['publisher'])->toBe('PT Uji Katalog')
        ->and($row['publisherMeta'])->toBe('Anggota IKAPI 042/JBA/2018')
        ->and($row['type'])->toBe('Berkas E-Book Bermasalah')
        ->and($row['format'])->toBe('PDF - 320 halaman')
        ->and($row['notes'])->toBe('Beberapa halaman tidak dapat dimuat.')
        ->and($row['pubStatus'])->toBe('terbit')
        ->and($row['reportStatus'])->toBe('baru')
        ->and($row['decision'])->toBe('')
        ->and($row['dateText'])->toMatch('/^\d{2} [A-Za-z]{3} \d{4}, \d{2}:\d{2} WIB$/')
        ->and($row['date'])->toBe(
            CarbonImmutable::parse((string) $report->refresh()->created_at)
                ->timezone('Asia/Jakarta')
                ->format('Y-m-d')
        );
});

it('lists published and taken-down books with their paid sales volume only', function () {
    $publisher = PublisherProfile::factory()->approved()->create(['publisher_name' => 'CV Uji Terbit']);

    $book = Book::factory()->published()->create([
        'publisher_profile_id' => $publisher->id,
        'title' => 'Pulang Uji',
        'author_name' => 'Leila Uji',
        'price' => 89000,
        'page_count' => 300,
        'file_path' => 'books/pulang-uji.epub',
    ]);

    $takenDown = Book::factory()->takenDown()->create([
        'publisher_profile_id' => $publisher->id,
        'title' => 'Buku Nonaktif Uji',
    ]);

    Book::factory()->draft()->create(['publisher_profile_id' => $publisher->id]);
    Book::factory()->archived()->create(['publisher_profile_id' => $publisher->id]);

    $paid = Order::factory()->paid()->create(['total' => 178000]);
    OrderItem::factory()->create([
        'order_id' => $paid->id,
        'book_id' => $book->id,
        'publisher_profile_id' => $publisher->id,
        'unit_price' => 89000,
        'quantity' => 2,
        'subtotal' => 178000,
    ]);

    $awaiting = Order::factory()->create();
    OrderItem::factory()->create([
        'order_id' => $awaiting->id,
        'book_id' => $book->id,
        'publisher_profile_id' => $publisher->id,
        'unit_price' => 89000,
        'quantity' => 5,
        'subtotal' => 445000,
    ]);

    $portal = $this->actingAs($this->admin)->get(route('admin.catalog'))->viewData('portal');
    $catalog = collect($portal['catalog']);

    expect($catalog)->toHaveCount(2);

    $published = $catalog->firstWhere('id', $book->id);

    expect($published)->not->toBeNull()
        ->and($published['book'])->toBe('Pulang Uji')
        ->and($published['author'])->toBe('Leila Uji')
        ->and($published['publisher'])->toBe('CV Uji Terbit')
        ->and($published['price'])->toBe(89000)
        ->and($published['sold'])->toBe(2)
        ->and($published['format'])->toBe('EPUB - 300 halaman')
        ->and($published['status'])->toBe('terbit');

    $down = $catalog->firstWhere('id', $takenDown->id);

    expect($down)->not->toBeNull()
        ->and($down['status'])->toBe('nonaktif')
        ->and($down['sold'])->toBe(0);
});

it('orders reports newest first and exposes the moderation endpoint templates', function () {
    $book = Book::factory()->published()->create();

    $older = ContentReport::factory()->forBook($book)->create(['created_at' => now()->subDays(2)]);
    $newer = ContentReport::factory()->forBook($book)->create(['created_at' => now()->subDay()]);

    $portal = $this->actingAs($this->admin)->get(route('admin.catalog'))->viewData('portal');

    expect(collect($portal['reports'])->pluck('reportId')->all())->toBe([$newer->id, $older->id])
        ->and($portal['endpoints']['dismiss'])->toEndWith('/admin/laporan/__ID__/abaikan')
        ->and($portal['endpoints']['action'])->toEndWith('/admin/laporan/__ID__/tindak')
        ->and($portal['endpoints']['takedown'])->toEndWith('/admin/buku/__ID__/nonaktifkan')
        ->and($portal['endpoints']['restore'])->toEndWith('/admin/buku/__ID__/aktifkan');
});

it('renders empty report and catalog states when no data exists', function () {
    $this->actingAs($this->admin)
        ->get(route('admin.catalog'))
        ->assertOk()
        ->assertViewHas('portal', fn (array $portal): bool => $portal['reports'] === [] && $portal['catalog'] === [])
        ->assertSee('window.IKAPI_P9_DATA', false);
});

it('denies non-administrators', function () {
    $this->actingAs(User::factory()->buyer()->create())
        ->get(route('admin.catalog'))
        ->assertForbidden();
});
