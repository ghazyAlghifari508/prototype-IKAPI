# ERD — Reading, Reviews & Content

Mencakup pengalaman baca, ulasan, moderasi, agenda, dan berita.

```mermaid
erDiagram
    USERS {
        bigint id PK
        varchar role
        varchar status
    }
    BOOKS {
        bigint id PK
        varchar title
        varchar status
    }
    BOOK_ENTITLEMENTS {
        bigint id PK
        bigint user_id FK
        bigint book_id FK
        bigint order_item_id FK
        varchar status "active|revoked"
        datetime granted_at
    }
    READING_PROGRESS {
        bigint id PK
        bigint user_id FK
        bigint book_id FK
        varchar position
        tinyint progress_percent
        datetime last_read_at
        datetime completed_at
    }
    BOOKMARKS {
        bigint id PK
        bigint user_id FK
        bigint book_id FK
        varchar position
        varchar label
        datetime created_at
    }
    REVIEWS {
        bigint id PK
        bigint user_id FK
        bigint book_id FK
        bigint order_item_id FK
        tinyint rating
        text comment
        varchar status "published|hidden|removed"
        datetime published_at
    }
    REVIEW_REPLIES {
        bigint id PK
        bigint review_id FK,UK
        bigint publisher_profile_id FK
        text body
    }
    CONTENT_REPORTS {
        bigint id PK
        bigint reporter_user_id FK
        varchar target_type "review|book|topic|reply"
        bigint target_id
        varchar reason
        text details
        varchar status "pending|actioned|dismissed"
        bigint handled_by_user_id FK
        datetime handled_at
    }
    ADMIN_AUDIT_LOGS {
        bigint id PK
        bigint actor_user_id FK
        varchar action
        varchar target_type
        bigint target_id
        json meta
    }
    EVENTS {
        bigint id PK
        varchar title
        varchar slug UK
        text description
        longtext body
        varchar cover_path
        datetime starts_at
        datetime ends_at
        varchar location
        int fee
        varchar status "draft|published|archived"
        bigint created_by_user_id FK
        datetime published_at
    }
    NEWS_ARTICLES {
        bigint id PK
        varchar title
        varchar slug UK
        varchar excerpt
        longtext body
        varchar cover_path
        varchar status "draft|published|archived"
        bigint author_user_id FK
        datetime published_at
    }

    USERS ||--o{ BOOK_ENTITLEMENTS : "hak baca"
    BOOKS ||--o{ BOOK_ENTITLEMENTS : "buku"
    USERS ||--o{ READING_PROGRESS : "progres"
    BOOKS ||--o{ READING_PROGRESS : "buku"
    USERS ||--o{ BOOKMARKS : "bookmark"
    BOOKS ||--o{ BOOKMARKS : "buku"
    USERS ||--o{ REVIEWS : "menulis"
    BOOKS ||--o{ REVIEWS : "diulas"
    REVIEWS ||--o| REVIEW_REPLIES : "dibalas"
    USERS ||--o{ CONTENT_REPORTS : "melapor"
    USERS ||--o{ ADMIN_AUDIT_LOGS : "pelaku"
    USERS ||--o{ EVENTS : "pembuat"
    USERS ||--o{ NEWS_ARTICLES : "penulis"
```

## Catatan

- Akses reader = cek `book_entitlements.status='active'` (B7). Bookmark/progress **bukan** bukti kepemilikan.
- `reviews.order_item_id` menyimpan bukti pembelian untuk policy B7; tidak wajib NOT NULL agar ulasan hasil migrasi data lama masih mungkin.
- `content_reports.target_id` polymorphic: **tidak ada FK**; integritas divalidasi aplikasi (D-19).
- `reviews.rating` satu nilai (D-11); empat dimensi UC-20 belum ditambahkan.
- `events` dan `news_articles` terpisah karena atribut/lifecycle berbeda; tidak ada tabel artikel agenda gabungan.
- `reading_progress.position` string; format final ditetapkan B5 sesuai format buku.