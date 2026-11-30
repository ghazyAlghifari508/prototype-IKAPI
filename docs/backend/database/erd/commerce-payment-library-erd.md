# ERD — Commerce, Payment & Library

Diagram utama untuk branch `ghazy`, dipakai juga oleh Devina (library/invoice), Aprila (riwayat), Dimas (penjualan).

```mermaid
erDiagram
    USERS {
        bigint id PK
        varchar role
        varchar status
    }
    CARTS {
        bigint id PK
        bigint user_id FK,UK
    }
    CART_ITEMS {
        bigint id PK
        bigint cart_id FK
        bigint book_id FK
        smallint quantity
        datetime added_at
    }
    BOOKS {
        bigint id PK
        bigint publisher_profile_id FK
        varchar title
        varchar slug UK
        int price
        varchar status
    }
    PUBLISHER_PROFILES {
        bigint id PK
        varchar publisher_name
    }
    ORDERS {
        bigint id PK
        varchar reference UK
        bigint buyer_user_id FK
        varchar status "awaiting_payment|paid|cancelled|expired"
        int subtotal
        int discount_total
        int service_fee
        int total
        char currency
        datetime payment_expires_at
        datetime paid_at
        datetime cancelled_at
    }
    ORDER_ITEMS {
        bigint id PK
        bigint order_id FK
        bigint book_id FK
        bigint publisher_profile_id FK
        varchar book_title "snapshot"
        varchar book_slug "snapshot"
        int unit_price "snapshot"
        smallint quantity
        int discount_amount
        int subtotal
        int platform_fee_amount "null until D-12"
        int publisher_earning_amount "null until D-12"
    }
    PAYMENTS {
        bigint id PK
        bigint order_id FK
        varchar provider
        varchar merchant_reference UK
        varchar gateway_transaction_id
        varchar method
        int amount
        varchar status "pending|paid|failed|expired|cancelled"
        varchar gateway_status
        datetime expires_at
        datetime paid_at
        datetime last_verified_at
    }
    PAYMENT_NOTIFICATIONS {
        bigint id PK
        bigint payment_id FK "nullable"
        varchar merchant_reference
        varchar gateway_status
        int gross_amount
        char payload_hash UK
        boolean signature_verified
        varchar processing_result
        datetime processed_at
    }
    BOOK_ENTITLEMENTS {
        bigint id PK
        bigint user_id FK
        bigint book_id FK
        bigint order_item_id FK "nullable"
        varchar status "active|revoked"
        datetime granted_at
        datetime revoked_at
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
    }

    USERS ||--o| CARTS : "keranjang"
    CARTS ||--o{ CART_ITEMS : "item"
    BOOKS ||--o{ CART_ITEMS : "dipilih"
    USERS ||--o{ ORDERS : "pembeli"
    ORDERS ||--o{ ORDER_ITEMS : "baris"
    BOOKS ||--o{ ORDER_ITEMS : "dibeli"
    PUBLISHER_PROFILES ||--o{ ORDER_ITEMS : "pendapatan"
    ORDERS ||--o{ PAYMENTS : "percobaan bayar"
    PAYMENTS ||--o{ PAYMENT_NOTIFICATIONS : "callback"
    USERS ||--o{ BOOK_ENTITLEMENTS : "hak baca"
    BOOKS ||--o{ BOOK_ENTITLEMENTS : "buku"
    ORDER_ITEMS ||--o{ BOOK_ENTITLEMENTS : "sumber"
    USERS ||--o{ READING_PROGRESS : "progres"
    BOOKS ||--o{ READING_PROGRESS : "buku"
    USERS ||--o{ BOOKMARKS : "bookmark"
    BOOKS ||--o{ BOOKMARKS : "buku"
```

## Alur data

```mermaid
flowchart LR
  C["cart_items"] -->|checkout| O["orders + order_items<br/>(snapshot)"]
  O -->|create attempt| P["payments"]
  P -->|callback verified| F{"transaksi atomik"}
  F --> O2["orders.status=paid"]
  F --> E["book_entitlements"]
  F --> R["publisher_earnings"]
  O2 --> H["riwayat / invoice / laporan"]
  E --> RD["reader / library"]
```

## Catatan penting

- Satu order = satu transaksi bisnis; boleh berisi item dari beberapa penerbit (`order_items.publisher_profile_id`).
- Satu order = banyak `payments` (retry). Hanya satu attempt boleh `paid`; dijaga transaksi + guard status.
- `book_entitlements` TIDAK dibuat saat order pending; hanya setelah payment terverifikasi.
- Invoice tidak punya tabel; dibentuk dari `orders` + `order_items` + `payments`.
- `reading_progress.position` bertipe string karena format buku belum final (B5).