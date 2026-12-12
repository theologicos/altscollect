# AltsCollect

Taxi fleet, driver remittance, and collection management system built with a custom PHP 8 MVC architecture, MySQL (PDO), and Vite frontend asset bundling.

## Branch Structure

- `feature/fullstack-integration` — Active integration branch combining the `feature/backend` MVC/PDO + Vite core with the `Features/Frontend` UI.
- `feature/backend` — Original backend foundation (preserved untouched).
- `Features/Frontend` — Original frontend UI prototype including `/team` (preserved untouched).

## Prerequisites

- PHP 8.2+ (XAMPP PHP CLI / Apache)
- MySQL / MariaDB (XAMPP)
- Node.js & npm (for Vite asset bundling)

## Local Setup (XAMPP Workflow)

1. **Configure environment:** Copy `.env.example` to `.env` (gitignored) and set your local MySQL credentials:
   ```ini
   DB_HOST=127.0.0.1
   DB_PORT=3306
   DB_NAME=altscollect
   DB_USERNAME=root
   DB_PASSWORD=
   ```
2. **Initialize database schema & accounts (choose CLI or phpMyAdmin):**
   - **Option A — PHP CLI (recommended):**
     ```powershell
     php bin/migrate.php
     php bin/seed.php
     ```
     Or create an administrator directly without seeding dev accounts:
     ```powershell
     php bin/create-admin.php --name="Fleet Admin" --username=admin2 --email=admin2@altscollect.local --password="StrongPassword123!"
     ```
   - **Option B — phpMyAdmin SQL Import:**
     1. Import `database/schema.sql` to create `altscollect` and all 8 tables (`migrations`, `users`, `owners`, `taxis`, `drivers`, `collection_split_settings`, `collections`, `financial_records`), pre-registering migrations `001`–`009`.
     2. Import `database/seed.sql` *(local development only)* to insert/update the 3 local dev staff accounts (all password **`pass1234`**) plus 5 sample owners, 6 taxis, 6 drivers, the default `60.00/40.00` split setting, 13 collections (5 today + 8 historical trend rows), and 6 financial records.
   - **Seeded Dev Accounts (password `pass1234` for all three):** `admin@example.com` (`fleet_administrator`), `ops@altscollect.local` (`operations_manager`), and `cashier@altscollect.local` (`cashier`). See [docs/SETUP_GUIDE.md](docs/SETUP_GUIDE.md) for the complete walkthrough, password reset flag (`--reset-passwords`), and troubleshooting.
3. **Install Vite dependencies & build frontend assets:**
   ```powershell
   npm install
   npm run build
   ```
   - For active CSS/JS development with live reload, run `npm run dev` (`vite.config.js` manages `public/hot` automatically).
4. **Serve the application:**
   ```powershell
   php -S localhost:8000 -t public
   ```
   *(Or point an Apache VirtualHost `DocumentRoot` to `C:\xampp\htdocs\altscollect\public`; `public/.htaccess` is included for Apache `mod_rewrite`.)*

## Implemented Routes (Complete System — Phases 1–8)

- **Public:**
  - `GET /` — Redirects unauthenticated visitors to `/login`, `cashier` to `/cashierdashboard`, and `fleet_administrator`/`operations_manager` to `/dashboard`.
  - `GET /team` — Public Development Team directory linking to each member's separately hosted portfolio (role-aware home button when already signed in).
  - `GET /api/health` — JSON health check.
  - `GET /api/auth/csrf` — Issues/reads session CSRF token.
- **Authentication (Public self-registration is disabled; staff accounts are administrator-created):**
  - `GET /login`, `POST /login` — Session-based login (`is_active` check, role-based landing redirect, CSRF-protected).
  - `POST /logout` — Invalidates session and redirects to `/login` (CSRF-protected).
  - `POST /api/auth/login`, `POST /api/auth/logout`, `GET /api/auth/me` — JSON auth APIs.
- **Role-Protected Workspaces (Single Shared Role-Aware Sidebar `partials/sidebar.php`):**
  - `GET /dashboard`, `POST /dashboard/action` — Fleet Dashboard (`fleet_administrator`, `operations_manager`; enriched `#overview` summary, live operational alerts popover, Owners/Taxis/Drivers CRUD, live Daily Collections & Owner aggregates, transactional Day Close, Admin-only Split Configuration, live Financial Records CRUD/posting, Weekly/Monthly `#reports` analytics & CSV export links).
  - `GET /reports/export?type={collections|drivers|financial|fleet}` — Authenticated CSV export (`fleet_administrator`, `operations_manager`).
  - `GET /cashierdashboard`, `POST /cashier/collections` — Cashier Desk (`fleet_administrator`, `cashier`).
  - `GET /collections`, `POST /cashier/collections/{id}/close` — Collections History & Printable Official Receipt modal (all 3 staff roles).
  - `GET /profile`, `POST /profile`, `POST /profile/password` — Authenticated Staff Self-Profile & Password Settings UI (all 3 staff roles; role stays read-only).
  - `GET /users`, `POST /users`, `POST /users/{id}/update`, `POST /users/{id}/status` — Admin Staff User Management UI (`fleet_administrator` only).
- **Authenticated JSON REST APIs:**
  - `PUT /api/profile`, `PUT /api/profile/password` — Self profile & password APIs (any authenticated user; cannot self-edit role).
  - `/api/users*` — Admin Staff CRUD API (`fleet_administrator` only).
  - `/api/owners*`, `/api/taxis*`, `/api/drivers*` — Fleet Master Data REST APIs (`GET` all staff; `POST`/`PUT` Admin & Ops Manager; `DELETE` Admin only).
  - `GET /api/settings/split` (`Roles::ALL`), `PUT /api/settings/split` (`fleet_administrator` only) — Configurable cooperative/owner split rates with audit history.
  - `GET /api/collections*`, `POST /api/collections`, `PATCH /api/collections/{id}/close`, `POST /api/collections/day-close` — Transactional collections & historical snapshot APIs.
  - `/api/financial-records*`, `GET /api/reports/summary` — Live ledger CRUD/approval and live JSON report summaries (`daily_collections`, `weekly_analytics`, `monthly_analytics`, `driver_performance`, `monthly_financial_statement`, `fleet_utilization`; `fleet_administrator`, `operations_manager`, with `PUT`/`PATCH .../post`/`DELETE` Admin only).

## Documentation & Postman

- [docs/SETUP_GUIDE.md](docs/SETUP_GUIDE.md) — Step-by-step XAMPP setup, `schema.sql` / CLI migration guide, Vite build, seeded account credentials (`pass1234`), and Postman quickstart.
- [docs/DATABASE.md](docs/DATABASE.md) — Applied migrations (`001`–`009`), full 8-table schema, phpMyAdmin SQL import, and CLI utilities.
- [docs/API.md](docs/API.md) — Endpoint specifications, CSRF workflow, and role matrix.
- [docs/DESIGN_PROPOSALS.md](docs/DESIGN_PROPOSALS.md) — Historical RBAC & Phase 4 split-snapshot specifications.
- [docs/PROGRESS.md](docs/PROGRESS.md) — Integration and milestone progress.
- [docs/TEST_LOG.md](docs/TEST_LOG.md) — Executed build, lint, DB, and live HTTP/API verification records.
- [docs/features/development-team.md](docs/features/development-team.md) — Public `/team` directory and external portfolio link configuration.
- [docs/postman/AltsCollect.postman_collection.json](docs/postman/AltsCollect.postman_collection.json) & [docs/postman/AltsCollect.local.postman_environment.example.json](docs/postman/AltsCollect.local.postman_environment.example.json) — Postman v2.1 suite.
