# AltsCollect — Test & Verification Log

This log records only **executed** commands, builds, database checks, and live HTTP/API runs performed after final code edits.

---

## Phase 1 Baseline Verification (Commit `0efb386`)

- `npm run build`: Passed in 113 ms (`vite v8.3.8`, 0 warnings, 7 entries).
- `php -l`: 39 / 39 `.php` files passed with 0 errors.
- Live HTTP + MySQL checks: `GET /login`, `/team`, `/api/health`, `/dashboard`, `/cashierdashboard`, `/collections`, `/users`, `POST /login`, `POST /logout`, CSRF `403`, `/register` `404` all passed.

---

## Phase 2 Verification (Executed Against XAMPP MySQL `127.0.0.1:3306`, `altscollect`)

### 1. Database Migration & Development Seeder
- `php bin/migrate.php` (run 1): `Migrated: 003_update_users_for_rbac.php` (exit 0).
- `php bin/migrate.php` (run 2): Empty output / idempotent no-op (exit 0).
- `DESCRIBE users` verified columns: `id`, `name`, `username` (`NOT NULL`, `UNI`), `email` (`UNI`), `password`, `role` (`ENUM('fleet_administrator','operations_manager','cashier')`), `is_active`, `created_by` (`FK -> users(id)`), `created_at`, `updated_at`.
- `php bin/seed.php` (run 1 & run 2): Idempotently seeded `opsmanager` (`operations_manager`) and `cashier01` (`cashier`), keeping `admin` (`fleet_administrator`). Re-run skipped all 3 existing rows cleanly.
- `php bin/create-admin.php --help`: Printed CLI usage flags and exited 0.

### 2. Build & PHP Syntax Lint
- `npm.cmd run build` (`vite v8.3.8`): Passed in 135 ms, 0 warnings, 8 entries built into `public/build/.vite/manifest.json` (including `resources/css/users.css` -> `users-CLT06h_1.css`, 13.30 kB).
- `php -l` across all 48 `.php` files (excluding `vendor`/`node_modules`): **48 / 48 passed (`FAILED=0`)**.

### 3. Live End-to-End HTTP, RBAC, CSRF, API & MySQL Run (47/47 Checks Passed)
Executed via `php -S 127.0.0.1:8086 -t public` backed by live MySQL (`altscollect`):

- **Guest / Public / CSRF:**
  - `GET /api/health` → `200`
  - `GET /register` → `404` (public self-registration disabled)
  - `GET /team` → `200`
  - `GET /api/auth/me`, `GET /api/users` → `401`
  - `GET /dashboard`, `GET /users` → `302 /login`
  - `POST /api/auth/login` without CSRF → `403`
  - `GET /api/auth/csrf` → `200` with token; wrong password → `401`
- **Cashier Role (`cashier@altscollect.local`):**
  - `POST /login` (web) → `302 /cashierdashboard`
  - `GET /cashierdashboard`, `GET /collections` → `200`
  - `GET /dashboard`, `GET /users`, `GET /api/users` → `403`
  - `POST /api/auth/logout` → `200`
- **Operations Manager Role (`ops@altscollect.local`):**
  - `POST /api/auth/login` → `200` (`role = operations_manager`, no `password` key)
  - `GET /dashboard` → `200` (admin `/users` link omitted from sidebar)
  - `GET /collections` → `200`
  - `GET /cashierdashboard`, `GET /users`, `GET /api/users` → `403`
- **Fleet Administrator (`admin@example.com`) CRUD, Self-Profile & Security Guards:**
  - `POST /api/auth/login` → `200` (`role = fleet_administrator`, no `password` key)
  - `GET /dashboard` → `200` (renders `Staff Users` link + `<input id="role" ... readonly aria-readonly="true">`)
  - `GET /cashierdashboard` → `200`
  - `GET /users` → `200` (built `users.css` returned `200`)
  - `GET /api/users` → `200` (zero `password` fields returned)
  - `POST /api/users` invalid payload → `422`
  - `POST /api/users` valid staff creation → `201` (no `password` field); duplicate email & username → `409`
  - `GET /api/users/{id}` → `200`; `PUT /api/users/{id}` role update → `200`
  - Self-deactivation (`PATCH /api/users/{self}/status`) & self-demotion (`PUT /api/users/{self}`) → `422`
  - `PATCH /api/users/{id}/status` (`is_active: false`) → `200`; deactivated user login rejected (`403`)
  - `PUT /api/profile` with tampered `role: cashier` → `200` with `role` unchanged (`fleet_administrator`)
  - `PUT /api/profile/password` mismatch → `422`; valid password update → `200` + rotated CSRF; restored dev password cleanly
  - Temporary verification row removed; final `users` table count verified at 3 seeded rows (`VERIFICATION_FAILURES=0`).

### 4. phpMyAdmin SQL Import Verification (`database/schema.sql` & `database/seed.sql`)
Executed against a dedicated temporary database (`altscollect_sql_verify`) without altering live `altscollect`:
- `database/schema.sql` executed twice cleanly via `mysql.exe` (idempotent table creation + 3 rows in `migrations`: `001`–`003`).
- `database/seed.sql` executed twice cleanly via `mysql.exe` (idempotent insertion of `admin`, `opsmanager`, `cashier01`, with `created_by` FK linked to `admin`).
- PHP `password_verify()` passed against all 3 imported hashes (`admin@example.com`, `ops@altscollect.local`, `cashier@altscollect.local`).
- Temporary database `altscollect_sql_verify` dropped cleanly afterward (`SHOW DATABASES LIKE 'altscollect_sql_verify'` empty).

---

## Phase 3 Verification — Fleet Master Data (Executed Against XAMPP MySQL `127.0.0.1:3306`, `altscollect`)

### 1. Migrations, Seeder & phpMyAdmin SQL Import
- `php bin/migrate.php` (run 1): `Migrated: 004_create_owners_table.php`, `005_create_taxis_table.php`, `006_create_drivers_table.php` (exit 0).
- `php bin/migrate.php` (run 2): Empty output / idempotent no-op (exit 0).
- `php bin/seed.php` (run 1 & run 2): Idempotently seeded `5` owners, `6` taxis, and `6` drivers alongside the `3` dev user accounts; second run skipped all existing rows cleanly (`users=3, owners=5, taxis=6, drivers=6`).
- Temporary DB SQL verification (`altscollect_sql_verify`): `database/schema.sql` (2 runs) and `database/seed.sql` (2 runs) verified (`mig_cnt=6, users_cnt=3, owners_cnt=5, taxis_cnt=6, drivers_cnt=6`), then dropped (`TEMP_DB_CLEANUP=CLEAN`).

### 2. Vite Build & PHP Syntax Lint
- `npm.cmd run build` (`vite v8.3.8`): Passed in 136 ms, 0 warnings, 10 modules transformed (9 entry bundles generated in `public/build/.vite/manifest.json`, including `dashboard-KgV1CudY.css` 21.90 kB and `dashboard-DbdfVyAQ.js` 3.41 kB).
- `php -l` across all 57 `.php` files (excluding `vendor`/`node_modules`): **57 / 57 passed (`FAILED=0`)**.

### 3. Live End-to-End HTTP, RBAC, Fleet CRUD API & Web Dashboard Run (31/31 Checks Passed)
Executed via `php -S 127.0.0.1:8087 -t public` backed by live MySQL (`altscollect`):
- **Cashier Role (`cashier@altscollect.local`):** `GET /api/{owners,taxis,drivers}` → `200`; `POST` and `DELETE` → `403 Forbidden`.
- **Operations Manager Role (`ops@altscollect.local`):** `POST /api/drivers` → `201`; `PUT /api/drivers/{id}` → `200`; `DELETE /api/drivers/{id}` → `403`; `GET /dashboard` → `200` (omits admin-only delete buttons); web `POST /dashboard/action` `delete_driver` blocked cleanly (`302`).
- **Fleet Administrator (`admin@example.com`):**
  - `DELETE /api/drivers/{id}` → `200`; invalid `application_date` → `422`.
  - `POST /api/owners` → `201`; duplicate owner name → `409`.
  - `POST /api/taxis` invalid `owner_id` → `422`; valid lowercase create → `201` with uppercase `TX-99` / `VER-9901` normalization; duplicate `taxi_number` & `plate_number` → `409`.
  - `DELETE /api/owners/{id}` while taxi still assigned → `409 Conflict`.
  - `PUT /api/taxis/{id}` → `200`; `GET /dashboard` → `200` rendering live `VER-9902` / `Verify Owner Alpha` and built `dashboard.js` (`200`).
  - Web `POST /dashboard/action` `delete_taxi` → `302 /dashboard#taxi-management`; subsequent `DELETE /api/owners/{id}` → `200`.
  - Temporary verification rows removed; final DB counts verified (`users=3, owners=5, taxis=6, drivers=6`, `VERIFICATION_FAILURES=0`).

---

## Phase 4 Verification — Unified Role-Aware Sidebar, Split Settings & Cashier Collections (Executed Against XAMPP MySQL `127.0.0.1:3306`, `altscollect`)

### 1. Migrations, Seeder & phpMyAdmin SQL Import
- `php bin/migrate.php` (run 1): `Migrated: 007_create_collection_split_settings_table.php`, `008_create_collections_table.php` (exit 0).
- `php bin/migrate.php` (run 2): Empty output / idempotent no-op (exit 0).
- `php bin/seed.php` (run 1 & run 2): Idempotently ensured active `60.00 / 40.00` split setting and seeded 5 sample collections (`RC-0001`–`RC-0005`); second run skipped cleanly.
- Temporary DB SQL verification (`altscollect_sql_verify`): `database/schema.sql` (2 runs) and `database/seed.sql` (2 runs) verified (`mig_cnt=8, users_cnt=3, owners_cnt=5, taxis_cnt=6, drivers_cnt=6, split_cnt=1, col_cnt=5`), then dropped (`TEMP_DB_CLEANUP=CLEAN`).

### 2. Vite Build & PHP Syntax Lint
- `npm.cmd run build` (`vite v8.3.8`): Passed in 151 ms, 0 warnings, 11 modules transformed (including `cashier-BJ041qon.js`, `users-DqHbkjRr.css`, `cashier-CxB86dXL.css`).
- `php -l` across all 63 `.php` files (excluding `vendor`/`node_modules`): **63 / 63 passed (`FAILED=0`)**.

### 3. Live End-to-End Unified Sidebar, Split Validation, Collections & Option A Snapshot Run (24/24 Checks Passed)
Executed via `php -S 127.0.0.1:8088 -t public` backed by live MySQL (`altscollect`):
- **Unified Role-Aware Sidebar:**
  - `Fleet Administrator`: `/users` renders `<aside class="sidebar">` with `/dashboard`, `/cashierdashboard`, `/collections` and `users.css` (`200`); `/cashierdashboard` & `/collections` render `/dashboard` and `/users` links plus `Fleet Administrator` label; `/dashboard` renders `/collections` link and Split Configuration form.
  - `Operations Manager`: `/collections` renders `href="/dashboard"` and omits `/cashierdashboard` & `/users`.
  - `Cashier`: `/cashierdashboard` & `/collections` render Cashier sidebar without `/dashboard` or `/users`.
- **RBAC & Split Settings Validation:**
  - `Cashier` and `Operations Manager` rejected (`403`) on `PUT /api/settings/split`; `Cashier` rejected (`403`) on `/api/collections/day-close`; `Operations Manager` rejected (`403`) on `POST /api/collections`.
  - Admin `PUT /api/settings/split` negative `-10 / 110` and `60 / 50` (!= 100%) rejected (`422`).
- **Option A Historical Integrity, Centavo Rounding & Guards:**
  - Recorded Collection #1 (`100.01`, `Open`) under `60.00/40.00` → `201 Created`, `cooperative_share_amount = 60.01`, `owner_share_amount = 40.00`.
  - Updated active split to `50.00/50.00` (`PUT /api/settings/split` → `200`).
  - Recorded Collection #2 (`100.01`, `Closed`) under `50.00/50.00` → `201 Created`, `cooperative_share_amount = 50.01`, `owner_share_amount = 50.00`.
  - Closed Collection #1 (`PATCH /api/collections/{id}/close` → `200`): `status = Closed` while preserving original `60.00/40.00` snapshot (`60.01 / 40.00`).
  - Duplicate close → `409 Conflict`; `DELETE /api/taxis/1` while collections reference it → `409 Conflict`; Cashier web `POST /cashier/collections` → `302 /cashierdashboard#pending-payments`.
  - Temporary verification rows removed and default `60/40` split restored cleanly (`users=3, owners=5, taxis=6, drivers=6, split=1, collections=5`, `VERIFICATION_FAILURES=0`).

---

## Phase 5 Verification — Financial Records, Live Ledger & Reports / CSV Exports (Executed Against XAMPP MySQL `127.0.0.1:3306`, `altscollect`)

### 1. Migration, Seeder & phpMyAdmin SQL Import
- `php bin/migrate.php` (run 1 & run 2): Migrated `009_create_financial_records_table.php`; second run exited cleanly as an idempotent no-op.
- `php bin/seed.php` (run 1 & run 2): Idempotently seeded `6` sample current-month financial ledger rows (`RC-9620`–`RC-9510`); second run skipped all existing records cleanly.
- Temporary DB SQL verification (`altscollect_sql_verify`): `database/schema.sql` (2 runs) and `database/seed.sql` (2 runs) verified (`mig_cnt=9, users_cnt=3, owners_cnt=5, taxis_cnt=6, drivers_cnt=6, split_cnt=1, col_cnt=5, fin_cnt=6`), then dropped (`TEMP_DB_CLEANUP=CLEAN`).

### 2. Vite Build & PHP Syntax Lint
- `npm.cmd run build` (`vite v8.3.8`): Passed in 161 ms, 0 warnings, 11 modules transformed (`dashboard-DUHc38pP.js` 4.50 kB updated).
- `php -l` across all 67 `.php` files (excluding `vendor`/`node_modules`): **67 / 67 passed (`FAILED=0`)**.

### 3. Live End-to-End Financial API, RBAC, Posting, CSV Export & Dashboard Run (23/23 Checks Passed)
Executed via `php -S 127.0.0.1:8089 -t public` backed by live MySQL (`altscollect`):
- **Cashier Role (`cashier@altscollect.local`):** `GET /api/financial-records`, `GET /api/reports/summary`, and `GET /reports/export?type=financial` → `403 Forbidden`.
- **Operations Manager Role (`ops@altscollect.local`):**
  - `GET /api/financial-records` → `200`; `POST /api/financial-records` requesting `status: Posted` forced server-side to `Pending` with uppercase `VFY-OPS-01` (`201 Created`).
  - `PUT /api/financial-records/{id}`, `PATCH /api/financial-records/{id}/post`, and `DELETE /api/financial-records/{id}` → `403 Forbidden`.
  - `GET /api/reports/summary` → `200`; `GET /reports/export?type=financial` → `200 text/csv` with `=FORMULA_TEST` neutralized to `'=FORMULA_TEST`.
- **Fleet Administrator (`admin@example.com`):**
  - Duplicate `reference_code` → `409 Conflict`; invalid `record_date` / negative amount → `422`.
  - `PUT /api/financial-records/{id}` → `200`; `PATCH /api/financial-records/{id}/post` → `200` (`Posted`); duplicate post → `409`; `DELETE /api/financial-records/{id}` → `200`.
  - All 4 CSV exports (`collections`, `drivers`, `financial`, `fleet`) → `200 text/csv`; invalid `?type=bogus` → `400`.
  - `GET /dashboard` → `200` rendering live ledger row `RC-9620`, `/reports/export?type=financial` CSV links, and built `dashboard.js` (`200`).
  - Temporary `VFY-*` rows deleted cleanly; final DB counts verified (`3,5,6,6,1,5,6`, `VERIFICATION_FAILURES=0`).

---

## Phases 6 & 7 Final QA — Shared Sidebar, Mobile CSS, `/team` & Full Regression (Executed Against XAMPP MySQL `127.0.0.1:3306`, `altscollect`)

### 1. Vite Build, PHP Syntax Lint & Temporary SQL Import
- `npm.cmd run build` (`vite v8.3.8`): Passed in 176 ms, 0 warnings, 11 modules transformed (`users-C_byy7e6.css` 28.35 kB, `dashboard-jK7_CjCT.css` 22.13 kB, `cashier-2S2L9-M2.css` 15.26 kB).
- `php -l` across all 68 `.php` files (excluding `vendor`/`node_modules`): **68 / 68 passed (`FAILED=0`)**.
- Temporary DB SQL verification (`altscollect_sql_verify`): `database/schema.sql` (2 runs) and `database/seed.sql` (2 runs) passed (`mig_cnt=9, users_cnt=3, owners_cnt=5, taxis_cnt=6, drivers_cnt=6, split_cnt=1, col_cnt=5, fin_cnt=6`, `TEMP_DB_CLEANUP=CLEAN`).

### 2. Live End-to-End Cross-Role Sidebar, `/team`, CSS Bundle & API Regression (24/24 Checks Passed)
Executed via `php -S 127.0.0.1:8090 -t public` backed by live MySQL (`altscollect`):
- **Public `/team` & Auth Redirect Awareness:**
  - Guest `GET /team` → `200`, Johan's `https://johan-resume.page.gd` link with `target="_blank" rel="noopener noreferrer"`, and `Sign in` CTA; `GET /api/health` → `200`.
  - Signed-in `Cashier` `GET /team` → `200` linking to `/cashierdashboard` (`Cashier Desk`) with zero `/dashboard` links.
- **Unified `#app-sidebar` Across All 3 Roles & 4 Views:**
  - `Fleet Administrator`: `/dashboard`, `/users`, `/cashierdashboard`, `/collections` all render identical `#app-sidebar` (`aria-controls="app-sidebar"`, `#overview`, `/users`, `/cashierdashboard`, `/collections`, `/team`).
  - `Operations Manager`: `/dashboard` & `/collections` render `#app-sidebar` with `/collections` & `/team` and omit `/users` & `/cashierdashboard`.
  - `Cashier`: `/cashierdashboard` & `/collections` render `#app-sidebar` with `/cashierdashboard`, `/collections`, `/team` and omit `/dashboard` & `/users`.
  - `/users` renders `body.users-page` and `data-label` table cells; served `users-*.css` (`200`) includes `.users-page` visibility override; served `cashier-*.css` (`200`) includes `.nav-label` and `.nav-count`.
- **Full API & DB Regression Smoke:** `GET /api/auth/me`, `/api/users`, `/api/owners`, `/api/taxis`, `/api/drivers`, `/api/settings/split`, `/api/collections`, `/api/financial-records`, `/api/reports/summary` all returned `200` (`success: true`); `/reports/export?type=collections` returned `200 text/csv`; seeded DB counts verified (`3,5,6,6,1,5,6`, `VERIFICATION_FAILURES=0`).

---

## Documentation Sync & Uniform Dev Password Verification (`pass1234`)

- **PHP Syntax Lint (`php -l bin/seed.php`):** Passed (`No syntax errors detected`).
- **Live Dev Seeder (`php bin/seed.php --reset-passwords` & idempotent re-run):** Updated `admin@example.com`, `ops@altscollect.local`, and `cashier@altscollect.local` in live XAMPP MySQL (`altscollect`) to `pass1234`; second `php bin/seed.php` run skipped all existing rows cleanly.
- **Temporary DB SQL Verification (`altscollect_sql_verify`):**
  - Imported `database/schema.sql` (2 runs) and `database/seed.sql` (2 runs): verified `TEMP_COUNTS=9,3,5,6,6,1,5,6` and `password_verify('pass1234', ...)` passed for all 3 users (`active=1`).
  - Simulated legacy migration `002` overwrite (`admin@example.com` hash set to `'password'` and `is_active=0`), re-imported `database/seed.sql`, and verified `ON DUPLICATE KEY UPDATE` restored `pass1234` and `active=1`.
  - Dropped temporary DB (`TEMP_DB_CLEANUP=CLEAN`).
- **Live HTTP Auth Regression (`php -S 127.0.0.1:8091 -t public`):** Verified for all 3 seeded accounts that legacy passwords return `401 Unauthorized`, `pass1234` returns `200 OK` with the expected `role` and no `password` key, and `POST /api/auth/logout` returns `200 OK` (`HTTP_VERIFICATION_FAILURES=0`).
- **Documentation & Postman Integrity:** Verified `0` broken local markdown links across all 8 files (`README.md` + `docs/**/*.md`), `0` stale `OpsPass123`/`CashierPass123`/`001-008` matches in active docs/SQL/Postman files, and valid JSON parsing for both Postman collection and environment files.

---

## Phase 8 Verification — Live Operational Alerts, Cashier `/profile` Web UI & Cleanup (Executed Against XAMPP MySQL `127.0.0.1:3306`, `altscollect`)

- **Vite Production Build (`npm.cmd run build`):** Passed in `161 ms`, `0` warnings, `10` modules / `9` entries built into `public/build/.vite/manifest.json` (`dashboard-DIQtfb65.css` 24.24 kB, `dashboard-mkB0ZQiM.js` 5.19 kB; removed `register.css` cleanly).
- **PHP Syntax Lint (`php -l`):** Passed across all **69 / 69 `.php` files** (`FAILED=0`).
- **Markdown Link Integrity:** Verified `0` broken local links across all **8 markdown files** (`README.md` + `docs/**/*.md`).
- **Live HTTP & MySQL Verification (`php -S 127.0.0.1:8092 -t public`, `PHASE8_VERIFICATION_FAILURES=0`):**
  - Guest `GET /profile` → `302 /login`; Guest `GET /register` → `404`.
  - Cashier (`cashier@altscollect.local` / `pass1234`): `GET /cashierdashboard` → `200` with `/profile` sidebar + mobile quick-nav links; `GET /profile` → `200` rendering `body.profile-page`, `#app-sidebar`, read-only Role, built `dashboard-*.css` (`200`), and `POST /profile` / `POST /profile/password` forms; `POST /profile` updated name while ignoring tampered `role=fleet_administrator`; `POST /profile/password` rejected wrong current password and rotated CSRF on valid update (original name + `pass1234` restored cleanly).
  - Fleet Administrator (`admin@example.com` / `pass1234`): `GET /dashboard` → `200` rendering live `popovertarget="alerts-popover"`, `#alerts-popover`, ping badge matching live DB state (`openToday=0`, `pendingFinMonth=1` → `1 pending`), and built `dashboard-*.js` (`200`); `GET /profile` → `200`; `POST /dashboard/action` with removed `action=record_payment` → `302 /dashboard` with zero placeholder flash.

### Dashboard `#overview` Upgrade & Sidebar CSS Cleanup
- **Vite Build (`npm.cmd run build`) & `php -l`:** Built in `164 ms`, `0` warnings (`dashboard-DkXoqGQQ.css` 26.56 kB, `cashier-DruDCPP-.css` 15.68 kB); `php -l resources/views/dashboard/index.php` passed with 0 errors.
- **Live HTTP & CSS Verification (`php -S 127.0.0.1:8093 -t public`, `OVERVIEW_VERIFICATION_FAILURES=0`):** Verified `GET /dashboard` (`200`) renders enriched `#overview` (`Today's collections` live table, `Last 7 days` chart, `Active collection split`, `Monthly Financial Position`) and confirmed served `dashboard-*.css` and `cashier-*.css` include `.icon-btn.sidebar-close`, `.overview-grid`, and `scrollbar-color`.

### Redundancy & Polish Cleanup
- **Vite Build (`npm.cmd run build`) & `php -l`:** Built `9` modules / `8` entries in `149 ms`, `0` warnings (`app.css` removed cleanly); `php -l` passed on `cashierdashboard.php` and `errors/403.php`.
- **Live HTTP, Postman & Link Verification (`php -S 127.0.0.1:8094 -t public`, `CLEANUP_VERIFICATION_FAILURES=0`):** Verified Cashier `/cashierdashboard` (`200`, unwired bell removed), built `cashier-*.js` (`200`, duplicate split handler removed), `/dashboard` Cashier `403` page (`200`/`403`, no `app-*.css`), valid Postman JSON (`11` folders), and `0` broken local doc links.

### Weekly & Monthly Analytics Upgrade (`#reports` & `/api/reports/summary`)
- **PHP Lint & Vite Build:** Passed `php -l` on `Collection.php`, `DashboardController.php`, `ReportController.php`, `dashboard/index.php`, and `bin/seed.php`; `npm.cmd run build` passed in `156 ms` (`0` warnings, `dashboard-BxayFMdj.css` 27.53 kB).
- **Historical Seed & Temp DB SQL Verification (`altscollect_sql_verify`):** `php bin/seed.php` seeded `8` closed historical collections (`RC-0009`–`RC-0016`) and skipped cleanly on re-run; `schema.sql` (x2) + `seed.sql` (x2) verified `TEMP_SQL_COLLECTIONS=13 (historical=8)` (`TEMP_DB_CLEANUP=CLEAN`).
- **Live HTTP & JSON API Verification (`php -S 127.0.0.1:8095 -t public`, `ANALYTICS_VERIFICATION_FAILURES=0`):** Verified `GET /dashboard` (`200`) renders all 4 weekly/monthly KPI cards, 7-day & 6-month charts, and category breakdown; verified `GET /api/reports/summary` (`200`) returns `weekly_analytics` (`count=10, total=51400`), `monthly_analytics` (`6` months, `total=51400`), and exact Coop + Owner split reconciliation.
