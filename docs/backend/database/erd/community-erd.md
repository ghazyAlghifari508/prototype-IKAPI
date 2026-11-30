# ERD — Community (**provisional**)

Status domain: **PROVISIONAL**. Tidak ada PIC resmi untuk Komunitas Literasi (B1 G-01). Struktur dirancang lengkap agar siap dipakai, tetapi **tidak boleh diimplementasikan sebagai final** sebelum pemilik domain ditetapkan.

```mermaid
erDiagram
    USERS {
        bigint id PK
        varchar role
        varchar status
    }
    COMMUNITIES {
        bigint id PK
        varchar name
        varchar slug UK
        text description
        varchar focus
        varchar location
        varchar status "active|inactive"
        bigint created_by_user_id FK
    }
    COMMUNITY_MEMBERS {
        bigint id PK
        bigint community_id FK
        bigint user_id FK
        varchar status "active|left|removed"
        datetime joined_at
        datetime left_at
    }
    COMMUNITY_TOPICS {
        bigint id PK
        bigint community_id FK
        bigint author_user_id FK
        varchar title
        longtext body
        varchar status "published|removed"
    }
    COMMUNITY_REPLIES {
        bigint id PK
        bigint topic_id FK
        bigint author_user_id FK
        bigint parent_reply_id FK "nullable self"
        longtext body
        varchar status "published|removed"
    }
    CONTENT_REPORTS {
        bigint id PK
        bigint reporter_user_id FK
        varchar target_type "topic|reply"
        bigint target_id
        varchar status "pending|actioned|dismissed"
    }

    USERS ||--o{ COMMUNITIES : "membuat"
    COMMUNITIES ||--o{ COMMUNITY_MEMBERS : "anggota"
    USERS ||--o{ COMMUNITY_MEMBERS : "bergabung"
    COMMUNITIES ||--o{ COMMUNITY_TOPICS : "topik"
    USERS ||--o{ COMMUNITY_TOPICS : "menulis"
    COMMUNITY_TOPICS ||--o{ COMMUNITY_REPLIES : "balasan"
    USERS ||--o{ COMMUNITY_REPLIES : "membalas"
    COMMUNITY_REPLIES ||--o{ COMMUNITY_REPLIES : "parent"
    USERS ||--o{ CONTENT_REPORTS : "melapor"
```

## Struktur nested reply

```text
Topic
├── Reply A (parent_reply_id = NULL)
│   ├── Reply A.1 (parent_reply_id = A)
│   └── Reply A.2 (parent_reply_id = A)
└── Reply B (parent_reply_id = NULL)
    └── Reply B.1 (parent_reply_id = B)
```

## Invariant & batasan

| Invariant | Enforcement | Catatan |
|---|---|---|
| Parent reply harus satu topik | **Application** (D-24) | FK sederhana tidak bisa memeriksa `topic_id` parent |
| Satu keanggotaan per user per komunitas | DB UNIQUE(community_id,user_id) | Join ulang = update status |
| Tidak ada siklus parent | Application | Validasi parent id ≠ self/descendant |
| Konten dihapus = `status=removed` | Application | Baris tetap ada untuk audit |
| Laporan komunitas | `content_reports` (polymorphic) | Tanpa FK ke topik/balasan |

## Alasan provisional

| Bukti B1 | Dampak |
|---|---|
| 5 halaman `/komunitas*` ada, tetapi tidak ada UC untuk komunitas | Requirement formal tidak tersedia |
| Tidak ada PIC pada pembagian resmi | Tidak ada yang boleh dijadikan pemilik data |
| ERD lama hanya `KOMUNITAS` + `ANGGOTA_KOMUNITAS` (tanpa topik/balasan/laporan) | Schema lama tidak cukup |
| Data prototype lengkap (6 key localStorage, 3 komunitas, 6 topik, 8 balasan) | Kebutuhan persistence nyata, bukan spekulasi |

Keputusan untuk B3/B4: tunggu penetapan PIC (G-01) atau nyatakan domain di luar cakupan fondasi. Jangan menetapkan pemilik secara sepihak.