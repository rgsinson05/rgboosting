# RG Boosting — PHP + MySQL Application

Connected landing page, combined authentication interface, and protected user dashboard built with **plain PHP 8.5**, **MySQL 8.4**, and vanilla JavaScript — no framework or Composer dependencies.

## Document Root

Serve the **`public/`** directory. Never point Apache/XAMPP at the project root.

- `public/` — browser-accessible pages, assets, and `/api/auth/*` endpoints
- `app/` — private PHP logic (DB, sessions, CSRF, validation, auth, rate limiting)
- `database/` — schema and DB user setup reference
- `.env` — real local credentials (never commit; ignored by `.gitignore`)

## 1. Database Setup (one time)

```sql
-- as a MySQL administrator
source C:/path/to/rgboosting/database/schema.sql
```

Then create the least-privilege application user (edit the password first):

```sql
-- see database/create_user.sql.example
CREATE USER 'rgboosting_app'@'127.0.0.1' IDENTIFIED BY 'your_strong_password';
GRANT SELECT, INSERT, UPDATE, DELETE ON `rgboosting`.* TO 'rgboosting_app'@'127.0.0.1';
```

Copy `.env.example` → `.env` and set `DB_HOST`, `DB_NAME`, `DB_USER`, `DB_PASS`.

`schema.sql` is non-destructive: it uses `CREATE ... IF NOT EXISTS` and never drops or overwrites existing data.

## 2. Run Locally

PHP built-in server:

```bash
php -S 127.0.0.1:8000 -t public public/router.php
```

Open `http://127.0.0.1:8000`.

### XAMPP / Apache

1. Set `DocumentRoot` to `C:/path/to/rgboosting/public` (e.g. `<VirtualHost *:80>` with `DocumentRoot "C:/xampp/htdocs/rgboosting/public"`).
2. Ensure `mod_rewrite` and `mod_headers` are enabled.
3. The included `.htaccess` files block sensitive paths and disable directory listing.

## 3. Authentication Flow

1. **Register** — `/login.php?view=signup` (or `/register.php` redirect) posts JSON to `/api/auth/register.php` with the `X-CSRF-Token` header. Server validates all fields, rejects duplicates, hashes with `password_hash()`, inserts into MySQL, regenerates the session ID, and returns `redirect: /dashboard.php`.
2. **Login** — `/login.php` posts username/email + password to `/api/auth/login.php`. `password_verify()` checks the hash; inactive/suspended accounts are refused; generic error message for bad credentials. Session ID is regenerated and the frontend redirects to `/dashboard.php`.
3. **Dashboard** — `/dashboard.php` requires an authenticated session and displays username, email, role, status, and timestamps.
4. **Logout** — POST `/api/auth/logout.php` with CSRF token destroys the session and redirects to `/login.php`.
5. **Forgot password** — `/api/auth/forgot-password.php` clearly reports `recovery_unavailable` (503) while `MAIL_DRIVER=none`; no email is claimed as sent. `password_reset_tokens` table and token helpers in `app/auth.php` are ready for a future mail transport.

## Security Checklist

- Strict session mode, HttpOnly, SameSite=Lax, Secure when HTTPS
- Session ID regeneration on login/registration
- CSRF token required on every auth POST
- PDO prepared statements, native prepares, exceptions
- Server-side validation matching frontend rules
- bcrypt hashing (cost 12) + transparent rehash
- Output escaping via `rg_e()`
- Hashed-key DB rate limiting for login/register/recovery
- No credentials or secrets under `public/`
