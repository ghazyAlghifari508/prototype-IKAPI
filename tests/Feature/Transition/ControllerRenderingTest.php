<?php

use App\Enums\PublisherStatus;
use App\Enums\UserRole;
use App\Models\Book;
use App\Models\BookEntitlement;
use App\Models\PublisherProfile;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

function activeTransitionUser(UserRole $role, string $email): User
{
    return User::factory()->create([
        'name' => 'Pengguna '.$role->value,
        'email' => $email,
        'role' => $role,
        'status' => 'active',
    ]);
}

it('renders the public pages with the existing views and contracts', function () {
    $this->get('/')->assertOk()->assertViewIs('buyer.home')->assertViewHas('home');
    $this->get('/katalog')->assertOk()->assertViewIs('buyer.catalog.index')->assertViewHas('catalog');
    $this->get('/buku/laskar-aksara-pasundan')->assertOk()->assertViewIs('buyer.books.show')->assertViewHas('book');
    $this->get('/buku/laskar-aksara-pasundan/cuplikan')->assertOk()->assertViewIs('buyer.books.preview')->assertViewHas('book')->assertViewHas('preview');
    $this->get('/buku/tidak-ada')->assertNotFound();
    $this->get('/agenda')->assertOk()->assertViewIs('buyer.agenda.index')->assertViewHas('agenda');
    $this->get('/agenda/ev-1')->assertOk()->assertViewIs('buyer.agenda.show')->assertViewHas('event')->assertViewHas('eventId');
    $this->get('/agenda/ev-999')->assertNotFound();
    $this->get('/komunitas')->assertOk()->assertViewIs('buyer.community.index');
    $this->get('/komunitas/community-filologi')->assertOk()->assertViewIs('buyer.community.show');
    $this->get('/komunitas/tidak-ada')->assertNotFound();
});

it('redirects guests away from protected buyer pages', function (string $path) {
    $this->get($path)->assertRedirect(route('login'));
})->with([
    '/keranjang',
    '/akun/profil',
    '/akun/pengaturan',
    '/akun/pesanan',
    '/akun/perpustakaan',
    '/akun/perpustakaan/laskar-aksara-pasundan/baca',
    '/akun/ulasan',
]);

it('renders buyer pages for an authenticated active buyer', function () {
    $buyer = activeTransitionUser(UserRole::Buyer, 'buyer.transition@example.test');

    $this->actingAs($buyer);

    $this->get('/keranjang')->assertOk()->assertViewIs('buyer.checkout.cart');
    $this->get('/akun/profil')->assertOk()->assertViewIs('buyer.account.profile');
    $this->get('/akun/pengaturan')->assertOk()->assertViewIs('buyer.account.settings');
    $this->get('/akun/pesanan')->assertOk()->assertViewIs('buyer.orders.index')->assertViewHas('orders');
    $this->get('/akun/perpustakaan')->assertOk()->assertViewIs('buyer.library.index');
    // The reader now requires an active entitlement (FL3): own the book first, then it opens.
    $this->get('/akun/perpustakaan/laskar-aksara-pasundan/baca')->assertNotFound();
    BookEntitlement::factory()->create([
        'user_id' => $buyer->id,
        'book_id' => Book::factory()->create(['slug' => 'laskar-aksara-pasundan'])->id,
    ]);
    $this->get('/akun/perpustakaan/laskar-aksara-pasundan/baca')->assertOk()->assertViewIs('buyer.reader.show');
    $this->get('/akun/perpustakaan/tidak-ada/baca')->assertNotFound();
    $this->get('/akun/ulasan')->assertOk()->assertViewIs('buyer.reviews.index')->assertViewHas('reviews');
    $this->get('/akun/bantuan')->assertOk()->assertViewIs('buyer.account.help')->assertViewHas('faqs');
    $this->get('/akun/bantuan/chatbot')->assertOk()->assertViewIs('buyer.help.chatbot');
});

it('renders every publisher page for an approved publisher', function () {
    $user = activeTransitionUser(UserRole::Publisher, 'publisher.transition@example.test');
    PublisherProfile::factory()->approved()->create([
        'user_id' => $user->id,
        'publisher_name' => 'Penerbit Transition',
        'slug' => 'penerbit-transition',
    ]);

    $this->actingAs($user);

    foreach ([
        '/penerbit' => 'publisher.dashboard',
        '/penerbit/buku' => 'publisher.books',
        '/penerbit/pesanan' => 'publisher.orders',
        '/penerbit/keuangan' => 'publisher.finance',
        '/penerbit/ulasan' => 'publisher.reviews',
        '/penerbit/pengaturan' => 'publisher.settings',
        '/penerbit/invoice' => 'publisher.invoice',
    ] as $path => $view) {
        $this->get($path)->assertOk()->assertViewIs($view);
    }

    $this->get('/penerbit/invoice/IKP-20261116-081')
        ->assertOk()
        ->assertViewIs('publisher.invoice')
        ->assertViewHas('orderId', 'IKP-20261116-081');
});

it('renders every admin page for an administrator', function () {
    $admin = activeTransitionUser(UserRole::Admin, 'admin.transition@example.test');

    $this->actingAs($admin);

    foreach ([
        '/admin' => 'admin.dashboard',
        '/admin/pengguna' => 'admin.users',
        '/admin/katalog' => 'admin.catalog',
        '/admin/moderasi-ulasan' => 'admin.review-moderation',
        '/admin/monitoring' => 'admin.monitoring',
        '/admin/pencairan' => 'admin.payouts',
        '/admin/komunitas' => 'admin.communities',
        '/admin/moderasi-diskusi' => 'admin.discussion-moderation',
    ] as $path => $view) {
        $this->get($path)->assertOk()->assertViewIs($view);
    }
});

it('keeps publisher approval and role protection intact', function () {
    $buyer = activeTransitionUser(UserRole::Buyer, 'buyer.route-guard@example.test');
    $this->actingAs($buyer)->get('/penerbit')->assertForbidden();
    $this->actingAs($buyer)->get('/admin')->assertForbidden();

    $pending = activeTransitionUser(UserRole::Publisher, 'publisher.pending-route@example.test');
    PublisherProfile::factory()->create([
        'user_id' => $pending->id,
        'publisher_name' => 'Penerbit Pending',
        'slug' => 'penerbit-pending-route',
        'status' => PublisherStatus::Pending,
        'approved_at' => null,
    ]);

    $this->actingAs($pending)->get('/penerbit')->assertRedirect(route('publisher.status'));
});

it('keeps the proof-of-pipeline pages available', function () {
    $this->get('/ui/foundation')->assertOk()->assertViewIs('foundation');
    $this->get('/ui/shell/public')->assertOk();
});
