# B7 / 04 — Policy & Gate Reference

21 policy di `app/Policies`, auto-discovery Laravel (diverifikasi `Gate::getPolicyFor`). 1 gate: `readBook`.

Status: **implemented + tested**; sebagian **belum dikonsumsi endpoint** karena fitur belum ada (dicatat).

---

## 1. Policy matrix

| Policy | Ability | Aktor yang diizinkan | Kondisi | Consumer | Dikonsumsi? |
|---|---|---|---|---|---|
| UserPolicy | `view` | self, admin | — | Fadli/Devina | belum |
| | `update` | self | — | Fadli | belum |
| | `viewAny` | admin | — | Devina | belum |
| | `manageStatus` | admin | bukan diri sendiri | Devina | belum |
| BookPolicy | `view` | publik | status published | Vayola | belum |
| | `view` | owner publisher, admin | unpublished | Dimas/Lydia | belum |
| | `create` | publisher | profile approved | Dimas | belum |
| | `update`/`delete`/`publish` | publisher | approved + pemilik buku | Dimas | belum |
| | `moderate` | admin | — | Lydia | belum |
| | `bookmark` | buyer | entitlement aktif | Falih | belum |
| | `review` | buyer | entitlement aktif (BR-27) | Falih | belum |
| CartPolicy | `view`/`update`/`delete`/`checkout` | buyer | pemilik cart | Falih/Ghazy | belum |
| | `viewAny` | buyer | — | Falih | belum |
| OrderPolicy | `view` | buyer pemilik, admin | — | Aprila/Devina/Ghazy | belum |
| | `viewAny` | buyer | — | Aprila | belum |
| | `viewForPublisher` | publisher | approved + order berisi item miliknya | Dimas/Aprila | belum |
| OrderItemPolicy | `view` | buyer pemilik order, publisher pemilik item, admin | — | Ghazy/Dimas | belum |
| | `viewAny` | buyer, admin | — | — | belum |
| PaymentPolicy | `view` | buyer pemilik order, admin | — | Ghazy/Devina | belum |
| | `initiate` | buyer pemilik order | — | Ghazy | belum |
| | `viewForPublisher` | publisher | approved + order berisi item miliknya | Dimas | belum |
| BookEntitlementPolicy | `view` | pemilik entitlement | — | Devina/Falih | belum |
| | `viewAny` | terautentikasi | query wajib scope user | Aprila | belum |
| ReadingProgressPolicy | `view`/`update`/`viewAny` | pemilik | — | Falih | belum |
| BookmarkPolicy | `view`/`update`/`delete`/`viewAny` | pemilik | — | Falih | belum |
| ReviewPolicy | `view` | publik | published | Vayola/Falih | belum |
| | `view` | penulis, admin | termasuk hidden/removed | Falih/Lydia | belum |
| | `update`/`delete` | penulis | bukan removed | Falih | belum |
| | `moderate` | admin | — | Lydia | belum |
| ReviewReplyPolicy | `create` | publisher | approved + pemilik buku ulasan | Dimas | belum |
| | `update`/`delete` | publisher pemilik balasan | approved | Dimas | belum |
| | `moderate` | admin | — | Lydia | belum |
| ContentReportPolicy | `create` | terautentikasi | reporter dari sesi | Lydia/Falih | belum |
| | `view`/`moderate`/`viewAny` | admin | — | Lydia | belum |
| PublisherProfilePolicy | `view` | publik | approved | Dimas | belum |
| | `view` | owner, admin | semua status | Dimas/Devina | belum |
| | `update` | owner | — | Dimas | belum |
| | `approve` | admin | — | Devina | belum |
| PublisherVerificationPolicy | `view` | owner publisher, admin | — | Devina | belum |
| | `viewAny`/`approve` | admin | — | Devina | belum |
| PublisherBankAccountPolicy | `view`/`update`/`delete` | owner publisher | approved | Dimas | belum |
| | `viewAny` | owner approved, admin | admin hanya untuk proses pencairan | Dimas/Lydia | belum |
| PublisherEarningPolicy | `view` | owner publisher, admin | approved untuk owner | Dimas/Lydia | belum |
| | `viewAny` | owner, admin | — | Dimas/Aprila | belum |
| WithdrawalPolicy | `view`/`viewAny` | owner publisher, admin | approved untuk owner | Dimas/Aprila/Lydia | belum |
| | `create` | owner publisher | approved | Dimas | belum |
| | `process` | admin | — | Lydia | belum |
| EventPolicy | `view` | publik | published | Aprila | belum |
| | `create`/`update`/`delete`/`publish` | admin | — | Lydia | belum |
| NewsArticlePolicy | idem Event | | | Lydia/Aprila | belum |
| CategoryPolicy | `viewAny` | publik | — | Vayola | belum |
| | `create`/`update`/`delete` | admin | — | Lydia | belum |
| AdminAuditLogPolicy | `viewAny`/`view` | admin | — | Devina/Lydia | belum |

"Belum dikonsumsi" berarti belum ada endpoint fitur yang memanggil policy; bukan celah, karena endpoint fitur juga belum ada. Saat PIC membuat endpoint, policy wajib dipanggil.

---

## 2. Gate

| Gate | Parameter | Aturan | Consumer |
|---|---|---|---|
| `readBook` | `(User, Book)` | `book_entitlements` status `active` untuk user+book | Falih (reader), Devina (library), Aprila (search) |

```php
Gate::authorize('readBook', $book);
```

Tidak ada gate tambahan: role portal sudah ditangani middleware; gate duplikat tidak dibuat.

---

## 3. Ability dengan argumen tambahan

Policy `create`/`viewAny` yang memerlukan konteks resource dipanggil dengan array:

```php
Gate::forUser($user)->allows('create', [Withdrawal::class, $publisherProfile]);
Gate::forUser($user)->allows('viewAny', $publisherProfile);
Gate::forUser($user)->allows('viewForPublisher', $order);
```

---

## 4. Aturan policy

- Policy tidak menulis database, tidak memanggil gateway, tidak memberi entitlement.
- Ownership memakai FK/relasi B5 (`buyer_user_id`, `user_id`, `publisher_profile_id`).
- Admin tidak diberi `before()` global; ability admin eksplisit per policy.
- Ability yang belum ada requirement (ubah role, admin mengedit ulasan) tidak dibuat → deny.