# KYEDI / KMES — Go-live runbook (InfinityFree)

Account created 2026-11-13. Everything below is already prepared locally; you
only need to import one SQL file, upload one folder/ZIP, and run the smoke test.

## 0. Your account (from the control panel)

| Item | Value |
| --- | --- |
| Domain | `https://kyedi.page.gd` |
| Document root | `htdocs` |
| Hosting account | `if0_43431636` |
| MySQL host | `sql200.infinityfree.com` (port 3306) |
| MySQL user | `if0_43431636` |
| MySQL database | `if0_43431636_kyedi_db` |
| MySQL password | from the control panel (copy icon) — see step 2 |

DNS can take up to 72 hours to propagate. At the time of writing
`kyedi.page.gd` did not resolve from this machine yet, so test through the
control panel's **View Website** link or wait for propagation.

## 1. Files prepared for you (all outside the web root)

| Path | What it is |
| --- | --- |
| `D:\LenovoSoftstore\kmes_production.sql` | **Import this.** 276 KB, 134 tables, cleaned of demo data, round-trip import verified |
| `D:\LenovoSoftstore\kmes_deploy\` | **Upload this folder's CONTENTS** into `htdocs/` — 402 files, exactly the finished site |
| `D:\LenovoSoftstore\kmes_deploy_lite.zip` | **Recommended upload:** 6.2 MB, same site without the 21.8 MB hero video (static hero instead) |
| `D:\LenovoSoftstore\kmes_deploy.zip` | Full 27.8 MB ZIP including the hero video — use only via FTP |
| `D:\LenovoSoftstore\kmes_full_live_backup.sql` | Full local DB backup, still has the `preview-*` demo rows (safe to keep) |

`portal/.env` inside `kmes_deploy/` is already filled in with the four
MySQL values from your panel. All 9 hidden files (`.htaccess` × 8 plus `.env`)
are present in both ZIPs.

## 2. Step 1 — verify the database password (30 seconds)

I read the password from your screenshot as `Z4qQxZEZqAE7Vr`. Because it is a
secret and screenshots can be ambiguous, **click the copy icon next to
MYSQL PASSWORD in the InfinityFree panel and compare**. If it differs, open
`kmes_deploy/portal/.env` in a text editor and replace the `DB_PASS=` line,
then rebuild nothing — just upload the corrected folder. (If you already
uploaded, edit `portal/.env` in the File Manager instead.)

Do not put this password in a public page, a screenshot you share, or git.

## 3. Step 2 — import the database

1. Control panel → **MySQL Databases** → **phpMyAdmin** next to
   `if0_43431636_kyedi_db`.
2. Confirm the database name is selected in the left sidebar.
3. **Import** → Choose file → `D:\LenovoSoftstore\kmes_production.sql` → **Go**.
4. Wait for "Import has been successfully finished". It should show **134 tables**.
5. If phpMyAdmin rejects the file, tell me — the dump has no `CREATE DATABASE`,
   `DEFINER`, `USE` or admin statements, and no MariaDB-only comments, so it
   should import cleanly on either MySQL 8.0 or MariaDB 11.4.

The production dump was made from your live dev database, then these demo rows
were removed in a **copy** (your local `kyedi_db` is untouched):

- 7 `preview-*` stories and their 2 media attachments
- 2 `example.invalid` contact messages and 1 "Re: Testing" message
- 4 sample marketplace orders (placeholder phone numbers)

So the homepage will show "New stories are on the way" until you publish real
stories under **Admin → Public Website**. Kept: 3 user accounts (change their
passwords after launch), all members/finance/config tables, 8 marketplace
products, 6 gallery items, 6 registry documents, programmes, team openings,
leadership and site settings.

## 4. Step 3 — upload the files

**Route A — FTP (recommended, handles the 21.8 MB video and hidden files)**

1. Control panel → **FTP Accounts** for the hostname; the username/password are
   in the client area. InfinityFree normally uses `ftpupload.net`.
2. In FileZilla, set the **local** side to `D:\LenovoSoftstore\kmes_deploy`
   and the **remote** side to `/htdocs/`.
3. Enable *Server → Force showing hidden files* so `.htaccess` and `.env` are
   visible.
4. Select **all contents** of the local folder (not the folder itself) and
   upload. The remote `htdocs/` must end up containing `index.php`,
   `about.php`, `assets/`, `portal/` etc. directly.

**Route B — File Manager + ZIP (quickest if the panel offers Extract)**

1. Open **File Manager** → `htdocs`.
2. Upload `D:\LenovoSoftstore\kmes_deploy_lite.zip` into `htdocs`.
3. Right-click the ZIP → **Extract** (destination `htdocs`). If Extract is not
   offered or the upload is rejected because of size, switch to Route A.
4. Confirm `index.php`, `portal/`, `.htaccess` and `portal/.env` appear at the
   top level of `htdocs`. Hidden files must be present — without them the
   access protections do not work.

**Critical:** delete InfinityFree's default welcome files from `htdocs`
(usually `index.html` / `index2.html` / the "Welcome to your InfinityFree
website" page). Apache prefers `index.html` over `index.php`, so leaving it in
place would hide your public homepage.

**Permissions:** make `portal/uploads/` and `portal/logs/` writable (chmod 755;
use 775/777 only if the panel requires it). Folders 755, files 644 otherwise.

## 5. Step 4 — SSL and first test

1. Control panel → **SSL/TLS** → install the free certificate for
   `kyedi.page.gd`. Confirm `https://kyedi.page.gd/` loads.
2. Only then uncomment the HTTP→HTTPS rule in the root `.htaccess`.
3. Optional: uncomment the `ErrorDocument` lines in the root `.htaccess`
   (they are written for a docroot install: `/portal/errors/404.php`).

Smoke test in this order:

1. `/` → public homepage with styles, logo and layout.
2. `/about.php`, `/work.php`, `/impact.php`, `/program-dashboard.php`,
   `/stories.php`, `/gallery.php`, `/marketplace.php`, `/membership.php`,
   `/contact.php`, `/team.php`, `/board.php`, `/partners.php` → all 200.
3. `/sitemap.php` → URLs must show `https://kyedi.page.gd/...` with **no
   `/public/` segment**. `/robots.txt` → 200, contains `Disallow: /portal/`.
4. Submit the footer newsletter form from the homepage, then the contact
   form. Both should confirm success and write a row.
5. `/portal/` → redirects to `/portal/login.php`. Log in with your existing
   admin account → dashboard → open members, finance, loans, and
   **Admin → Public Website**.
6. If `/portal/login.php` shows *"System temporarily unavailable"*, the DB
   password in `portal/.env` is wrong — go back to step 1.
7. Confirm these return 403/404, not 200: `/portal/db/kyedi_db.sql`,
   `/portal/logs/error.log`, `/portal/.env`, `/portal/includes/db.php`,
   `/includes/bootstrap.php`. If any are readable, the hidden `.htaccess`
   files were not uploaded.
8. Logout → browser back → login required again.

## 6. After launch

- **Change the 3 user passwords** (they came from the dev database).
- Replace the Unsplash placeholder images in `gallery.php` and get written
  approval for `partners.php` logos.
- Publish real stories under **Admin → Public Website**.
- `admin/website.php` allows 50 MB story uploads; check the host's
  `upload_max_filesize` and lower it if uploads fail. `config.php` caps normal
  uploads at 10 MB.
- Set up a periodic phpMyAdmin export plus a copy of `portal/uploads/` and
  `media/`. Free accounts can be suspended for inactivity — keep a few hits
  per month.
- No PHP `mail()` is used anywhere, so InfinityFree's mail restrictions do not
  affect this app. Newsletter sign-ups are stored in the database.

## 7. Technical reference

**Layout:** public website at the document root; authenticated KMES in
`/portal/`; `portal/config.php` is the single shared config for both halves.
`BASE_URL` = portal URL for backward compatibility; `SITE_URL` / `PUBLIC_URL`
= public root; `PUBLIC_PATH` = site root on disk. Leave `APP_BASE_URL` and
`KYEDI_PUBLIC_URL` empty — auto-detection handles the domain and subfolder,
and honours `X-Forwarded-Proto` behind InfinityFree's proxy. Setting them to
`https://kyedi.page.gd` before SSL is active would break asset URLs.

**Local dev is different:** `D:\LenovoSoftstore\Start_Server.bat` starts PHP's
built-in server (`php -S`), which **ignores `.htaccess`**. Locally
`/portal/db/*.sql` is reachable; on InfinityFree it will be blocked. Never
expose the dev server beyond 127.0.0.1.

**Linux is case-sensitive.** All file references were audited; no mismatches.
Keep new filenames lowercase.

**Tailwind / FontAwesome / Chart.js / Lucide / Google Fonts** load from CDNs —
they need client-side internet, which is fine for public hosting.

## 8. Verification already done on the prepared package

- 352/352 PHP files pass `php -l`.
- The deploy folder was served locally against a fresh import of
  `kmes_production.sql`: all 23 public pages + assets + sitemap returned 200,
  portal redirects to login, newsletter form submitted successfully, and
  **zero PHP warnings were logged**.
- Sitemap generated clean docroot URLs; Staff Login link pointed at
  `/portal/login.php`.
- The 4 large member photos in the upload package were downscaled to 800 px
  (originals remain in the dev folder) to keep the ZIP small.

## 9. Rollback

Keep `D:\LenovoSoftstore\kmes_full_live_backup.sql` and the pre-reorg snapshot
`D:\LenovoSoftstore\kmes_backup_20261113`. Restore by re-importing the SQL
and re-uploading the previous files. No destructive migrations were applied.

## 10. Known InfinityFree `.htaccess` gotcha (fixed 2026-11-13)

**Symptom:** profile photos and every other uploaded image in the internal
system show as a broken image, even though the profile page says
"Current photo uploaded" and "Photo updated". Any direct request to
`/portal/uploads/photos/<file>` or `/portal/logs/` returns **HTTP 500** with
InfinityFree's "Oops! A Website Error Has Occurred" page, which explicitly
blames the `.htaccess` file. `/assets/logo-clean.png` still returns 200.

**Cause:** `portal/uploads/.htaccess` and `portal/logs/.htaccess` contained
`Options -ExecCGI -Indexes`. InfinityFree's `.htaccess` parser rejects the
`-ExecCGI` directive, so Apache returns 500 for the whole directory tree.
Every other `.htaccess` in the project uses plain `Options -Indexes` and works.

**Fix (already applied to the source tree, `kmes_deploy`, both ZIPs, and the
small patch `D:\LenovoSoftstore\kmes_profile_photo_fix.zip`):**

```apache
<FilesMatch "\.(php|phtml|phar|cgi|pl)$">
  Require all denied
</FilesMatch>
Options -Indexes
```

`portal/config.php` also auto-creates these two files if they are missing, so
its bootstrap string was corrected too — otherwise the bad directive would
come back after deleting the files.

To repair an already-uploaded site, replace just these three files in
`htdocs/portal/` (hidden files must be visible in the FTP client):
`uploads/.htaccess`, `logs/.htaccess`, `config.php`. No re-upload of photos is
needed — the files are already on disk; only HTTP serving was broken.
Hard-refresh (Ctrl+F5) afterwards. This fixes **all** uploaded images, not
just the profile avatar.
