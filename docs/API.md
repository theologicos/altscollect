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
| `PUT /api/profile`, `PUT /api/profile/password` | `401` | Allow | Allow | Allow |
| `GET /dashboard`, `POST /dashboard/action` | Redirect / `401` | `403` | Allow | Allow |
| `GET /cashierdashboard` | Redirect / `401` | Allow | `403` | Allow |
| `GET /collections` | Redirect / `401` | Allow | Allow | Allow |
| `GET /users`, `POST /users*`, `/api/users*` | Redirect / `401` | `403` | `403` | Allow |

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
  "password": "password"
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
