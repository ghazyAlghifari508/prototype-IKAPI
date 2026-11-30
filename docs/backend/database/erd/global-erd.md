# Global ERD

Seluruh 31 tabel bisnis + `users`. Framework infrastructure (`password_reset_tokens`, `sessions`, `cache`, `cache_locks`, `jobs`, `job_batches`, `failed_jobs`) tidak digambar agar diagram terbaca; fungsinya dijelaskan di `04-data-dictionary.md` §1.

Status: `communities` dan turunannya **provisional** (G-01).

```mermaid
erDiagram
    USERS ||--o| BUYER_PROFILES : "memiliki profil"
    USERS ||--o| READING_PREFERENCES : "memiliki preferensi"
    READING_PREFERENCES ||--o{ READING_PREFERENCE_CATEGORIES : "berisi"
    CATEGORIES ||--o{ READING_PREFERENCE_CATEGORIES : "dipilih"

    USERS ||--o| PUBLISHER_PROFILES : "memiliki profil penerbit"
    PUBLISHER_PROFILES ||--o{ PUBLISHER_VERIFICATIONS : "diverifikasi"
    USERS ||--o{ PUBLISHER_VERIFICATIONS : "direview oleh admin"
    PUBLISHER_PROFILES ||--o{ PUBLISHER_BANK_ACCOUNTS : "memiliki rekening"

    PUBLISHER_PROFILES ||--o{ BOOKS : "menerbitkan"
    BOOKS ||--o{ BOOK_CATEGORIES : "dikategorikan"
    CATEGORIES ||--o{ BOOK_CATEGORIES : "menaungi"

    USERS ||--o| CARTS : "memiliki keranjang"
    CARTS ||--o{ CART_ITEMS : "berisi"
    BOOKS ||--o{ CART_ITEMS : "ditambahkan"

    USERS ||--o{ ORDERS : "membeli"
    ORDERS ||--o{ ORDER_ITEMS : "terdiri dari"
    BOOKS ||--o{ ORDER_ITEMS : "dibeli"
    PUBLISHER_PROFILES ||--o{ ORDER_ITEMS : "menerima pendapatan"

    ORDERS ||--o{ PAYMENTS : "dibayar melalui"
    PAYMENTS ||--o{ PAYMENT_NOTIFICATIONS : "menerima callback"

    USERS ||--o{ BOOK_ENTITLEMENTS : "memiliki hak baca"
    BOOKS ||--o{ BOOK_ENTITLEMENTS : "diakses"
    ORDER_ITEMS ||--o{ BOOK_ENTITLEMENTS : "sumber pembelian"

    USERS ||--o{ READING_PROGRESS : "membaca"
    BOOKS ||--o{ READING_PROGRESS : "progres"
    USERS ||--o{ BOOKMARKS : "menandai"
    BOOKS ||--o{ BOOKMARKS : "ditandai"

    USERS ||--o{ REVIEWS : "mengulas"
    BOOKS ||--o{ REVIEWS : "diulas"
    ORDER_ITEMS ||--o{ REVIEWS : "bukti pembelian"
    REVIEWS ||--o| REVIEW_REPLIES : "dibalas"
    PUBLISHER_PROFILES ||--o{ REVIEW_REPLIES : "membalas"

    USERS ||--o{ CONTENT_REPORTS : "melaporkan"
    USERS ||--o{ ADMIN_AUDIT_LOGS : "pelaku"

    PUBLISHER_PROFILES ||--o{ PUBLISHER_EARNINGS : "memperoleh"
    ORDER_ITEMS ||--o| PUBLISHER_EARNINGS : "menghasilkan"
    PUBLISHER_PROFILES ||--o{ WITHDRAWALS : "mengajukan"
    WITHDRAWALS ||--o{ PUBLISHER_EARNINGS : "mereservasi"
    WITHDRAWALS ||--o{ WITHDRAWAL_STATUS_HISTORIES : "riwayat status"

    USERS ||--o{ EVENTS : "membuat"
    USERS ||--o{ NEWS_ARTICLES : "menulis"

    USERS ||--o{ COMMUNITIES : "membuat"
    COMMUNITIES ||--o{ COMMUNITY_MEMBERS : "memiliki anggota"
    USERS ||--o{ COMMUNITY_MEMBERS : "bergabung"
    COMMUNITIES ||--o{ COMMUNITY_TOPICS : "memiliki topik"
    USERS ||--o{ COMMUNITY_TOPICS : "menulis"
    COMMUNITY_TOPICS ||--o{ COMMUNITY_REPLIES : "memiliki balasan"
    USERS ||--o{ COMMUNITY_REPLIES : "membalas"
    COMMUNITY_REPLIES ||--o{ COMMUNITY_REPLIES : "parent balasan"
```

## Entity status

| Entity | Status |
|---|---|
| users, buyer_profiles, publisher_profiles, publisher_verifications, publisher_bank_accounts, categories, books, book_categories, carts, cart_items, orders, order_items, payments, payment_notifications, book_entitlements, reading_progress, bookmarks, reviews, review_replies, content_reports, admin_audit_logs, publisher_earnings, withdrawals, withdrawal_status_histories, events, news_articles | Final |
| reading_preferences, reading_preference_categories | Provisional (G-09) |
| communities, community_members, community_topics, community_replies | Provisional (G-01) |
| book_view_histories, event_registrations | Deferred (tidak digambar) |

Detail relasi & aksi delete: `05-relationships-and-constraints.md`.