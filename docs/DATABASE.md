# AltsCollect — Database Schema & Migration Reference

## Engine & Connection Configuration

- **RDBMS:** MySQL / MariaDB (XAMPP local development; `utf8mb4` / `utf8mb4_unicode_ci`, InnoDB)
- **Driver:** PHP PDO (`App\Core\Database::get()`) with:
  - `PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION`
  - `PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC`
  - `PDO::ATTR_EMULATE_PREPARES => false`
- **Configuration:** Gitignored `.env` loaded by `config/config.php` and consumed by `config/database.php` (`DB_HOST`, `DB_PORT`, `DB_NAME`, `DB_USERNAME`, `DB_PASSWORD`).
- **Migration Runner:** `php bin/migrate.php` creates the database if missing, maintains the `migrations` tracking table, sorts `database/migrations/*.php` deterministically, and executes each pending migration once.

---

## Applied Migrations

| File | Purpose | Status |
| :--- | :--- | :--- |
| `001_create_users_table.php` | Creates base `users` table (`id`, `name`, `email`, `password`, timestamps). | Applied |
| `002_add_test_user.php` | Inserts initial dev user `admin@example.com` (password: `password`). | Applied |
| `003_update_users_for_rbac.php` | Adds `username`, `role` ENUM, `is_active`, `created_by` FK (`ON DELETE SET NULL`), composite index `idx_users_role_active`, trims legacy names, backfills `admin@example.com` as `fleet_administrator` / username `admin`, enforces `username NOT NULL UNIQUE`. | Applied |

*(Existing applied migrations `001` and `002` are never modified or re-run.)*

---

## Current Schema

### `migrations`

Tracks applied PHP migration filenames.

| Column | Type | Attributes |
| :--- | :--- | :--- |
| `id` | `BIGINT UNSIGNED` | `PRIMARY KEY`, `AUTO_INCREMENT` |
| `migration` | `VARCHAR(255)` | `NOT NULL`, `UNIQUE` |
| `executed_at` | `TIMESTAMP` | `DEFAULT CURRENT_TIMESTAMP` |

### `users`

Stores all system staff accounts. Public self-registration is disabled; accounts are created via `bin/create-admin.php`, `bin/seed.php` (local dev only), or by a `fleet_administrator` via `/users` or `/api/users`.

| Column | Type | Null | Key | Default | Description |
| :--- | :--- | :--- | :--- | :--- | :--- |
| `id` | `BIGINT UNSIGNED` | NO | PRI | `AUTO_INCREMENT` | Staff user primary key |
| `name` | `VARCHAR(255)` | NO | — | — | Display name |
| `username` | `VARCHAR(100)` | NO | UNI (`uq_users_username`) | — | Unique handle (`[A-Za-z0-9_.-]{3,100}`) |
| `email` | `VARCHAR(255)` | NO | UNI | — | Lowercased unique email address |
| `password` | `VARCHAR(255)` | NO | — | — | `password_hash(..., PASSWORD_DEFAULT)` hash |
| `role` | `ENUM('fleet_administrator','operations_manager','cashier')` | NO | MUL (`idx_users_role_active`) | `'cashier'` | Backend-enforced staff role |
| `is_active` | `TINYINT(1)` | NO | MUL (`idx_users_role_active`) | `1` | `1` = active, `0` = deactivated (cannot sign in) |
| `created_by` | `BIGINT UNSIGNED` | YES | MUL (`fk_users_created_by`) | `NULL` | Admin user ID who created this account (`ON DELETE SET NULL`) |
| `created_at` | `TIMESTAMP` | NO | — | `CURRENT_TIMESTAMP` | Row creation timestamp |
| `updated_at` | `TIMESTAMP` | NO | — | `CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP` | Last modification timestamp |

---

## Administrative CLI Utilities

### Create Initial Administrator (`bin/create-admin.php`)

CLI-only (`PHP_SAPI === 'cli'`). Accepts flags or interactive prompts without hardcoding production secrets in migrations:

```powershell
php bin/create-admin.php --name="Fleet Lead" --username=fleetlead --email=lead@altscollect.local --password="StrongPassword123!"
```

### Development Seeder (`bin/seed.php`)

CLI-only and guarded to `APP_ENV` in `['local', 'development', 'testing']`. Idempotently ensures one dev account per role exists:

| Role | Username | Email | Dev Password |
| :--- | :--- | :--- | :--- |
| `fleet_administrator` | `admin` | `admin@example.com` | `password` |
| `operations_manager` | `opsmanager` | `ops@altscollect.local` | `OpsPass123!` |
| `cashier` | `cashier01` | `cashier@altscollect.local` | `CashierPass123!` |

---

## phpMyAdmin SQL Import (`database/schema.sql` & `database/seed.sql`)

If you prefer importing via **phpMyAdmin** instead of running CLI migrations:

1. Open phpMyAdmin (`http://localhost/phpmyadmin`) → **Import** tab.
2. Import [database/schema.sql](../database/schema.sql) first:
   - Creates the `altscollect` database (`utf8mb4_unicode_ci`) if absent.
   - Creates `migrations` and `users` matching `001`–`003`.
   - Records `001_create_users_table.php`, `002_add_test_user.php`, and `003_update_users_for_rbac.php` in `migrations` (`INSERT IGNORE`) so later `php bin/migrate.php` runs do not re-execute applied steps.
3. Optional (local development / XAMPP only): Import [database/seed.sql](../database/seed.sql) second to idempotently insert the 3 local dev accounts (`admin`, `opsmanager`, `cashier01`) with valid PHP `PASSWORD_DEFAULT` bcrypt hashes.

---

## Planned Tables (Phases 3–5 — Not Yet Migrated)

- **Phase 3 (Fleet Master Data):** `owners`, `taxis`, `drivers`
- **Phase 4 (Cashier & Collections):** `collection_split_settings`, `collections` (with percentage & share snapshots)
- **Phase 5 (Financial Ledger):** `financial_records`
