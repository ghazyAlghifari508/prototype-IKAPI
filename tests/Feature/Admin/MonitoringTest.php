<?php

use App\Models\Book;
use App\Models\BuyerProfile;
use App\Models\ContentReport;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Payment;
use App\Models\PublisherProfile;
use App\Models\User;
use App\Models\Withdrawal;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->admin = User::factory()->admin()->create();
});

/**
 * @return array<string, mixed>
 */
function monitoringTransaction(array $portal, string $reference): array
{
    foreach ($portal['periods'] as $period) {
        foreach ($period['transactions'] as $row) {
            if ($row['reference'] === $reference) {
                return $row;
            }
        }
    }

    return [];
}

it('aggregates paid orders into the matching period and excludes older ones', function () {
    $publisher = PublisherProfile::factory()->approved()->create(['publisher_name' => 'Penerbit Monitoring']);
    PublisherProfile::factory()->approved()->create(['publisher_name' => 'Penerbit Pendamping']);

    Order::factory()->paid()->create([
        'reference' => 'IKP-MON-RECENT',
        'total' => 150000,
        'paid_at' => now(),
    ]);

    Order::factory()->paid()->create([
        'reference' => 'IKP-MON-OLDER',
        'total' => 900000,
        'paid_at' => now()->subDays(45),
    ]);

    $book = Book::factory()->published()->create(['publisher_profile_id' => $publisher->id]);
    BuyerProfile::factory()->create();
    ContentReport::factory()->forBook($book)->create();
    Withdrawal::factory()->create(['publisher_profile_id' => $publisher->id]);

    $this->actingAs($this->admin)
        ->get(route('admin.monitoring'))
        ->assertOk()
        ->assertViewIs('admin.monitoring')
        ->assertSee('window.IKAPI_P9_DATA', false)
        ->assertViewHas('portal', function (array $portal): bool {
            $p14 = $portal['periods']['14'];
            $p90 = $portal['periods']['90'];
            $all = $portal['periods']['semua'];

            return $portal['serverBacked'] === true
                && $p14['totals']['revenue'] === 150000
                && $p14['totals']['orders'] === 1
                && $p90['totals']['revenue'] === 1050000
                && $p90['totals']['orders'] === 2
                && $all['totals']['revenue'] === 1050000
                && $all['totals']['orders'] === 2
                && $p14['totals']['users'] === 1
                && $p14['totals']['books'] === 1
                && $p14['totals']['publishers'] === 2
                && $p14['totals']['reports'] === 1
                && $p14['totals']['payouts'] === 1;
        });
});

it('buckets daily revenue on the Jakarta paid date', function () {
    Order::factory()->paid()->create(['total' => 120000, 'paid_at' => now()]);

    $today = now()->timezone('Asia/Jakarta')->format('Y-m-d');

    $this->actingAs($this->admin)
        ->get(route('admin.monitoring'))
        ->assertOk()
        ->assertViewHas('portal', function (array $portal) use ($today): bool {
            $daily = collect($portal['periods']['14']['daily']);
            $point = $daily->firstWhere('date', $today);

            return $daily->count() === 14
                && $point !== null
                && $point['revenue'] === 120000
                && $point['orders'] === 1
                && $daily->last()['date'] === $today;
        });
});

it('lists recent paid orders with publisher, book, payment method and publisher filter options', function () {
    $publisher = PublisherProfile::factory()->approved()->create(['publisher_name' => 'CV Monitoring Pustaka']);
    $book = Book::factory()->published()->create([
        'publisher_profile_id' => $publisher->id,
        'title' => 'Buku Monitoring',
    ]);

    $order = Order::factory()->paid()->create([
        'reference' => 'IKP-MONITOR-001',
        'total' => 88000,
        'paid_at' => now(),
    ]);

    OrderItem::factory()->create([
        'order_id' => $order->id,
        'book_id' => $book->id,
        'publisher_profile_id' => $publisher->id,
        'book_title' => 'Buku Monitoring',
        'unit_price' => 88000,
        'quantity' => 1,
        'subtotal' => 88000,
    ]);

    Payment::factory()->paid()->create([
        'order_id' => $order->id,
        'method' => 'qris',
        'amount' => 88000,
    ]);

    $this->actingAs($this->admin)
        ->get(route('admin.monitoring'))
        ->assertOk()
        ->assertViewHas('portal', function (array $portal) use ($publisher): bool {
            $row = monitoringTransaction($portal, 'IKP-MONITOR-001');

            $listed = collect($portal['publishers'])
                ->contains(fn (array $option): bool => $option['id'] === $publisher->id && $option['name'] === 'CV Monitoring Pustaka');

            return $row !== []
                && $row['publisher'] === 'CV Monitoring Pustaka'
                && $row['publisher_id'] === $publisher->id
                && $row['book'] === 'Buku Monitoring'
                && $row['method'] === 'qris'
                && $row['amount'] === 88000
                && $row['status'] === 'Berhasil'
                && $row['date'] !== ''
                && $row['dateText'] !== ''
                && $listed;
        });
});

it('exports the current period and publisher as a CSV download', function () {
    $publisher = PublisherProfile::factory()->approved()->create();
    $other = PublisherProfile::factory()->approved()->create();

    $kept = Order::factory()->paid()->create([
        'reference' => 'IKP-EXPORT-923',
        'total' => 75000,
        'paid_at' => now(),
    ]);

    $excluded = Order::factory()->paid()->create([
        'reference' => 'IKP-EXPORT-000',
        'total' => 42000,
        'paid_at' => now()->subDays(45),
    ]);

    OrderItem::factory()->create([
        'order_id' => $kept->id,
        'publisher_profile_id' => $publisher->id,
    ]);

    OrderItem::factory()->create([
        'order_id' => $excluded->id,
        'publisher_profile_id' => $other->id,
    ]);

    $response = $this->actingAs($this->admin)
        ->get(route('admin.monitoring.export', ['periode' => '14']));

    $response->assertOk();
    expect($response->headers->get('content-type'))->toContain('text/csv');
    expect($response->headers->get('content-disposition'))->toContain('monitoring-14.csv');
    expect($response->streamedContent())->toContain('IKP-EXPORT-923')->not->toContain('IKP-EXPORT-000');

    $filtered = $this->actingAs($this->admin)
        ->get(route('admin.monitoring.export', ['periode' => 'semua', 'publisher' => $other->id]));

    $filtered->assertOk();
    expect($filtered->streamedContent())->toContain('IKP-EXPORT-000')->not->toContain('IKP-EXPORT-923');
});

it('renders empty aggregates without crashing for a fresh database', function () {
    $this->actingAs($this->admin)
        ->get(route('admin.monitoring'))
        ->assertOk()
        ->assertViewHas('portal', function (array $portal): bool {
            return $portal['periods']['14']['totals']['revenue'] === 0
                && $portal['periods']['14']['totals']['orders'] === 0
                && $portal['periods']['14']['transactions'] === []
                && $portal['periods']['semua']['totals']['revenue'] === 0
                && $portal['periods']['30']['daily'] !== []
                && $portal['publishers'] === []
                && str_contains($portal['endpoints']['export'], '__PERIODE__')
                && str_contains($portal['endpoints']['export'], '__PUBLISHER__');
        });
});

it('forbids non-admins from monitoring and its export', function () {
    $buyer = User::factory()->buyer()->create();

    $this->actingAs($buyer)->get(route('admin.monitoring'))->assertForbidden();
    $this->actingAs($buyer)->get(route('admin.monitoring.export'))->assertForbidden();
});

it('rejects an unsupported export period', function () {
    $this->actingAs($this->admin)
        ->getJson(route('admin.monitoring.export', ['periode' => 'hari-ini']))
        ->assertStatus(422);
});
