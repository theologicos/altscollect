# AltsCollect — Phase 2–4 Design Proposals (Historical Design Record)

> **Status Note:** This document captures the design specifications prepared ahead of Phases 2–4 and subsequently approved and implemented across Phases 2–7. For the authoritative live implementation contracts, see [SETUP_GUIDE.md](SETUP_GUIDE.md), [API.md](API.md), and [DATABASE.md](DATABASE.md) *(note: implemented staff passwords enforce a minimum of 8 characters)*.

All proposals below reflect the confirmed project architecture and approved Phase 2 decisions:
1. Only administrators create staff accounts (no public registration).
2. Retain the 3 roles (`Fleet administrator`, `Operations manager`, `Cashier`) with explicit, backend-enforced permissions (`RoleMiddleware` active in Phase 2).
3. Configurable cooperative/owner collection percentages with **Option A (Snapshot at Creation)** approved for Phase 4 implementation.
4. Keep Vite (`vite.config.js` + `App\Core\Vite`).

---

## 1. Administrator Account Creation & Initial Setup Design

### Initial First-Administrator Setup (No Public Endpoint, No Production Secrets in Migrations)
- **Leave existing `001_create_users_table.php` and `002_add_test_user.php` untouched** (already applied on dev DBs).
- **New migration `003_update_users_for_rbac.php`:**
  - Adds `username VARCHAR(100) NULL UNIQUE`, `role VARCHAR(50) NOT NULL DEFAULT 'cashier'`, `is_active TINYINT(1) NOT NULL DEFAULT 1`, `created_by BIGINT UNSIGNED NULL` (self-referencing FK → `users(id)` `ON DELETE SET NULL`).
  - Backfills existing `admin@example.com` row (`name = 'Admin'`, `username = 'admin'`, `role = 'fleet_administrator'`) without hardcoding new passwords.
- **Secure First-Admin CLI Tool (`bin/create-admin.php`):**
  - CLI-only (`php_sapi_name() === 'cli'`), refuses HTTP execution.
  - Prompts interactively (or accepts explicit CLI flags `--name`, `--username`, `--email`, `--password`) to create the initial `fleet_administrator` account with `password_hash(..., PASSWORD_DEFAULT)`.
- **Dev-Only Seeder (`bin/seed.php`):**
  - Clearly marked development-only; seeds sample `Fleet administrator`, `Operations manager`, and `Cashier` accounts for local XAMPP testing and Postman runs.

### Administrator-Controlled Staff Management (`/users` + `/api/users`)
- **Public `/register` remains disabled (404).**
- Repurpose `resources/views/auth/register.php` (or move into `resources/views/users/create.php` / modal on `/users`) as an **Administrator-only Staff Account Form** protected by `AuthMiddleware`, `RoleMiddleware(['fleet_administrator'])`, and `CsrfMiddleware`.
- **Operations supported for Admins only:**
  - `GET /users` & `GET /api/users` — List staff accounts (never returning `password`).
  - `POST /users` & `POST /api/users` — Create staff account (`name`, `username`, `email`, `password` min 12 chars, `role`). Enforce unique `email` and `username` (422/409 on duplicate).
  - `PUT /api/users/{id}` — Update `name`, `username`, `email`, `role`, or optional password reset.
  - `PATCH /api/users/{id}/status` — Activate/deactivate (`is_active = 0/1`); blocked from deactivating or demoting oneself if no other active administrator exists.
- **`User::toPublicArray(array $user)` helper:** Strips `password` everywhere before returning JSON or passing to views.
- **Inactive account login guard:** `AuthController::login()` rejects `is_active = 0` accounts with a generic error.

---

## 2. Role-Permission Matrix (Phase 2 Active Baseline — Confirmed Defaults)

Internal role keys mapped to existing UI labels:
- `fleet_administrator` → **Fleet Administrator**
- `operations_manager` → **Operations Manager**
- `cashier` → **Cashier**

| Module / Capability | `Fleet administrator` | `Operations manager` | `Cashier` | Backend Enforcement Note |
| :--- | :--- | :--- | :--- | :--- |
| **Dashboard Overview (`/dashboard`)** | Full view (all KPIs & modules) | Operational view (Fleet + Daily Collections + Reports) | Redirected to `/cashierdashboard` (or denied `403` on `/dashboard`) | `RoleMiddleware` on `/dashboard` + `/api/dashboard/*` |
| **User Management (`/users`, `/api/users`)** | **Create, View, Edit, Activate/Deactivate, Assign Roles** | No access (`403`) | No access (`403`) | Admin-only; users cannot edit their own `role` |
| **Owners (`/api/owners`)** | **Create, View, Edit, Delete/Archive** | **Create, View, Edit** *(Delete: confirm if allowed?)* | View list only (read-only via taxi lookup) | `RoleMiddleware` per HTTP method |
| **Taxis (`/api/taxis`)** | **Create, View, Edit, Delete/Archive** | **Create, View, Edit** | View active taxis (for payment dropdown) | `RoleMiddleware` per HTTP method |
| **Drivers (`/api/drivers`)** | **Create, View, Edit, Delete/Archive** | **Create, View, Edit** | View active drivers (for payment dropdown) | `RoleMiddleware` per HTTP method |
| **Collections (`/cashierdashboard`, `/collections`, `/api/collections`)** | **View all, Create, Close, Void/Adjust** | **View all, Close/Verify** *(Create: confirm if allowed?)* | **Create, View today's/own/all collections, Close Open collections, Print Receipts** | `recorded_by` always set server-side from `$_SESSION['user']['id']` |
| **Remittances / Split Settings (`/api/settings/split`)** | **View & Update split %** | View current split % | View split breakdown on Cashier Desk only | Only `fleet_administrator` may change split % |
| **Financial Records (`/api/financial-records`)** | **Create, View, Edit, Post/Approve** | **View & Create expenses** *(or View only — confirm?)* | No access (`403`) | Admin-restricted posting/editing recommended |
| **Reports & Exports (`/api/reports/*`, CSV)** | **View & Export all** | **View & Export operational & collection reports** | Print individual collection receipts only | Role-checked export endpoints |
| **Profile & Account Settings** | Edit own `name`, `username`, `email`, `password` (**Role read-only**) | Edit own `name`, `username`, `email`, `password` (**Role read-only**) | Edit own `name`, `username`, `email`, `password` (**Role read-only**) | Backend ignores any `role` field in self-profile requests |

### Questions for You to Confirm on This Matrix
1. Can **Operations manager** access **Financial Records** (view-only, create, or no access)?
2. Can **Operations manager** delete Owners/Taxis/Drivers, or only Create/Edit?
3. Can **Fleet administrator** also record collections on `/cashierdashboard`, or is creating collections Cashier-only while Admin oversees/adjusts?

---

## 3. Proposed Database Design for Configurable Collection Percentages

### Table A: `collection_split_settings` (Configuration + Full Audit History)
Instead of overwriting a single row (which loses audit history), each update inserts a new active configuration row inside a transaction:

```sql
CREATE TABLE collection_split_settings (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    cooperative_percent DECIMAL(5,2) NOT NULL,
    owner_percent DECIMAL(5,2) NOT NULL,
    is_active TINYINT(1) NOT NULL DEFAULT 1,
    effective_from TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_by BIGINT UNSIGNED NOT NULL,
    notes VARCHAR(255) NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT chk_split_nonnegative CHECK (cooperative_percent >= 0 AND owner_percent >= 0),
    CONSTRAINT chk_split_total_100 CHECK (cooperative_percent + owner_percent = 100.00),
    CONSTRAINT fk_split_updated_by FOREIGN KEY (updated_by) REFERENCES users(id) ON DELETE RESTRICT,
    INDEX idx_split_active (is_active, effective_from)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
```
- Initial migration seeds the default baseline row (`60.00` cooperative / `40.00` owner) or lets the first admin configure it before recording collections (pending your preference).
- **Updating percentages (inside a DB transaction):**
  1. Server validates `cooperative_percent >= 0`, `owner_percent >= 0`, numeric max 2 decimals, and `round(coop + owner, 2) === 100.00`.
  2. Sets `is_active = 0` on previous active row(s).
  3. Inserts a new row with `is_active = 1`, `updated_by = $_SESSION['user']['id']`, `effective_from = NOW()`, preserving full audit trail of who changed it and when.

### Table B: Snapshot Columns on `collections` (Historical Integrity)
Every row in `collections` stores the **exact percentage snapshot and computed amounts** alongside the original `amount`:

```sql
-- Key financial & snapshot columns inside collections:
amount                       DECIMAL(12,2) NOT NULL,
split_setting_id             BIGINT UNSIGNED NOT NULL,   -- FK -> collection_split_settings(id)
cooperative_percent_snapshot DECIMAL(5,2) NOT NULL,      -- e.g. 60.00
owner_percent_snapshot       DECIMAL(5,2) NOT NULL,      -- e.g. 40.00
cooperative_share_amount     DECIMAL(12,2) NOT NULL,     -- computed & persisted
owner_share_amount           DECIMAL(12,2) NOT NULL,     -- amount - cooperative_share_amount
status                       ENUM('Open','Closed') NOT NULL DEFAULT 'Open',
closed_at                    TIMESTAMP NULL,
closed_by                    BIGINT UNSIGNED NULL,
```

### Confirmed Policy for Phase 4 (2026-12-12)
- **Approved: Option A (Snapshot at Creation).** Every collection captures `split_setting_id`, `cooperative_percent_snapshot`, `owner_percent_snapshot`, and the calculated `cooperative_share_amount` / `owner_share_amount` inside a database transaction at creation time so historical and open collections never shift retroactively when rates are updated.

---

## 4. Historical Collection Calculation & Rounding Strategy

- **Exact Integer Centavo Arithmetic (No Binary Float Errors):**
  1. Convert `amount` to integer cents/centavos: `$totalCents = (int) round((float) $amount * 100, 0, PHP_ROUND_HALF_UP)`.
  2. Convert `cooperative_percent` to basis points (hundredths of a percent): `$coopBps = (int) round((float) $coopPercent * 100, 0, PHP_ROUND_HALF_UP)` (so `60.00%` = `6000`, `100.00%` = `10000`).
  3. Compute cooperative share in centavos using integer half-up division:
     `$coopCents = intdiv(($totalCents * $coopBps) + 5000, 10000);`
  4. **Residual Assignment for Exact Reconciliation:**
     `$ownerCents = $totalCents - $coopCents;`
  5. Convert back to `DECIMAL(12,2)` strings (`number_format($cents / 100, 2, '.', '')`).
- **Why this guarantees financial integrity:**
  - `cooperative_share_amount + owner_share_amount` ALWAYS equals `amount` down to the exact centavo (zero `0.01` rounding discrepancies — e.g., on `0.01` at `50/50`, cooperative gets `0.01` via half-up and owner gets `0.00`, sum = `0.01`).
  - Wrapped in `$db->beginTransaction()` / `commit()` / `rollBack()` when reading the active `collection_split_settings` row (`SELECT ... FOR UPDATE` or consistent transaction snapshot) and inserting/finalizing the `collections` row.
  - All historical reports, Cashier Desk summaries, and Receipts read `cooperative_share_amount`, `owner_share_amount`, and the stored `*_percent_snapshot` columns directly — **never recalculating old collections from the current `collection_split_settings` row**.

---

## 5. Updated Vite Integration Plan (Implemented in Phase 1)

- **Source location:** `resources/css/{app,login,register,dashboard,cashier,team}.css` and `resources/js/mobile-nav.js` (single source of truth; no duplicate `public/assets/`).
- **Config (`vite.config.js`):**
  - Registers all 7 entries under `build.rollupOptions.input`.
  - Sets `publicDir: false`, `build.outDir: 'public/build'`, `manifest: true`.
  - Uses an inline `hotFilePlugin` writing `public/hot` on dev server start (`http://127.0.0.1:5173`) and cleaning it up on exit.
- **PHP Helper (`app/Core/Vite.php`):**
  - `Vite::devClient()` + `Vite::asset($entry)` transparently serve from `127.0.0.1:5173` when `public/hot` exists, or from `public/build/.vite/manifest.json` in production/XAMPP mode, with a clear exception if neither exists.
- **Gitignore:** `node_modules/`, `public/build/`, and `public/hot` are ignored.
- **Commands:**
  - Install: `npm install`
  - Dev HMR: `npm run dev`
  - Production build: `npm run build`

---

## 6. Updated Postman Testing Plan

- **Structure (`AltsCollect.postman_collection.json` + `AltsCollect.local.postman_environment.example.json`):**
  - `00 - Public & Health` (`GET /api/health`, `GET /team`, verify `/register` returns `404`)
  - `01 - Auth & Session` (`POST /login` for Admin/Ops/Cashier, invalid creds, missing CSRF `403`, `POST /logout`, `GET /logout` `404`)
  - `02 - Admin User Management` (`GET/POST /api/users`, `PUT /api/users/{id}`, `PATCH /api/users/{id}/status`; duplicate email/username `422`/`409`; verify `password` never returned; verify Cashier & Ops Manager get `403`; verify inactive user cannot log in)
  - `03 - Owners CRUD` (Admin & Ops allowed; Cashier `403`)
  - `04 - Taxis CRUD` (FK `owner_id` check; duplicate `plate_number`/`taxi_number` check)
  - `05 - Drivers CRUD`
  - `06 - Split Configuration` (`PATCH/POST /api/settings/split` — valid `55/45`, negative `-10/110` rejected `422`, `60/50` != 100% rejected `422`, Cashier/Ops rejected `403`)
  - `07 - Cashier Collections & Historical Integrity` (create collection under `60/40`, verify exact amounts + snapshots, update split to `50/50`, verify older collection keeps `60/40` amounts untouched while new collection uses `50/50`, test rounding edge cases like `100.01`)
  - `08 - Financial Records, Dashboard Aggregates & Profile` (verify self-role modification is rejected/ignored)
- **Authentication & CSRF in Postman:**
  - Uses Postman Cookie Jar (`PHPSESSID`) + a pre-request/test script extracting `_csrf_token` into `{{csrf_token}}` (`X-CSRF-Token` header for JSON APIs, `_csrf_token` field for form tests).
