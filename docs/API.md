# AltsCollect — API & Route Reference

## Conventions

- **Architecture:** Hybrid server-rendered PHP MVC pages + stateful session-authenticated JSON APIs.
- **Session Cookie:** Standard PHP `PHPSESSID` HTTP cookie (`Session` regenerates ID on login and password change).
- **CSRF Protection:** All `POST`, `PUT`, `PATCH`, and `DELETE` requests require either form field `_csrf_token` or request header `X-CSRF-Token`. Call `GET /api/auth/csrf` to establish a session and retrieve `data.csrf_token`. Note that login, logout, and password update rotate the CSRF token and return the updated `csrf_token` in `data`.
- **JSON Envelope:**
  - Success: `{"success": true, "message": "...", "data": { ... }}`
  - Error: `{"success": false, "message": "...", "errors": { ... }}` (with `errors` included on `422` validation failures)
- **Password Exposure Rule:** User endpoints never return the `password` column (`User::toPublicArray()` strips it everywhere).

---

## Role-Permission Matrix (Enforced by `RoleMiddleware`)

| Endpoint / Route Group | Guest | `cashier` | `operations_manager` | `fleet_administrator` |
| :--- | :---: | :---: | :---: | :---: |
| `GET /`, `/team`, `/api/health`, `/api/auth/csrf` | Allow | Allow | Allow | Allow |
| `GET /login`, `POST /login`, `POST /api/auth/login` | Allow | Redirect / `409` | Redirect / `409` | Redirect / `409` |
| `POST /logout`, `POST /api/auth/logout`, `GET /api/auth/me` | Redirect / `401` | Allow | Allow | Allow |
| `GET /profile`, `POST /profile`, `POST /profile/password` | Redirect | Allow | Allow | Allow |
| `PUT /api/profile`, `PUT /api/profile/password` | `401` | Allow | Allow | Allow |
| `GET /dashboard`, `POST /dashboard/action` | Redirect / `401` | `403` | Allow | Allow |
| `GET /cashierdashboard` | Redirect / `401` | Allow | `403` | Allow |
| `GET /collections` | Redirect / `401` | Allow | Allow | Allow |
| `GET /users`, `POST /users*`, `/api/users*` | Redirect / `401` | `403` | `403` | Allow |
| `GET /api/owners*`, `/api/taxis*`, `/api/drivers*` | `401` | Allow | Allow | Allow |
| `POST` / `PUT` `/api/{owners,taxis,drivers}` | `401` | `403` | Allow | Allow |
| `DELETE /api/{owners,taxis,drivers}/{id}` | `401` | `403` | `403` | Allow |
| `GET /api/settings/split` | `401` | Allow | Allow | Allow |
| `PUT /api/settings/split` | `401` | `403` | `403` | Allow |
| `GET /api/collections`, `/api/collections/{id}` | `401` | Allow | Allow | Allow |
| `POST /api/collections`, `POST /cashier/collections` | `401` | Allow | `403` | Allow |
| `PATCH /api/collections/{id}/close`, `POST /cashier/collections/{id}/close` | `401` | Allow | Allow | Allow |
| `POST /api/collections/day-close` | `401` | `403` | Allow | Allow |
| `GET /api/financial-records*`, `POST /api/financial-records` | `401` | `403` | Allow (`Pending` only) | Allow |
| `PUT /api/financial-records/{id}`, `PATCH .../post`, `DELETE .../id` | `401` | `403` | `403` | Allow |
| `GET /api/reports/summary`, `GET /reports/export` | `401` | `403` | Allow | Allow |

---

## Public & Authentication APIs

### `GET /api/health`
- **Auth:** None
- **200 OK:**
```json
{
  "success": true,
  "message": "AltsCollect API is operational.",
  "data": { "status": "ok" }
}
```

### `GET /api/auth/csrf`
- **Auth:** None (starts session cookie if absent)
- **200 OK:**
```json
{
  "success": true,
  "message": "CSRF token issued.",
  "data": { "csrf_token": "<hex-token>" }
}
```

### `POST /api/auth/login`
- **Middleware:** `GuestMiddleware`, `CsrfMiddleware`
- **Headers:** `Accept: application/json`, `Content-Type: application/json`, `X-CSRF-Token: <token>`
- **Body:**
```json
{
  "email": "admin@example.com",
  "password": "pass1234"
}
```
- **Responses:**
  - `200 OK` — Returns `data.user` (without `password`) and rotated `data.csrf_token`.
  - `401 Unauthorized` — Invalid email or password.
  - `403 Forbidden` — Missing/invalid CSRF token, OR account has `is_active = 0`.
  - `409 Conflict` — Session already authenticated.
  - `422 Unprocessable Entity` — Invalid email format or missing required fields.

### `POST /api/auth/logout`
- **Middleware:** `AuthMiddleware`, `CsrfMiddleware`
- **Responses:** `200 OK` (invalidates session and returns a fresh guest `csrf_token`), `401`, `403` (CSRF).

### `GET /api/auth/me`
- **Middleware:** `AuthMiddleware`
- **Responses:** `200 OK` with live `data.user` from MySQL, `401` if unauthenticated.

---

## Self-Profile APIs

### `PUT /api/profile`
- **Middleware:** `AuthMiddleware`, `CsrfMiddleware`
- **Body:** `{"name": "...", "username": "...", "email": "..."}`
- **Security Note:** Any `role` or `is_active` keys submitted in the payload are strictly ignored.
- **Responses:** `200 OK`, `401`, `403` (CSRF), `409 Conflict` (duplicate email or username), `422` (validation failure).

### `PUT /api/profile/password`
- **Middleware:** `AuthMiddleware`, `CsrfMiddleware`
- **Body:** `{"current_password": "...", "new_password": "...", "confirm_password": "..."}` (`new_password` min 8 chars)
- **Responses:** `200 OK` (regenerates session & returns fresh `csrf_token`), `401`, `403` (CSRF), `422` (wrong current password, mismatch, or < 8 chars).

---

## Fleet Administrator Staff User APIs (`/api/users`)

All `/api/users*` endpoints require `AuthMiddleware` and `RoleMiddleware(['fleet_administrator'])`, plus `CsrfMiddleware` on `POST`, `PUT`, and `PATCH`.

### `GET /api/users`
- **200 OK:** Returns `data.users` ordered by `id ASC`, including `created_by_name` and zero password fields.

### `GET /api/users/{id}`
- **Responses:** `200 OK`, `400 Bad Request` (`id <= 0`), `403`, `404 Not Found`.

### `POST /api/users`
- **Body:**
```json
{
  "name": "Jane Doe",
  "username": "jdoe",
  "email": "jdoe@altscollect.local",
  "password": "Password123!",
  "role": "cashier",
  "is_active": true
}
```
- **Allowed `role` values:** `fleet_administrator`, `operations_manager`, `cashier`.
- **Responses:** `201 Created` (`data.user`), `403`, `409 Conflict` (duplicate email/username), `422` (validation failure).

### `PUT /api/users/{id}`
- **Body:** `name`, `username`, `email`, `role`, optional `password` (if provided, min 8 chars).
- **Guards:** Rejects self-demotion from `fleet_administrator` and rejects removing `fleet_administrator` from the last active admin (`422`).
- **Responses:** `200 OK` (`data.user`), `400`, `403`, `404`, `409`, `422`.

### `PATCH /api/users/{id}/status`
- **Body:** `{"is_active": false}` (or omits `is_active` to toggle current boolean state).
- **Guards:** Rejects self-deactivation and rejects deactivating the last active `fleet_administrator` (`422`).
- **Responses:** `200 OK` (`data.user`), `400`, `403`, `404`, `422`.

---

## Fleet Master Data APIs (Phase 3)

All endpoints require `AuthMiddleware`. Read endpoints (`GET`) allow all 3 staff roles; `POST`/`PUT` allow `fleet_administrator` and `operations_manager` (`+ CsrfMiddleware`); `DELETE` allows `fleet_administrator` only (`+ CsrfMiddleware`).

### Owners (`/api/owners`)

- `GET /api/owners` — List all owners with derived `taxi_count`.
- `GET /api/owners/{id}` — Retrieve single owner (`400` / `404` on invalid/missing ID).
- `POST /api/owners` — Body: `{"name": "...", "contact_number": "...", "address": "..."}`. Returns `201 Created`, `409` on duplicate owner name, `422` on validation failure.
- `PUT /api/owners/{id}` — Updates owner details (`200`, `400`, `404`, `409`, `422`).
- `DELETE /api/owners/{id}` — Deletes owner (`200`), or returns `409 Conflict` if any taxis remain assigned to that owner.

### Taxis (`/api/taxis`)

- `GET /api/taxis` — List all taxi units joined with `owner_name`.
- `GET /api/taxis/{id}` — Retrieve single taxi (`400` / `404`).
- `POST /api/taxis` — Body: `{"taxi_number": "TX-07", "plate_number": "ABC-1234", "owner_id": 1}`. `taxi_number` and `plate_number` are normalized to uppercase; checks `owner_id` exists (`422` if missing) and enforces uniqueness (`409` on duplicate). Returns `201 Created`.
- `PUT /api/taxis/{id}` — Updates taxi (`200`, `400`, `404`, `409`, `422`).
- `DELETE /api/taxis/{id}` — Deletes taxi (`200`, `400`, `403`, `404`).

### Drivers (`/api/drivers`)

- `GET /api/drivers` — List all registered drivers with computed `initials` and formatted `applied_label`.
- `GET /api/drivers/{id}` — Retrieve single driver (`400` / `404`).
- `POST /api/drivers` — Body: `{"name": "...", "contact_number": "...", "address": "...", "application_date": "YYYY-MM-DD"}`. Enforces strict `YYYY-MM-DD` date validation (`422`) and uniqueness of `(name, contact_number)` (`409`). Returns `201 Created`.
- `PUT /api/drivers/{id}` — Updates driver (`200`, `400`, `404`, `409`, `422`).
- `DELETE /api/drivers/{id}` — Deletes driver (`200`, `400`, `403`, `404`, or `409` if referenced by historical collections).

---

## Configurable Split Settings & Collections APIs (Phase 4)

### Split Configuration (`/api/settings/split`)

- `GET /api/settings/split` (`Roles::ALL`) — Returns `data.active` and `data.history` (audit log).
- `PUT /api/settings/split` (`[Roles::FLEET_ADMIN]`, `CsrfMiddleware`) — Body: `{"cooperative_percent": 55.00, "owner_percent": 45.00, "notes": "..."}`. Validates both values are nonnegative, max 2 decimals, and sum to `100.00` (`422` otherwise). Runs inside a database transaction; **Option A** guarantees previously recorded collections preserve their creation-time snapshots.

### Daily Collections (`/api/collections`)

- `GET /api/collections` (`Roles::ALL`, optional `?date=YYYY-MM-DD`, `?status=Open|Closed`) — Returns `collections`, aggregated `summary`, and `active_split`.
- `GET /api/collections/{id}` (`Roles::ALL`) — Returns single collection receipt with full snapshot & share fields (`400` / `404`).
- `POST /api/collections` (`[Roles::FLEET_ADMIN, Roles::CASHIER]`, `CsrfMiddleware`) — Body: `{"taxi_id": 1, "driver_id": 1, "amount": 100.01, "collection_date": "2026-12-12", "status": "Open", "remarks": "..."}`. Derives `recorded_by` from session, locks active split row inside transaction, computes exact integer centavo shares (`cooperative_share_amount + owner_share_amount === amount`), assigns sequential `RC-XXXX` receipt (`201 Created`).
- `PATCH /api/collections/{id}/close` (`Roles::ALL`, `CsrfMiddleware`) — Finalizes an `Open` collection (`200 OK`, preserves creation-time snapshot amounts) or returns `409 Conflict` if already `Closed`.
- `POST /api/collections/day-close` (`[Roles::FLEET_ADMIN, Roles::OPERATIONS_MANAGER]`, `CsrfMiddleware`) — Body: `{"date": "2026-12-12"}` (defaults to today); closes all `Open` records for that date transactionally and returns `closed_count`.

---

## Financial Records & Reports APIs (Phase 5)

### Financial Ledger (`/api/financial-records`)

- `GET /api/financial-records` (`[Roles::FLEET_ADMIN, Roles::OPERATIONS_MANAGER]`, optional `?month=YYYY-MM`, `?type=income|expense`, `?status=Pending|Posted`) — Returns `records` and monthly `summary` (`gross_income`, `total_expenses`, `net_income`, `posted_count`, `pending_count`).
- `GET /api/financial-records/{id}` (`[Roles::FLEET_ADMIN, Roles::OPERATIONS_MANAGER]`) — Returns single entry (`400` / `404`).
- `POST /api/financial-records` (`[Roles::FLEET_ADMIN, Roles::OPERATIONS_MANAGER]`, `CsrfMiddleware`) — Body: `{"record_date": "2026-12-12", "reference_code": "INV-9001", "category": "Fuel", "entry_type": "expense", "amount": 500.00, "status": "Posted", "notes": "..."}`. Operations Manager entries are always forced to `Pending`; only Fleet Administrator can create as `Posted`. Returns `201 Created`, `409` on duplicate `reference_code`, `422` on invalid input.
- `PUT /api/financial-records/{id}` (`[Roles::FLEET_ADMIN]`, `CsrfMiddleware`) — Updates entry (`200`, `403`, `404`, `409`, `422`).
- `PATCH /api/financial-records/{id}/post` (`[Roles::FLEET_ADMIN]`, `CsrfMiddleware`) — Approves/posts a `Pending` entry transactionally (`200`), or returns `409` if already `Posted`.
- `DELETE /api/financial-records/{id}` (`[Roles::FLEET_ADMIN]`, `CsrfMiddleware`) — Deletes ledger entry (`200`, `403`, `404`).

### Reports & CSV Exports

- `GET /api/reports/summary` (`[Roles::FLEET_ADMIN, Roles::OPERATIONS_MANAGER]`) — Returns JSON report payloads (`daily_collections`, `weekly_analytics` with 7-day summary & daily series, `monthly_analytics` with current-month summary & 6-month trend, `driver_performance`, `monthly_financial_statement`, `fleet_utilization`).
- `GET /reports/export?type={collections|drivers|financial|fleet}` (`[Roles::FLEET_ADMIN, Roles::OPERATIONS_MANAGER]`) — Streams downloadable `text/csv` report with CSV formula-injection neutralization (`400` on invalid `type`, `403` for Cashier).
