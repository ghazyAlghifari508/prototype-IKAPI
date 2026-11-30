# B8 / 04 — Development Accounts

Synthetic identities only. Every email ends in `@example.test`; no team member, customer or publisher address is used.

## 1. Credential initialization

Development passwords are **not** committed and never printed.

1. Add a local-only value to `.env` (never commit it):

   ```dotenv
   DEVELOPMENT_SEED_PASSWORD=<at least 12 characters>
   DEVELOPMENT_SEED_ALLOWED_DATABASES=ikapi_marketplace
   ```

2. Run the guarded seeder once:

   ```bash
   php artisan db:seed --class=DevelopmentSeeder
   ```

3. Log in through the real `POST /masuk` endpoint with any account below and that password. Administrator login uses `portal=admin` in the form, exactly like the B6 admin form.

Reruns do not reset a password changed by a developer. To reset explicitly, set `DEVELOPMENT_SEED_RESET_CREDENTIALS=true` for one run, then remove it.

## 2. Account inventory

| Stable identifier `users.email` | Name | Role | `users.status` | Email verified | Publisher approval | Intended use |
|---|---|---|---|---|---|---|
| `admin@example.test` | Administrator IKAPI Jawa Barat | admin | active | yes | — | Moderate, approve publishers, process withdrawals, audit |
| `buyer.a@example.test` | Ahmad Hidayat | buyer | active | yes | — | Primary buyer: cart, 8 orders, 4 owned books, progress, bookmarks, 3 reviews |
| `buyer.b@example.test` | Siti Nurhaliza | buyer | active | yes | — | Cross-buyer ownership: own cart/orders/entitlements/review |
| `buyer.empty@example.test` | Rina Kartika | buyer | active | yes | — | Empty cart, empty library, empty purchase history |
| `buyer.inactive@example.test` | Budi Santoso | buyer | inactive | yes | — | Account eligibility and login denial |
| `buyer.suspended@example.test` | Dewi Lestari | buyer | suspended | yes | — | Suspended account handling |
| `buyer.unverified@example.test` | Fajar Ashari | buyer | active | **no** | — | Email-verification-condition development |
| `publisher.a@example.test` | Asep Sunandar | publisher | active | yes | approved (`kiblat-buku-utama`) | Publisher portal, bank, 4 books, earnings/withdrawals |
| `publisher.b@example.test` | Ratna Juwita | publisher | active | yes | approved (`upi-press`) | Cross-publisher isolation, 4 books, finance |
| `publisher.c@example.test` | Didi Supardi | publisher | active | yes | approved (`itb-press`) | Third approved publisher, finance states |
| `publisher.d@example.test` | Yayat Sudaryat | publisher | active | yes | approved (`geger-sunten`) | Publisher without sales/withdrawals |
| `publisher.pending@example.test` | Syarif Hidayat | publisher | active | yes | pending (`angkasa-bandung`) | Approval/status-page, denied portal access |
| `publisher.rejected@example.test` | Nani Darmayanti | publisher | active | yes | rejected (`pustaka-pelangi`) | Rejected verification lifecycle |

## 3. Profile relationships

- Every buyer-role account has exactly one `buyer_profiles` row (including inactive/suspended/unverified).
- Every publisher-role account has exactly one `publisher_profiles` row.
- The administrator has no buyer or publisher profile, matching the approved architecture.
- Approved publishers A–D have one primary `publisher_bank_accounts` row with synthetic bank/account data. Pending and rejected publishers have no bank account.

## 4. Login verification status

Verified through the real B6 endpoint in `tests/Feature/Seeders/PicScenarioTest.php`:

| Case | Result |
|---|---|
| Active buyer | authenticated, redirect to library |
| Approved publisher | authenticated, redirect to publisher dashboard |
| Pending publisher | authenticated, redirect to publisher status page |
| Administrator (`portal=admin`) | authenticated, redirect to admin dashboard |
| Inactive buyer | denied; no session |
| Suspended buyer | denied; no session |
| Runtime middleware | inactive/suspended sessions are logged out by `EnsureAccountIsActive` |
| Password storage | every row stores a Laravel hash; plaintext never appears in the database |

There is no public endpoint, route or command that creates demo accounts; only the guarded CLI seeder does.

## 5. Security notes

- Do not reuse these emails or the development password outside a local/testing database.
- Do not put a real password in `.env.example`, documentation, test fixtures or commits.
- The dataset contains no real bank account, no real payment reference, and no real personal data.
