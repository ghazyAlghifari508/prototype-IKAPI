# B6 / 05 — PIC Authentication Usage

Satu sumber identitas: guard `web` + `App\Models\User`. Tidak ada helper custom; gunakan `$request->user()`.

---

## 1. API dasar

```php
use App\Enums\AccountStatus;
use App\Enums\UserRole;

$user = $request->user();                 // User|null (guard web)
$user?->role;                              // UserRole
$user?->status;                            // AccountStatus
$user?->publisherProfile?->status;         // PublisherStatus|null
$user?->buyerProfile;                      // BuyerProfile|null
```

Aturan:

- Jangan membaca identitas dari body/localStorage/query.
- Jangan membuat `getCurrentUser()` baru; gunakan `$request->user()`.
- Route terlindungi memakai middleware (`auth`, role/status) — B7.
- `auth` mengarahkan guest ke `route('login')` (perilaku framework).
- Login/logout hanya lewat `POST /masuk` dan `POST /keluar`.

Contoh route terlindungi (diterapkan B7):

```php
Route::middleware('auth')->group(function () {
    // halaman yang butuh identitas
});
```

---

## 2. Per PIC

| PIC | Konteks auth | Sumber identitas kanonik | Relasi/model | Sisa pekerjaan (bukan B6) |
|---|---|---|---|---|
| **Fadli** | login, registrasi, profil, reset | `$request->user()` | `User.buyerProfile`, `User.publisherProfile` | Registrasi, forgot/reset, verifikasi email, profil, onboarding |
| **Ghazy** | checkout, order, payment | `$request->user()` (buyer) | `Order::forBuyer($user->id)`, `Cart` milik user | Ownership policy, C-09/C-12, gateway |
| **Falih** | cart, reader, ulasan, bookmark, progress | `$request->user()` | `User.entitlements`, `BookEntitlement::active()` | Cek entitlement/ownership (B7), provider C-13 (Devina) |
| **Dimas** | portal penerbit | `$request->user()->publisherProfile` (role publisher) | `PublisherProfile.books/orders/earnings/withdrawals` | Middleware `role:publisher` + approved, ownership (B7) |
| **Devina** | admin + library + invoice | `$request->user()`; role admin untuk admin | `Order`, `Payment`, `BookEntitlement`, `AdminAuditLog` | Policy admin, C-16 invoice, C-24 status propagation |
| **Lydia** | moderasi, konten | `$request->user()` role admin | `Review`, `ContentReport`, `Withdrawal`, `Event`, `NewsArticle` | Policy admin, aksi moderasi |
| **Vayola** | katalog publik | tidak wajib; bila personalisasi `$request->user()` | `Book`, `Category` | `BookViewHistory` (deferred) |
| **Aprila** | riwayat order, konten | `$request->user()` | `Order::forBuyer`, `PublisherEarning` (via penerbit) | Policy ownership (B7) |

---

## 3. Contoh per domain

```php
// Ghazy: buyer dari sesi, bukan input
$buyerId = $request->user()->id;
$orders = Order::forBuyer($buyerId)->with('items.book')->latest()->get();

// Falih: entitlement milik user
$owns = BookEntitlement::active()
    ->where('user_id', $request->user()->id)
    ->where('book_id', $book->id)
    ->exists();

// Dimas: publisher dari relasi user
$publisher = $request->user()->publisherProfile;
abort_if($publisher === null, 403);
$books = Book::ownedBy($publisher->id)->get();

// Devina: admin context (policy tetap B7)
abort_unless($request->user()->role === UserRole::Admin, 403);

// Logout dari Blade (B9 wiring)
// <form method="POST" action="{{ route('logout') }}">@csrf <button>Keluar</button></form>
```

---

## 4. Yang belum boleh diasumsikan PIC

- `auth` saja **belum** menolak akun `inactive/suspended` yang sesinya sudah berjalan (B7/D-15).
- `auth` saja **belum** menegakkan `role` atau publisher `approved` (B7).
- Endpoint/route portal masih publik sampai B7 memasang middleware.
- Halaman demo (header, komunitas, status penerbit) masih memakai localStorage; jangan menaruh data sensitif di sana.
- Akun development belum ada (B8); login nyata membutuhkan baris `users` dengan password hash.