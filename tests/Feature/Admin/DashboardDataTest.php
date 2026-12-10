<?php

use App\Models\Book;
use App\Models\ContentReport;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\PublisherProfile;
use App\Models\Review;
use App\Models\User;
use App\Models\Withdrawal;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

it('renders dashboard KPI, queue and activity from the database', function () {
    $admin = User::factory()->admin()->create();
    $publisher = PublisherProfile::factory()->approved()->create(['publisher_name' => 'CV Penerbit Terverifikasi']);
    PublisherProfile::factory()->pending()->create(['publisher_name' => 'CV Uji Menunggu']);

    $book = Book::factory()->published()->create(['publisher_profile_id' => $publisher->id]);

    $order = Order::factory()->paid()->create(['total' => 120000]);
    OrderItem::factory()->create([
        'order_id' => $order->id,
        'book_id' => $book->id,
        'publisher_profile_id' => $publisher->id,
        'quantity' => 2,
        'unit_price' => 60000,
        'subtotal' => 120000,
    ]);

    Withdrawal::factory()->create([
        'publisher_profile_id' => $publisher->id,
        'amount' => 450000,
    ]);

    ContentReport::factory()->forBook($book)->create();
    ContentReport::factory()->forReview(Review::factory()->create(['book_id' => $book->id]))->create();

    $this->actingAs($admin)
        ->get(route('admin.dashboard'))
        ->assertOk()
        ->assertViewHas('dashboard', function (array $data): bool {
            $queue = collect($data['queue']);

            return $data['kpi'] === [
                'revenue' => 120000,
                'paid' => 1,
                'books' => 1,
                'publishers' => 1,
            ]
                && $queue->firstWhere('category', 'Pendaftaran Penerbit')['count'] === 1
                && $queue->firstWhere('category', 'Pengajuan Pencairan')['count'] === 1
                && $queue->firstWhere('category', 'Laporan Buku')['count'] === 1
                && $queue->firstWhere('category', 'Laporan Komentar & Ulasan')['count'] === 1
                && $data['activity'][0]['qty'] === 2
                && $data['activity'][0]['amount'] === 120000;
        })
        ->assertSee('window.IKAPI_ADMIN_DATA', false)
        ->assertSee('CV Uji Menunggu');
});

it('shows empty dashboard states when the domain tables are empty', function () {
    $admin = User::factory()->admin()->create();

    $this->actingAs($admin)
        ->get(route('admin.dashboard'))
        ->assertOk()
        ->assertViewHas('dashboard', fn (array $data): bool => $data['kpi']['revenue'] === 0
            && $data['kpi']['paid'] === 0
            && $data['queue'] === []
            && $data['activity'] === []);
});
