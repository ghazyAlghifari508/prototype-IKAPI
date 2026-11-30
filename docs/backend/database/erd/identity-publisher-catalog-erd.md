# ERD — Identity, Publisher & Catalog

Mencakup: akun, profil, preferensi, penerbit, rekening, buku, kategori.

```mermaid
erDiagram
    USERS {
        bigint id PK
        varchar name
        varchar email UK
        timestamp email_verified_at
        varchar password
        varchar role "buyer|publisher|admin"
        varchar status "active|inactive|suspended"
    }
    BUYER_PROFILES {
        bigint id PK
        bigint user_id FK,UK
        varchar phone
        varchar avatar_path
        text address "nullable, pending D-20"
    }
    READING_PREFERENCES {
        bigint id PK
        bigint user_id FK,UK
        varchar reading_style
        varchar daily_duration
        datetime completed_at
    }
    READING_PREFERENCE_CATEGORIES {
        bigint id PK
        bigint reading_preference_id FK
        bigint category_id FK
    }
    CATEGORIES {
        bigint id PK
        varchar name UK
        varchar slug UK
    }
    PUBLISHER_PROFILES {
        bigint id PK
        bigint user_id FK,UK
        varchar publisher_name
        varchar slug UK
        varchar pic_name
        varchar phone
        text address
        varchar ikapi_member_number
        varchar logo_path
        varchar status "pending|approved|rejected"
        datetime approved_at
    }
    PUBLISHER_VERIFICATIONS {
        bigint id PK
        bigint publisher_profile_id FK
        varchar decision "approved|rejected"
        text reason
        bigint reviewed_by_user_id FK
        datetime reviewed_at
    }
    PUBLISHER_BANK_ACCOUNTS {
        bigint id PK
        bigint publisher_profile_id FK
        varchar bank_name
        varchar account_number "encrypted"
        varchar account_holder "encrypted"
        boolean is_primary
        datetime verified_at
    }
    BOOKS {
        bigint id PK
        bigint publisher_profile_id FK
        varchar title
        varchar slug UK
        varchar author_name
        text description
        int price "rupiah"
        tinyint discount_percent
        varchar isbn
        smallint page_count
        varchar cover_path
        varchar preview_path
        varchar file_path "private"
        varchar status "draft|published|taken_down|archived"
        datetime published_at
    }
    BOOK_CATEGORIES {
        bigint id PK
        bigint book_id FK
        bigint category_id FK
        boolean is_primary
    }

    USERS ||--o| BUYER_PROFILES : "profil pembeli"
    USERS ||--o| READING_PREFERENCES : "preferensi"
    READING_PREFERENCES ||--o{ READING_PREFERENCE_CATEGORIES : "minat"
    CATEGORIES ||--o{ READING_PREFERENCE_CATEGORIES : "dipilih"
    USERS ||--o| PUBLISHER_PROFILES : "profil penerbit"
    PUBLISHER_PROFILES ||--o{ PUBLISHER_VERIFICATIONS : "riwayat verifikasi"
    USERS ||--o{ PUBLISHER_VERIFICATIONS : "admin peninjau"
    PUBLISHER_PROFILES ||--o{ PUBLISHER_BANK_ACCOUNTS : "rekening"
    PUBLISHER_PROFILES ||--o{ BOOKS : "buku"
    BOOKS ||--o{ BOOK_CATEGORIES : "kategori"
    CATEGORIES ||--o{ BOOK_CATEGORIES : "buku"
```

## Catatan

- `users.role` + `status` = kolom tambahan additive (D-01/D-04).
- Satu akun satu peran (proposed D-01); multi-role butuh tabel pivot di masa depan bila disetujui.
- `account_number`/`account_holder` disimpan sebagai ciphertext (D-10), tidak pernah ditampilkan penuh.
- `books.file_path` menunjuk disk privat; bukan `public/`. Cover/preview boleh publik.
- `reading_preferences*` provisional (G-09).
- Tabel yang **tidak** ada di sini: `book_view_histories` (deferred, G-05).