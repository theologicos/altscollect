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
