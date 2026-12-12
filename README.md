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
2. **Run database migrations (with XAMPP MySQL running):**
   ```powershell
   php bin/migrate.php
   ```
3. **Install Vite dependencies & build frontend assets:**
   ```powershell
   npm install
   npm run build
   ```
   - For active CSS/JS development with live reload, run:
     ```powershell
     npm run dev
     ```
     (`vite.config.js` writes `public/hot` while running so `App\Core\Vite` automatically serves from `http://127.0.0.1:5173`, and removes `public/hot` on exit so `App\Core\Vite` falls back to `public/build/.vite/manifest.json`.)
4. **Serve the application:**
   ```powershell
   php -S localhost:8000 -t public
   ```
   *(Or point an Apache VirtualHost `DocumentRoot` to `C:\xampp\htdocs\altscollect\public`; `public/.htaccess` is included for Apache `mod_rewrite`.)*

## Implemented Routes (Phase 1 Foundation)

- **Public:**
  - `GET /` — Redirects signed-in users to `/dashboard` and guests to `/login`.
  - `GET /team` — Public Development Team directory linking to each member's separately hosted portfolio.
  - `GET /api/health` — JSON health check (`{"success": true, ...}`).
- **Authentication (Public self-registration is disabled; staff accounts are administrator-created):**
  - `GET /login`, `POST /login` — Session-based login with CSRF protection and per-field validation.
  - `POST /logout` — Invalidates session and redirects to `/login` (CSRF-protected).
- **Authenticated (`AuthMiddleware` + `CsrfMiddleware` on state-changing requests):**
  - `GET /dashboard`, `POST /dashboard/action` — Fleet Dashboard UI (mock data until Phases 3–5).
  - `GET /cashierdashboard`, `GET /collections` — Cashier Desk & Collections History UI (mock data until Phase 4).
  - `GET /users` — Users hub placeholder (admin-controlled staff CRUD planned in Phase 2).

## Folder Structure

- `app/Controllers/` — Web & `Api/` controllers
- `app/Core/` — `Router`, `Controller`, `Model`, `Database`, `Request`, `Session`, `Middleware`, `ValidationException`, `Vite`
- `app/Middleware/` — `AuthMiddleware`, `GuestMiddleware`, `CsrfMiddleware`
- `app/Models/` — PDO models
- `bootstrap/` — `app.php` DI setup & `autoload.php`
- `config/` — `paths.php`, `config.php`, `database.php`, `team.php`
- `database/migrations/` — Sequential PHP migrations (`bin/migrate.php`)
- `public/` — Front controller (`index.php`), `.htaccess`, favicons, gitignored Vite `build/` & `hot`
- `resources/css/` & `resources/js/` — Vite source stylesheets and scripts
- `resources/views/` — Server-rendered PHP templates using `App\Core\Vite`
- `routes/web.php` — Web & API route definitions
- `docs/` — Progress, design proposals, and feature documentation
