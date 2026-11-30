# ERD — Publisher Finance

Mencakup sumber pendapatan (order item lunas), earnings, pencairan, dan audit status.

```mermaid
erDiagram
    PUBLISHER_PROFILES {
        bigint id PK
        bigint user_id FK
        varchar publisher_name
        varchar status
    }
    PUBLISHER_BANK_ACCOUNTS {
        bigint id PK
        bigint publisher_profile_id FK
        varchar bank_name
        varchar account_number "encrypted"
        boolean is_primary
    }
    BOOKS {
        bigint id PK
        bigint publisher_profile_id FK
        varchar title
        int price
    }
    ORDERS {
        bigint id PK
        varchar reference UK
        varchar status "paid required"
        datetime paid_at
    }
    ORDER_ITEMS {
        bigint id PK
        bigint order_id FK
        bigint publisher_profile_id FK
        int subtotal
        int platform_fee_amount
        int publisher_earning_amount
    }
    PUBLISHER_EARNINGS {
        bigint id PK
        bigint publisher_profile_id FK
        bigint order_item_id FK,UK
        int gross_amount
        int platform_fee_amount
        int net_amount
        varchar status "pending|available|reserved|withdrawn|reversed"
        datetime available_at
        bigint withdrawal_id FK "nullable"
    }
    WITHDRAWALS {
        bigint id PK
        bigint publisher_profile_id FK
        int amount
        varchar status "requested|under_review|approved|rejected|completed"
        varchar bank_name "snapshot"
        varchar bank_account_number "snapshot encrypted"
        varchar bank_account_holder "snapshot"
        datetime requested_at
        bigint reviewed_by_user_id FK
        datetime reviewed_at
        text rejection_reason
        datetime completed_at
        varchar proof_path "private"
    }
    WITHDRAWAL_STATUS_HISTORIES {
        bigint id PK
        bigint withdrawal_id FK
        varchar from_status
        varchar to_status
        bigint actor_user_id FK
        text reason
    }
    USERS {
        bigint id PK
        varchar role
    }

    PUBLISHER_PROFILES ||--o{ PUBLISHER_BANK_ACCOUNTS : "rekening"
    PUBLISHER_PROFILES ||--o{ BOOKS : "buku"
    BOOKS ||--o{ ORDER_ITEMS : "terjual sebagai"
    ORDERS ||--o{ ORDER_ITEMS : "berisi"
    ORDER_ITEMS ||--o| PUBLISHER_EARNINGS : "menghasilkan satu"
    PUBLISHER_PROFILES ||--o{ PUBLISHER_EARNINGS : "memperoleh"
    PUBLISHER_PROFILES ||--o{ WITHDRAWALS : "mengajukan"
    WITHDRAWALS ||--o{ PUBLISHER_EARNINGS : "mereservasi"
    WITHDRAWALS ||--o{ WITHDRAWAL_STATUS_HISTORIES : "riwayat"
    USERS ||--o{ WITHDRAWALS : "admin meninjau"
    USERS ||--o{ WITHDRAWAL_STATUS_HISTORIES : "pelaku"
```

## Alur saldo

```mermaid
flowchart TD
  A["order_items<br/>order.status = paid"] --> B["publisher_earnings<br/>status pending/available"]
  B -->|available| C["Available balance<br/>SUM(net_amount) where available"]
  C -->|withdrawal request| D["earnings status=reserved<br/>withdrawal_id=W"]
  D --> E{"admin decision"}
  E -->|rejected| F["kembali available<br/>withdrawal_id=NULL"]
  E -->|completed| G["earnings status=withdrawn"]
```

## Catatan

- Tidak ada tabel saldo; `available` = agregasi (mencegah dua saldo yang menyimpang).
- Snapshot rekening di `withdrawals` menjaga histori saat `publisher_bank_accounts` berubah.
- `publisher_earnings.order_item_id` UNIQUE → satu item tidak bisa menghasilkan dua pendapatan (I-02).
- Fee (`platform_fee_amount`) default 0 sampai keputusan D-12; struktur tidak berubah bila angka ditetapkan.
- `proof_path` disiapkan; aktor pengunggah masih terbuka (D-14).