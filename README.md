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
     1. Import `database/schema.sql` to create `altscollect`, `migrations`, and `users` (pre-registers migrations `001`–`003`).
     2. Import `database/seed.sql` *(local development only)* to insert the 3 sample dev staff accounts.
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

## Implemented Routes (Phase 2 — Auth, RBAC & User Management)

- **Public:**
  - `GET /` — Redirects unauthenticated visitors to `/login`, `cashier` to `/cashierdashboard`, and `fleet_administrator`/`operations_manager` to `/dashboard`.
  - `GET /team` — Public Development Team directory linking to each member's separately hosted portfolio.
  - `GET /api/health` — JSON health check.
  - `GET /api/auth/csrf` — Issues/reads session CSRF token.
- **Authentication (Public self-registration is disabled; staff accounts are administrator-created):**
  - `GET /login`, `POST /login` — Session-based login (`is_active` check, role-based landing redirect, CSRF-protected).
  - `POST /logout` — Invalidates session and redirects to `/login` (CSRF-protected).
  - `POST /api/auth/login`, `POST /api/auth/logout`, `GET /api/auth/me` — JSON auth APIs.
- **Role-Protected Workspaces (`RoleMiddleware`):**
  - `GET /dashboard`, `POST /dashboard/action` — Fleet Dashboard (`fleet_administrator`, `operations_manager`; `save_profile` and `update_password` persist to MySQL; role field is read-only/ignored).
  - `GET /cashierdashboard` — Cashier Desk (`fleet_administrator`, `cashier`).
  - `GET /collections` — Collections History (all 3 authenticated staff roles).
  - `GET /users`, `POST /users`, `POST /users/{id}/update`, `POST /users/{id}/status` — Admin Staff User Management UI (`fleet_administrator` only).
- **Authenticated Profile & Admin User APIs:**
  - `PUT /api/profile`, `PUT /api/profile/password` — Self profile & password APIs (any authenticated user; cannot self-edit role).
  - `GET /api/users`, `GET /api/users/{id}`, `POST /api/users`, `PUT /api/users/{id}`, `PATCH /api/users/{id}/status` — Admin Staff CRUD API (`fleet_administrator` only).

## Documentation & Postman

- [docs/DATABASE.md](docs/DATABASE.md) — Applied migrations, `users` schema, and CLI utilities.
- [docs/API.md](docs/API.md) — Endpoint specifications, CSRF workflow, and role matrix.
- [docs/DESIGN_PROPOSALS.md](docs/DESIGN_PROPOSALS.md) — Confirmed RBAC & Phase 4 split-snapshot specifications.
- [docs/PROGRESS.md](docs/PROGRESS.md) — Integration and milestone progress.
- [docs/TEST_LOG.md](docs/TEST_LOG.md) — Executed build, lint, DB, and live HTTP/API verification records.
- [docs/postman/AltsCollect.postman_collection.json](docs/postman/AltsCollect.postman_collection.json) & [docs/postman/AltsCollect.local.postman_environment.example.json](docs/postman/AltsCollect.local.postman_environment.example.json) — Postman v2.1 suite.
