# B5 / 05 — Query Scopes & Usage

18 reusable scope. Semua memakai kolom aktual, tanpa side effect, tanpa akses ke `auth()`, tanpa global scope.

---

## 1. Daftar scope

| Model | Scope | Signature | Semantik | Contoh |
|---|---|---|---|---|
| Book | `published` | `Book::published()` | `status = published` | `Book::published()->count()` |
| Book | `ownedBy` | `Book::ownedBy(int $publisherId)` | buku milik penerbit | `Book::ownedBy($publisher->id)->get()` |
| BookEntitlement | `active` | `BookEntitlement::active()` | `status = active` | `BookEntitlement::active()->where('user_id',$id)->exists()` |
| ContentReport | `pending` | `ContentReport::pending()` | laporan belum ditindak | `ContentReport::pending()->count()` |
| Event | `published` | `Event::published()` | konten terbit | `Event::published()->get()` |
| Event | `upcoming` | `Event::upcoming()` | `starts_at >= now()` urut naik | `Event::upcoming()->take(3)->get()` |
| NewsArticle | `published` | `NewsArticle::published()` | konten terbit | `NewsArticle::published()->latest('published_at')->get()` |
| Order | `forBuyer` | `Order::forBuyer(int $buyerId)` | order milik buyer | `Order::forBuyer($user->id)->count()` |
| Order | `withStatus` | `Order::withStatus(OrderStatus $s)` | filter status | `Order::withStatus(OrderStatus::Paid)->get()` |
| Order | `awaitingPayment` | `Order::awaitingPayment()` | order belum dibayar | `Order::awaitingPayment()->where('payment_expires_at','<',now())` |
| Payment | `withStatus` | `Payment::withStatus(PaymentStatus $s)` | filter status internal | `Payment::withStatus(PaymentStatus::Pending)->get()` |
| Payment | `pending` | `Payment::pending()` | attempt aktif | `Payment::pending()->count()` |
| PublisherEarning | `available` | `PublisherEarning::available()` | dana siap dicairkan | `PublisherEarning::available()->sum('net_amount')` |
| PublisherEarning | `forPublisher` | `PublisherEarning::forPublisher(int $id)` | earning milik penerbit | `...->forPublisher($p)->get()` |
| PublisherProfile | `approved` | `PublisherProfile::approved()` | penerbit disetujui | `PublisherProfile::approved()->count()` |
| Review | `visible` | `Review::visible()` | ulasan tampil (`published`) | `Review::visible()->where('book_id',$b)->get()` |
| Withdrawal | `forPublisher` | `Withdrawal::forPublisher(int $id)` | pencairan milik penerbit | `Withdrawal::forPublisher($p)->get()` |
| Withdrawal | `withStatus` | `Withdrawal::withStatus(WithdrawalStatus $s)` | filter status | `Withdrawal::withStatus(WithdrawalStatus::Requested)->get()` |

---

## 2. Prinsip

- **Composable**: boleh dirantai (`Book::published()->ownedBy($id)`), filter tambahan diserahkan consumer.
- **Tanpa identity implisit**: `forBuyer`/`forPublisher` menerima ID agar dapat dipakai test, admin, dan job.
- **Tanpa mutasi**: tidak ada update/delete di scope.
- **Bukan authorization**: `forBuyer($id)` hanya filter query; policy tetap memeriksa aktor (B7).
- **Tanpa global scope**: histori order/payment tidak disembunyikan; moderasi tidak menyembunyikan data dari admin.
- **Tidak menyamakan** `published` dengan `purchasable`: `Book::published()` hanya cek status; ketersediaan file/harga tetap validasi C-04.

---

## 3. Contoh query siap pakai

```php
// Katalog publik
Book::published()->with('categories')->orderByDesc('published_at')->paginate();

// Buku milik penerbit (dashboard)
Book::ownedBy($publisher->id)->orderBy('title')->get();

// Riwayat pembelian buyer
Order::forBuyer($request->user()->id)->with('items.book')->latest('created_at')->paginate();

// Antrean moderasi
Review::where('status', ReviewStatus::Hidden)->count();
ContentReport::pending()->with('reporter')->oldest()->get();

// Saldo penerbit (derived)
PublisherEarning::forPublisher($publisher->id)->available()->sum('net_amount');

// Agenda mendatang
Event::published()->upcoming()->take(4)->get();
```

---

## 4. Yang tidak tersedia (sengaja)

| Kandidat | Alasan |
|---|---|
| Scope “purchasable” | Butuh cek file & harga — keputusan C-04/feature |
| Scope “visible to user” | Otorisasi harus lewat policy, bukan scope |
| Scope status gabungan enum generik | Semantik tiap domain berbeda |
| Aggregate accessor (saldo, rating) | Berpotensi N+1; consumer memakai `withSum`/`withCount` |

---

## 5. Kebutuhan index

Semua scope memakai kolom yang sudah terindeks B4 (`status`, `buyer_user_id`, `publisher_profile_id`, `starts_at`, `review status`). Tidak ada index baru diminta; jika feature query menemukan kebutuhan lain → change proposal B2/B4, bukan perubahan diam-diam di B5.