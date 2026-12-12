# AltsCollect — Setup, Database Migration & Onboarding Guide

Step-by-step instructions for setting up **AltsCollect** locally on Windows / XAMPP, migrating and seeding the MySQL database, building frontend Vite assets, running the web server, signing in with the seeded staff accounts, and testing APIs with Postman.

---

## 1. Prerequisites

Verify that the following tools are available in your terminal (`PowerShell` or `Command Prompt`):

- **XAMPP** (Apache + MySQL / MariaDB 10.4+ and phpMyAdmin)
- **PHP 8.2+** with `pdo_mysql` enabled (included with modern XAMPP)
- **Node.js & npm** (for Vite CSS/JS bundling)

Quick check:

```powershell
php -v
node -v
npm -v
```

Make sure **MySQL** is started in the **XAMPP Control Panel** before migrating or launching the app. Start **Apache** as well if you plan to use phpMyAdmin or an Apache VirtualHost.

---

## 2. Environment Configuration (`.env`)

Copy [`.env.example`](../.env.example) to `.env` in the project root (`C:\xampp\htdocs\altscollect\.env`, gitignored):

```powershell
Copy-Item .env.example .env
```

Edit `.env` to match your local XAMPP MySQL settings:

```ini
DB_HOST=127.0.0.1
DB_PORT=3306
DB_NAME=altscollect
DB_USERNAME=root
DB_PASSWORD=
```

> **Note:** [`bin/seed.php`](../bin/seed.php) checks `APP_ENV` and defaults to `'local'` when `APP_ENV` is unset. If you set `APP_ENV`, keep it as `local`, `development`, or `testing` on development machines (the dev seeder refuses to run in `production`).

---

## 3. Database Setup & Migration

Choose **either Method A (phpMyAdmin GUI)** or **Method B (PHP CLI)**. Both produce the exact same 8-table schema (`migrations`, `users`, `owners`, `taxis`, `drivers`, `collection_split_settings`, `collections`, `financial_records`), pre-record migrations `001`–`009`, and load the exact same sample data.

### Method A — phpMyAdmin SQL Import (GUI / Quick Demo)

1. In the **XAMPP Control Panel**, start **Apache** and **MySQL**.
2. Open **phpMyAdmin** in your browser: `http://localhost/phpmyadmin`.
3. Click the **Import** tab at the top (no need to create the database first).
4. Click **Choose File**, select [`database/schema.sql`](../database/schema.sql), and click **Import** / **Go**.
   - Creates the `altscollect` database (`utf8mb4_unicode_ci`) if missing.
   - Creates all 8 tables with foreign keys, indexes, and `CHECK` constraints.
   - Inserts `001`–`009` into `migrations` so future `php bin/migrate.php` runs skip already-applied steps.
5. *(Local development / demo)* Click **Import** again, select [`database/seed.sql`](../database/seed.sql), and click **Import** / **Go**.
   - Inserts or updates all **3 local dev accounts** (each set to password **`pass1234`**), **5 owners**, **6 taxis**, **6 drivers**, the default **`60.00% / 40.00%`** split rule, **5 sample daily collections**, and **6 sample financial records**.
   - Safe to re-import: `users` rows use `ON DUPLICATE KEY UPDATE` (resetting those 3 dev passwords to `pass1234` and setting `is_active = 1`), and fleet/collection/ledger sample rows skip duplicates.

### Method B — PHP CLI Migration & Seeder (Terminal)

1. Run the database migrations (creates `altscollect` if absent and executes `001`–`009` in deterministic order):

```powershell
php bin/migrate.php
```

2. Seed the local development accounts and sample fleet/collection/ledger records:

```powershell
php bin/seed.php
```

- `bin/seed.php` sets password **`pass1234`** on all 3 dev accounts (and automatically upgrades the legacy `password` hash created by migration `002_add_test_user.php` on `admin@example.com`).
- Re-running `php bin/seed.php` skips existing records cleanly.

3. **Reset dev passwords back to `pass1234`** (for example, after testing password changes in Postman or the Settings UI):

```powershell
php bin/seed.php --reset-passwords
```

4. **Create a custom administrator account (CLI-only):**

```powershell
php bin/create-admin.php --name="Fleet Admin" --username=fleetlead --email=lead@altscollect.local --password="StrongPassword123!"
```

---

## 4. Build Frontend Assets (Vite)

AltsCollect compiles its CSS and JS entry points through **Vite** ([`vite.config.js`](../vite.config.js) + `App\Core\Vite`):

```powershell
npm install
npm run build
```

- `npm run build` outputs production bundles and the manifest to gitignored `public/build/.vite/manifest.json`. **You must run `npm run build` at least once** before opening the app unless `npm run dev` is running.
- For live CSS/JS hot-reload while developing frontend files:

```powershell
npm run dev
```

*(Note: When `npm run dev` is running, Vite writes `public/hot` automatically and cleans it up on exit.)*

---

## 5. Run the System Locally

### Option 1 — PHP Built-in Server (Fastest & Recommended)

Run from the repository root (`C:\xampp\htdocs\altscollect`):

```powershell
php -S localhost:8000 -t public
```

Open in your browser:

- **Login:** `http://localhost:8000/login`
- **Development Team (Public):** `http://localhost:8000/team`
- **API Health Check:** `http://localhost:8000/api/health`

### Option 2 — XAMPP Apache VirtualHost

If you want Apache to serve AltsCollect without running `php -S`:

1. Configure an Apache VirtualHost whose **`DocumentRoot` points directly to `C:\xampp\htdocs\altscollect\public`** (with `AllowOverride All` enabled so [`public/.htaccess`](../public/.htaccess) handles clean URLs).
2. Restart **Apache** in XAMPP.

> **Important:** Do **not** open `http://localhost/altscollect/public/` from a subfolder URL without a VirtualHost. Application routes (`/login`, `/dashboard`, `/cashierdashboard`, `/collections`, `/users`, `/team`) and compiled Vite asset URLs (`/build/...`) resolve from the host root (`/`).

---

## 6. Seeded Local Development Accounts

All three local development accounts share the same password (**`pass1234`**) for quick testing and evaluation across all three roles:

| Role | Display Name | Username | Email | Password | Default Landing Page | Key Capabilities |
| :--- | :--- | :--- | :--- | :--- | :--- | :--- |
| `fleet_administrator` | `AltsCollect Administrator` | `admin` | `admin@example.com` | `pass1234` | `/dashboard` | Full system access: Fleet Dashboard, Owners/Taxis/Drivers CRUD & Delete, Split % Config, Cashier Desk, Collections History, Financial Records CRUD/Post/Delete, CSV Reports, Staff Users (`/users`) |
| `operations_manager` | `Operations Manager` | `opsmanager` | `ops@altscollect.local` | `pass1234` | `/dashboard` | Fleet Dashboard: Create/Edit Owners, Taxis & Drivers, Close Collections & Day Close, Collections History, submit `Pending` Financial Records, view JSON & CSV Reports (no `/users`, `/cashierdashboard`, Split changes, or Deletes) |
| `cashier` | `Frontdesk Cashier` | `cashier01` | `cashier@altscollect.local` | `pass1234` | `/cashierdashboard` | Cashier Desk: Record daily taxi collections (snapshot split math), close Open collections, print Official Receipts, view Collections History, update own profile/password under **Account Settings (`/profile`)** (no `/dashboard`, `/users`, Financial Records, or Reports) |

> **Security Policy Reminder:**
> - **Public self-registration (`/register`) is intentionally disabled (`404`).** Visitors cannot register accounts themselves.
> - Only a signed-in **Fleet Administrator** can create, edit, or deactivate staff accounts under **Staff Users (`/users`)** (or via `php bin/create-admin.php`).
> - Never use `pass1234` or `database/seed.sql` on a public production server.

---

## 7. Seeded Sample Data & Key Routes

### Pre-Seeded Database Records

| Table | Seeded Count | Summary |
| :--- | :---: | :--- |
| `migrations` | `9` | `001` through `009` pre-recorded / applied |
| `users` | `3` | `admin`, `opsmanager`, `cashier01` (all active, password `pass1234`) |
| `owners` | `5` | Rivera Transport, Delgado Holdings, Santos Fleet, Mercado Transit, Cruz Mobility |
| `taxis` | `6` | `TX-01` through `TX-06` linked to seeded owners |
| `drivers` | `6` | `A. Bennett`, `C. Ortega`, `D. Kim`, `M. Adeyemi`, `S. Wallace`, `T. Nguyen` |
| `collection_split_settings` | `1` | Active baseline: `60.00%` Cooperative / `40.00%` Owner |
| `collections` | `13` | `5` dated today (`RC-0001`–`RC-0005`, `3` Open, `2` Closed) + `8` historical Closed rows (`-1..5d`, `-1..3m`) for weekly/monthly charts |
| `financial_records` | `6` | Current-month income & expense ledger items (`5` Posted, `1` Pending) |

### Key Web Routes

- `GET /login` — Staff Sign-In page
- `GET /team` — Public Development Team & Portfolio Directory (accessible without login)
- `GET /dashboard` — Fleet Dashboard (`fleet_administrator`, `operations_manager`)
- `GET /cashierdashboard` — Cashier Desk (`fleet_administrator`, `cashier`)
- `GET /collections` — Collections History & Printable Receipt modal (all 3 roles)
- `GET /profile` — Staff Account Settings & password UI (all 3 roles; role read-only)
- `GET /users` — Staff User Management (`fleet_administrator` only)
- `GET /reports/export?type={collections|drivers|financial|fleet}` — CSV report download (`fleet_administrator`, `operations_manager`)

---

## 8. Postman API Testing Quickstart

1. Start the local server (`php -S localhost:8000 -t public`) and ensure XAMPP MySQL is running.
2. In **Postman**, import both files:
   - Collection: [`docs/postman/AltsCollect.postman_collection.json`](postman/AltsCollect.postman_collection.json)
   - Environment: [`docs/postman/AltsCollect.local.postman_environment.example.json`](postman/AltsCollect.local.postman_environment.example.json)
3. Select the **AltsCollect Local (XAMPP / Dev Seeder)** environment in the top-right dropdown.
   - `base_url` defaults to `http://localhost:8000`.
   - `admin_password`, `ops_password`, and `cashier_password` are pre-set to `pass1234`.
4. Run requests in folder order (`00` → `10`):
   - Call **`GET /api/auth/csrf`** first (or any login request that refreshes `{{csrf_token}}`); Postman's cookie jar persists `PHPSESSID` and request scripts extract `csrf_token` automatically.
   - See [API & Route Reference](API.md) for every endpoint contract, status code, and RBAC matrix.

---

## 9. Troubleshooting

- **`Database connection failed` / `SQLSTATE[HY000] [2002]`:** Ensure **MySQL** is running in XAMPP Control Panel and `.env` matches `DB_HOST=127.0.0.1`, `DB_PORT=3306`, `DB_USERNAME=root`, `DB_PASSWORD=` (or your local password).
- **`Vite manifest not found` exception:** Run `npm install` then `npm run build` so `public/build/.vite/manifest.json` exists.
- **Unstyled pages or broken `/login` links under Apache:** You opened a subfolder URL instead of a `public/` VirtualHost. Use `php -S localhost:8000 -t public` and browse to `http://localhost:8000/login`.
- **Forgot or changed local dev passwords during testing:** Run `php bin/seed.php --reset-passwords` (or re-import [`database/seed.sql`](../database/seed.sql) in phpMyAdmin) to restore all 3 accounts to `pass1234`.

---

## Related Documentation

- [Project README](../README.md)
- [Database Schema & Migration Reference](DATABASE.md)
- [API & Route Reference](API.md)
- [Integration & Development Progress](PROGRESS.md)
- [Test & Verification Log](TEST_LOG.md)
- [Development Team Feature Doc](features/development-team.md)
