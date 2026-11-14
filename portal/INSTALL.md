# KYEDI Management & Enterprise System (KMES) — Local Install

The public website and the internal system are one project. The public site
is the **document root**; KMES is the `portal/` subfolder.

## Requirements

- PHP 8.1+ (local dev is 8.2.33; InfinityFree free hosting offers 8.4)
- MySQL 5.7+ / MariaDB 10+ with `mysqli`
- Apache with `.htaccess` support for production (local dev uses `php -S`,
  which ignores `.htaccess`)

## Local setup (portable PHP + MariaDB stack)

1. Run `D:\LenovoSoftstore\Start_Server.bat`. It starts MariaDB and PHP's
   built-in server on ports 8080 / 8081 with the document root
   `D:\LenovoSoftstore\Xampp Projects`.
2. Create the database `kyedi_db` (utf8mb4) and import
   `db/kyedi_db.sql` via phpMyAdmin or the MariaDB client. The dump already
   includes the `public_*` tables. For an older install, also run
   `db/public_registry.sql` then `db/public_registry_seed.sql`.
3. Copy `.env.example` to `.env` in this folder and set the DB credentials.
   On local XAMPP-style setups the defaults (`localhost` / `root` / empty
   password / `kyedi_db`) work. Leave `APP_BASE_URL` empty — the app
   auto-detects `http://127.0.0.1:8080/kmes`.
4. Open:
   - Public website: `http://127.0.0.1:8080/kmes/`
   - Staff login: `http://127.0.0.1:8080/kmes/portal/login.php`
5. Log in and check **Administration → Public Website** to confirm the
   public identity, stories and registry are visible.

## Going online

See `HOSTING_CHECKLIST.md` in this folder. In short: upload the **contents of
the project root** (not the `portal/` folder alone) into InfinityFree's
`htdocs/`, import the database, set the four DB values in `portal/.env`
(`DB_HOST` is **not** `localhost` on InfinityFree), and upload all hidden
`.htaccess` files.

## Security

`config.php` refuses direct HTTP access and contains no credentials of its
own — they live in `.env` or real environment variables. Keep
`portal/logs/` and `portal/uploads/` writable but never browsable; the
included `.htaccess` files handle this on Apache.
