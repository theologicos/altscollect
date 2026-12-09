# FE-01: Development Team Directory & Portfolio Integration

## 1. Purpose and Scope

The **Development Team** page (`/team`) presents the AltsCollect project team inside the main application and connects visitors and instructors to each team member's **independently hosted personal portfolio website** (deployed on Netlify or InfinityFree).

- **AltsCollect Main System:** Hosts the taxi fleet/remittance system, authentication screens, and this public `/team` directory.
- **Individual Portfolios:** Remain completely separate on their own Netlify or InfinityFree deployments. AltsCollect never embeds, copies, or rebuilds those portfolios—it links out to them in a new browser tab (`target="_blank" rel="noopener noreferrer"`).

## 2. Files Created and Modified

### Created
- `config/team.php` — Central team member configuration array (name, role, bio, portfolio URL, platform label, optional avatar).
- `app/Controllers/TeamController.php` — Public controller loading `config/team.php`, validating HTTP/HTTPS portfolio URLs, computing fallback initials, and passing normalized data to the view.
- `resources/views/team/index.php` — Semantic, accessible HTML template for `/team`.
- `public/assets/css/team.css` — Responsive grid & card stylesheet aligned with AltsCollect's design tokens and accessibility standards.
- `docs/features/development-team.md` — Feature documentation.

### Modified
- `bootstrap/app.php` — Loads `app/Controllers/TeamController.php`.
- `routes/web.php` — Registers public route `GET /team` → `[TeamController::class, 'index']`.
- `app/helpers.php` — Adds the `'external-link'` SVG icon path to `icon()`.
- `resources/views/auth/login.php` — Adds a public link to `/team` below the sign-up prompt.
- `resources/views/auth/register.php` — Adds a public link to `/team` below the sign-in prompt.
- `public/assets/css/login.css` — Adds `.signup--secondary` spacing for the `/team` link on auth cards.

## 3. Route and Navigation Implementation

- **Public Route:** `GET /team` (accessible without signing in; does not check `$_SESSION['user_email']`).
- **Navigation Entry Points:**
  - Direct link on `/login` (`Meet Our Development Team`)
  - Direct link on `/register` (`Meet Our Development Team`)
  - Header navigation on `/team` links back to `/login`, `/register`, and `/dashboard` (when `$_SESSION['user_email']` is set).

## 4. Configuring Team Members & Portfolio URLs

All member entries live in `config/team.php`. Each entry uses:

```php
[
    'name'          => 'Full Name',
    'role'          => 'Project Role',       // '' renders "Role TBD"
    'bio'           => 'Short bio text...',  // '' renders pending placeholder
    'portfolio_url' => 'https://example...', // '' renders "Portfolio link pending"
    'platform'      => 'Netlify',            // Optional ('Netlify', 'InfinityFree', or '')
    'avatar'        => null,                 // Optional '/assets/images/team/file.jpg' or null for initials
]
```

- Only valid `http://` or `https://` URLs (validated by `TeamController::normalizePortfolioUrl()`) render as live external links.
- To add or update a member, edit `config/team.php`—no controller or view edits are required.

## 5. Verification & Testing Performed (2026-12-09)

- **PHP Syntax Lint (`php -l` under PHP 8.2.12):** Passed with 0 errors on all 8 created/modified PHP files (`config/team.php`, `TeamController.php`, `team/index.php`, `bootstrap/app.php`, `routes/web.php`, `app/helpers.php`, `auth/login.php`, `auth/register.php`).
- **Live HTTP Verification (`php -S 127.0.0.1:8085 -t public`, unauthenticated):**
  - `GET /team` → `200 OK` (11,510 bytes), zero PHP warnings/errors; rendered all 6 member names, Johan's live `https://johan-resume.page.gd` link with `target="_blank" rel="noopener noreferrer"`, and pending placeholders for unconfirmed fields.
  - `GET /assets/css/team.css` → `200 OK` (9,678 bytes).
  - `GET /login` → `200 OK` (contains `href="/team"`).
  - `GET /register` → `200 OK` (contains `href="/team"`).
  - Existing routes unaffected: `GET /dashboard` (`200 OK`), `GET /cashierdashboard` (`200 OK`), `GET /collections` (`200 OK`).

## 6. Known Limitations

- **Pending member details in `config/team.php`:**
  - Roles are pending (`Role TBD`) for `Josh Hebron` and `Kurt Philip Senalde`.
  - Short bios are pending for all 6 members.
  - Portfolio URLs are pending for 5 members (`Theodore Adanza`, `Josh Que`, `Josh Hebron`, `Neithan Deniel B Gula`, `Kurt Philip Senalde`).
- **XAMPP URL routing:** `Features/Frontend` uses root-relative paths (`/team`, `/assets/css/team.css`) without `public/.htaccess`. Serve locally via `php -S localhost:8000 -t public` or an Apache VirtualHost pointing to `public/`.
- **Future backend integration:** When `Features/Frontend` is ported onto `develop`/`feature/backend`, keep `GET /team` unguarded (do not attach `AuthMiddleware`) and update `App\Controllers\TeamController::index()` to accept `Request $request` (and check `$_SESSION['user']`).
