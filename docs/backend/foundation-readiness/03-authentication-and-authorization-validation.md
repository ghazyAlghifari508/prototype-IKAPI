# B12 / 03 — Authentication and Authorization Validation

## 1. Authentication mechanism

- Laravel native session authentication (`web` guard, `users` provider), shared by buyer, publisher and administrator portals; no separate guard was introduced.
- Login uses `LoginRequest` with credential verification, session regeneration and a named rate limiter (`login`) keyed by submitted email + client IP.
- Logout invalidates the session and regenerates the CSRF token through the shared B6 endpoint.
- `EnsureAccountIsActive` re-checks account status on every protected request and logs out inactive/suspended accounts.

## 2. Executed authentication scenarios

| Scenario | Coverage | Result |
|---|---|---|
| Valid buyer, publisher, administrator credentials | `AuthenticationTest` | PASS |
| Wrong password / unknown account | `AuthenticationTest`, `AuthenticationSecurityTest` | PASS |
| Inactive/suspended account denial | `AccountEligibilityTest` | PASS |
| Session continuity and identity retrieval | `AuthenticationTest` | PASS |
| Logout and session invalidation | `LogoutTest` | PASS |
| Login throttling | `LoginRateLimitingTest` | PASS |
| Demo identity cannot become a real session | `DemoIsolationTest` + absence of demo auth writes | PASS |
| Seeded development credentials | 13 seeded accounts, all bcrypt-verified against the run password | PASS |

## 3. Authorization mechanisms

- Middleware aliases registered in `bootstrap/app.php`: `role`, `active`, `publisher.approved`.
- Policies: 21 classes; Laravel auto-discovery pairs them with models. No orphan policies were found.
- Global Gate `readBook` checks an active `book_entitlements` row for the authenticated user and book.
- Route groups apply `auth`, `active`, `role:*` and `publisher.approved` where intended; 55 routes registered, 0 duplicate names.

## 4. Executed authorization scenarios

| Scenario | Coverage | Result |
|---|---|---|
| Guest vs protected routes | `RouteProtectionTest` | PASS |
| Buyer vs publisher/admin operations | `RoleAccessTest` | PASS |
| Account eligibility after status change | `AccountEligibilityTest` | PASS |
| Pending/rejected publisher portal access | `PublisherEligibilityTest` | PASS |
| Cross-buyer carts, orders, payments, entitlements, progress, bookmarks, reviews | `BuyerOwnershipTest`, `EntitlementAuthorizationTest` | PASS |
| Cross-publisher books, profiles, bank accounts, earnings, withdrawals, review replies | `PublisherOwnershipTest`, `CommerceAndContentAuthorizationTest` | PASS |
| Review/reply moderation boundaries | `CommerceAndContentAuthorizationTest` | PASS |
| Unauthorized entitlement access | `EntitlementAuthorizationTest`, `readBook` Gate | PASS |

## 5. Demo-to-real boundary

- `App\Support\Frontend\DemoPreview::enabled()` hard-returns false in production regardless of configuration or browser input.
- The identity context exposes only display fields (`authenticated`, `role`, `name`, `initials`, `email`, `portal`) and no session/password/token/id data.
- Automated tests confirm the demo flag and chatbot are rendered only in allowed environments and never in production.

## 6. Remaining enforcement boundaries

- Future feature endpoints still need to call the existing policies/Gate; B12 validates policy behaviour, not unimplemented controllers.
- Registration, password reset, profile management and administrator features remain PIC implementation work.
- No browser-level penetration test was performed; this is a focused foundation review.
