# FE-01: Development Team Directory & Portfolio Integration

## 1. Purpose and Scope

The **Development Team** page (`/team`) presents the AltsCollect project team inside the main application and connects visitors and instructors to each team member's **independently hosted personal portfolio website** (deployed on Netlify or InfinityFree).

- **AltsCollect Main System:** Hosts the taxi fleet/remittance system, authentication screens, and this public `/team` directory.
- **Individual Portfolios:** Remain completely separate on their own Netlify or InfinityFree deployments. AltsCollect never embeds, copies, or rebuilds those portfolios—it links out to them in a new browser tab (`target="_blank" rel="noopener noreferrer"`).

## 2. Files Created and Modified (Integrated on `feature/fullstack-integration`)

### Feature Files
- `config/team.php` — Central team member configuration array (name, role, bio, portfolio URL, platform label, optional avatar).
- `app/Controllers/TeamController.php` — Public controller loading `config/team.php`, validating HTTP/HTTPS portfolio URLs, computing fallback initials, checking `$request->session()->has('user')`, and passing normalized data to the view.
- `resources/views/team/index.php` — Semantic, accessible HTML template for `/team` loading Vite assets (`resources/css/team.css`, `resources/js/mobile-nav.js`).
- `resources/css/team.css` — Responsive grid & card stylesheet aligned with AltsCollect's design tokens and Vite asset pipeline.
- `resources/js/mobile-nav.js` — Shared responsive drawer/menu controller ported from `Features/Frontend`.
- `docs/features/development-team.md` — Feature documentation.

### Integration Wiring
- `bootstrap/app.php` — Registers `TeamController::class` with `Router`.
- `routes/web.php` — Registers public unauthenticated route `GET /team` → `[TeamController::class, 'index']`.
- `app/helpers.php` — Includes `'external-link'`, `'menu'`, and `'close'` SVG icon paths in `icon()`.
- `resources/views/auth/login.php` & `resources/css/login.css` — Includes a public link to `/team` below the administrator-access notice.

## 3. Route and Navigation Implementation

- **Public Route:** `GET /team` (accessible without signing in; checks `$_SESSION['user']` only to show a role-aware home link — `Cashier Desk` (`/cashierdashboard`) for Cashiers or `Dashboard` (`/dashboard`) for Fleet Admin / Ops Manager — instead of `Sign in` when already authenticated).
- **Navigation Entry Points:**
  - Direct link on `/login` (`Meet Our Development Team`) and inside the shared authenticated sidebar (`System -> Development Team`)
  - Header & footer navigation on `/team` link to `/login` (or role-aware home path when signed in); public `/register` links were removed per the administrator-created account policy.

## 4. Configuring Team Members & Portfolio URLs

All member entries live in `config/team.php`. Each entry uses:

```php
[
    'name'          => 'Full Name',
    'role'          => 'Project Role',       // '' renders "Role TBD"
    'bio'           => 'Short bio text...',  // '' renders pending placeholder
    'portfolio_url' => 'https://example...', // '' renders "Portfolio link pending"
    'platform'      => 'Netlify',            // Optional ('Netlify', 'InfinityFree', or '')
    'avatar'        => null,                 // Optional '/images/team/file.jpg' under public/ or null for initials
]
```

- Only valid `http://` or `https://` URLs (validated by `TeamController::normalizePortfolioUrl()`) render as live external links.
- To add or update a member, edit `config/team.php`—no controller or view edits are required.

## 5. Verification & Testing Performed (2026-12-12)

- **PHP Syntax Lint (`php -l`):** Passed with 0 errors across `config/team.php`, `TeamController.php`, and `resources/views/team/index.php`.
- **Vite Asset Build & Dev HMR:** `npm run build` compiled `resources/css/team.css` and `resources/js/mobile-nav.js` cleanly; `GET /team` returned `200 OK` and served built `/build/assets/team-*.css` (`200`) and `/build/assets/mobile-nav-*.js` (`200`).
- **Controller/View Render Check:** Verified zero PHP warnings/notices, verified all 6 member names, Johan's live `https://johan-resume.page.gd` link with `target="_blank" rel="noopener noreferrer"`, and zero leftover `/register` or `/assets/` links.

## 6. Known Limitations

- **Pending member details in `config/team.php`:**
  - Roles are pending (`Role TBD`) for `Josh Hebron` and `Kurt Philip Senalde`.
  - Short bios are pending for all 6 members.
  - Portfolio URLs are pending for 5 members (`Theodore Adanza`, `Josh Que`, `Josh Hebron`, `Neithan Deniel B Gula`, `Kurt Philip Senalde`).
